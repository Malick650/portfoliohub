<?php

/** Couleurs d'un modèle (aperçus des cartes de l'éditeur) — lues dans la vue du modèle. */
if (! function_exists('extractTemplateColors')) {
    function extractTemplateColors(string $filePath): array
    {
        $slugPalettes = [
            'orange' => ['primary' => '#f97316', 'secondary' => '#ea580c', 'heroBg' => 'linear-gradient(135deg,#f97316,#ea580c)', 'pillBg' => 'rgba(249,115,22,.1)', 'bodyBg' => '#fff7ed', 'cardBg' => '#ffffff'],
            'rouge' => ['primary' => '#ef4444', 'secondary' => '#dc2626', 'heroBg' => 'linear-gradient(135deg,#ef4444,#b91c1c)', 'pillBg' => 'rgba(239,68,68,.1)', 'bodyBg' => '#fff5f5', 'cardBg' => '#ffffff'],
            'marron' => ['primary' => '#92400e', 'secondary' => '#78350f', 'heroBg' => 'linear-gradient(135deg,#92400e,#b45309)', 'pillBg' => 'rgba(146,64,14,.1)', 'bodyBg' => '#fffbf5', 'cardBg' => '#ffffff'],
            'sombre' => ['primary' => '#a78bfa', 'secondary' => '#7c3aed', 'heroBg' => 'linear-gradient(135deg,#1a1a2e,#16213e)', 'pillBg' => 'rgba(167,139,250,.15)', 'bodyBg' => '#0f0f23', 'cardBg' => '#1a1a2e'],
            'ras' => ['primary' => '#0ea5e9', 'secondary' => '#0284c7', 'heroBg' => 'linear-gradient(135deg,#0ea5e9,#0284c7)', 'pillBg' => 'rgba(14,165,233,.1)', 'bodyBg' => '#f0f9ff', 'cardBg' => '#ffffff'],
            'side' => ['primary' => '#6b3fa0', 'secondary' => '#4a2b72', 'heroBg' => 'linear-gradient(90deg,#6b3fa0,#a97de0)', 'pillBg' => 'rgba(107,63,160,.1)', 'bodyBg' => '#f7f5f2', 'cardBg' => '#ffffff'],
            'solo' => ['primary' => '#c9a84c', 'secondary' => '#e8c97a', 'heroBg' => 'linear-gradient(135deg,#0a0908,#141210)', 'pillBg' => 'rgba(201,168,76,.12)', 'bodyBg' => '#0a0908', 'cardBg' => '#141210'],
            'clair' => ['primary' => '#c9a84c', 'secondary' => '#e8c97a', 'heroBg' => 'linear-gradient(135deg,#0a0908,#141210)', 'pillBg' => 'rgba(201,168,76,.12)', 'bodyBg' => '#0a0908', 'cardBg' => '#141210'],
        ];
        $defaults = ['primary' => '#667eea', 'secondary' => '#764ba2', 'heroBg' => 'linear-gradient(135deg,#667eea,#764ba2)', 'pillBg' => 'rgba(102,126,234,.1)', 'bodyBg' => '#f4f3ff', 'cardBg' => '#ffffff'];

        $slug = strtolower(preg_replace('/[^a-z0-9_]/i', '', pathinfo($filePath, PATHINFO_FILENAME)));
        $colors = $slugPalettes[$slug] ?? $defaults;

        $view = $slug !== '' ? resource_path('views/portfolio/templates/' . $slug . '.php') : '';
        if ($view !== '' && is_file($view) && ($src = @file_get_contents($view))) {
            $css = '';
            if (preg_match('/:root\s*\{([^}]+)\}/s', $src, $m)) {
                $css = $m[1];
            } elseif (preg_match('/<style[^>]*>(.*?)<\/style>/si', $src, $m)) {
                $css = $m[1];
            }
            $map = ['--primary' => 'primary', '--secondary' => 'secondary', '--grad' => 'heroBg', '--bg' => 'bodyBg', '--card' => 'cardBg',
                '--violet' => 'primary', '--c-gold' => 'primary', '--c-bg' => 'bodyBg', '--c-surface' => 'cardBg', '--grad-gold' => 'heroBg'];
            foreach ($map as $var => $key) {
                if ($css && preg_match('/' . preg_quote($var, '/') . '\s*:\s*([^;]+);/', $css, $m)) {
                    $colors[$key] = trim($m[1]);
                }
            }
        }
        if (preg_match('/#([0-9a-fA-F]{6})/', $colors['primary'], $m)) {
            $colors['pillBg'] = 'rgba(' . hexdec(substr($m[1], 0, 2)) . ',' . hexdec(substr($m[1], 2, 2)) . ',' . hexdec(substr($m[1], 4, 2)) . ',.1)';
        }

        return $colors;
    }
}
if (! function_exists('extractSlug')) {
    function extractSlug(string $fp): string
    {
        return pathinfo($fp, PATHINFO_FILENAME) ?: 'template';
    }
}

