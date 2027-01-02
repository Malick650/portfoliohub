<?php

declare(strict_types=1);

namespace App\Services\Commande;

use App\Support\Paiement\Devises;
use App\Models\Setting;
use App\Services\Payment\IntegritePaiements;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Contrôle anti-fraude (D-095) : compare ce que la base affirme avec ce qui a vraiment été payé. Lecture seule : rien n'est corrigé tout seul.
 * Les sceaux (D-075) disent si une ligne a été écrite par le site ; ici on ajoute ce qu'un sceau ne voit pas : doublons, essais ouvrant un accès réel, limites dépassées.
 */
final class Controles
{
    private const REUSSIS = ['success', 'succes'];

    /** @return list<array{cle:string,titre:string,explique:string,etat:string,nb:int,cas:list<array{texte:string,lien:string}>}> */
    public static function tout(string $mode, bool $frais = false): array
    {
        $f = fn () => self::calculer($mode);

        return $frais ? tap($f(), fn ($r) => Cache::put('commande:controles:' . $mode, $r, 300)) : Cache::remember('commande:controles:' . $mode, 300, $f);
    }

    /** Payé moins que le prix, dans n'importe quelle monnaie. Monnaies différentes : 3 % de marge pour le change de la passerelle. */
    private static function tropPeu(object $p): bool
    {
        $paye = Devises::valeurs($p)['paye'];
        $prix = Devises::versFcfa((float) $p->montant, $p->devise);
        if (Devises::code($p->devise_payee ?: $p->devise) === Devises::code($p->devise)) {
            return (float) $p->montant_paye + ($prix === null ? 0.01 : 1) < (float) $p->montant;
        }

        return $paye !== null && $prix !== null && $paye < $prix * 0.97 - 1;
    }

