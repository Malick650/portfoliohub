<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Models\User;
use App\Services\Billing\Tarifs;
use App\Support\Documents\PagePdf;
use App\Support\Paiement\PaiementAffichage;
use App\Support\Ui\Plateforme;
use Illuminate\Support\Facades\DB;

/**
 * Reçu de paiement (D-096), écrit par le serveur à partir de la base : personne ne peut en changer le montant depuis son navigateur.
 * Chaque reçu porte un code de contrôle : la page /recu/verifier/{code} dit s'il est authentique.
 */
final class Recu
{
    private const LETTRES = ['A' => 'abonnement', 'P' => 'portfolio', 'C' => 'cv'];

    /** Adresse du reçu d'une ligne d'historique (« _table » et « id »). */
    public static function lien(string $table, int $id): string
    {
        $kind = array_search($table, IntegritePaiements::TABLES, true);

        return $kind === false ? '' : rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') . "/recu/$kind/$id.pdf";
    }

    /** Paiement réussi et authentique, ou null. */
    public static function lire(string $kind, int $id): ?array
    {
        if (! isset(IntegritePaiements::TABLES[$kind])) {
            return null;
        }
        $p = DB::table(IntegritePaiements::TABLES[$kind])->find($id);
        if (! $p || ! in_array((string) $p->statut, ['success', 'succes'], true) || ! IntegritePaiements::valide($kind, $p)) {
            return null;
        }
        $t = PaiementAffichage::completer((array) $p);
        $plan = $kind === 'abonnement' ? DB::table('abonnements')->find($p->abonnement_id) : null;
        $duree = (int) ($plan->duree_jours ?? 0);
        [$objet, $detail] = match ($kind) {
            'abonnement' => ['Abonnement ' . ($plan->nom ?? ''), $duree > 0 ? 'Accès de ' . $duree . ' jours' : 'Accès sans limite de durée'],
            'portfolio' => ['Portfolio en ligne', (string) ($p->portfolio_slug ?? '')],
            default => ['CV en ligne', (string) ($p->cv_slug ?? '')],
        };
        if ($p->service ?? null) {   // achat à l'unité (D-144) : ce que la personne a vraiment reçu
            [$objet, $detail] = [Tarifs::nom((string) $p->service), ucfirst(Tarifs::contenu(['code' => (string) $p->service, 'quantite' => (int) $p->quantite, 'modifications' => $p->modifications === null ? null : (int) $p->modifications]))];
        }
        $quand = \App\Support\Paiement\PaiementAffichage::instant($t, (string) (($t['paye_le'] ?? '') ?: ($t['date_paiement'] ?? '') ?: $t['created_at']));
        $env = strtolower((string) (($t['moneroo_env'] ?? '') ?: ($t['mode'] ?? '')));
        $u = User::find(((int) ($p->collab_user_id ?? 0)) ?: $p->user_id);   // celui qui a payé
        $lettre = array_search($kind, self::LETTRES, true);
        // Frais affichés seulement s'ils expliquent l'écart entre le prix et la somme payée dans la même devise
        $frais = $t['devise_affichee'] === (string) ($t['devise'] ?? 'XOF') ? round($t['montant_affiche'] - $t['prix'], 2) : 0.0;

        return ['kind' => $kind, 'id' => $id, 'user_id' => (int) $p->user_id, 'collab_user_id' => (int) ($p->collab_user_id ?? 0),
            'numero' => 'R' . date('Y', $quand) . '-' . $lettre . str_pad((string) $id, 5, '0', STR_PAD_LEFT), 'code' => $lettre . $id . '-' . self::signature($kind, $p),
            'client' => trim((string) ($u->fullname ?? '')), 'email' => (string) ($u->email ?? ''), 'pays' => (string) ($u->country ?? ''),
            'objet' => trim($objet), 'detail' => $detail, 'quand' => $quand, 'total' => $t['montant_affiche'], 'devise' => $t['devise_affichee'],
            'prix' => $frais > 0 ? $t['prix'] : $t['montant_affiche'], 'frais' => max(0.0, $frais), 'moyen' => (string) ($t['moyen_libelle'] ?? '') ?: 'Paiement en ligne',
            'payeur' => $t['payeur_affiche'], 'reference' => (string) (($t['reference'] ?? '') ?: $t['moneroo_id']), 'operateur' => $t['passerelle_ref'], 'essai' => $env === 'sandbox'];
    }

