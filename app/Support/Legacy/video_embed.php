<?php
/* ───────── Requêtes sortantes SÉCURISÉES (anti-SSRF) ─────────
 * Les liens vidéo sont saisis par les utilisateurs et résolus côté serveur : on n'autorise que
 * http/https sur les ports 80/443, vers des adresses IP publiques uniquement, en revalidant
 * CHAQUE redirection (redirections suivies à la main) et en épinglant l'IP résolue (anti DNS-rebinding). */
if (!function_exists('pf_safe_fetch')) {
function pf_safe_fetch($url, $timeout = 4, $maxBytes = 120000, $ua = 'Mozilla/5.0', array $headers = [], $maxRedirects = 5) {
    if (!function_exists('curl_init')) return ['url' => (string)$url, 'body' => ''];
    $current = (string)$url; $body = '';
    for ($hop = 0; $hop <= $maxRedirects; $hop++) {
        $p = parse_url($current);
        if (!$p || empty($p['host']) || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || isset($p['user']) || isset($p['pass'])) break;
        $port = (int)($p['port'] ?? (strtolower($p['scheme']) === 'https' ? 443 : 80));
        if (!in_array($port, [80, 443], true)) break;
        $host = strtolower($p['host']);
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (array)@gethostbynamel($host);
        $ip = null;
        foreach ($ips as $cand) {
            if (filter_var($cand, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) { $ip = $cand; break; }
        }
        if ($ip === null) break;
        $body = ''; $location = null;
        $ch = curl_init($current);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_RESOLVE => [$host . ':' . $port . ':' . $ip],
            CURLOPT_USERAGENT => $ua, CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => $headers ?: ['Accept-Language: fr,en;q=0.8'],
            CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$location) {
                if (stripos($h, 'location:') === 0) $location = trim(substr($h, 9));
                return strlen($h);
            },
            CURLOPT_WRITEFUNCTION => function ($c, $chunk) use (&$body, $maxBytes) {
                $body .= $chunk;
                return strlen($body) > $maxBytes ? -1 : strlen($chunk);
            },
        ]);
        @curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($code >= 300 && $code < 400 && $location) {
            if (!preg_match('#^https?://#i', $location)) {
                $base = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
                $location = $base . ($location[0] === '/' ? '' : '/') . $location;
            }
            $current = $location;
            continue;
        }
        return ['url' => $current, 'body' => $body];
    }
    return ['url' => $current, 'body' => ''];
}
}
/**
 * Analyse des liens vidéo des portfolios (projets réalisés).
 * Utilisé par les modèles : ras, nova, mack, lima.
 *
 * pf_video_info($url) renvoie :
 *   type      : 'iframe' | 'video'
 *   platform  : youtube|vimeo|dailymotion|facebook|instagram|tiktok|drive|fichier|autre
 *   src       : URL à mettre dans l'iframe (ou le <video>)
 *   url       : URL "propre" (Facebook : lien réel de la vidéo, après résolution des liens de partage)
 *   thumb     : miniature connue ('' si la plateforme n'en fournit pas)
 *   vertical  : true pour reels / stories (format portrait)
 *   facade    : true si on peut afficher miniature + bouton lecture (chargement léger)
 */

