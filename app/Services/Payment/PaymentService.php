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
use App\Support\SecretVault;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Paiements Moneroo (abonnement, publication de portfolio, publication de CV).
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

    public function __construct(private PlanService $plans)
    {
    }

    // ───────────────────────────── Initialisation ─────────────────────────────

    public function initSubscription(User $user, int $planId): array
    {
        $plan = Abonnement::find($planId);
        if (! $plan) {
            return $this->fail('Plan introuvable.');
        }
        if ((float) $plan->prix <= 0) {
            return $this->fail("Ce plan est gratuit : aucun paiement n'est nécessaire.");
        }

        [$moyen, $key, $err] = $this->activeMethod();
        if ($err) {
            return $this->fail($err);
        }

        [$first, $last] = $this->names($user);
        $created = $this->client($key)->initialize([
            'amount' => (int) $plan->prix, 'currency' => $plan->devise ?: 'XOF',
            'description' => 'Abonnement ' . $plan->nom,
            'customer' => ['email' => $user->email, 'first_name' => $first, 'last_name' => $last],
            'return_url' => url('/utilisateur/paiement/retour?plan_id=' . $plan->id),
            'metadata' => ['plan_id' => (string) $plan->id, 'user_id' => (string) $user->id],
        ]);

        PaiementAbonnement::create([
            'user_id' => $user->id, 'prenom' => mb_substr($first, 0, 30), 'nom' => mb_substr($last, 0, 30),
            'abonnement_id' => $plan->id, 'moyen_paiement_id' => $moyen->id, 'reference' => $created['id'],
            'montant' => $plan->prix, 'devise' => $plan->devise ?: 'XOF', 'mode' => $moyen->mode, 'statut' => 'en_attente',
        ]);

        return ['success' => true, 'checkout_url' => $created['checkout_url'], 'transaction_ref' => $created['id']];
    }

    /** Paiement pour publier un portfolio / un CV (ou débloquer des modifications) — utilisateurs sans abonnement payant. */
    public function initItem(User $user, string $kind, int $itemId, string $slug, string $ip): array
    {
        $isCv = $kind === 'cv';
        $item = $isCv ? Cv::where(['id' => $itemId, 'slug' => $slug])->first() : Portfolio::where(['id' => $itemId, 'slug' => $slug])->first();
        if (! $item) {
            return $this->fail($isCv ? 'CV introuvable.' : 'Portfolio introuvable.');
        }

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
            if ($isOwner) {
                $item->forceFill($isCv ? ['est_publie' => 1, 'modele_paye_id' => $item->template_id] : ['est_publie' => 1])->save();

                return ['success' => true, 'plan_paid' => true, 'redirect_url' => ($isCv ? '/cv/' : '/portfolio/') . $slug,
                    'message' => ($isCv ? 'Votre CV' : 'Votre portfolio') . ' est publié grâce à votre abonnement.'];
            }

            return $this->fail("Votre abonnement ne limite pas vos modifications, rien à payer.");
        }

        $limit = $plan->modificationLimit;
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
        [$first, $last] = $this->names($user);
        $retour = url(($isCv ? '/utilisateur/payer_cv/' : '/utilisateur/payer/') . $slug . '/retour');

        $created = $this->client($key)->initialize([
            'amount' => (int) $amount, 'currency' => $currency,
            'description' => ($isCv ? 'Publication CV ' : 'Publication portfolio ') . $slug,
            'customer' => ['email' => $user->email, 'first_name' => $first, 'last_name' => $last],
            'return_url' => $retour,
            'metadata' => [($isCv ? 'cv_id' : 'portfolio_id') => (string) $itemId, 'user_id' => (string) $user->id],
        ]);

        $row = [
            'user_id' => $user->id, 'collab_user_id' => $isOwner ? null : $user->id,
            ($isCv ? 'cv_id' : 'portfolio_id') => $itemId, ($isCv ? 'cv_slug' : 'portfolio_slug') => $slug,
            'montant' => $amount, 'devise' => $currency, 'mode' => $moyen->mode,
            'moneroo_payment_id' => $created['id'], 'checkout_url' => $created['checkout_url'], 'statut' => 'pending',
            'metadata' => json_encode($created['raw']), 'ip_payeur' => $ip, 'reference' => $created['id'],
        ];
        $isCv ? PaiementCv::create($row) : PaiementPortfolio::create($row);

        return ['success' => true, 'checkout_url' => $created['checkout_url'], 'transaction_ref' => $created['id']];
    }

    // ───────────────────────────── Vérification ─────────────────────────────

    /**
     * @param  int|null  $onlyUserId  restreint au propriétaire du paiement (appel navigateur) ; null pour le webhook.
     * @return array{success:bool,payment_status?:string,message?:string,plan_end_date?:string}
     */
    public function verify(string $kind, string $reference, ?int $onlyUserId = null): array
    {
        $payment = $this->find($kind, $reference, $onlyUserId);
        if (! $payment) {
            return $this->fail('Transaction introuvable.');
        }
        if ($this->isSuccess($payment)) {
            return ['success' => true, 'payment_status' => 'success'];
        }
        if ($this->isFailed($payment)) {
            return ['success' => true, 'payment_status' => 'failed', 'message' => 'Ce paiement a déjà été marqué comme échoué.'];
        }

        $moyen = MoyenPaiement::find($payment->moyen_paiement_id ?? null) ?? MoyenPaiement::where('active', 1)->first();
        $key = $moyen ? SecretVault::decrypt($payment->mode === 'Live' ? $moyen->cle_live : $moyen->cle_sandbox) : null;
        if (! $key) {
            throw new RuntimeException('Clé API introuvable pour la vérification.');
        }

        $result = $this->client($key)->verify((string) ($payment->moneroo_payment_id ?? $payment->reference));
        $status = $result['status'];

        if ($status === 'success') {
            if (! $this->amountMatches($payment, $result['data'])) {
                Log::critical('[paiement] Montant/devise incohérent', ['kind' => $kind, 'payment' => $payment->id]);
                $this->markFailed($kind, $payment, $result['data'], 'failed');

                return ['success' => true, 'payment_status' => 'failed', 'message' => 'Montant non conforme : paiement refusé.'];
            }

            return $this->apply($kind, $payment, $result['data']);
        }
        if (in_array($status, ['pending', 'initiated', 'processing'], true)) {
            return ['success' => true, 'payment_status' => 'pending'];
        }

        $this->markFailed($kind, $payment, $result['data'], $status === 'cancelled' ? 'cancelled' : 'failed');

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
    }

    // ───────────────────────────── Effets ─────────────────────────────

    private function apply(string $kind, Model $payment, array $data): array
    {
        return DB::transaction(function () use ($kind, $payment, $data) {
            $locked = $payment::query()->lockForUpdate()->find($payment->id);
            if ($this->isSuccess($locked)) {
                return ['success' => true, 'payment_status' => 'success']; // déjà appliqué (webhook + navigateur)
            }

            $out = ['success' => true, 'payment_status' => 'success'];

            if ($kind === 'abonnement') {
                $plan = Abonnement::findOrFail($locked->abonnement_id); // le plan vient du paiement enregistré
                $end = now()->addDays(max(1, (int) ($plan->duree_jours ?: 30)));
                $locked->forceFill(['statut' => 'succes', 'date_paiement' => now(), 'metadata' => json_encode($data)])->save();
                User::whereKey($locked->user_id)->update(['plan' => $plan->id, 'plan_end_date' => $end]);
                $out['plan_end_date'] = $end->toDateTimeString();
            } else {
                $isCv = $kind === 'cv';
                $locked->forceFill(['statut' => 'success', 'metadata' => json_encode($data)])->save();
                if ($locked->collab_user_id) {
                    DB::table('collaborateurs')->where(['item_type' => $kind, 'item_id' => $isCv ? $locked->cv_id : $locked->portfolio_id, 'user_id' => $locked->collab_user_id])
                        ->update(['nb_modifications' => 0]);
                } else {
                    // D-036 : pour un CV, le paiement couvre le modèle actuel (mémorisé dans modele_paye_id).
                    DB::table($isCv ? 'cv' : 'portfolios')
                        ->where(['id' => $isCv ? $locked->cv_id : $locked->portfolio_id, 'user_id' => $locked->user_id])
                        ->update(['est_publie' => 1, 'nb_modifications' => 0, 'updated_at' => now()] + ($isCv ? ['modele_paye_id' => DB::raw('template_id')] : []));
                }
            }

            DB::table('admin_payment_notifications')->insert([
                'type' => $kind, 'user_id' => $locked->user_id, 'montant' => $locked->montant,
                'devise' => $locked->devise ?: 'XOF', 'reference' => (string) ($locked->reference ?? ''), 'is_read' => 0, 'created_at' => now(),
            ]);

            return $out;
        });
    }

    private function markFailed(string $kind, Model $payment, array $data, string $status): void
    {
        $payment->forceFill([
            'statut' => $kind === 'abonnement' ? 'echec' : $status,
            'metadata' => json_encode($data),
        ])->save();
    }

    // ───────────────────────────── Utilitaires ─────────────────────────────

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

    private function amountMatches(Model $payment, array $data): bool
    {
        if (isset($data['amount']) && (int) round((float) $data['amount']) !== (int) round((float) $payment->montant)) {
            return false;
        }
        $cur = $data['currency']['code'] ?? ($data['currency'] ?? null);

        return ! is_string($cur) || $cur === '' || strtoupper($cur) === strtoupper((string) $payment->devise);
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

    private function client(string $key): MonerooClient
    {
        return new MonerooClient($key);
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