    private static function calculer(string $mode): array
    {
        $out = [];
        $voir = static function (string $cle, string $titre, string $explique, callable $f, string $grave = 'grave') use (&$out) {
            try {
                $cas = $f();
                $out[] = ['cle' => $cle, 'titre' => $titre, 'explique' => $explique, 'etat' => $cas === [] ? 'bon' : $grave, 'nb' => count($cas), 'cas' => array_slice($cas, 0, 25)];
            } catch (\Throwable $e) {
                report($e);
                $out[] = ['cle' => $cle, 'titre' => $titre, 'explique' => 'Ce contrôle n’a pas pu être fait.', 'etat' => 'attention', 'nb' => 0, 'cas' => []];
            }
        };
        $paies = self::paiements($mode);
        $noms = DB::table('users')->get(['id', 'fullname', 'email', 'plan', 'plan_end_date', 'plan_sceau', 'role', 'is_guest'])->keyBy('id');
        $qui = static fn ($id) => isset($noms[$id]) ? (string) ($noms[$id]->fullname ?: $noms[$id]->email) : 'compte supprimé (n° ' . (int) $id . ')';
        $cas = static fn (string $t, string $lien) => ['texte' => $t, 'lien' => $lien];
        $ligne = static fn ($p) => $p->reference . ', ' . Devises::montant($p->montant, $p->devise) . ', ' . $qui($p->user_id);

        $voir('sceau', 'Paiements écrits à la main', 'Chaque paiement réussi porte une signature secrète. Une ligne ajoutée ou changée directement dans la base ne l’a pas, et ne donne aucun droit.', function () use ($paies, $cas, $ligne) {
            return array_values(array_map(fn ($p) => $cas($ligne($p), '/admin/payment-history'), array_filter($paies, fn ($p) => ! IntegritePaiements::valide($p->genre, collect((array) $p)->except('genre')->all()))));
        });
        $voir('montant', 'Montant reçu différent du prix', 'Le montant payé chez le prestataire doit être celui demandé.', function () use ($paies, $cas, $ligne) {
            return array_values(array_map(fn ($p) => $cas($ligne($p) . ' : payé ' . Devises::montant($p->montant_paye, $p->devise_payee ?: $p->devise), '/admin/payment-history'), array_filter($paies, fn ($p) => $p->montant_paye !== null
                && self::tropPeu($p))));
        });
        $voir('verifie', 'Paiements jamais confirmés par le prestataire', 'Un paiement réussi doit avoir été relu chez le prestataire.', function () use ($paies, $cas, $ligne) {
            return array_values(array_map(fn ($p) => $cas($ligne($p), '/admin/payment-history'), array_filter($paies, fn ($p) => $p->verifie_le === null)));
        }, 'attention');
        $voir('doublon', 'Même paiement utilisé deux fois', 'Une référence de paiement ne doit servir qu’une seule fois, tous achats confondus.', function () use ($paies, $cas, $ligne) {
            $vus = $r = [];
            foreach ($paies as $p) {
                $k = (string) ($p->moneroo_id ?: ($p->moneroo_payment_id ?? ''));
                if ($k !== '' && isset($vus[$k])) {
                    $r[] = $cas($ligne($p) . ' : déjà utilisé par ' . $vus[$k], '/admin/payment-history');
                }
                $vus[$k] = $p->reference;
            }

            return $r;
        });
        $voir('retraits', 'Retraits plus élevés que les ventes', 'La somme retirée ne doit jamais dépasser ce qui a été encaissé.', function () use ($paies, $mode, $cas) {
            // D-103 : en francs CFA ; tout retrait qui n'a pas échoué compte, quel que soit son statut.
            $ventes = array_sum(array_map(fn ($p) => Devises::valeurs($p)['recu'] ?? 0.0, $paies));
            $r = DB::table('retraits')->whereRaw('LOWER(mode) = ?', [$mode])->where('statut', '<>', 'failed')->selectRaw('devise, SUM(montant) AS t')->groupBy('devise')->get();
            $sorti = $r->sum(fn ($l) => Devises::versFcfa((float) $l->t, $l->devise) ?? 0.0);
            $out = $sorti > $ventes + 1 ? [$cas('Retiré ' . Devises::montant($sorti) . ', encaissé ' . Devises::montant($ventes), '/admin/retrait')] : [];
            foreach ($mode === 'live' ? $r->reject(fn ($l) => Devises::fixe($l->devise)) : [] as $l) {
                $out[] = $cas('Retrait réel dans une monnaie jamais proposée par le site : ' . Devises::montant($l->t, $l->devise), '/admin/retrait');
            }

            return $out;
        });
        // Accès : indépendants du mode affiché
        $actifs = $noms->filter(fn ($u) => $u->plan && $u->plan_end_date && strtotime((string) $u->plan_end_date) > time() && (int) $u->role === 1);
        $voir('formule', 'Abonnements modifiés dans la base', 'Une formule changée sans passer par un paiement ni par l’administration n’a pas de signature : elle est ignorée par le site.', function () use ($actifs, $qui, $cas) {
            return $actifs->filter(fn ($u) => ! hash_equals(IntegritePaiements::sceauFormule((int) $u->id, $u->plan, $u->plan_end_date), (string) $u->plan_sceau))->map(fn ($u) => $cas($qui($u->id) . ', formule n° ' . $u->plan . ' jusqu’au ' . \App\Support\Heure::date('d/m/Y', (int) strtotime((string) $u->plan_end_date)), '/admin/users'))->values()->all();
        });
        $payes = DB::table('paiements')->whereIn('user_id', $actifs->keys())->whereIn('statut', self::REUSSIS)->orderByDesc('id')->get(['id', 'user_id', 'abonnement_id', 'mode', 'moneroo_env'])->groupBy('user_id');
        $env = static fn ($p) => strtolower((string) ($p->moneroo_env ?: $p->mode));
        $voir('essai_reel', 'Abonnements ouverts par un paiement d’essai', 'Aucun argent n’a été reçu pour ces comptes. Normal pendant vos essais, à fermer avant d’ouvrir au public.', function () use ($actifs, $payes, $env, $qui, $cas) {
            return $actifs->filter(fn ($u) => isset($payes[$u->id]) && ! $payes[$u->id]->contains(fn ($p) => $env($p) === 'live'))->map(fn ($u) => $cas($qui($u->id) . ', jusqu’au ' . \App\Support\Heure::date('d/m/Y', (int) strtotime((string) $u->plan_end_date)), '/admin/users'))->values()->all();
        }, 'attention');
        $voir('offert', 'Abonnements en cours sans paiement', 'Offerts depuis l’administration. Vérifiez que chacun est bien voulu.', function () use ($actifs, $payes, $qui, $cas) {
            return $actifs->reject(fn ($u) => isset($payes[$u->id]))->map(fn ($u) => $cas($qui($u->id) . ', jusqu’au ' . \App\Support\Heure::date('d/m/Y', (int) strtotime((string) $u->plan_end_date)), '/admin/users'))->values()->all();
        }, 'attention');
        $voir('limites', 'Comptes au-dessus des limites de leur formule', 'CV, lettres ou portfolios plus nombreux que la formule en cours. Les documents restent lisibles ; les nouveaux sont refusés.', function () use ($actifs, $qui, $cas) {
            $plans = DB::table('abonnements')->get()->keyBy('id');
            $compte = fn (string $t) => DB::table($t)->whereIn('user_id', $actifs->keys())->selectRaw('user_id, COUNT(*) n')->groupBy('user_id')->pluck('n', 'user_id');
            $r = [];
            foreach (['cv' => ['nombre_cv_max', 'CV'], 'lettres' => ['lettres_max', 'lettres'], 'portfolios' => ['nombre_portfolios_max', 'portfolios']] as $t => [$c, $nom]) {
                foreach ($compte($t) as $id => $n) {
                    $max = $plans[$actifs[$id]->plan]->{$c} ?? null;
                    if ($max !== null && (int) $max > 0 && (int) $max < 9999 && $n > $max) {
                        $r[] = $cas($qui($id) . ' : ' . $n . ' ' . $nom . ' pour ' . $max . ' prévus', '/admin/users');
                    }
                }
            }

            return $r;
        }, 'attention');
        $voir('admins', 'Administrateurs inconnus', 'Un compte devenu administrateur sans que vous l’ayez reconnu. Si ce n’est pas vous, c’est une intrusion : retirez-lui ses droits et changez votre mot de passe.', function () use ($noms, $qui, $cas) {
            $connus = self::adminsConnus($noms->filter(fn ($u) => (int) $u->role === 0)->keys()->all());

            return $noms->filter(fn ($u) => (int) $u->role === 0 && ! in_array((int) $u->id, $connus, true))->map(fn ($u) => $cas($qui($u->id) . ' (' . $u->email . ')', '/admin/users') + ['reconnaitre' => (int) $u->id])->values()->all();
        });

        return $out;
    }

