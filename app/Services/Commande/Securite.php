<?php

declare(strict_types=1);

namespace App\Services\Commande;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Lecture du journal de sécurité : ce qui se passe, d'où cela vient, et quoi faire (D-095). */
final class Securite
{
    /** type => [libellé, famille] */
    public const TYPES = [
        'fichier_interdit' => ['Recherche de fichiers interdits', 'attaque'], 'entree_invalide' => ['Données piégées envoyées', 'attaque'], 'trop_de_requetes' => ['Beaucoup de demandes en peu de temps', 'autre'],
        'fichier_refuse' => ['Fichier refusé à l’envoi', 'attaque'], 'redirection_refusee' => ['Redirection piégée bloquée', 'attaque'], 'redirection_tentee' => ['Redirection piégée tentée', 'attaque'],
        'connexion_falsifiee' => ['Fausse connexion Google ou Facebook', 'attaque'],
        'webhook_faux' => ['Confirmation de paiement refusée', 'autre'], 'admin_interdit' => ['Accès refusé à l’administration', 'attaque'],
        'connexion_echec' => ['Connexion refusée', 'connexion'], 'connexion_admin_echec' => ['Connexion administrateur refusée', 'connexion'], 'connexion' => ['Connexion', 'connexion'], 'connexion_admin' => ['Connexion administrateur', 'connexion'],
        'mdp_en_serie' => ['Même mot de passe essayé sur beaucoup de comptes', 'connexion'], 'comptes_en_serie' => ['Beaucoup de comptes essayés depuis une adresse', 'connexion'],
        'double_ok' => ['Administration ouverte, identité confirmée', 'connexion'], 'double_refus' => ['Deuxième vérification refusée', 'connexion'], 'double_modifie' => ['Moyens de vérification modifiés', 'compte'],
        'jeton_invalide' => ['Page restée ouverte trop longtemps', 'autre'], 'email_change' => ['Adresse e-mail changée', 'compte'], 'mot_de_passe_change' => ['Mot de passe changé', 'compte'],
        'admin_droits' => ['Droits d’un administrateur modifiés', 'compte'], 'formule_offerte' => ['Formule offerte à un compte', 'compte'], 'adresse_bloquee' => ['Adresse bloquée', 'compte'], 'adresse_debloquee' => ['Adresse débloquée', 'compte'],
        'retrait_envoye' => ['Retrait envoyé', 'compte'], 'retrait_mdp_refuse' => ['Mot de passe refusé pour un retrait', 'compte'], 'retrait_different' => ['Retrait différent chez Moneroo', 'compte'], 'retrait_rouvert' => ['Retrait déclaré non parti, mais retrouvé chez Moneroo', 'compte'], 'retrait_incertain' => ['Retrait sans réponse de Moneroo', 'compte'], 'retrait_pas_parti' => ['Retrait déclaré non parti', 'compte'], 'recu_interdit' => ['Reçu d’un autre compte demandé', 'attaque'], 'encaissement_change' => ['Passerelle de paiement modifiée', 'compte'], 'reglage' => ['Réglage du site modifié', 'compte'],
        'formule_falsifiee' => ['Abonnement falsifié dans la base', 'attaque'], 'paiement_falsifie' => ['Paiement falsifié dans la base', 'attaque'],
    ];

    /** Gestes qui visent vraiment le site. Un paiement à vérifier, un retrait ou un clic répété n'en sont pas (D-131) ;
     *  une confirmation de paiement refusée non plus : c'est souvent la clé de signature à remettre, et bloquer la passerelle couperait les paiements (D-170). */
    private const ATTAQUES = ['fichier_interdit', 'entree_invalide', 'fichier_refuse', 'redirection_refusee', 'redirection_tentee', 'connexion_falsifiee', 'admin_interdit', 'connexion_admin_echec', 'robot_refuse'];

    /** Robots qui passent sur tous les sites du monde (fichiers WordPress, case « robot » ratée) : refusés et notés au journal, mais rien à faire, donc jamais d'alerte (D-177). */
    private const BRUIT = ['fichier_interdit', 'robot_refuse'];

