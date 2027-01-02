<?php

declare(strict_types=1);

namespace App\Services\Commande;

use App\Services\VisitTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Qui est sur le site (D-095) : une ligne par visiteur et par jour (table visites_site), gardée 400 jours sans l'adresse IP,
 * qui est effacée au bout de 90 jours comme dans le journal de sécurité. Une panne ici ne gêne jamais le site.
 */
final class Trafic
{
    public const EN_LIGNE = 180;   // secondes sans signe de vie avant d'être considéré comme parti

    private const ROBOTS = '/(googlebot|bingbot|yandex|baiduspider|duckduckbot|applebot|facebookexternalhit|whatsapp|telegrambot|twitterbot|linkedinbot|semrush|ahrefs|mj12bot|petalbot|gptbot|claudebot|bytespider|crawler|spider|slurp|bot\b|curl|wget|python-requests|headless)/i';

    /** Page préparée par le navigateur avant le clic : comptée ici, quand elle s'affiche vraiment (D-118). */
    public static function preparee(Request $r, string $chemin): void
    {
        $q = Request::create($chemin, 'GET', [], [], [], ['REMOTE_ADDR' => (string) $r->ip(), 'HTTP_USER_AGENT' => (string) $r->userAgent(), 'HTTP_ACCEPT' => 'text/html']);
        $q->setUserResolver(fn () => $r->user());
        self::noter($q, new Response('', 200, ['Content-Type' => 'text/html']));
    }

    public static function noter(Request $r, Response $rep): void
    {
        try {
            $ua = (string) $r->userAgent();
            $u = $r->user();
            $ip = (string) $r->ip();
            $robot = $ua === '' || preg_match(self::ROBOTS, $ua, $m) === 1;
            $cle = $robot ? sha1('robot|' . strtolower($m[1] ?? 'inconnu')) : ($u ? sha1('u' . $u->id . '|' . $ua) : sha1($ip . '|' . $ua));
            $jour = \App\Support\Heure::date('Y-m-d');
            $page = $r->isMethod('GET') && $rep->getStatusCode() === 200 && ! $r->ajax() && ! $r->expectsJson()
                && stripos((string) $rep->headers->get('Content-Type'), 'text/html') !== false
                && ! in_array($r->headers->get('Sec-Fetch-Dest'), ['iframe', 'empty', 'image'], true) && stripos((string) $r->headers->get('Sec-Purpose'), 'prefetch') === false;
            if (! $page) {
                // une page restée ouverte interroge le site : la personne est toujours là (une écriture par minute au plus)
                if (! $robot && Cache::add('vs:' . $cle, 1, 60)) {
                    DB::table('visites_site')->where(['jour' => $jour, 'cle' => $cle])->update(['vu_le' => now()]);
                }

                return;
            }
            $chemin = mb_substr('/' . ltrim($r->path(), '/'), 0, 190);
            if ($u && ! $robot) {
                $t0 = (float) $r->server('REQUEST_TIME_FLOAT', 0);
                $ms = $t0 > 0 ? (int) round((microtime(true) - $t0) * 1000) : 0;
                Suivi::noter((int) $u->id, $chemin, $ms >= 5 && $ms < 300000 ? $ms : null);   // page préparée avant le clic : temps inconnu
            }
            $maj = ['vu_le' => now(), 'page' => $chemin, 'pages' => DB::raw('pages + 1')] + ($u ? ['user_id' => $u->id] : []);
            if (DB::table('visites_site')->where(['jour' => $jour, 'cle' => $cle])->update($maj) > 0) {
                return;
            }
            $t = app(VisitTracker::class);
            $l = strtolower($ua);
            $ref = (string) parse_url((string) $r->headers->get('referer'), PHP_URL_HOST);
            DB::table('visites_site')->insertOrIgnore(['jour' => $jour, 'cle' => $cle, 'user_id' => $u?->id, 'ip' => $robot ? null : $ip,
                'pays' => $robot ? null : (mb_substr((string) ($t->geo($ip)['country'] ?? ''), 0, 80) ?: null),
                'appareil' => $robot ? 'robot' : (preg_match('/tablet|ipad/', $l) ? 'tablet' : (preg_match('/mobile|android|iphone/', $l) ? 'mobile' : 'desktop')),
                'navigateur' => $robot ? mb_substr($m[1] ?? 'Robot inconnu', 0, 60) : (mb_substr(implode(' sur ', array_filter([$t->browser($ua)[0] ?? '', $t->os($ua)[0] ?? ''])), 0, 60) ?: null),
                'source' => $ref !== '' && $ref !== $r->getHost() ? mb_substr($ref, 0, 120) : null,
                'entree' => $chemin, 'page' => $chemin, 'pages' => 1, 'debut' => now(), 'vu_le' => now()]);
            if (Cache::add('vs:menage', 1, 86400)) {
                DB::table('visites_site')->where('jour', '<', date('Y-m-d', strtotime('-90 days')))->whereNotNull('ip')->update(['ip' => null]);
                DB::table('visites_site')->where('jour', '<', date('Y-m-d', strtotime('-400 days')))->delete();
            }
        } catch (\Throwable $e) {
            if (Cache::add('vs:panne', 1, 3600)) {
                \Illuminate\Support\Facades\Log::notice('[trafic] ' . $e->getMessage());
            }
        }
    }

    /** Personnes présentes en ce moment. @return array{membres:int,visiteurs:int,liste:list<array<string,mixed>>} */
    public static function enLigne(): array
    {
        $l = DB::table('visites_site as v')->leftJoin('users as u', 'u.id', '=', 'v.user_id')->where('v.appareil', '<>', 'robot')
            ->where('v.vu_le', '>=', now()->subSeconds(self::EN_LIGNE))->orderByDesc('v.vu_le')->limit(200)
            ->get(['v.user_id', 'v.ip', 'v.pays', 'v.appareil', 'v.navigateur', 'v.source', 'v.page', 'v.pages', 'v.debut', 'v.vu_le', 'u.fullname', 'u.email', 'u.role', 'u.is_guest']);
        $membre = static fn ($x) => $x->user_id !== null && (int) ($x->is_guest ?? 0) !== 1 && $x->email !== null;

        return ['membres' => $l->filter($membre)->unique('user_id')->count(), 'visiteurs' => $l->reject($membre)->count(),
            'liste' => $l->take(40)->map(fn ($x) => ['nom' => $membre($x) ? (string) ($x->fullname ?: $x->email) : 'Visiteur', 'email' => $membre($x) ? (string) $x->email : '',
                'membre' => $membre($x), 'admin' => $membre($x) && (int) $x->role !== 1, 'pays' => (string) $x->pays, 'appareil' => (string) $x->appareil, 'navigateur' => (string) $x->navigateur, 'ip' => (string) $x->ip,
                'source' => (string) $x->source, 'page' => (string) $x->page, 'pages' => (int) $x->pages, 'depuis' => Outils::ilya((string) $x->debut), 'vu' => max(0, time() - (int) strtotime((string) $x->vu_le))])->values()->all()];
    }
}
