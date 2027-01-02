<?php

declare(strict_types=1);

namespace App\Services\Commande;

use App\Services\JournalSecurite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Essais de mots de passe et de codes (D-187) : par adresse IP et par e-mail visé (toujours masqué), y compris quand l'attaque est répartie
 * sur beaucoup d'adresses ou sur beaucoup de comptes. Aucun mot de passe n'est gardé : seulement un compteur sous une empreinte à sens unique.
 */
final class EssaisConnexion
{
    /** Appareils déjà connectés avec succès : leur titulaire garde ses propres essais, même si quelqu'un attaque son compte. */
    private const TEMOIN = 'ph_connu';

    /** Comptes différents essayés avec le même mot de passe, ou depuis la même adresse, en une heure. */
    public const COMPTES = 10;

    private const PAGES = ['/login' => 'connexion', '/verify-email' => 'code d’inscription', '/verify-reset' => 'code du mot de passe oublié', '/reset-password' => 'nouveau mot de passe',
        '/forgot-password' => 'demande de code', '/verify-email/resend' => 'demande de code', '/register' => 'inscription'];

    public static function masquer(string $email): string
    {
        $email = mb_strtolower(trim($email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return '';
        }
        [$nom, $site] = explode('@', $email, 2);

        return mb_strimwidth(mb_substr($nom, 0, mb_strlen($nom) > 3 ? 2 : 1) . '***@' . $site, 0, 80, '…');
    }

    private static function empreinte(string $quoi, string $valeur): string
    {
        return substr(hash_hmac('sha256', $quoi . '|' . $valeur, (string) config('app.key')), 0, 24);
    }

    /* ───────── Appareils connus ───────── */

    public static function estConnu(Request $r, string $email): bool
    {
        $t = $r->cookie(self::TEMOIN);

        return $email !== '' && is_string($t) && in_array(self::empreinte('appareil', mb_strtolower(trim($email))), explode('.', $t), true);
    }

    /** Après une connexion réussie : l'appareil est reconnu six mois (trois comptes au plus). Il n'ouvre rien : le mot de passe reste demandé. */
    public static function reconnaitre(Request $r, string $email): void
    {
        $t = $r->cookie(self::TEMOIN);
        $l = array_slice(array_unique(array_merge([self::empreinte('appareil', mb_strtolower(trim($email)))], is_string($t) ? array_filter(explode('.', $t)) : [])), 0, 3);
        Cookie::queue(self::TEMOIN, implode('.', $l), 60 * 24 * 180);
    }

    /* ───────── Compteurs ───────── */

    public static function echec(Request $r, string $email, string $motDePasse): void
    {
        rescue(static function () use ($r, $email, $motDePasse) {
            $compte = self::empreinte('compte', mb_strtolower(trim($email)));
            foreach (['mdp_en_serie' => self::empreinte('mdp', $motDePasse), 'comptes_en_serie' => self::empreinte('ip', (string) $r->ip())] as $type => $cle) {
                $base = 'essais:' . $type . ':' . $cle;
                if (! Cache::add($base . ':' . $compte, 1, 3600)) {
                    continue;   // même compte : déjà compté
                }
                Cache::add($base, 0, 3600);
                if ((int) Cache::increment($base) === self::COMPTES) {
                    JournalSecurite::noter($type, JournalSecurite::GRAVE, self::COMPTES . ' comptes en moins d’une heure');
                }
            }
        }, null, false);
    }

    /** Ce qui a été dépassé, avec l'e-mail visé masqué : pour le journal. Vide hors des pages de connexion. */
    public static function limite(Request $r): string
    {
        $page = self::PAGES['/' . ltrim($r->path(), '/')] ?? '';
        if ($page === '') {
            return '';
        }
        $email = $r->input('email');
        if (! is_string($email) || $email === '') {
            $s = $r->hasSession() ? $r->session() : null;
            $email = $s ? ($s->get('pending_reset.email') ?? $s->get('pending_register.email') ?? '') : '';
        }
        $regle = $page;
        if ($page === 'connexion') {
            $regle .= RateLimiter::tooManyAttempts(md5('login' . 'ip:' . $r->ip()), 20) ? ', 20 essais par minute depuis une adresse' : ', 5 essais en 15 minutes sur un compte';
        }
        $cible = is_string($email) ? self::masquer($email) : '';

        return 'limite atteinte : ' . $regle . ($cible !== '' ? ', cible ' . $cible : '');
    }

    /* ───────── Lecture par l'administrateur ───────── */

    /** @return list<object{ip:string,nb:int,cible:string,limite:string,t:int}> */
    private static function lignes(int $minutes): array
    {
        return DB::table('journal_securite')->whereNotNull('ip')->where('updated_at', '>=', now()->subMinutes($minutes))
            ->where(fn ($w) => $w->whereIn('type', ['connexion_echec', 'connexion_admin_echec'])->orWhere(fn ($x) => $x->where('type', 'trop_de_requetes')->whereIn('chemin', array_keys(self::PAGES))))
            ->orderByDesc('id')->limit(3000)->get(['ip', 'type', 'nb', 'detail', 'updated_at'])
            ->map(static function ($x) {
                preg_match('/cible (\S+)/u', (string) $x->detail, $c);
                preg_match('/limite atteinte : ([^,]+(?:, \d+ essais[^,]*)?)/u', (string) $x->detail, $l);

                return (object) ['ip' => (string) $x->ip, 'nb' => (int) $x->nb, 'cible' => $c[1] ?? '', 'limite' => $l[1] ?? '', 't' => (int) strtotime((string) $x->updated_at)];
            })->all();
    }

    /** @return array{ip:list<array<string,mixed>>,cible:list<array<string,mixed>>} compteurs des dernières heures */
    public static function bilan(int $heures = 24, int $max = 15): array
    {
        $l = collect(self::lignes($heures * 60));
        $bloquees = array_column(AdressesBloquees::liste(), 'ip');
        $faire = static fn (string $par, string $autre): array => $l->where($par, '<>', '')->groupBy($par)->map(static fn ($g, $nom) => [
            'nom' => (string) $nom, 'nb' => (int) $g->sum('nb'), 'autres' => $g->pluck($autre)->filter()->unique()->count(),
            'limites' => $g->pluck('limite')->filter()->unique()->take(3)->values()->all(), 'refus' => (int) $g->where('limite', '<>', '')->sum('nb'),
            'dernier' => Outils::ilya(date('Y-m-d H:i:s', $g->max('t'))), 'bloquee' => in_array((string) $nom, $bloquees, true),
        ])->sortByDesc('nb')->take($max)->values()->all();

        return ['ip' => $faire('ip', 'cible'), 'cible' => $faire('cible', 'ip')];
    }

    /** Attaques réparties : chaque adresse reste discrète, c'est l'ensemble qui se voit. @return list<array<string,mixed>> */
    public static function alertes(): array
    {
        $a = [];
        $voir = ['type' => 'aller', 'label' => 'Voir la sécurité', 'valeur' => '/admin/commande#securite'];
        $l = collect(self::lignes(30));
        foreach ($l->where('cible', '<>', '')->groupBy('cible')->filter(static fn ($g) => $g->pluck('ip')->unique()->count() >= 5)->take(3) as $cible => $g) {
            $a[] = ['niveau' => 'grave', 'titre' => 'Un compte est visé depuis plusieurs adresses : ' . $cible, 'action' => $voir,
                'texte' => $g->sum('nb') . ' essais depuis ' . $g->pluck('ip')->unique()->count() . ' adresses en 30 minutes. Les essais sont limités et son titulaire peut toujours entrer depuis ses appareils habituels.'];
        }
        if ($a === [] && $l->sum('nb') >= 60 && $l->pluck('ip')->unique()->count() >= 15) {
            $a[] = ['niveau' => 'grave', 'titre' => 'Essais de mots de passe répartis sur beaucoup d’adresses', 'action' => $voir,
                'texte' => $l->sum('nb') . ' essais refusés depuis ' . $l->pluck('ip')->unique()->count() . ' adresses en 30 minutes. Chaque adresse et chaque compte restent limités.'];
        }
        $n = (int) DB::table('journal_securite')->where('type', 'mdp_en_serie')->where('created_at', '>=', now()->subHours(6))->sum('nb');
        if ($n > 0) {
            $a[] = ['niveau' => 'grave', 'titre' => 'Un même mot de passe est essayé sur beaucoup de comptes', 'action' => $voir,
                'texte' => 'Au moins ' . self::COMPTES . ' comptes visés en une heure. Tous ces essais ont été refusés.'];
        }

        return $a;
    }

    /** Adresses qui ont essayé beaucoup de comptes depuis une heure : à bloquer par la surveillance automatique. @return list<string> */
    public static function aBloquer(): array
    {
        return DB::table('journal_securite')->where('type', 'comptes_en_serie')->where('created_at', '>=', now()->subHour())->whereNotNull('ip')->distinct()->limit(10)->pluck('ip')->map(strval(...))->all();
    }
}