    public static function nom(string $type): string
    {
        return self::TYPES[$type][0] ?? str_replace('_', ' ', ucfirst($type));
    }

    /** Adresses les plus suspectes des dernières 24 heures. @return list<array<string,mixed>> */
    public static function suspects(int $heures = 24, int $max = 12): array
    {
        $bloquees = array_column(AdressesBloquees::liste(), null, 'ip');
        $l = DB::table('journal_securite')->whereNotNull('ip')->where('created_at', '>=', now()->subHours($heures))
            ->where(fn ($w) => $w->where('gravite', '>=', 2)->orWhereIn('type', ['connexion_echec', 'connexion_admin_echec']))
            ->selectRaw('ip, SUM(nb) AS n, MAX(gravite) AS g, MAX(updated_at) AS dernier, MIN(created_at) AS premier, COUNT(DISTINCT type) AS genres')->groupBy('ip')->orderByRaw('MAX(gravite) DESC, SUM(nb) DESC')->limit($max)->get();
        $ips = $l->pluck('ip')->all();
        $detail = $ips === [] ? collect() : DB::table('journal_securite')->whereIn('ip', $ips)->where('created_at', '>=', now()->subHours($heures))->where(fn ($w) => $w->where('gravite', '>=', 2)->orWhere('type', 'connexion_echec'))->orderByDesc('id')->limit(400)->get(['ip', 'type', 'chemin', 'user_id'])->groupBy('ip');
        $comptes = $ips === [] ? [] : DB::table('visites_site')->whereIn('ip', $ips)->whereNotNull('user_id')->distinct()->get(['ip', 'user_id'])->groupBy('ip')->map->count()->all();

        return $l->map(function ($x) use ($detail, $bloquees, $comptes) {
            $d = $detail[$x->ip] ?? collect();
            $genres = $d->countBy('type')->sortDesc()->keys()->take(3)->map(fn ($t) => self::nom((string) $t))->all();

            return ['ip' => (string) $x->ip, 'nb' => (int) $x->n, 'gravite' => (int) $x->g, 'dernier' => Outils::ilya((string) $x->dernier), 'genres' => $genres, 'chemins' => $d->pluck('chemin')->filter()->unique()->take(4)->values()->all(),
                'comptes' => (int) ($comptes[$x->ip] ?? 0), 'bloquee' => $bloquees[$x->ip]['jusqu_au'] ?? null];
        })->all();
    }

    /** Adresses du site visées le plus souvent par les robots malveillants. @return list<array{chemin:string,nb:int}> */
    public static function cibles(int $jours = 7): array
    {
        return DB::table('journal_securite')->where('type', 'fichier_interdit')->where('created_at', '>=', now()->subDays($jours))->selectRaw('chemin, SUM(nb) AS n')->groupBy('chemin')->orderByRaw('SUM(nb) DESC')->limit(8)->get()
            ->map(fn ($x) => ['chemin' => (string) $x->chemin, 'nb' => (int) $x->n])->all();
    }

    /** Dernières connexions, réussies ou refusées. @return list<array<string,mixed>> */
    public static function connexions(int $max = 30): array
    {
        return DB::table('journal_securite as j')->leftJoin('users as u', 'u.id', '=', 'j.user_id')->whereIn('j.type', ['connexion', 'connexion_admin', 'connexion_echec', 'connexion_admin_echec'])->orderByDesc('j.id')->limit($max)
            ->get(['j.type', 'j.ip', 'j.nb', 'j.navigateur', 'j.detail', 'j.updated_at', 'u.fullname', 'u.email'])
            ->map(function ($x) {
                $compte = $x->email ? (object) ['fullname' => $x->fullname, 'email' => $x->email] : null;
                if (! $compte && preg_match('/compte n° (\d+)/u', (string) $x->detail, $m)) {
                    $compte = DB::table('users')->where('id', (int) $m[1])->first(['fullname', 'email']);
                }
                $t = app(\App\Services\VisitTracker::class);

                return ['ok' => ! str_ends_with((string) $x->type, 'echec'), 'admin' => str_contains((string) $x->type, 'admin'), 'nom' => $compte ? (string) ($compte->fullname ?: $compte->email) : 'E-mail inconnu', 'email' => (string) ($compte->email ?? (preg_match('/cible (\S+)/u', (string) $x->detail, $c) ? $c[1] : '')),
                    'ip' => (string) $x->ip, 'nb' => (int) $x->nb, 'appareil' => implode(' sur ', array_filter([$t->browser((string) $x->navigateur)[0] ?? '', $t->os((string) $x->navigateur)[0] ?? ''])),
                    'date' => \App\Support\Heure::date('d/m/Y H:i:s', (int) strtotime((string) $x->updated_at)), 'ilya' => Outils::ilya((string) $x->updated_at)];
            })->all();
    }

