<?php

declare(strict_types=1);

namespace App\Services\Commande;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Application installée : qui, sur quel appareil, encore utilisée ou retirée (D-096). Envoyé par public/js/ph-installer.js :
 *  - installee : événement « appinstalled » du navigateur, ou application trouvée sur l'appareil par le navigateur ;
 *  - ouverte   : page affichée DANS l'application (plein écran, sans barre du navigateur) ;
 *  - retiree   : le navigateur repropose l'installation sur un appareil où elle était installée ;
 *  - question  : ce compte a-t-il déjà l'application sur ce type d'appareil ? (iPhone : Safari ne sait pas le dire)
 * Un clic sur « Installer » n'est jamais compté.
 */
final class Installations
{
    public const ACTIVE = 30;   // jours sans ouverture au-delà desquels l'application est dite « plus ouverte »

    public static function signal(Request $r): array
    {
        $etat = $r->input('etat');
        $app = $r->input('appareil');
        $ua = (string) $r->userAgent();
        if (! is_string($etat) || ! is_string($app) || ! preg_match('/^[0-9a-f-]{36}$/', $app) || preg_match('/bot|crawl|spider|headless/i', $ua)) {
            return ['installee' => false];
        }
        $uid = $r->user()?->id;
        $sys = self::systeme($ua, $r->boolean('tactile'));
        if ($etat === 'question') {
            return ['installee' => $uid && DB::table('installations')->where('user_id', $uid)->where('systeme', $sys)->whereNull('retiree_le')->where('ouverte_le', '>', now()->subDays(60))->exists()];
        }
        $q = DB::table('installations')->where('appareil', $app);
        if ($etat === 'retiree') {
            $q->whereNull('retiree_le')->update(['retiree_le' => now()]);

            return ['installee' => false];
        }
        if ($etat !== 'installee' && $etat !== 'ouverte') {
            return ['installee' => false];
        }
        DB::table('installations')->insertOrIgnore(['appareil' => $app, 'systeme' => $sys, 'navigateur' => self::navigateur($ua), 'installee_le' => now(), 'user_id' => $uid]);
        $l = $q->first();
        $maj = $uid ? ['user_id' => $uid] : [];
        if ($l->retiree_le !== null) {
            $maj += ['retiree_le' => null, 'installee_le' => now()];
        }
        if ($etat === 'ouverte' && ($l->ouverte_le === null || Carbon::parse($l->ouverte_le)->lt(now()->subMinutes(30)))) {   // une ouverture, pas une page
            $maj += ['ouverte_le' => now(), 'ouvertures' => $l->ouvertures + 1];
        }
        if ($maj) {
            DB::table('installations')->where('id', $l->id)->update($maj);
        }

        return ['installee' => true];
    }

    public static function systeme(string $ua, bool $tactile = false): string
    {
        return match (true) {
            (bool) preg_match('/iPad/', $ua), $tactile && str_contains($ua, 'Macintosh') => 'iPad',
            (bool) preg_match('/iPhone|iPod/', $ua) => 'iPhone',
            str_contains($ua, 'Android') => 'Android', str_contains($ua, 'CrOS') => 'Chromebook', str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') => 'Mac', str_contains($ua, 'Linux') => 'Linux', default => 'Autre',
        };
    }

    private static function navigateur(string $ua): string
    {
        foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung', 'Firefox' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome' => 'Chrome', 'Safari' => 'Safari'] as $c => $nom) {
            if (str_contains($ua, $c)) {
                return $nom;
            }
        }

        return 'Autre';
    }

    /** Pour le centre de commandement. */
    public static function lire(): array
    {
        $la = fn () => DB::table('installations')->whereNull('retiree_le');
        $limite = now()->subDays(self::ACTIVE);
        $liste = DB::table('installations as i')->leftJoin('users as u', 'u.id', '=', 'i.user_id')->orderByRaw('COALESCE(i.ouverte_le, i.installee_le) DESC')->limit(200)
            ->get(['i.*', 'u.fullname', 'u.email']);

        return [
            'appareils' => $la()->count(),
            'personnes' => $la()->whereNotNull('user_id')->distinct()->count('user_id'),
            'actives' => $la()->where('ouverte_le', '>=', $limite)->count(),
            'aujourdhui' => $la()->where('ouverte_le', '>=', date('Y-m-d H:i:s', \App\Support\Heure::temps('midnight')))->count(),
            'retirees' => DB::table('installations')->whereNotNull('retiree_le')->count(),
            'systemes' => $la()->groupBy('systeme')->orderByDesc('nb')->get(['systeme as nom', DB::raw('COUNT(*) as nb')])->all(),
            'liste' => $liste->map(fn ($l) => [
                'qui' => $l->fullname ?: ($l->email ?: 'Visiteur sans compte'), 'mail' => $l->fullname ? $l->email : null, 'ou' => $l->systeme . ', ' . $l->navigateur,
                'installee' => \App\Support\Heure::date('d/m/Y à H:i', (string) $l->installee_le), 'ouverte' => $l->ouverte_le ? Carbon::parse($l->ouverte_le)->locale('fr')->diffForHumans() : null, 'fois' => (int) $l->ouvertures,
                'etat' => $l->retiree_le ? 'retiree' : (! $l->ouverte_le ? 'neuve' : (Carbon::parse($l->ouverte_le)->lt($limite) ? 'dort' : 'active')),
            ])->all(),
        ];
    }
}