    /** Reçu correspondant à un code de contrôle, ou null (code inventé, paiement modifié ou annulé). */
    public static function verifier(string $code): ?array
    {
        if (! preg_match('/^([APC])(\d{1,10})-([0-9A-F]{12})$/', strtoupper(trim($code)), $m)) {
            return null;
        }
        $r = self::lire(self::LETTRES[$m[1]], (int) $m[2]);

        return $r !== null && hash_equals($r['code'], $m[0]) ? $r : null;
    }

    private static function signature(string $kind, object $p): string
    {
        return strtoupper(substr(hash_hmac('sha256', implode('|', ['recu', $kind, $p->id, $p->user_id, number_format((float) $p->montant, 2, '.', ''), $p->reference]), (string) config('app.key')), 0, 12));
    }

    /** Reçu envoyé par e-mail à celui qui a payé, une fois le paiement enregistré. N'échoue jamais bruyamment : le paiement est déjà fait. */
    public static function courriel(string $kind, int $id): void
    {
        \Illuminate\Support\defer(function () use ($kind, $id): void {
            try {
                if (($r = self::lire($kind, $id)) === null) {
                    return;
                }
                \App\Services\Courriel::envoyer($r['email'], $r['client'], 'Votre reçu de ' . str_replace("\u{a0}", ' ', self::montant($r['total'], $r['devise'])), [
                    'titre' => 'Merci, votre paiement est bien reçu', 'intro' => 'Bonjour ' . \App\Services\Courriel::prenom($r['client']) . ', votre reçu est joint à cet e-mail.',
                    'champs' => ['Montant payé' => self::montant($r['total'], $r['devise']), 'Pour' => $r['objet'], 'Date' => self::date($r['quand']), 'Reçu' => $r['numero'],
                        'Nature' => $r['essai'] ? 'Paiement d’essai, aucun argent débité' : ''],
                    'bouton' => ['Voir mes paiements', \App\Services\Courriel::site('utilisateur/transactions')], 'pourquoi' => 'Vous recevez cet e-mail parce qu’un paiement a été fait depuis votre compte.',
                ], '', 0, [\Illuminate\Mail\Mailables\Attachment::fromData(fn () => self::pdf($r), 'Recu-' . $r['numero'] . '.pdf')->withMime('application/pdf')]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('[reçu] ' . $e->getMessage());
            }
        });
    }

    public static function montant(float $v, string $devise): string
    {
        return str_replace(' ', "\u{a0}", \App\Support\Paiement\Devises::montant($v, $devise));
    }

    public static function date(int $quand): string
    {
        $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

        return \App\Support\Heure::date('j', $quand) . ' ' . $mois[(int) \App\Support\Heure::date('n', $quand) - 1] . ' ' . \App\Support\Heure::date('Y', $quand);
    }

    public static function pdf(array $r): string
    {
        $nom = (string) (defined('APP_NAME') ? APP_NAME : config('app.name'));
        $base = \App\Support\Seo\Referencement::adresse();
        $site = (string) preg_replace('#^https?://#', '', $base);
        $d = new PagePdf('Reçu ' . $r['numero'], $nom);
        [$bleu, $noir, $gris, $doux] = ['#173dff', '#101828', '#667085', '#f5f7fb'];
        [$g, $dr] = [48.0, PagePdf::L - 48];

        // En-tête : la marque à gauche, le document à droite
        $chemin = \App\Services\Marque::fichier('icone-192.png');
        $x = $d->image($chemin, $g, 46, 38, 38) || $d->image(public_path('img/app/icone-192.png'), $g, 46, 38, 38) ? $g + 50 : $g;
        $d->texte($x, 63, $nom, 15, 600);
        $d->texte($x, 79, $site, 9.5, 400, $gris);
        $d->texte($dr, 63, 'Reçu de paiement', 15, 600, $noir, 'd');
        $d->texte($dr, 79, 'N° ' . $r['numero'], 9.5, 400, $gris, 'd');

        // Le montant, seule grande information de la page
        $d->cadre($g, 112, $dr - $g, 104, $doux, null, 10);
        $d->texte($g + 24, 142, 'Montant payé', 10, 400, $gris);
        $d->texte($g + 24, 178, self::montant($r['total'], $r['devise']), 28, 600);
        $d->texte($g + 24, 199, 'Le ' . self::date($r['quand']) . ' à ' . \App\Support\Heure::date('H:i', $r['quand']), 10, 400, $gris);
        [$mot, $fond, $encre] = $r['essai'] ? ['Paiement d’essai', '#fef0c7', '#93370d'] : ['Payé', '#d1fadf', '#05603a'];
        $l = $d->largeur($mot, 11, 600) + 24;
        $d->cadre($dr - 24 - $l, 130, $l, 26, $fond, null, 13);
        $d->texte($dr - 24 - $l / 2, 147, $mot, 11, 600, $encre, 'c');

        // Qui a payé, à qui
        $m = PagePdf::L / 2 + 10;
        $d->texte($g, 252, 'Payé par', 9.5, 400, $gris);
        $y = $d->bloc($g, 270, 230, $r['client'] !== '' ? $r['client'] : $r['email'], 11.5, 600, $noir, 1.35, 2);
        $y = $r['client'] !== '' ? $d->bloc($g, $y + 1, 230, $r['email'], 9.5, 400, $gris, 1.4, 2) : $y;
        $r['pays'] !== '' && $d->bloc($g, $y, 230, $r['pays'], 9.5, 400, $gris, 1.4, 1);
        $d->texte($m, 252, 'Émis par', 9.5, 400, $gris);
        $y = $d->bloc($m, 270, 230, $nom, 11.5, 600, $noir, 1.35, 2);
        $d->bloc($m, $y + 1, 230, $site, 9.5, 400, $gris, 1.4, 2);

        // Le détail
        $y = 352;
        $d->texte($g, $y, 'Désignation', 9.5, 400, $gris);
        $d->texte($dr - 150, $y, 'Quantité', 9.5, 400, $gris, 'd');
        $d->texte($dr, $y, 'Montant', 9.5, 400, $gris, 'd');
        $d->trait($g, $y + 10, $dr, '#d0d5dd');
        $bas = $d->bloc($g, $y + 32, 300, $r['objet'], 11, 600, $noir, 1.35, 2);
        $d->texte($dr - 150, $y + 32, '1', 11, 400, $noir, 'd');
        $d->texte($dr, $y + 32, self::montant($r['prix'], $r['devise']), 11, 400, $noir, 'd');
        $bas = $r['detail'] !== '' ? $d->bloc($g, $bas, 300, $r['detail'], 9.5, 400, $gris, 1.4, 2) : $bas;
        $d->trait($g, $bas + 2, $dr);
        $y = $bas + 26;
        if ($r['frais'] > 0) {
            $d->texte($m, $y, 'Sous-total', 10, 400, $gris);
            $d->texte($dr, $y, self::montant($r['prix'], $r['devise']), 10, 400, $noir, 'd');
            $d->texte($m, $y + 20, 'Frais de paiement', 10, 400, $gris);
            $d->texte($dr, $y + 20, self::montant($r['frais'], $r['devise']), 10, 400, $noir, 'd');
            $d->trait($m, $y + 32, $dr);
            $y += 54;
        }
        $d->texte($m, $y, 'Total payé', 12, 600);
        $d->texte($dr, $y, self::montant($r['total'], $r['devise']), 12, 600, $bleu, 'd');

        // Le paiement
        $y = max($y + 48, 520);
        $d->texte($g, $y, 'Paiement', 11.5, 600);
        $y += 22;
        foreach (['Moyen de paiement' => $r['moyen'], 'Compte ou carte' => $r['payeur'], 'Référence' => $r['reference'], 'Référence de l’opérateur' => $r['operateur']] as $lib => $v) {
            if ((string) $v === '') {
                continue;
            }
            $d->texte($g, $y, $lib, 10, 400, $gris);
            $y = max($y + 20, $d->bloc($g + 160, $y, 330, (string) $v, 10, 400, $noir, 1.4, 2) + 6);
        }
        if ($r['essai']) {
            $d->bloc($g, $y + 6, $dr - $g, 'Paiement fait en mode d’essai : aucun argent n’a été débité. Ce document n’a pas de valeur comptable.', 9.5, 400, '#93370d');
        }

        // Authenticité
        $lien = $base . '/recu/verifier/' . $r['code'];
        $d->trait($g, 742, $dr);
        $d->texte($g, 764, 'Vérifier ce reçu', 9.5, 600);
        $w = $d->texte($g, 779, (string) preg_replace('#^https?://#', '', $lien), 9.5, 400, $bleu);
        $d->lien($g, 768, $w, 15, $lien);
        $d->texte($dr, 764, 'Merci pour votre confiance.', 9.5, 600, $noir, 'd');
        $d->texte($dr, 779, 'Code ' . $r['code'], 9.5, 400, $gris, 'd');

        return $d->sortie();
    }
}