    /**
     * Ce qui demande une action, du plus grave au moins grave. Chaque alerte dit quoi faire et où.
     *
     * @return list<array{niveau:string,titre:string,texte:string,action:array{type:string,label:string,valeur:string}}>
     */
    public static function alertes(): array
    {
        $a = [];
        $essai = static function (callable $f) use (&$a) {
            try {
                foreach ($f() as $x) {
                    $a[] = $x;
                }
            } catch (\Throwable $e) {
                if (Cache::add('commande:panne', 1, 3600)) {
                    report($e);
                }
            }
        };
        $essai(function () {   // gestes qui visent ce site, répétés depuis une même adresse en un quart d'heure
            $bloquees = array_column(AdressesBloquees::liste(), 'ip');
            $l = DB::table('journal_securite')->where('gravite', '>=', 2)->whereIn('type', array_diff(self::ATTAQUES, self::BRUIT))->where('updated_at', '>=', now()->subMinutes(15))->whereNotNull('ip')
                ->selectRaw('ip, type, SUM(nb) AS n')->groupBy('ip', 'type')->get()->reject(fn ($x) => in_array((string) $x->ip, $bloquees, true))->groupBy('ip')->filter(fn ($g) => $g->sum('n') >= 8)->sortByDesc(fn ($g) => $g->sum('n'))->take(5);
            foreach ($l as $ip => $g) {
                $faits = $g->sortByDesc('n')->take(3)->map(fn ($x) => mb_strtolower(self::nom((string) $x->type)) . ' (' . (int) $x->n . ' fois)')->implode(', ');
                yield ['niveau' => 'grave', 'titre' => 'Tentative d’intrusion refusée, adresse ' . $ip, 'texte' => 'En 15 minutes : ' . $faits . '. Le site a tout refusé, il n’y a rien à réparer. « Bloquer 24 heures » empêche cette adresse de revenir.',
                    'action' => ['type' => 'bloquer', 'label' => 'Bloquer 24 heures', 'valeur' => (string) $ip]];
            }
        });
        $essai(function () {   // argent dont on ne sait pas s'il est parti (D-096)
            $n = DB::table('retraits')->where('statut', 'pending')->whereNull('moneroo_payout_id')->count();
            if ($n > 0) {
                yield ['niveau' => 'grave', 'titre' => $n > 1 ? $n . ' retraits sans réponse de Moneroo' : 'Un retrait sans réponse de Moneroo', 'texte' => 'Regardez sur Moneroo s’il est parti avant d’en refaire un.', 'action' => ['type' => 'aller', 'label' => 'Voir les retraits', 'valeur' => '/admin/retrait']];
            }
        });
        $essai(function () {   // essais de mots de passe
            foreach (DB::table('journal_securite')->whereIn('type', ['connexion_echec', 'connexion_admin_echec'])->where('updated_at', '>=', now()->subMinutes(30))->selectRaw("ip, SUM(nb) AS n, MAX(CASE WHEN type = 'connexion_admin_echec' THEN 1 ELSE 0 END) AS adm")
                ->groupBy('ip')->havingRaw('SUM(nb) >= 5')->limit(5)->get() as $x) {
                yield ['niveau' => (int) $x->adm === 1 ? 'grave' : 'attention', 'titre' => ((int) $x->adm === 1 ? 'Quelqu’un essaie d’entrer dans l’administration' : 'Mots de passe essayés en série') . ' depuis ' . $x->ip,
                    'texte' => $x->n . ' connexions refusées en 30 minutes. Si ce n’est pas vous ou un client, bloquez l’adresse.', 'action' => ['type' => 'bloquer', 'label' => 'Bloquer 24 heures', 'valeur' => (string) $x->ip]];
            }
        });
        $essai(function () {   // mot de passe juste, mais deuxième vérification ratée : il est peut-être connu de quelqu'un (D-188)
            foreach (DB::table('journal_securite')->where('type', 'double_refus')->where('gravite', 3)->where('updated_at', '>=', now()->subHour())->selectRaw('user_id, SUM(nb) AS n')->groupBy('user_id')->havingRaw('SUM(nb) >= 3')->limit(3)->get() as $x) {
                yield ['niveau' => 'grave', 'titre' => 'Mot de passe d’administrateur peut-être connu', 'texte' => 'Compte n° ' . $x->user_id . ' : ' . $x->n . ' deuxièmes vérifications refusées en une heure, après un mot de passe juste. Si ce n’est pas vous, changez-le.',
                    'action' => ['type' => 'aller', 'label' => 'Changer le mot de passe', 'valeur' => '/admin/settings?onglet=securite']];
            }
        });
        $essai(fn () => EssaisConnexion::alertes());   // attaques réparties (D-187)
        $essai(function () {   // administrateur connecté depuis une adresse jamais vue
            foreach (DB::table('journal_securite')->where('type', 'connexion_admin')->where('created_at', '>=', now()->subDay())->orderByDesc('id')->limit(10)->get(['id', 'ip', 'user_id', 'created_at']) as $x) {
                $avant = DB::table('journal_securite')->where('type', 'connexion_admin')->where('user_id', $x->user_id)->where('id', '<', $x->id);
                if ((clone $avant)->exists() && ! (clone $avant)->where('ip', $x->ip)->exists()) {
                    yield ['niveau' => 'attention', 'titre' => 'Administration ouverte depuis une nouvelle adresse', 'texte' => 'Adresse ' . $x->ip . ', ' . Outils::ilya((string) $x->created_at) . '. Si ce n’est pas vous, changez votre mot de passe : toutes les autres connexions seront coupées.',
                        'action' => ['type' => 'aller', 'label' => 'Changer le mot de passe', 'valeur' => '/admin/settings']];
                    break;
                }
            }
        });
        $essai(function () {
            $n = (int) DB::table('journal_securite')->where('type', 'webhook_faux')->where('created_at', '>=', now()->subDay())->sum('nb');
            if ($n > 0) {
                yield ['niveau' => 'grave', 'titre' => 'Confirmations de paiement refusées', 'texte' => $n . ' en 24 heures : leur signature ne correspond pas. Aucun paiement n’est validé ainsi. Vérifiez d’abord que la clé de signature de la passerelle (Moneroo ou FedaPay) est à jour.', 'action' => ['type' => 'aller', 'label' => 'Voir les paiements', 'valeur' => '/admin/payment-history']];
            }
        });
        $essai(function () {   // jeton Google ou Facebook fabriqué : la personne n'est jamais connectée
            $n = (int) DB::table('journal_securite')->where('type', 'connexion_falsifiee')->where('gravite', 3)->where('created_at', '>=', now()->subDay())->sum('nb');
            if ($n > 0) {
                yield ['niveau' => 'grave', 'titre' => 'Fausse connexion Google ou Facebook', 'texte' => $n . ' en 24 heures, toutes refusées : personne n’est entré. L’adresse est dans la liste des suspects.', 'action' => ['type' => 'aller', 'label' => 'Voir la sécurité', 'valeur' => '/admin/dashboard#securite']];
            }
        });
        $essai(fn () => Controles::alertes());
        $essai(fn () => Sante::alertes());
        usort($a, fn ($x, $y) => ($y['niveau'] === 'grave') <=> ($x['niveau'] === 'grave'));

        return $a;
    }