if (! function_exists('extractCvTemplateColors')) {
function extractCvTemplateColors(string $slug): array {
 $palettes = [
 'moderne' => ['heroBg' => 'linear-gradient(135deg,#667eea,#764ba2)', 'primary' => '#667eea', 'secondary' => '#764ba2', 'pillBg' => 'rgba(102,126,234,.1)', 'bodyBg' => '#f4f3ff', 'cardBg' => '#ffffff'],
 'classique' => ['heroBg' => 'linear-gradient(135deg,#1a1f36,#2563eb)', 'primary' => '#2563eb', 'secondary' => '#1a1f36', 'pillBg' => 'rgba(37,99,235,.1)', 'bodyBg' => '#f8fafc', 'cardBg' => '#ffffff'],
 'creative' => ['heroBg' => 'linear-gradient(135deg,#f093fb,#f5576c)', 'primary' => '#f5576c', 'secondary' => '#f093fb', 'pillBg' => 'rgba(245,87,108,.1)', 'bodyBg' => '#fff5f5', 'cardBg' => '#ffffff'],
 'minimal' => ['heroBg' => 'linear-gradient(135deg,#0f2027,#203a43,#2c5364)', 'primary' => '#203a43', 'secondary' => '#2c5364', 'pillBg' => 'rgba(32,58,67,.1)', 'bodyBg' => '#f0f4f8', 'cardBg' => '#ffffff'],
 'elegant' => ['heroBg' => 'linear-gradient(135deg,#b79891,#94716b)', 'primary' => '#94716b', 'secondary' => '#b79891', 'pillBg' => 'rgba(148,113,107,.1)', 'bodyBg' => '#fdf8f7', 'cardBg' => '#ffffff'],
 // Nouveaux templates
 'teal' => ['heroBg' => 'linear-gradient(135deg,#0d9488,#0891b2)', 'primary' => '#0d9488', 'secondary' => '#0891b2', 'pillBg' => 'rgba(13,148,136,.1)', 'bodyBg' => '#f0fdfa', 'cardBg' => '#ffffff'],
 'navy' => ['heroBg' => 'linear-gradient(135deg,#1e3a5f,#1e40af)', 'primary' => '#1e3a5f', 'secondary' => '#1e40af', 'pillBg' => 'rgba(30,58,95,.1)', 'bodyBg' => '#eff6ff', 'cardBg' => '#ffffff'],
 'gray' => ['heroBg' => 'linear-gradient(135deg,#374151,#6b7280)', 'primary' => '#374151', 'secondary' => '#6b7280', 'pillBg' => 'rgba(55,65,81,.1)', 'bodyBg' => '#f9fafb', 'cardBg' => '#ffffff'],
 'orange' => ['heroBg' => 'linear-gradient(135deg,#2c3e5a,#1e2d42)', 'primary' => '#2c3e5a', 'secondary' => '#e8a838', 'pillBg' => 'rgba(44,62,90,.1)', 'bodyBg' => '#f7f5f0', 'cardBg' => '#ffffff'],
 'rouge' => ['heroBg' => 'linear-gradient(135deg,#2d3e54,#1c2a3a)', 'primary' => '#2d3e54', 'secondary' => '#2d3e54', 'pillBg' => 'rgba(45,62,84,.1)', 'bodyBg' => '#f4f6f8', 'cardBg' => '#ffffff'],
 'green' => ['heroBg' => 'linear-gradient(135deg,#1a2744,#101c36)', 'primary' => '#1a2744', 'secondary' => '#4a90a4', 'pillBg' => 'rgba(26,39,68,.1)', 'bodyBg' => '#f0f4fa', 'cardBg' => '#ffffff'],
 'twocol' => ['heroBg' => 'linear-gradient(135deg,#0f766e,#0d9488)', 'primary' => '#0f766e', 'secondary' => '#0d9488', 'pillBg' => 'rgba(15,118,110,.1)', 'bodyBg' => '#f0fdfa', 'cardBg' => '#ffffff'],
 'gris' => ['heroBg' => 'linear-gradient(135deg,#374151,#6b7280)', 'primary' => '#374151', 'secondary' => '#6b7280', 'pillBg' => 'rgba(55,65,81,.1)', 'bodyBg' => '#f9fafb', 'cardBg' => '#ffffff'],
 'vert' => ['heroBg' => 'linear-gradient(135deg,#15803d,#16a34a)', 'primary' => '#15803d', 'secondary' => '#16a34a', 'pillBg' => 'rgba(21,128,61,.1)', 'bodyBg' => '#f0fdf4', 'cardBg' => '#ffffff'],
 ];
 // Correspondance exacte d'abord (slug complet contient la clé)
 foreach ($palettes as $key => $p) {
 if (stripos($slug, $key) !== false) return $p;
 }
 return ['heroBg' => 'linear-gradient(135deg,#667eea,#764ba2)', 'primary' => '#667eea', 'secondary' => '#764ba2', 'pillBg' => 'rgba(102,126,234,.1)', 'bodyBg' => '#f4f3ff', 'cardBg' => '#ffffff'];
}
}