    /** Liste signée avec la clé du site : la modifier dans la base ne suffit pas à cacher un intrus. La première lecture retient les administrateurs présents. @return list<int> */
    private static function adminsConnus(array $presents): array
    {
        $v = (string) Setting::value('admins_connus', '');
        if ($v === '') {
            self::retenirAdmins($presents);

            return array_map('intval', $presents);
        }
        [$l, $signe] = explode('|', $v . '|');

        return hash_equals(self::signe($l), $signe) ? array_map('intval', array_filter(explode(',', $l))) : [];
    }

    private static function retenirAdmins(array $ids): void
    {
        $l = implode(',', array_unique(array_map('intval', $ids)));
        Setting::put('admins_connus', $l . '|' . self::signe($l));
    }

    private static function signe(string $l): string
    {
        return hash_hmac('sha256', 'admins|' . $l, (string) config('app.key'));
    }

    /** L'administrateur principal confirme qu'il connaît ce compte. */
    public static function reconnaitre(int $id): array
    {
        if (! DB::table('users')->where(['id' => $id, 'role' => 0])->exists()) {
            return ['success' => false, 'message' => 'Ce compte n’est pas administrateur.'];
        }
        self::retenirAdmins(array_merge(self::adminsConnus([]), [$id]));
        \App\Services\JournalSecurite::noter('admin_droits', 1, 'Compte n° ' . $id . ' reconnu comme administrateur');
        Cache::forget('commande:controles:live');
        Cache::forget('commande:controles:sandbox');

        return ['success' => true, 'message' => 'Administrateur reconnu.'];
    }

    /** Paiements réussis du mode demandé, les trois sortes réunies. @return list<object> */
    private static function paiements(string $mode): array
    {
        $r = [];
        foreach (IntegritePaiements::TABLES as $genre => $table) {
            foreach (DB::table($table)->whereIn('statut', self::REUSSIS)->whereRaw("COALESCE(NULLIF(moneroo_env,''), LOWER(COALESCE(mode,''))) = ?", [$mode])->orderByDesc('id')->limit(5000)->get() as $p) {
                $p->genre = $genre;
                $r[] = $p;
            }
        }

        return $r;
    }

    /** Contrôles du mode réel qui échouent : montrés dans l'état général. */
    public static function alertes(): array
    {
        return array_values(array_map(fn ($c) => ['niveau' => 'grave', 'titre' => $c['titre'] . ' : ' . $c['nb'], 'texte' => $c['explique'], 'action' => ['type' => 'voir', 'label' => 'Voir les cas', 'valeur' => 'controles']],
            array_filter(self::tout('live'), fn ($c) => $c['etat'] === 'grave')));
    }
}