    /** Pour la pastille du menu « Mes outils » : relu au plus toutes les 20 secondes pour tous les administrateurs. */
    public static function alertesEnBref(): array
    {
        return Cache::remember('commande:alertes', 20, fn () => array_map(fn ($a) => ['niveau' => $a['niveau'], 'titre' => $a['titre']], self::alertes()));
    }

    /** Fil des événements : journal, ventes, inscriptions, documents. @return list<array<string,mixed>> */
    public static function fil(int $max = 60): array
    {
        $f = [];
        $lire = static function (callable $x) use (&$f) {
            try {
                foreach ($x() as $l) {
                    $f[] = $l;
                }
            } catch (\Throwable) {
                // une source absente n'arrête pas le fil
            }
        };
        $nom = static fn ($x) => (string) ($x->fullname ?: ($x->email ?: 'Compte supprimé'));
        $lire(fn () => DB::table('journal_securite as j')->leftJoin('users as u', 'u.id', '=', 'j.user_id')->where('j.type', '<>', 'jeton_invalide')->orderByDesc('j.updated_at')->limit($max)
            ->get(['j.type', 'j.gravite', 'j.nb', 'j.ip', 'j.chemin', 'j.updated_at', 'u.fullname', 'u.email'])->map(fn ($x) => ['famille' => self::TYPES[$x->type][1] ?? 'autre', 'gravite' => (int) $x->gravite, 'titre' => self::nom((string) $x->type) . ((int) $x->nb > 1 ? ' (' . $x->nb . ' fois)' : ''),
                'texte' => trim(($x->email ? $nom($x) . ', ' : '') . $x->ip . ((self::TYPES[$x->type][1] ?? '') === 'attaque' ? ', ' . $x->chemin : '')), 't' => (int) strtotime((string) $x->updated_at)]));
        $lire(fn () => DB::table('users')->whereRaw('COALESCE(is_guest, 0) = 0')->where('role', 1)->orderByDesc('id')->limit(15)->get(['fullname', 'email', 'created_at'])
            ->map(fn ($x) => ['famille' => 'compte', 'gravite' => 0, 'titre' => 'Nouvelle inscription', 'texte' => $nom($x), 't' => (int) strtotime((string) $x->created_at)]));
        foreach (['cv' => 'Nouveau CV', 'lettres' => 'Nouvelle lettre', 'portfolios' => 'Nouveau portfolio'] as $table => $titre) {
            $lire(fn () => DB::table($table . ' as d')->join('users as u', 'u.id', '=', 'd.user_id')->orderByDesc('d.id')->limit(15)->get(['u.fullname', 'u.email', 'd.created_at'])
                ->map(fn ($x) => ['famille' => 'contenu', 'gravite' => 0, 'titre' => $titre, 'texte' => $nom($x), 't' => (int) strtotime((string) $x->created_at)]));
        }
        foreach (['live' => '', 'sandbox' => ' (essai)'] as $mode => $note) {
            $v = array_slice(array_reverse(self::trier(Ventes::lignes($mode, time() - 90 * 86400, time() + 60))), 0, 15);
            $noms = DB::table('users')->whereIn('id', array_column($v, 'user_id'))->get(['id', 'fullname', 'email'])->keyBy('id');
            foreach ($v as $l) {
                $f[] = ['famille' => 'vente', 'gravite' => 0, 'titre' => ($l['ok'] ? 'Paiement reçu : ' : 'Paiement non abouti : ') . ($l['hors'] ?? Outils::nombre($l['montant'], \App\Support\Paiement\Devises::decimales()) . ' ' . $l['devise']) . $note,
                    'texte' => $l['type'] . ', ' . (isset($noms[$l['user_id']]) ? $nom($noms[$l['user_id']]) : 'compte supprimé'), 't' => $l['date']];
            }
        }
        usort($f, fn ($x, $y) => $y['t'] <=> $x['t']);

        return array_map(fn ($x) => $x + ['ilya' => Outils::ilya(date('Y-m-d H:i:s', $x['t'])), 'heure' => \App\Support\Heure::date('d/m H:i', $x['t'])], array_slice($f, 0, $max * 2));
    }

    private static function trier(array $l): array
    {
        usort($l, fn ($x, $y) => $x['date'] <=> $y['date']);

        return $l;
    }
}