/* Suit les redirections d'une URL et renvoie [url finale, début du HTML] — sans filtre d'hôte. */
if (!function_exists('pf_follow_url')) {
function pf_follow_url($url, $timeout = 6) {
    $r = pf_safe_fetch($url, $timeout, 120000, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36', ['Accept-Language: fr,en;q=0.8', 'Accept: text/html,application/xhtml+xml'], 6);
    return [$r['url'] !== '' ? $r['url'] : $url, $r['body']];
}
}

/* Nettoie une URL Facebook : hôte www, suppression des paramètres de suivi. */
if (!function_exists('pf_fb_clean')) {
function pf_fb_clean($url) {
    $p = parse_url($url);
    if (!$p || empty($p['host'])) return $url;
    $host = 'www.facebook.com';
    if (preg_match('#(^|\.)fb\.watch$#i', $p['host'])) $host = strtolower($p['host']);
    $path = $p['path'] ?? '/';
    parse_str($p['query'] ?? '', $q);
    $keep = [];
    foreach (['v', 'story_fbid', 'id', 'fbid', 'set', 'video_id'] as $k) {
        if (isset($q[$k]) && $q[$k] !== '') $keep[$k] = $q[$k];
    }
    return 'https://' . $host . $path . ($keep ? '?' . http_build_query($keep) : '');
}
}

/* Résout un lien Facebook (partage, fb.watch, mobile...) vers le vrai lien de la vidéo. Mis en cache 30 jours. */
if (!function_exists('pf_fb_resolve')) {
function pf_fb_resolve($url) {
    $url = pf_fb_clean($url);
    $path = parse_url($url, PHP_URL_PATH) ?: '/';
    $host = strtolower(parse_url($url, PHP_URL_HOST) ?: '');
    $needs = ($host === 'fb.watch') || preg_match('#^/share/(v|r|p)/#i', $path) || preg_match('#^/(l\.php|sharer)#i', $path);
    if (!$needs) return $url;

    $cache = sys_get_temp_dir() . '/pf_fbres_' . md5($url) . '.txt';
    if (is_file($cache)) {
        $age = time() - (int)@filemtime($cache);
        $val = (string)@file_get_contents($cache);
        if ($val !== '' && $val !== '-' && $age < 2592000) return $val;
        if ($val === '-' && $age < 600) return $url;   // échec récent : on réessaie dans 10 min
    }

    [$final, $body] = pf_follow_url($url);
    $resolved = '';
    // Facebook redirige parfois vers /login/?next=<vraie url>
    if (preg_match('#/login#i', (string)parse_url($final, PHP_URL_PATH))) {
        parse_str((string)parse_url($final, PHP_URL_QUERY), $q);
        if (!empty($q['next'])) $final = $q['next'];
    }
    if (preg_match('#^https?://([a-z0-9-]+\.)*facebook\.com/#i', $final)
        && !preg_match('#/share/(v|r|p)/#i', $final) && !preg_match('#/login#i', $final)) {
        $resolved = pf_fb_clean($final);
    }
    // Sinon : balise og:url de la page
    if ($resolved === '' && $body !== '' && preg_match('#<meta[^>]+property=["\']og:url["\'][^>]+content=["\']([^"\']+)["\']#i', $body, $m)) {
        $og = html_entity_decode($m[1], ENT_QUOTES);
        if (preg_match('#^https?://([a-z0-9-]+\.)*facebook\.com/#i', $og) && !preg_match('#/share/(v|r|p)/#i', $og)) {
            $resolved = pf_fb_clean($og);
        }
    }
    @file_put_contents($cache, $resolved !== '' ? $resolved : '-');
    return $resolved !== '' ? $resolved : $url;
}
}

/* Résout un lien TikTok (vidéo, lien court vm./vt./tiktok.com/t/) vers [identifiant, lien propre]. Mis en cache 30 jours. */
if (!function_exists('pf_tt_resolve')) {
function pf_tt_resolve($url) {
    $full = '#tiktok\.com/(?:@([^/?\#]*)/(?:video|photo)/|embed/v2/|player/v1/|v/)(\d{8,})#i';
    if (preg_match($full, $url, $m)) {
        $id = $m[2]; $user = $m[1] ?? '';
        return [$id, 'https://www.tiktok.com/@' . $user . '/video/' . $id];
    }
    $host = strtolower(parse_url($url, PHP_URL_HOST) ?: '');
    $path = parse_url($url, PHP_URL_PATH) ?: '/';
    $short = preg_match('#^(vm|vt)\.tiktok\.com$#', $host) || (preg_match('#(^|\.)tiktok\.com$#', $host) && preg_match('#^/t/#', $path));
    if (!$short) return ['', $url];

    $cache = sys_get_temp_dir() . '/pf_ttres_' . md5($url) . '.txt';
    if (is_file($cache)) {
        $age = time() - (int)@filemtime($cache);
        $val = (string)@file_get_contents($cache);
        if ($val !== '' && $val !== '-' && $age < 2592000) { $a = explode('|', $val, 2); if (count($a) === 2) return $a; }
        if ($val === '-' && $age < 600) return ['', $url];
    }
    [$final] = pf_follow_url($url);
    if (preg_match($full, (string)$final, $m)) {
        $id = $m[2]; $user = $m[1] ?? '';
        $clean = 'https://www.tiktok.com/@' . $user . '/video/' . $id;
        @file_put_contents($cache, $id . '|' . $clean);
        return [$id, $clean];
    }
    @file_put_contents($cache, '-');
    return ['', $url];
}
}

if (!function_exists('pf_video_info')) {
function pf_video_info($url) {
    $url = trim((string)$url);
    if ($url === '') return null;
    $u = $url;
    if (preg_match('#^uploads/#i', $u)) $u = '/' . $u;
    if (strpos($u, '//') === 0) $u = 'https:' . $u;
    elseif ($u[0] !== '/' && !preg_match('#^https?://#i', $u)) $u = 'https://' . $u;
    $o = ['type'=>'iframe','platform'=>'autre','src'=>$u,'thumb'=>'','vertical'=>false,'facade'=>false,'url'=>$u];

    // Fichier uploadé / lien direct
    if ($u[0] === '/' || preg_match('#\.(mp4|webm|ogg|mov|m4v)(\?.*)?$#i', $u)) {
        $o['type'] = 'video'; $o['platform'] = 'fichier'; return $o;
    }
    // YouTube
    if (preg_match('#(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^\#]*&)?v=|shorts/|embed/|live/))([A-Za-z0-9_-]{11})#i', $u, $m)) {
        $o['platform'] = 'youtube';
        $o['vertical'] = (bool)preg_match('#youtube\.com/shorts/#i', $u);   // Shorts : format portrait
        $o['src']      = 'https://www.youtube.com/embed/' . $m[1] . '?rel=0';
        $o['thumb']    = 'https://img.youtube.com/vi/' . $m[1] . '/hqdefault.jpg';
        $o['facade']   = true;
        return $o;
    }
    // Vimeo
    if (preg_match('#vimeo\.com/(?:.*?/)?(\d{5,})#i', $u, $m)) {
        $o['platform'] = 'vimeo';
        $o['src']      = 'https://player.vimeo.com/video/' . $m[1];
        $o['thumb']    = 'https://vumbnail.com/' . $m[1] . '.jpg';
        $o['facade']   = true;
        return $o;
    }
    // Dailymotion
    if (preg_match('#dailymotion\.com/video/([a-zA-Z0-9]+)#i', $u, $m)) {
        $o['platform'] = 'dailymotion';
        $o['src']      = 'https://www.dailymotion.com/embed/video/' . $m[1];
        $o['thumb']    = 'https://www.dailymotion.com/thumbnail/video/' . $m[1];
        $o['facade']   = true;
        return $o;
    }
    // Instagram (post, reel, tv)
    if (preg_match('#instagram\.com/(?:[^/?\#]+/)?(p|reels?|tv)/([A-Za-z0-9_-]+)#i', $u, $m)) {
        $kind = strtolower($m[1]) === 'reels' ? 'reel' : strtolower($m[1]);
        $o['platform'] = 'instagram';
        $o['url']      = 'https://www.instagram.com/' . $kind . '/' . $m[2] . '/';
        $o['src']      = $o['url'] . 'embed/';
        $o['vertical'] = true;
        return $o;
    }
    // Facebook (vidéos, reels, watch, fb.watch, liens de partage /share/v/ /share/r/)
    if (preg_match('#^https?://([a-z0-9-]+\.)*(facebook\.com|fb\.watch|fb\.com)/#i', $u)) {
        $real = pf_fb_resolve($u);
        $o['platform'] = 'facebook';
        $o['url']      = $real;
        $o['src']      = 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode($real) . '&show_text=false&t=0';
        $o['vertical'] = (bool)preg_match('#/reels?/#i', $real);
        return $o;
    }
    // TikTok (vidéo, lien court vm./vt.)
    if (preg_match('#^https?://([a-z0-9-]+\.)*tiktok\.com/#i', $u)) {
        [$ttId, $ttUrl] = pf_tt_resolve($u);
        $o['platform'] = 'tiktok';
        $o['vertical'] = true;
        $o['url']      = $ttUrl;
        if ($ttId !== '') {
            $o['src'] = 'https://www.tiktok.com/player/v1/' . $ttId . '?rel=0&description=0';
            $o['facade'] = true;
        } else {
            $o['src'] = '';   // lien court non résolu : on propose d'ouvrir TikTok
        }
        return $o;
    }
    // Google Drive
    if (preg_match('#drive\.google\.com/(?:file/d/|open\?id=|uc\?(?:[^\#]*&)?id=)([A-Za-z0-9_-]+)#i', $u, $m)
        || preg_match('#docs\.google\.com/file/d/([A-Za-z0-9_-]+)#i', $u, $m)) {
        $o['platform'] = 'drive';
        $o['src']      = 'https://drive.google.com/file/d/' . $m[1] . '/preview';
        $o['thumb']    = 'https://drive.google.com/thumbnail?id=' . $m[1] . '&sz=w1000';
        $o['facade']   = true;
        return $o;
    }
    return $o;
}
}

/* Nom lisible de la plateforme (pour le lien "Ouvrir sur ..."). */
if (!function_exists('pf_video_platform_label')) {
function pf_video_platform_label($platform) {
    $l = ['facebook'=>'Facebook','instagram'=>'Instagram','tiktok'=>'TikTok','drive'=>'Google Drive','youtube'=>'YouTube','vimeo'=>'Vimeo','dailymotion'=>'Dailymotion'];
    return $l[$platform] ?? '';
}
}

/* URL à transmettre aux scripts JS (popup vidéo) : lien Facebook résolu, sinon lien d'origine. */
if (!function_exists('pf_video_url')) {
function pf_video_url($url) {
    $i = pf_video_info($url);
    if (!$i) return '';
    return $i['type'] === 'video' ? trim((string)$url) : $i['url'];
}
}

/* GET léger (corps limité) avec un user-agent donné. Budget global de 5 s par requête de page pour ne jamais bloquer l'affichage. */
if (!function_exists('pf_http_get_small')) {
function pf_http_get_small($url, $ua, $timeout = 3, $maxBytes = 200000) {
    static $spent = 0.0;
    if ($spent > 5.0) return '';
    $t0 = microtime(true);
    $r = pf_safe_fetch($url, $timeout, $maxBytes, $ua, ['Accept-Language: fr,en;q=0.8'], 4);
    $spent += microtime(true) - $t0;
    return $r['body'];
}
}

/*
 * Miniature d'une vidéo.
 *  - YouTube / Vimeo / Dailymotion / Drive : miniature connue (pf_video_info()['thumb']).
 *  - TikTok : oEmbed officiel (sans clé).
 *  - Facebook / Instagram : balise og:image de la page publique (si la plateforme la fournit).
 * Résultat mis en cache (3 jours si trouvé — les liens des CDN expirent — 10 min si échec). '' si introuvable :
 * la carte affichera alors un aperçu léger de la vidéo elle-même (iframe non cliquable) à la place.
 */
if (!function_exists('pf_video_thumb')) {
/** Adresse de la miniature, copiée et gardée par notre site (D-128) : l'affichage de la page n'attend aucun autre site. */
function pf_video_thumb($info) {
    return \App\Services\MiniatureVideo::adresse($info ?: null);
}
}
if (!function_exists('pf_video_thumb_source')) {
function pf_video_thumb_source($info) {
    if (!$info) return '';
    if (!empty($info['thumb'])) return $info['thumb'];
    $pf = $info['platform'] ?? '';
    if (!in_array($pf, ['tiktok', 'facebook', 'instagram'], true)) return '';
    $page = (string)($info['url'] ?? '');
    if ($page === '' || !preg_match('#^https?://#i', $page)) return '';

    $cache = sys_get_temp_dir() . '/pf_thumb_' . md5($pf . '|' . $page) . '.txt';
    if (is_file($cache)) {
        $age = time() - (int)@filemtime($cache);
        $val = (string)@file_get_contents($cache);
        if ($val !== '' && $val !== '-' && $age < 259200) return $val;
        if ($val === '-' && $age < 600) return '';
    }

    $thumb = '';
    if ($pf === 'tiktok') {
        $json = pf_http_get_small('https://www.tiktok.com/oembed?url=' . rawurlencode($page), 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/124.0 Safari/537.36');
        $d = $json !== '' ? json_decode($json, true) : null;
        if (is_array($d) && !empty($d['thumbnail_url'])) $thumb = (string)$d['thumbnail_url'];
    } else {
        $html = pf_http_get_small($page, 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)');
        if ($html !== '' && (preg_match('#<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']#i', $html, $m)
            || preg_match('#<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']#i', $html, $m))) {
            $thumb = html_entity_decode($m[1], ENT_QUOTES);
        }
    }
    if (!preg_match('#^https://#i', $thumb)) $thumb = '';
    @file_put_contents($cache, $thumb !== '' ? $thumb : '-');
    return $thumb;
}
}