if (! function_exists('timeAgo')) {
function timeAgo(string $datetime): string {
 $diff = time() - strtotime($datetime);
 if ($diff < 60) return 'À l\'instant';
 if ($diff < 3600) return 'Il y a ' . floor($diff / 60) . ' min';
 if ($diff < 86400) return 'Il y a ' . floor($diff / 3600) . 'h';
 if ($diff < 604800) return 'Il y a ' . floor($diff / 86400) . ' j';
 return \App\Support\Heure::date('d/m/Y', strtotime($datetime));
}
}

if (! function_exists('timeAgo2')) {
function timeAgo2(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)      return 'À l\'instant';
    if ($diff < 3600)    return 'Il y a ' . floor($diff / 60) . ' min';
    if ($diff < 86400)   return 'Il y a ' . floor($diff / 3600) . 'h';
    if ($diff < 604800)  return 'Il y a ' . floor($diff / 86400) . ' j';
    if ($diff < 2592000) return 'Il y a ' . floor($diff / 604800) . ' sem';
    return \App\Support\Heure::date('d/m/Y', strtotime($datetime));
}
}

if (! function_exists('formatTime')) {
function formatTime(string $datetime): string {
    $ts   = strtotime($datetime);
    $diff = time() - $ts;
    if ($diff < 60)     return 'À l\'instant';
    if ($diff < 3600)   return 'Il y a ' . floor($diff / 60) . ' min';
    if ($diff < 86400)  return 'Il y a ' . floor($diff / 3600) . 'h';
    if ($diff < 172800) return 'Hier à ' . \App\Support\Heure::date('H:i', $ts);
    return \App\Support\Heure::date('d/m/Y à H:i', $ts);
}
}
