<?php

namespace App\Services\Payment;

use App\Models\Abonnement;
use App\Models\Cv;
use App\Models\MoyenPaiement;
use App\Models\PaiementAbonnement;
use App\Models\PaiementCv;
use App\Models\PaiementPortfolio;
use App\Models\Portfolio;
use App\Models\User;
use App\Services\Billing\PlanService;
use App\Services\Billing\Tarifs;
use App\Support\Paiement\PaiementAffichage;
use App\Support\Paiement\PaiementNotifs;
use App\Support\Paiement\RetourPaiement;
use App\Support\SecretVault;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Paiements (abonnement, publication de portfolio, publication de CV, services), encaissés par Moneroo ou directement par FedaPay (D-146, Passerelles).
 * Les colonnes « moneroo_* » gardent leur nom d'origine et servent aux deux passerelles.
 *
 * Règles de sécurité (corrigent l'ancien site) :
 *  - le plan / l'élément activé vient TOUJOURS de l'enregistrement du paiement, jamais d'un paramètre du navigateur ;
 *  - le montant et la devise renvoyés par Moneroo doivent correspondre à ceux enregistrés ;
 *  - la vérification utilise la clé du moyen de paiement ET du mode enregistrés avec le paiement ;
 *  - application des effets dans une transaction avec verrou : un paiement ne peut être appliqué qu'une seule fois,
 *    qu'il soit confirmé par le navigateur ou par le webhook signé ;
 *  - l'URL de retour vient de la configuration (APP_URL), jamais de l'en-tête Host.
 */
class PaymentService
{
    public const KINDS = ['abonnement', 'portfolio', 'cv'];

    /** Début du motif d'un paiement annulé par le client (fenêtre fermée) : annulation RÉVERSIBLE si Moneroo confirme ensuite. */
    public const MOTIF_ABANDON = 'Abandonné par le client';

    /** Attente maximale (secondes) du verrou d'un lancement de paiement déjà en préparation. */
    public int $attenteVerrou = 8;

    public function __construct(private PlanService $plans)
    {
    }

    // ───────────────────────────── Initialisation ─────────────────────────────

    /**
     * Lance (ou REPREND) le paiement d'un abonnement — D-059.
     * Un verrou par compte et par élément empêche deux paiements simultanés (double clic, deux onglets) ;
     * un paiement récent encore ouvert chez Moneroo est repris (même lien) au lieu d'en créer un second.
     *
     * @param  string|null  $retour  page d'origine du client (validée : adresse interne seulement)
     * @param  bool  $fenetre  paiement dans une fenêtre séparée (ordinateur) ; sinon dans le même onglet (téléphone)
     * @param  bool  $application  lancé depuis l'application installée
     */
    public function initSubscription(User $user, int $planId, ?string $retour = null, bool $fenetre = false, bool $application = false): array
    {
        $plan = Abonnement::find($planId);
        if (! $plan) {
            return $this->fail('Plan introuvable.');
        }
        if ((float) $plan->prix <= 0) {
            return $this->fail("Ce plan est à 0 : aucun paiement n'est nécessaire.");
        }

        return $this->verrouille("abonnement:{$user->id}:{$plan->id}", function () use ($user, $plan, $retour, $fenetre, $application) {
            [$moyen, $key, $err] = $this->activeMethod();
            if ($err) {
                return $this->fail($err);
            }
            $devise = $plan->devise ?: 'XOF';
            $retour = RetourPaiement::valider($retour);

            $repris = $this->reprendre('abonnement', $user, PaiementAbonnement::where(['user_id' => $user->id, 'abonnement_id' => $plan->id]),
                (float) $plan->prix, $devise, $moyen, $retour);
            if ($repris !== null) {
                return $repris;
            }

            [$first, $last] = $this->names($user);
            $created = $this->clientDe($moyen, $key)->initialize([
                'amount' => (int) round((float) $plan->prix), 'currency' => $devise,
                'description' => 'Abonnement ' . $plan->nom,
                'customer' => ['email' => $user->email, 'first_name' => $first, 'last_name' => $last],
                'return_url' => $this->urlFin($fenetre, $application),
                'metadata' => ['plan_id' => (string) $plan->id, 'user_id' => (string) $user->id],
            ]);

            PaiementAbonnement::create($this->colonnesExistantes('paiements', [
                'user_id' => $user->id, 'prenom' => mb_substr($first, 0, 30), 'nom' => mb_substr($last, 0, 30),
                'abonnement_id' => $plan->id, 'moyen_paiement_id' => $moyen->id, 'reference' => $created['id'],
                'montant' => $plan->prix, 'devise' => $devise, 'mode' => $moyen->mode, 'statut' => 'en_attente',
                'moneroo_id' => $created['id'], 'moneroo_statut' => 'initiated', 'initie_le' => now(),
                'checkout_url' => $created['checkout_url'], 'retour_url' => $retour,
            ]));
            Log::info('[paiement] Paiement lancé', ['kind' => 'abonnement', 'user' => $user->id]);

            return ['success' => true, 'checkout_url' => $created['checkout_url'], 'transaction_ref' => $created['id'], 'reprise' => false];
        });
    }

    /** Paiement pour publier un portfolio / un CV (ou débloquer des modifications) — utilisateurs sans abonnement payant. */
    public function initItem(User $user, string $kind, int $itemId, string $slug, string $ip, ?string $retour = null, bool $fenetre = false, bool $application = false): array
    {
        $isCv = $kind === 'cv';
        $item = $isCv ? Cv::where(['id' => $itemId, 'slug' => $slug])->first() : Portfolio::where(['id' => $itemId, 'slug' => $slug])->first();
        if (! $item) {
            return $this->fail($isCv ? 'CV introuvable.' : 'Portfolio introuvable.');
        }

        return $this->verrouille("{$kind}:{$user->id}:{$itemId}", fn () => $this->initItemVerrouille($user, $kind, $item, $itemId, $slug, $ip, $retour, $fenetre, $application));
    }

    /**
     * Achat d'un service à l'unité (D-144) : traduction, adaptation ou lettre. Prix, quantité et modifications viennent de la base au moment du clic,
     * jamais du navigateur ; ils sont gardés sur le paiement, scellés avec lui, et un changement de tarif ne touche pas un achat déjà fait.
     */
    public function initService(User $user, string $code, string $ip, ?string $retour = null, bool $fenetre = false, bool $application = false): array
    {
        $t = Tarifs::un($code);
        if (! $t || Tarifs::SERVICES[$code][1] === null || ! $t['en_vente']) {
            return $this->fail('Ce service n’est pas vendu à l’unité pour le moment.');
        }

        return $this->verrouille("service:{$user->id}:{$code}", function () use ($user, $code, $t, $ip, $retour, $fenetre, $application) {
            [$moyen, $key, $err] = $this->activeMethod();
            if ($err) {
                return $this->fail($err);
            }
            $retour = RetourPaiement::valider($retour);
            $repris = $this->reprendre('cv', $user, PaiementCv::where(['user_id' => $user->id, 'service' => $code, 'quantite' => $t['quantite'], 'modifications' => $t['modifications']]),
                $t['prix'], $t['devise'], $moyen, $retour);
            if ($repris !== null) {
                return $repris;
            }
            [$first, $last] = $this->names($user);
            $created = $this->clientDe($moyen, $key)->initialize([
                'amount' => (int) round($t['prix']), 'currency' => $t['devise'],
                'description' => $t['nom'],
                'customer' => ['email' => $user->email, 'first_name' => $first, 'last_name' => $last],
                'return_url' => $this->urlFin($fenetre, $application),
                'metadata' => ['service' => self::marqueService($code, $t['quantite'], $t['modifications']), 'user_id' => (string) $user->id],
            ]);
            PaiementCv::create($this->colonnesExistantes('paiement_cv', [
                'user_id' => $user->id, 'cv_id' => 0, 'cv_slug' => 'service:' . $code, 'service' => $code, 'quantite' => $t['quantite'], 'modifications' => $t['modifications'],
                'montant' => $t['prix'], 'devise' => $t['devise'], 'mode' => $moyen->mode,
                'moneroo_payment_id' => $created['id'], 'checkout_url' => $created['checkout_url'], 'statut' => 'pending',
                'metadata' => json_encode(['id' => $created['id']]), 'ip_payeur' => $ip, 'reference' => $created['id'],
                'moneroo_id' => $created['id'], 'moneroo_statut' => 'initiated', 'initie_le' => now(), 'retour_url' => $retour,
            ]));
            Log::info('[paiement] Paiement lancé', ['kind' => 'service', 'service' => $code, 'user' => $user->id]);

            return ['success' => true, 'checkout_url' => $created['checkout_url'], 'transaction_ref' => $created['id'], 'reprise' => false];
        });
    }

    /** « traduction/1/3 » : ce qui a été vendu, connu du prestataire aussi. « x » = modifications sans limite. */
    private static function marqueService(string $code, mixed $quantite, mixed $modifications): string
    {
        return $code . '/' . (int) $quantite . '/' . ($modifications === null ? 'x' : (int) $modifications);
    }

    private function initItemVerrouille(User $user, string $kind, Model $item, int $itemId, string $slug, string $ip, ?string $retour, bool $fenetre, bool $application): array
    {
        $isCv = $kind === 'cv';
        $plan = $this->plans->forUser($user);
        $isOwner = (int) $item->user_id === $user->id;
        $collab = null;
        if (! $isOwner) {
            $collab = DB::table('collaborateurs')->where(['item_type' => $kind, 'item_id' => $itemId, 'user_id' => $user->id, 'access_level' => 'edit'])->first();
            if (! $collab) {
                return $this->fail($isCv ? "Vous n'avez pas accès à ce CV." : "Vous n'avez pas accès à ce portfolio.");
            }
        }

        // Abonnement payant : publication incluse, rien à payer.
        if ($plan->price > 0) {
            if ($isOwner && \App\Services\Billing\Brouillons::horsFormule($user, $kind, (int) $itemId)) {
                return $this->fail('Votre formule ne comprend pas ' . ($isCv ? 'ce CV' : 'ce portfolio') . ' : il reste un brouillon privé. Passez à une formule supérieure pour le publier.');
            }
            if ($isOwner) {
                $item->forceFill($isCv ? ['est_publie' => 1, 'modele_paye_id' => $item->template_id] : ['est_publie' => 1])->save();

                return ['success' => true, 'plan_paid' => true, 'redirect_url' => ($isCv ? '/cv/' : '/portfolio/') . $slug,
                    'message' => ($isCv ? 'Votre CV' : 'Votre portfolio') . ' est publié grâce à votre abonnement.'];
            }

            return $this->fail("Votre abonnement ne limite pas vos modifications, rien à payer.");
        }

        $limit = $isCv ? $plan->cvModificationLimit : $plan->portfolioModificationLimit;
        if ($isOwner) {
            $limitReached = $limit > 0 && (int) $item->nb_modifications >= $limit;
            // D-036 : un CV publié dont le modèle a changé depuis le paiement (modele_paye_id) se paie à nouveau pour être téléchargé.
            $templateUnpaid = $isCv && $item->modele_paye_id !== null && (int) $item->modele_paye_id !== (int) $item->template_id;
            if ((int) $item->est_publie === 1 && ! $limitReached && ! $templateUnpaid) {
                return $this->fail($isCv ? "Ce CV est déjà publié et vous n'avez pas atteint votre limite de modifications." : "Ce portfolio est déjà publié et vous n'avez pas atteint votre limite de modifications.");
            }
        } else {
            if (! ($limit > 0 && (int) $collab->nb_modifications >= $limit)) {
                return $this->fail("Vous n'avez pas encore atteint votre limite de modifications sur cet élément partagé.");
            }
        }

        $amount = $isCv ? $plan->cvCreationPrice : $plan->portfolioCreationPrice;
        $currency = $plan->currency;
        if ($amount <= 0) {
            $col = $isCv ? 'prix_creation_cv' : 'prix_creation_portfolio';
            $fallback = Abonnement::where($col, '>', 0)->orderBy($col)->first();
            $amount = (float) ($fallback->$col ?? ($isCv ? 500 : 5000));
            $currency = $fallback->devise ?? 'XOF';
        }

        [$moyen, $key, $err] = $this->activeMethod();
        if ($err) {
            return $this->fail($err);
        }
        $retour = RetourPaiement::valider($retour);
        $model = $isCv ? PaiementCv::class : PaiementPortfolio::class;
        $repris = $this->reprendre($kind, $user, $model::where(['user_id' => $user->id, ($isCv ? 'cv_id' : 'portfolio_id') => $itemId])
            ->where(fn ($q) => $isOwner ? $q->whereNull('collab_user_id') : $q->where('collab_user_id', $user->id)), (float) $amount, (string) $currency, $moyen, $retour);
        if ($repris !== null) {
            return $repris;
        }

        [$first, $last] = $this->names($user);
        $created = $this->clientDe($moyen, $key)->initialize([
            'amount' => (int) round((float) $amount), 'currency' => $currency,
            'description' => ($isCv ? 'Publication CV ' : 'Publication portfolio ') . $slug,
            'customer' => ['email' => $user->email, 'first_name' => $first, 'last_name' => $last],
            'return_url' => $this->urlFin($fenetre, $application),
            'metadata' => [($isCv ? 'cv_id' : 'portfolio_id') => (string) $itemId, 'user_id' => (string) $user->id],
        ]);

        $row = [
            'user_id' => $user->id, 'collab_user_id' => $isOwner ? null : $user->id,
            ($isCv ? 'cv_id' : 'portfolio_id') => $itemId, ($isCv ? 'cv_slug' : 'portfolio_slug') => $slug,
            'montant' => $amount, 'devise' => $currency, 'mode' => $moyen->mode,
            'moneroo_payment_id' => $created['id'], 'checkout_url' => $created['checkout_url'], 'statut' => 'pending',
            'metadata' => json_encode(['id' => $created['id']]), 'ip_payeur' => $ip, 'reference' => $created['id'],
            'moneroo_id' => $created['id'], 'moneroo_statut' => 'initiated', 'initie_le' => now(), 'retour_url' => $retour,
        ];
        $model::create($this->colonnesExistantes($isCv ? 'paiement_cv' : 'paiement', $row));
        Log::info('[paiement] Paiement lancé', ['kind' => $kind, 'user' => $user->id]);

        return ['success' => true, 'checkout_url' => $created['checkout_url'], 'transaction_ref' => $created['id'], 'reprise' => false];
    }

    /**
     * Reprise d'un paiement encore ouvert (fenêtre fermée par la croix, onglet rechargé, second clic) : le dernier paiement
     * en attente du même compte, pour le même élément, le même montant, la même devise et le même mode, créé il y a moins
     * de 30 minutes, est relu chez Moneroo. Encore « initié » ou « en cours » → même lien ; réussi → appliqué tout de suite ;
     * échoué ou annulé → enregistré comme tel, et un nouveau paiement sera créé. @return array|null null = créer un nouveau paiement
     */
    private function reprendre(string $kind, User $user, $query, float $montant, string $devise, MoyenPaiement $moyen, ?string $retour): ?array
    {
        $attente = $kind === 'abonnement' ? 'en_attente' : 'pending';
        $avecMotif = $this->aColonneMotif($kind);
        // En attente, ou annulé par le client : on reprend alors le MÊME paiement (jamais deux demandes de débit).
        $query->where(function ($q) use ($attente, $avecMotif) {
            $q->where('statut', $attente);
            if ($avecMotif) {
                $q->orWhere('motif_echec', 'like', self::MOTIF_ABANDON . '%');
            }
        });
        $p = $query->where('mode', $moyen->mode)->where('created_at', '>=', now()->subMinutes(30))->orderByDesc('id')->first();
        if (! $p || (int) round((float) $p->montant) !== (int) round($montant) || strtoupper((string) $p->devise) !== strtoupper($devise)) {
            return null;
        }
        $ref = (string) ($p->moneroo_payment_id ?? $p->reference ?? '');
        $lien = (string) ($p->checkout_url ?? '');
        if ($ref === '') {
            return null;
        }
        $r = $this->verify($kind, $ref, $user->id);   // lecture serveur chez Moneroo + effets éventuels (une seule fois)
        $statut = $r['payment_status'] ?? '';
        if ($statut === 'success') {
            return ['success' => true, 'payment_status' => 'success', 'deja_paye' => true, 'transaction_ref' => $ref, 'recu' => $r['recu'] ?? null, 'retour_url' => $this->retourDe($kind, $p->fresh() ?? $p)];
        }
        // « cancelled » n'est renvoyé que pour un abandon encore ouvert chez Moneroo (un échec définitif renvoie « failed »).
        if (! in_array($statut, ['pending', 'cancelled'], true) || ! Passerelles::lienSur($lien)) {
            return null;
        }
        // L'administrateur a changé de passerelle : un paiement que le client n'a pas commencé repart chez la nouvelle (D-146).
        if (Passerelles::de($ref) !== Passerelles::duMoyen($moyen) && ($p->fresh()->moneroo_statut ?? '') !== 'pending') {
            return null;
        }
        // Fermé sans que rien n'ait été commencé : aucun débit possible, on repart avec un lien neuf (l'ancienne page
        // Moneroo, rouverte sur téléphone, peut rester bloquée sur le chargement).
        if ($statut === 'cancelled' && empty($r['en_cours'])) {
            return null;
        }
        if ($statut === 'cancelled') {
            $p = $p->fresh();
            $p->forceFill(['statut' => $attente, 'motif_echec' => null])->save();
        }
        if ($retour !== null && ($p->retour_url ?? null) !== $retour && array_key_exists('retour_url', $p->getAttributes())) {
            $p->forceFill(['retour_url' => $retour])->save();
        }
        Log::info('[paiement] Paiement repris', ['kind' => $kind, 'payment' => $p->id]);

        return ['success' => true, 'checkout_url' => $lien, 'transaction_ref' => $ref, 'reprise' => true];
    }

    /** Adresse de retour donnée à Moneroo : page légère qui prévient la page de départ (fenêtre) ou y renvoie (onglet). */
    private function urlFin(bool $fenetre, bool $application): string
    {
        if ($application && ! $fenetre) {   // application installée : retour sans connexion exigée (D-071)
            return route('paiement.retour-app');
        }

        return url('/utilisateur/paiement/fin/' . ($fenetre ? 'fenetre' : 'onglet'));
    }

    /** Page où renvoyer le client après le paiement : sa page d'origine enregistrée, sinon une page par défaut. */
    public function retourDe(string $kind, Model $p): string
    {
        $r = RetourPaiement::valider($p->retour_url ?? null);
        if ($r === null && ($p->service ?? null)) {
            return $p->service === 'lettre' ? '/utilisateur/lettres' : '/utilisateur/cv';
        }

        return $r ?? RetourPaiement::parDefaut($kind, $kind === 'cv' ? (int) $p->cv_id : ($kind === 'portfolio' ? (int) $p->portfolio_id : null));
    }

    /** Exécute $fn sous un verrou court (un seul lancement à la fois par compte et par élément). */
    private function verrouille(string $cle, callable $fn): array
    {
        $lock = Cache::lock('ph-paiement:' . $cle, 30);
        try {
            $lock->block($this->attenteVerrou);
        } catch (LockTimeoutException) {
            return $this->fail('Un paiement est déjà en cours de préparation. Patientez quelques secondes.');
        }
        try {
            return $fn();
        } finally {
            $lock->release();
        }
    }

    private function colonnesExistantes(string $table, array $row): array
    {
        static $cols = [];
        $cols[$table] ??= array_flip(Schema::getColumnListing($table));

        return array_intersect_key($row, $cols[$table]);
    }

    // ───────────────────────────── Vérification ─────────────────────────────

    /**
     * Vérification SERVEUR auprès de Moneroo (retour du client, webhook signé, relance planifiée) — D-059.
     * Le navigateur ne fournit que la référence : montant, devise, statut et moyen viennent toujours de Moneroo.
     * À chaque vérification, ce que Moneroo a réellement encaissé est enregistré (montant payé, frais, moyen, numéro masqué…).
     *
     * @param  int|null  $onlyUserId  restreint au propriétaire du paiement (appel navigateur) ; null pour le webhook / la relance.
     * @return array{success:bool,payment_status?:string,message?:string,plan_end_date?:string}
     */
    public function verify(string $kind, string $reference, ?int $onlyUserId = null): array
    {
        $r = $this->verifier($kind, $reference, $onlyUserId);
        // Appel du navigateur (propriétaire) : étape Moneroo pour l'affichage en direct et page où revenir après le paiement.
        if ($onlyUserId !== null && ($r['success'] ?? false)) {
            $p = $this->find($kind, $reference, $onlyUserId);
            if ($p) {
                $r['etape'] = (string) ($p->moneroo_statut ?? '');
                $r['retour_url'] = $this->retourDe($kind, $p);
                if (($r['payment_status'] ?? '') === 'success') {
                    $r['recu'] = $this->recu($kind, $p);
                }
            }
        }

        return $r;
    }

    /** Données du reçu PDF proposé dans la fenêtre « paiement réussi » (même contenu que dans l'historique). */
    private function recu(string $kind, Model $p): array
    {
        $t = $p->getAttributes();
        $t['statut'] = 'success';
        $t['type_label'] = ['abonnement' => 'Abonnement', 'portfolio' => 'Portfolio', 'cv' => 'CV'][$kind];
        $t['item_nom'] = (string) match ($kind) {
            'abonnement' => Abonnement::whereKey($p->abonnement_id)->value('nom'),
            'portfolio' => $p->portfolio_slug,
            default => $p->cv_slug,
        };
        if ($p->service ?? null) {
            [$t['type_label'], $t['item_nom']] = ['Service', Tarifs::nom((string) $p->service)];
        }
        $t = PaiementAffichage::completer($t);

        return PaiementAffichage::volet($t, false) + ['facture' => ['lien' => Recu::lien(IntegritePaiements::TABLES[$kind], (int) $p->id)]];
    }

    private function verifier(string $kind, string $reference, ?int $onlyUserId): array
    {
        $payment = $this->find($kind, $reference, $onlyUserId);
        if (! $payment) {
            return $this->fail('Transaction introuvable.');
        }
        if ($this->isSuccess($payment) && ! IntegritePaiements::valide($kind, $payment->getAttributes())) {
            $statut = $this->actualiser($kind, $payment);   // ligne modifiée hors du site : Moneroo décide (D-075)

            return ['success' => true, 'payment_status' => $statut === 'conforme' ? 'success' : ($statut === 'refuse' ? 'failed' : 'pending'),
                'message' => $statut === 'conforme' ? '' : 'Ce paiement est en cours de contrôle.'];
        }
        $dejaReussi = $this->isSuccess($payment);
        if ($dejaReussi && $payment->verifie_le !== null && $payment->moneroo_statut === 'success') {
            return ['success' => true, 'payment_status' => 'success'];
        }
        // FedaPay laisse réessayer sur la même page après un refus : ce paiement peut encore aboutir, comme un paiement fermé par le client.
        $abandon = $this->estAbandonne($payment) || ($onlyUserId === null && $this->refusRattrapable($payment));
        if ($this->isFailed($payment) && ! $abandon && $payment->verifie_le !== null) {
            return ['success' => true, 'payment_status' => 'failed', 'message' => 'Ce paiement a déjà été marqué comme échoué.'];
        }

        // Suivi du navigateur (toutes les 3 s au plus) : une lecture Moneroo de moins de 3 s suffit. Le webhook et la relance
        // ($onlyUserId null) interrogent toujours Moneroo.
        if ($onlyUserId !== null && $payment->verifie_le !== null && ! $dejaReussi
            && now()->diffInSeconds(\Illuminate\Support\Carbon::parse($payment->verifie_le), true) < 3) {
            return $abandon ? $this->reponseAbandon($payment)
                : ['success' => true, 'payment_status' => 'pending', 'message' => 'Paiement en attente de confirmation.'];
        }

        $lecture = $this->lire($payment);
        $status = $lecture->statut();

        // Paiement déjà appliqué (ancien enregistrement sans détails) : on complète seulement les informations réelles.
        if ($dejaReussi) {
            if ($status === 'success') {
                $this->enregistrer($payment, $lecture, true);
                IntegritePaiements::sceller($kind, (int) $payment->id);
            }

            return ['success' => true, 'payment_status' => 'success'];
        }
        if ($this->isFailed($payment) && ! $abandon) {
            $this->enregistrer($payment, $lecture, true);

            return ['success' => true, 'payment_status' => 'failed', 'message' => 'Ce paiement a déjà été marqué comme échoué.'];
        }

        if ($status === 'success') {
            $refus = $this->controler($kind, $payment, $lecture);
            if ($refus !== null) {
                Log::critical('[paiement] Paiement refusé : ' . $refus, ['kind' => $kind, 'payment' => $payment->id]);
                $this->markFailed($kind, $payment, $lecture, 'failed', 'Refusé par le site : ' . $refus);

                return ['success' => true, 'payment_status' => 'failed', 'message' => 'Paiement non conforme : il n\'a pas été pris en compte. Contactez le support.'];
            }

            return $this->apply($kind, $payment, $lecture);
        }
        if ($abandon && in_array($status, ['pending', 'initiated', 'inconnu'], true)) {
            $this->enregistrer($payment, $lecture);

            return $this->estAbandonne($payment) ? $this->reponseAbandon($payment) : ['success' => true, 'payment_status' => 'failed'];
        }
        if ($abandon && $status === 'failed' && ! $this->estAbandonne($payment)) {   // toujours refusé : déjà noté, aucune seconde notification
            $this->enregistrer($payment, $lecture, true);

            return ['success' => true, 'payment_status' => 'failed'];
        }
        if (in_array($status, ['pending', 'initiated'], true)) {
            $this->enregistrer($payment, $lecture);

            return ['success' => true, 'payment_status' => 'pending'];
        }
        if ($status === 'inconnu') {
            Log::warning('[paiement] Statut Moneroo inattendu', ['kind' => $kind, 'payment' => $payment->id]);
            $this->enregistrer($payment, $lecture);

            return ['success' => true, 'payment_status' => 'pending'];
        }

        $this->markFailed($kind, $payment, $lecture, $status === 'cancelled' ? 'cancelled' : 'failed');

        return ['success' => true, 'payment_status' => 'failed'];
    }

    /** Webhook : retrouve le paiement par référence puis re-vérifie auprès de Moneroo (on ne fait jamais confiance au corps reçu). */
    public function verifyFromWebhook(string $reference): void
    {
        foreach (self::KINDS as $kind) {
            if ($this->find($kind, $reference, null)) {
                $this->verify($kind, $reference, null);

                return;
            }
        }
        Log::info('[webhook] Paiement inconnu du site (ignoré).');
    }

    /**
     * Relance planifiée (recommandée par Moneroo) : re-vérifie les paiements restés en attente depuis moins de $heures,
     * par le même chemin sécurisé que le webhook. @return array{verifies:int,reussis:int,echoues:int,erreurs:int}
     */
    public function relancerEnAttente(int $heures = 48, int $max = 50): array
    {
        $bilan = ['verifies' => 0, 'reussis' => 0, 'echoues' => 0, 'erreurs' => 0];
        $depuis = now()->subHours(max(1, $heures));
        $sources = [
            'abonnement' => [PaiementAbonnement::class, ['en_attente']],
            'portfolio' => [PaiementPortfolio::class, ['pending']],
            'cv' => [PaiementCv::class, ['pending']],
        ];
        foreach ($sources as $kind => [$model, $statuts]) {
            $avecMotif = $this->aColonneMotif($kind);
            // Les abandons récents sont relus aussi : une confirmation tardive sur le téléphone doit activer l'achat.
            $lignes = $model::query()
                ->where(function ($q) use ($statuts, $avecMotif) {
                    $q->whereIn('statut', $statuts);
                    if ($avecMotif) {
                        $q->orWhere('motif_echec', 'like', self::MOTIF_ABANDON . '%')
                            ->orWhere(fn ($w) => $w->where('reference', 'like', 'fp%')->whereIn('statut', ['failed', 'echec'])->where('motif_echec', 'not like', 'Refusé par le site%'));
                    }
                })
                ->where('created_at', '>=', $depuis)->where('created_at', '<=', now()->subMinutes(2))
                ->orderBy($avecMotif ? 'verifie_le' : 'id')->limit($max)->get();
            foreach ($lignes as $p) {
                $ref = (string) ($p->moneroo_payment_id ?? $p->reference ?? '');
                if ($ref === '') {
                    continue;
                }
                try {
                    $r = $this->verify($kind, $ref, null);
                    $bilan['verifies']++;
                    $s = $r['payment_status'] ?? '';
                    $s === 'success' ? $bilan['reussis']++ : ($s === 'failed' ? $bilan['echoues']++ : null);
                } catch (\Throwable $e) {
                    $bilan['erreurs']++;
                    Log::warning('[paiement] Relance impossible : ' . $e->getMessage(), ['kind' => $kind, 'payment' => $p->id]);
                }
            }
        }

        return $bilan;
    }

    // ───────────────────────────── Abandon par le client ─────────────────────────────

    /**
     * Le client a fermé le paiement. Moneroo n'offre aucune annulation par API : on relit d'abord le statut (un paiement
     * réussi est appliqué), sinon le site marque « Annulé ». Si Moneroo confirme ensuite (validation sur le téléphone),
     * le paiement repasse en « Réussi » et l'achat est activé.
     *
     * @param  bool  $seulementNonCommence  ne pas annuler un paiement déjà en cours chez l'opérateur
     * @param  bool  $exigerLecture  ne rien annuler si Moneroo n'a pas pu être lu (balayage automatique)
     */
    public function abandonner(string $kind, string $reference, ?int $userId, bool $seulementNonCommence = false, bool $exigerLecture = false): array
    {
        $p = $this->find($kind, $reference, $userId);
        if (! $p) {
            return $this->fail('Transaction introuvable.');
        }
        if (! $this->isSuccess($p) && ! $this->isFailed($p)) {
            try {
                $this->verify($kind, $reference, null);
            } catch (\Throwable $e) {
                Log::warning('[paiement] Lecture impossible à la fermeture : ' . $e->getMessage(), ['kind' => $kind, 'payment' => $p->id]);
                if ($exigerLecture) {
                    return ['success' => true, 'payment_status' => 'pending'];
                }
            }
        }

        $p = DB::transaction(function () use ($kind, $p, $seulementNonCommence) {
            $locked = $p::query()->lockForUpdate()->find($p->id);
            if ($this->isSuccess($locked) || $this->isFailed($locked) || ! $this->aColonneMotif($kind)
                || ($seulementNonCommence && $locked->moneroo_statut === 'pending')) {
                return $locked;
            }
            $locked->forceFill([
                'statut' => $kind === 'abonnement' ? 'echec' : 'cancelled',
                'motif_echec' => self::MOTIF_ABANDON . ($locked->moneroo_statut === 'pending' ? ' (une confirmation sur téléphone reste possible)' : ''),
            ])->save();
            PaiementNotifs::noter($kind, $locked, false);
            Log::info('[paiement] Paiement abandonné par le client', ['kind' => $kind, 'payment' => $locked->id]);

            return $locked;
        });

        if ($this->isSuccess($p)) {
            return ['success' => true, 'payment_status' => 'success', 'retour_url' => $this->retourDe($kind, $p)];
        }
        if ($this->estAbandonne($p)) {
            return $this->reponseAbandon($p);
        }

        return ['success' => true, 'payment_status' => $this->isFailed($p) ? 'failed' : 'pending'];
    }

    /** Après la réponse HTTP, au plus une fois par minute : solde les paiements laissés ouverts (sans dépendre d'un cron). */
    public static function programmerBalayage(): void
    {
        // D-083 : un seul paiement relu par passage, jamais deux passages à la fois, et 10 minutes de pause si Moneroo répond lentement :
        // ce travail caché ne doit jamais occuper le serveur pendant que des visiteurs attendent.
        if (! Cache::has('ph-balayage-pause') && Cache::add('ph-balayage', 1, 30)) {
            app()->terminating(function () {
                try {
                    $debut = microtime(true);
                    if (app(self::class)->solderAbandons(30, 1) === 0) {
                        app(self::class)->controlerReussis(1);
                    }
                    if (microtime(true) - $debut > 4) {
                        Cache::put('ph-balayage-pause', 1, 600);
                    }
                } catch (\Throwable $e) {
                    Log::warning('[paiement] Balayage impossible : ' . $e->getMessage());
                }
            });
        }
    }

    /** Paiements ouverts depuis plus de $minutes : relus chez Moneroo, puis appliqués ou marqués abandonnés. */
    public function solderAbandons(int $minutes = 30, int $max = 5): int
    {
        $traites = 0;
        $sources = ['abonnement' => [PaiementAbonnement::class, 'en_attente'], 'portfolio' => [PaiementPortfolio::class, 'pending'], 'cv' => [PaiementCv::class, 'pending']];
        foreach ($sources as $kind => [$model, $statut]) {
            $lignes = $model::query()->where('statut', $statut)->where('created_at', '<=', now()->subMinutes($minutes))->orderByDesc('id')->limit(50)->get();
            foreach ($lignes as $p) {
                $ref = (string) ($p->moneroo_payment_id ?? $p->reference ?? '');
                if ($traites >= $max || $ref === '' || ! Cache::add("ph-solde:{$kind}:{$p->id}", 1, 600)) {
                    continue;
                }
                $this->abandonner($kind, $ref, null, false, true);
                $traites++;
            }
        }

        return $traites;
    }

    // ───────────────────────────── Contrôle et actualisation des paiements réussis (D-075) ─────────────────────────────

    /**
     * Redemande à Moneroo les paiements réussis : d'abord ceux dont le sceau ne correspond plus (base modifiée à la main), puis les plus
     * anciennement vérifiés. Délai minimum par paiement : 10 minutes pour un paiement récent ou suspect, 24 heures au-delà de deux jours.
     */
    public function controlerReussis(int $max = 5): int
    {
        $traites = 0;
        foreach (['abonnement' => PaiementAbonnement::class, 'portfolio' => PaiementPortfolio::class, 'cv' => PaiementCv::class] as $kind => $model) {
            $lignes = $model::query()->whereIn('statut', ['success', 'succes'])->orderByDesc('id')->limit(1000)->get();
            $suspects = $lignes->reject(fn ($p) => IntegritePaiements::valide($kind, $p->getAttributes()));
            $anciens = $lignes->diff($suspects)->sortBy(fn ($p) => (string) ($p->verifie_le ?? ''))->take(20);
            foreach ($suspects->concat($anciens) as $p) {
                if ($traites >= $max) {
                    break;
                }
                $suspect = $suspects->contains($p);
                $delai = $suspect || now()->subDays(2)->lt($p->created_at) ? 600 : 86400;
                if (! $suspect && $p->verifie_le !== null && now()->diffInSeconds(\Illuminate\Support\Carbon::parse($p->verifie_le), true) < $delai) {
                    continue;
                }
                if (Cache::add("ph-actu:{$kind}:{$p->id}", 1, $delai)) {
                    $this->actualiser($kind, $p);
                    $traites++;
                }
            }
        }

        return $traites;
    }

    /**
     * Compare un paiement marqué « réussi » à ce que Moneroo répond, corrige la base et prévient l'administration.
     *
     * @return string conforme | refuse (Moneroo ne confirme pas) | inconnu (Moneroo injoignable ou paiement sans référence)
     */
    public function actualiser(string $kind, Model $p): string
    {
        $intact = IntegritePaiements::valide($kind, $p->getAttributes());
        $sujet = "{$kind}:{$p->id}";
        $chez = Passerelles::nom((string) ($p->moneroo_payment_id ?? $p->reference ?? ''));
        $nom = ['abonnement' => 'd’abonnement', 'portfolio' => 'de portfolio', 'cv' => 'de CV'][$kind] . " n° {$p->id}";
        if ((string) ($p->moneroo_payment_id ?? $p->reference ?? '') === '') {
            if (! $intact) {
                IntegritePaiements::alerter('paiement_falsifie', "Le paiement {$nom} a été marqué « réussi » directement dans la base, sans référence de paiement. Il ne donne aucun droit.", (int) $p->user_id, $sujet);
            }

            return $intact ? 'conforme' : 'inconnu';
        }
        try {
            $lecture = $this->lire($p);
            $statut = $lecture->statut();
        } catch (\Throwable $e) {
            if (! str_ends_with($e->getMessage(), 'HTTP 404')) {
                Log::warning('[paiement] Actualisation impossible : ' . $e->getMessage(), ['kind' => $kind, 'payment' => $p->id]);
                if (! $intact) {
                    IntegritePaiements::alerter('paiement_falsifie', "Le paiement {$nom} a été modifié directement dans la base. Il ne donne aucun droit tant que {$chez} ne l’a pas confirmé.", (int) $p->user_id, $sujet);
                }

                return $intact ? 'conforme' : 'inconnu';
            }
            $statut = 'absent';
        }

        if ($statut === 'success' && ! $intact && $lecture->metadonnee('user_id') === null && Passerelles::de((string) ($p->moneroo_payment_id ?? $p->reference)) === 'fedapay') {
            IntegritePaiements::alerter('paiement_falsifie', "Le paiement {$nom} a été modifié directement dans la base, et {$chez} ne dit pas à quel compte il appartient. Il ne donne aucun droit. À vérifier.", (int) $p->user_id, $sujet);

            return 'inconnu';
        }
        if ($statut === 'success') {
            if (! $intact) {
                // Moneroo est la seule source : montant, devise, compte et élément reprennent les valeurs payées.
                $champ = ['abonnement' => ['plan_id', 'abonnement_id'], 'portfolio' => ['portfolio_id', 'portfolio_id'], 'cv' => ['cv_id', 'cv_id']][$kind];
                if (preg_match('#^([a-z]+)/(\d+)/(\d+|x)$#', (string) $lecture->metadonnee('service'), $s)) {
                    $p->forceFill(['cv_id' => 0, 'cv_slug' => 'service:' . $s[1], 'service' => $s[1], 'quantite' => (int) $s[2], 'modifications' => $s[3] === 'x' ? null : (int) $s[3]]);
                } elseif ($kind === 'cv' && ($p->service ?? null)) {
                    $p->forceFill(['service' => null, 'quantite' => null, 'modifications' => null]);   // un CV payé déguisé en service
                }
                $vrai = array_filter(['montant' => $lecture->montant(), 'devise' => $lecture->devise(), 'user_id' => $lecture->metadonnee('user_id'),
                    $champ[1] => $lecture->metadonnee($champ[0])], fn ($v) => $v !== null && $v !== '');
                $avant = $p->only(array_keys($vrai));
                $change = array_keys(array_filter($vrai, fn ($v, $k) => is_numeric($v) ? (float) $v !== (float) $avant[$k] : (string) $v !== (string) $avant[$k], ARRAY_FILTER_USE_BOTH));
                $p->forceFill($vrai)->save();
                IntegritePaiements::alerter('paiement_falsifie', "Le paiement {$nom} a été modifié directement dans la base" . ($change ? ' (' . implode(', ', $change) . ')' : '')
                    . '. Les informations de ' . $chez . ' ont été rétablies.', (int) $p->user_id, $sujet);
            } elseif (($refus = $this->controler($kind, $p, $lecture)) !== null) {
                IntegritePaiements::alerter('paiement_different', "Le paiement {$nom} ne correspond plus à {$chez} : {$refus}. À vérifier.", (int) $p->user_id, $sujet);

                return 'conforme';
            }
            $this->enregistrer($p, $lecture, true);
            IntegritePaiements::sceller($kind, (int) $p->id);

            return 'conforme';
        }
        if ($intact) {
            IntegritePaiements::alerter('paiement_different', "{$chez} n’indique plus le paiement {$nom} comme réussi (réponse : {$statut}). À vérifier dans le tableau de bord {$chez}.", (int) $p->user_id, $sujet);
            if (array_key_exists('verifie_le', $p->getAttributes())) {
                $p->forceFill(['verifie_le' => now()])->save();
            }

            return 'conforme';
        }

        // Sceau absent ou faux, et Moneroo ne confirme pas : la ligne a été fabriquée.
        $cols = ['statut' => $kind === 'abonnement' ? 'echec' : 'failed', 'sceau' => null, 'verifie_le' => now(), 'motif_echec' => 'Refusé par le site : paiement non confirmé par ' . $chez];
        $p->forceFill(array_intersect_key($cols, $p->getAttributes()))->save();
        IntegritePaiements::alerter('paiement_falsifie', "Faux paiement {$nom} : il était marqué « réussi » dans la base, {$chez} ne le confirme pas ({$statut}). Il a été annulé.", (int) $p->user_id, $sujet);

        return 'refuse';
    }

    private function estAbandonne(Model $p): bool
    {
        return $this->isFailed($p) && str_starts_with((string) ($p->motif_echec ?? ''), self::MOTIF_ABANDON);
    }

    /** Refusé par l'opérateur chez FedaPay (jamais un refus décidé par le site). */
    private function refusRattrapable(Model $p): bool
    {
        return $this->isFailed($p) && Passerelles::de((string) ($p->moneroo_payment_id ?? $p->reference ?? '')) === 'fedapay'
            && ! str_starts_with((string) ($p->motif_echec ?? ''), 'Refusé par le site');
    }

    private function reponseAbandon(Model $p): array
    {
        return ['success' => true, 'payment_status' => 'cancelled', 'en_cours' => $p->moneroo_statut === 'pending'];
    }

    private function aColonneMotif(string $kind): bool
    {
        return Schema::hasColumn(['abonnement' => 'paiements', 'portfolio' => 'paiement', 'cv' => 'paiement_cv'][$kind], 'motif_echec');
    }

    /** Lecture en lecture seule auprès de Moneroo, avec la clé du moyen ET du mode enregistrés avec le paiement. */
    public function lire(Model $payment): MonerooPaiement
    {
        $ref = (string) ($payment->moneroo_payment_id ?? $payment->reference);
        $passerelle = Passerelles::de($ref);   // celle qui a encaissé, pas celle qui encaisse aujourd'hui (D-146)
        $moyen = MoyenPaiement::find($payment->moyen_paiement_id ?? null);
        $moyen = $moyen && Passerelles::duMoyen($moyen) === $passerelle ? $moyen : Passerelles::moyen($passerelle);
        $key = $moyen ? Passerelles::cle($moyen, $payment->mode === 'Live') : null;
        if (! $key) {
            throw new RuntimeException('Clé API introuvable pour la vérification.');
        }
        $lecture = MonerooPaiement::depuis(Passerelles::client($passerelle, $key, $payment->mode === 'Live')->verify($ref)['data']);
        if ($lecture->id() !== $ref) {   // identifiant absent ou différent : la réponse n'est pas celle de ce paiement
            throw new RuntimeException(Passerelles::NOMS[$passerelle] . ' a renvoyé une autre transaction que celle demandée.');
        }

        return $lecture;
    }

    // ───────────────────────────── Effets ─────────────────────────────

    /**
     * Contrôles avant toute activation : montant demandé = montant enregistré, devise identique (obligatoire),
     * environnement Moneroo cohérent avec le mode enregistré, métadonnées envoyées à l'initialisation inchangées.
     * @return string|null motif du refus, null si conforme
     */
    private function controler(string $kind, Model $payment, MonerooPaiement $l): ?string
    {
        $montant = $l->montant();
        // Moneroo n'accepte que des entiers. Un prix à virgule partait coupé (1 999 pour 1 999,90) puis était refusé ici, alors que le client avait payé :
        // il est maintenant arrondi à l'envoi, et la partie entière reste acceptée pour les demandes déjà parties (D-103).
        if ($montant === null || ! in_array((int) round($montant), [(int) round((float) $payment->montant), (int) floor((float) $payment->montant)], true)) {
            return 'montant différent de celui attendu';
        }
        if ($l->devise() === null || $l->devise() !== strtoupper((string) ($payment->devise ?: 'XOF'))) {
            return 'devise différente de celle attendue';
        }
        $env = $l->environnement();
        if ($env !== null && ($payment->mode === 'Live') !== ($env === 'live')) {
            return 'environnement différent du mode enregistré';
        }
        $encaisse = $l->montantCapture();
        if ($encaisse !== null && $l->deviseCapture() === $l->devise() && $encaisse + 1 < (float) $payment->montant) {
            return 'montant encaissé inférieur au prix';
        }
        $uid = $l->metadonnee('user_id');
        if ($uid !== null && (int) $uid !== (int) $payment->user_id) {
            return 'paiement fait pour un autre compte';
        }
        if ($kind === 'cv') {
            $vendu = (string) $l->metadonnee('service');
            if ($vendu !== (($payment->service ?? null) ? self::marqueService((string) $payment->service, $payment->quantite, $payment->modifications) : '')) {
                return 'service payé différent de celui enregistré';
            }
        }
        $champ = match ($kind) { 'abonnement' => ['plan_id', 'abonnement_id'], 'cv' => ['cv_id', 'cv_id'], default => ['portfolio_id', 'portfolio_id'] };
        $meta = $l->metadonnee($champ[0]);
        if ($meta !== null && (int) $meta !== (int) $payment->{$champ[1]}) {
            return 'élément payé différent de celui enregistré';
        }

        return null;
    }

    private function apply(string $kind, Model $payment, MonerooPaiement $lecture): array
    {
        return DB::transaction(function () use ($kind, $payment, $lecture) {
            $locked = $payment::query()->lockForUpdate()->find($payment->id);
            if ($this->isSuccess($locked)) {
                $this->enregistrer($locked, $lecture, true);
                IntegritePaiements::sceller($kind, (int) $locked->id);

                return ['success' => true, 'payment_status' => 'success']; // déjà appliqué (webhook + navigateur) : aucun second effet
            }

            $out = ['success' => true, 'payment_status' => 'success'];
            $details = $this->details($locked, $lecture) + ['paye_le' => now()];

            if ($kind === 'abonnement') {
                $plan = Abonnement::findOrFail($locked->abonnement_id); // le plan vient du paiement enregistré
                // Même plan renouvelé avant la fin : les jours déjà payés sont gardés (D-096). Avant, payer en avance les faisait perdre.
                $compte = User::whereKey($locked->user_id)->lockForUpdate()->first(['id', 'plan', 'plan_end_date']);
                $depart = $compte && (int) $compte->plan === (int) $plan->id && $compte->plan_end_date?->isFuture() ? $compte->plan_end_date->copy() : now();
                $end = $depart->addDays(max(1, (int) ($plan->duree_jours ?: 30)));
                $locked->forceFill(['statut' => 'succes', 'date_paiement' => now()] + $details)->save();
                User::whereKey($locked->user_id)->update(['plan' => $plan->id, 'plan_end_date' => $end]);
                IntegritePaiements::scellerFormule((int) $locked->user_id);
                $out['plan_end_date'] = $end->toDateTimeString();
            } elseif ($locked->service ?? null) {
                $locked->forceFill(['statut' => 'success'] + $details)->save();   // aucun document touché : l'achat est consommé par Tarifs::reserver
            } else {
                $isCv = $kind === 'cv';
                $locked->forceFill(['statut' => 'success'] + $details)->save();
                if ($locked->collab_user_id) {
                    DB::table('collaborateurs')->where(['item_type' => $kind, 'item_id' => $isCv ? $locked->cv_id : $locked->portfolio_id, 'user_id' => $locked->collab_user_id])
                        ->update(['nb_modifications' => 0]);
                } else {
                    // D-036 : pour un CV, le paiement couvre le modèle actuel (mémorisé dans modele_paye_id).
                    DB::table($isCv ? 'cv' : 'portfolios')
                        ->where(['id' => $isCv ? $locked->cv_id : $locked->portfolio_id, 'user_id' => $locked->user_id])
                        ->update(['est_publie' => 1, 'nb_modifications' => 0, 'updated_at' => now()] + ($isCv ? ['modele_paye_id' => DB::raw('template_id')]
                            + (Schema::hasColumn('cv', 'version_payee') ? ['version_payee' => null] : []) : []));   // nouvelle version payée (D-150)
                }
            }

            IntegritePaiements::sceller($kind, (int) $locked->id);
            DB::table('admin_payment_notifications')->insert([
                'type' => ($locked->service ?? null) ? 'service' : $kind, 'user_id' => $locked->user_id, 'montant' => $locked->montant_paye ?? $locked->montant,
                'devise' => $locked->devise_payee ?: ($locked->devise ?: 'XOF'), 'reference' => (string) ($locked->reference ?? ''), 'is_read' => 0, 'created_at' => now(),
            ]);
            PaiementNotifs::noter($kind, $locked, true);
            DB::afterCommit(fn () => Recu::courriel($kind, (int) $locked->id));
            Log::info('[paiement] Paiement appliqué', ['kind' => $kind, 'payment' => $locked->id, 'moyen' => $lecture->moyenCode()]);

            return $out;
        });
    }

    private function markFailed(string $kind, Model $payment, MonerooPaiement $lecture, string $status, ?string $motif = null): void
    {
        DB::transaction(function () use ($kind, $payment, $lecture, $status, $motif) {
            $locked = $payment::query()->lockForUpdate()->find($payment->id);
            if ($this->isSuccess($locked)) {
                return; // jamais rétrograder un paiement déjà appliqué
            }
            $cols = ['statut' => $kind === 'abonnement' ? 'echec' : $status] + $this->details($locked, $lecture);
            if ($motif !== null) {
                $cols['motif_echec'] = mb_substr($motif, 0, 255);
            }
            $locked->forceFill($cols)->save();
            PaiementNotifs::noter($kind, $locked, false);
        });
    }

    /**
     * Enregistre les informations réelles sans toucher au statut ni aux effets.
     * $garderMetadata : paiement déjà traité (ancien enregistrement) → sa colonne metadata existante n'est pas réécrite.
     */
    private function enregistrer(Model $payment, MonerooPaiement $lecture, bool $garderMetadata = false): void
    {
        $cols = $this->details($payment, $lecture);
        if ($this->estAbandonne($payment) && $lecture->statut() !== 'success') {
            unset($cols['motif_echec']);   // le motif marque l'abandon : on le garde
        }
        if ($garderMetadata) {
            unset($cols['metadata']);
        }
        if ($lecture->statut() === 'success' && $payment->paye_le === null && $this->isSuccess($payment)) {
            $cols['paye_le'] = $payment->date_paiement ?? $payment->updated_at ?? now();
        }
        $payment->forceFill($cols)->save();
    }

    private function details(Model $payment, MonerooPaiement $lecture): array
    {
        $cols = $lecture->colonnes() + ['verifie_le' => now(), 'metadata' => json_encode($lecture->resume(), JSON_UNESCAPED_UNICODE)];
        static $colonnes = [];
        $table = $payment->getTable();
        $colonnes[$table] ??= array_flip(\Illuminate\Support\Facades\Schema::getColumnListing($table));

        // Colonnes absentes (migration pas encore passée) : on n'écrit que celles qui existent, le paiement reste traité.
        return array_intersect_key($cols, $colonnes[$table]);
    }

    // ───────────────────────────── Utilitaires ─────────────────────────────

    /**
     * Référence du paiement au retour du client. FedaPay ajoute « id=123 » à l'adresse, ou rien : on cherche alors, parmi les paiements
     * de CE compte seulement, celui de ce numéro, sinon le dernier resté ouvert. Ne décide jamais du statut (D-146).
     */
    public static function referenceDeRetour(\Illuminate\Http\Request $r, ?int $userId): string
    {
        foreach (['paymentId', 'monerooPaymentId', 'payment_id'] as $c) {
            if (is_string($r->query($c)) && $r->query($c) !== '') {
                return substr((string) preg_replace('/[^A-Za-z0-9_\-]/', '', $r->query($c)), 0, 191);
            }
        }
        if (! $userId) {
            return '';
        }
        $id = $r->query('id');
        $id = is_string($id) && preg_match('/^\d{1,18}$/D', $id) ? $id : null;
        $trouve = null;
        foreach ([PaiementAbonnement::class, PaiementPortfolio::class, PaiementCv::class] as $m) {
            $p = $m::query()->where('user_id', $userId)
                ->when($id !== null, fn ($q) => $q->whereIn('reference', ['fpl_' . $id, 'fps_' . $id]), fn ($q) => $q->where('reference', 'like', 'fp%')->where('created_at', '>=', now()->subHours(2)))
                ->orderByDesc('id')->first(['id', 'reference', 'created_at']);
            if ($p && Passerelles::de($p->reference) === 'fedapay' && ($trouve === null || $p->created_at > $trouve->created_at)) {
                $trouve = $p;
            }
        }

        return (string) ($trouve->reference ?? '');
    }

    private function find(string $kind, string $reference, ?int $userId): ?Model
    {
        $reference = trim($reference);
        if ($reference === '' || strlen($reference) > 200) {
            return null;
        }
        $q = match ($kind) {
            'abonnement' => PaiementAbonnement::where('reference', $reference),
            'portfolio' => PaiementPortfolio::where(fn ($w) => $w->where('moneroo_payment_id', $reference)->orWhere('reference', $reference)),
            'cv' => PaiementCv::where(fn ($w) => $w->where('moneroo_payment_id', $reference)->orWhere('reference', $reference)),
            default => null,
        };

        return $q?->when($userId !== null, fn ($x) => $x->where('user_id', $userId))->first();
    }

    private function isSuccess(Model $p): bool
    {
        return in_array($p->statut, ['success', 'succes'], true);
    }

    private function isFailed(Model $p): bool
    {
        return in_array($p->statut, ['failed', 'cancelled', 'echec', 'expire', 'invalidated'], true);
    }

    /** @return array{0:?MoyenPaiement,1:?string,2:?string} */
    private function activeMethod(): array
    {
        $moyen = MoyenPaiement::where('active', 1)->orderBy('id')->first();
        if (! $moyen) {
            return [null, null, 'Aucun moyen de paiement actif pour le moment.'];
        }
        $key = SecretVault::decrypt($moyen->mode === 'Live' ? $moyen->cle_live : $moyen->cle_sandbox);
        if (! $key) {
            return [null, null, 'Clé API non configurée pour le mode ' . $moyen->mode . '.'];
        }

        return [$moyen, $key, null];
    }

    private function clientDe(MoyenPaiement $moyen, string $key): MonerooClient|FedapayClient
    {
        return Passerelles::client(Passerelles::duMoyen($moyen), $key, $moyen->mode === 'Live');
    }

    private function names(User $user): array
    {
        $parts = explode(' ', trim((string) $user->fullname), 2);
        $first = trim($parts[0] ?? '') ?: 'Prénom';
        $last = trim($parts[1] ?? '') ?: $first;

        return [$first, $last];
    }

    private function fail(string $message): array
    {
        return ['success' => false, 'message' => $message];
    }
}
