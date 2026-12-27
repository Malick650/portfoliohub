<?php

namespace App\Services;

use App\Models\Cv;
use App\Models\CvVisite;
use App\Models\Portfolio;
use App\Models\PortfolioNotification;
use App\Models\PortfolioVisite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Statistiques de visite d'un portfolio — exécuté APRÈS l'envoi de la page (aucun ralentissement).
 * Contrairement à l'ancien code : l'IP vient uniquement de la configuration de proxys de confiance
 * (pas d'en-tête X-Forwarded-For forgeable), pas de CREATE TABLE à l'exécution, géolocalisation
 * optionnelle (PH_GEOIP) et mise en cache.
 */
class VisitTracker
{
    public function track(Request $request, Portfolio $portfolio, bool $isOwner): void
    {
        $ip = (string) $request->ip();
        $ua = substr((string) $request->userAgent(), 0, 500);
        $ref = substr((string) $request->headers->get('referer'), 0, 500) ?: null;
        $lang = substr((string) $request->getPreferredLanguage(), 0, 10) ?: null;

        app()->terminating(function () use ($portfolio, $isOwner, $ip, $ua, $ref, $lang) {
            try {
                $this->record($portfolio, $isOwner, $ip, $ua, $ref, $lang);
            } catch (Throwable $e) {
                Log::notice('[visit-tracker] ' . $e->getMessage());
            }
        });
    }

    public function trackCv(Request $request, Cv $cv, bool $isOwner): void
    {
        $ip = (string) $request->ip();
        $ua = substr((string) $request->userAgent(), 0, 255);
        $ref = substr((string) $request->headers->get('referer'), 0, 500) ?: null;
        $lang = substr((string) $request->getPreferredLanguage(), 0, 10) ?: null;

        app()->terminating(function () use ($cv, $ip, $ua, $ref, $lang) {
            try {
                $uaL = strtolower($ua);
                $device = match (true) {
                    (bool) preg_match('/bot|crawler|spider|slurp|facebookexternalhit|preview|headless/', $uaL) => 'bot',
                    str_contains($uaL, 'tablet') || str_contains($uaL, 'ipad') => 'tablet',
                    (bool) preg_match('/mobile|android|iphone|windows phone/', $uaL) => 'mobile',
                    default => 'desktop',
                };
                if ($device === 'bot') {
                    return;
                }
                [$browser, $bv] = $this->browser($ua);
                [$os, $osv] = $this->os($ua);
                $geo = $this->geo($ip);

                CvVisite::create([
                    'cv_id' => $cv->id, 'cv_slug' => $cv->slug, 'ip' => $ip, 'user_agent' => $ua, 'referer' => $ref,
                    'device_type' => $device, 'visite_date' => \App\Support\Heure::date('Y-m-d'), 'visited_at' => now(),
                    'pays_nom' => $geo['country'] ?? null, 'pays_code' => $geo['countryCode'] ?? null,
                    'ville' => $geo['city'] ?? null, 'region' => $geo['regionName'] ?? null,
                    'navigateur' => $browser, 'browser_version' => $bv, 'os' => $os, 'os_version' => $osv,
                    'traffic_source' => $this->source($ref), 'isp' => isset($geo['isp']) ? substr($geo['isp'], 0, 150) : null,
                    'langue_navigateur' => $lang,
                ]);
            } catch (Throwable $e) {
                Log::notice('[visit-tracker] ' . $e->getMessage());
            }
        });
    }

    private function record(Portfolio $portfolio, bool $isOwner, string $ip, string $ua, ?string $ref, ?string $lang): void
    {
        $uaL = strtolower($ua);
        $device = match (true) {
            (bool) preg_match('/bot|crawler|spider|slurp|facebookexternalhit|preview|headless/', $uaL) => 'bot',
            str_contains($uaL, 'tablet') || str_contains($uaL, 'ipad') => 'tablet',
            (bool) preg_match('/mobile|android|iphone|windows phone/', $uaL) => 'mobile',
            default => 'desktop',
        };

        if ($device === 'bot') {
            return;
        }

        [$browser, $browserVersion] = $this->browser($ua);
        [$os, $osVersion] = $this->os($ua);
        $source = $this->source($ref);
        $geo = $this->geo($ip);

        PortfolioVisite::create([
            'portfolio_id' => $portfolio->id,
            'portfolio_slug' => $portfolio->slug,
            'ip_address' => $ip,
            'user_agent' => $ua,
            'referer' => $ref,
            'device_type' => $device,
            'visite_date' => \App\Support\Heure::date('Y-m-d'),
            'visite_datetime' => now(),
            'visited_at' => now(),
            'pays_nom' => $geo['country'] ?? null,
            'pays_code' => isset($geo['countryCode']) ? substr($geo['countryCode'], 0, 2) : null,
            'ville' => $geo['city'] ?? null,
            'region' => $geo['regionName'] ?? null,
            'isp' => isset($geo['isp']) ? substr($geo['isp'], 0, 150) : null,
            'navigateur' => $browser,
            'navigateur_version' => $browserVersion,
            'browser_version' => $browserVersion,
            'os' => $os,
            'os_version' => $osVersion,
            'traffic_source' => $source,
            'langue_navigateur' => $lang,
        ]);

        // Une notification « visite » par visiteur et par heure maximum (évite le spam du propriétaire).
        if (! $isOwner && Cache::add('ph.visitnotif.' . $portfolio->id . '.' . sha1($ip), 1, 3600)) {
            PortfolioNotification::create([
                'user_id' => $portfolio->user_id,
                'type' => 'visit',
                'portfolio_id' => $portfolio->id,
                'is_read' => 0,
                'meta' => json_encode([
                    'device' => $device, 'ref' => $ref, 'slug' => $portfolio->slug,
                    'pays' => $geo['country'] ?? null, 'pays_code' => $geo['countryCode'] ?? null,
                    'ville' => $geo['city'] ?? null, 'region' => $geo['regionName'] ?? null,
                    'browser' => $browser, 'os' => $os, 'source' => $source,
                ], JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    public function browser(string $ua): array
    {
        $map = [
            'Edge' => '/edg(?:e)?\/([0-9.]+)/i', 'Opera' => '/(?:opr|opera)\/([0-9.]+)/i',
            'Chrome' => '/(?:chrome|chromium)\/([0-9.]+)/i', 'Firefox' => '/firefox\/([0-9.]+)/i',
            'Safari' => '/version\/([0-9.]+).*safari/i',
        ];
        foreach ($map as $name => $re) {
            if (preg_match($re, $ua, $m)) {
                return [$name, substr($m[1], 0, 20)];
            }
        }

        return ['Autre', null];
    }

    public function os(string $ua): array
    {
        $l = strtolower($ua);
        if (str_contains($l, 'windows nt')) {
            preg_match('/windows nt ([0-9.]+)/i', $ua, $m);
            $nt = ['10.0' => '10/11', '6.3' => '8.1', '6.2' => '8', '6.1' => '7'];

            return ['Windows', $nt[$m[1] ?? ''] ?? ($m[1] ?? null)];
        }
        if (str_contains($l, 'iphone os') || str_contains($l, 'ipad')) {
            preg_match('/(?:iphone|ipad) os ([0-9_]+)/i', $ua, $m);

            return ['iOS', str_replace('_', '.', $m[1] ?? '')];
        }
        if (str_contains($l, 'android')) {
            preg_match('/android ([0-9.]+)/i', $ua, $m);

            return ['Android', $m[1] ?? null];
        }
        if (str_contains($l, 'mac os x')) {
            preg_match('/mac os x ([0-9_]+)/i', $ua, $m);

            return ['macOS', str_replace('_', '.', $m[1] ?? '')];
        }

        return [str_contains($l, 'linux') ? 'Linux' : 'Autre', null];
    }

    private function source(?string $ref): string
    {
        if (! $ref) {
            return 'direct';
        }
        $host = strtolower((string) parse_url($ref, PHP_URL_HOST));

        return match (true) {
            (bool) preg_match('/google|bing|yahoo|duckduckgo/', $host) => 'search',
            (bool) preg_match('/facebook|instagram|twitter|linkedin|t\.co|tiktok|whatsapp/', $host) => 'social',
            $host !== '' => 'referral',
            default => 'direct',
        };
    }

    /**
     * Géolocalisation facultative (PH_GEOIP=true), mise en cache 24 h, timeout 2 s, adresses publiques seulement.
     * $force : page Offres d'emploi, pays par défaut = pays du visiteur (demande du 13/12/2026), même sans PH_GEOIP.
     */
    public function geo(string $ip, bool $force = false): array
    {
        if ((! $force && ! config('portfoliohub.geoip')) || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return [];
        }

        return Cache::remember('ph.geo.' . sha1($ip), 86400, function () use ($ip) {
            try {
                $r = Http::timeout(2)->get('http://ip-api.com/json/' . $ip, ['fields' => 'status,country,countryCode,city,regionName,isp', 'lang' => 'fr'])->json();

                return ($r['status'] ?? '') === 'success' ? $r : [];
            } catch (Throwable) {
                return [];
            }
        });
    }
}
