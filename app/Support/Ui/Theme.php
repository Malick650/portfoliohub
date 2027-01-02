<?php

namespace App\Support\Ui;

/**
 * Thème des deux panneaux (utilisateur et administration) : Système (par défaut), Clair ou Sombre.
 *
 * - Le choix est gardé dans le cookie « ph_theme » (system | light | dark, un an, tout le site) : il vaut pour les deux panneaux
 *   et s'applique sans rechargement (D-009).
 * - head() pose data-theme="light|dark" sur <html> le plus tôt possible ; « system » suit le réglage de l'appareil, en direct.
 * - Les couleurs sombres sont dans public/css/ph-theme.css (variables communes des pages, menu, champs de formulaire).
 * - picker() : le sélecteur affiché dans les deux pages Paramètres.
 * Les pages publiques et les modèles de CV / portfolio ne sont pas concernés.
 */
final class Theme
{
    private static bool $headDone = false;

    public static function head(): string
    {
        if (self::$headDone) {
            return '';
        }
        self::$headDone = true;
        $base = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
        $v = (int) @filemtime(public_path('css/ph-theme.css'));

        return '<link rel="stylesheet" href="'.$base.'/css/ph-theme.css?v='.$v.'">'
            .'<link rel="stylesheet" href="'.$base.'/css/ph-chat.css?v='.(int) @filemtime(public_path('css/ph-chat.css')).'">'
            .'<script src="'.$base.'/js/ph-chat.js?v='.(int) @filemtime(public_path('js/ph-chat.js')).'"></script>'
            .'<link rel="stylesheet" href="'.$base.'/css/ph-cards.css?v='.(int) @filemtime(public_path('css/ph-cards.css')).'">'
            .'<link rel="stylesheet" href="'.$base.'/css/ph-filtres.css?v='.(int) @filemtime(public_path('css/ph-filtres.css')).'">'
            .'<link rel="stylesheet" href="'.$base.'/css/ph-onglets.css?v='.(int) @filemtime(public_path('css/ph-onglets.css')).'">'
            .'<link rel="stylesheet" href="'.$base.'/css/ph-mobile.css?v='.(int) @filemtime(public_path('css/ph-mobile.css')).'">'
            .'<link rel="stylesheet" href="'.$base.'/css/ph-polices.css?v='.(int) @filemtime(public_path('css/ph-polices.css')).'">'
            .'<script src="'.$base.'/js/ph-cartes.js?v='.(int) @filemtime(public_path('js/ph-cartes.js')).'"></script>'
            .'<script defer src="'.$base.'/js/ph-filtres.js?v='.(int) @filemtime(public_path('js/ph-filtres.js')).'"></script>'
            .'<link rel="stylesheet" href="'.$base.'/css/ph-flyout.css?v='.(int) @filemtime(public_path('css/ph-flyout.css')).'">'
            .'<script src="'.$base.'/js/ph-flyout.js?v='.(int) @filemtime(public_path('js/ph-flyout.js')).'"></script>'
            .'<script>(function(){var d=document.documentElement,m=window.matchMedia?matchMedia("(prefers-color-scheme: dark)"):null;'
            .'function pref(){var c=document.cookie.match(/(?:^|; )ph_theme=(light|dark|system)/);return c?c[1]:"system";}'
            .'function apply(){var p=pref();d.setAttribute("data-theme",p==="dark"||(p==="system"&&m&&m.matches)?"dark":"light");d.setAttribute("data-theme-pref",p);}'
            .'apply();if(m){if(m.addEventListener){m.addEventListener("change",apply);}else if(m.addListener){m.addListener(apply);}}'
            .'window.phTheme={get:pref,set:function(p){if(!/^(light|dark|system)$/.test(p)){return;}'
            .'document.cookie="ph_theme="+p+";path=/;max-age=31536000;samesite=lax";apply();'
            .'try{document.dispatchEvent(new CustomEvent("ph:theme",{detail:p}));}catch(e){}}};})();</script>';
    }

    /** Sélecteur Système / Clair / Sombre (pages Paramètres). Annonce le changement par la notification de la page (showToast). */
    public static function picker(bool $icons = true): string
    {
        $ic = [
            'system' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
            'light' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>',
            'dark' => '<path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>',
        ];
        $opts = ['system' => ['Système', 'Suit le réglage de votre appareil'], 'light' => ['Clair', 'Toujours en clair'], 'dark' => ['Sombre', 'Toujours en sombre']];
        $html = '<div class="ph-theme-pick" role="radiogroup" aria-label="Thème">';
        foreach ($opts as $k => [$label, $sub]) {
            $html .= '<button type="button" class="ph-theme-opt" role="radio" aria-checked="false" data-theme-opt="'.$k.'">'
                .($icons ? '<svg viewBox="0 0 24 24" aria-hidden="true">'.$ic[$k].'</svg>' : '').'<span><b>'.$label.'</b><small>'.$sub.'</small></span></button>';
        }
        $html .= '</div>';

        return $html.'<style>'
            .'.ph-theme-pick{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}'
            .'.ph-theme-opt{display:flex;align-items:center;gap:10px;padding:12px;border:1.5px solid var(--border-card,rgba(0,0,0,.1));border-radius:8px;background:var(--surface,#fff);color:var(--text,#1f2430);font:inherit;text-align:left;cursor:pointer}'
            .'.ph-theme-opt:hover{border-color:var(--accent,#667eea)}'
            .'.ph-theme-opt[aria-checked=true]{border-color:var(--accent,#667eea);background:var(--grad-soft,rgba(102,126,234,.09))}'
            .'.ph-theme-opt svg{width:20px;height:20px;flex-shrink:0;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}'
            .'.ph-theme-opt b{display:block;font-size:.9375rem;font-weight:600}'
            .'.ph-theme-opt small{display:block;font-size:.875rem;color:var(--text-3,#6b7280);margin-top:2px;line-height:1.35}'
            .'@media(max-width:560px){.ph-theme-pick{grid-template-columns:1fr}}'
            .'</style><script>(function(){var labels={system:"Système",light:"Clair",dark:"Sombre"};'
            .'function paint(){var p=window.phTheme?phTheme.get():"system";document.querySelectorAll("[data-theme-opt]").forEach(function(b){b.setAttribute("aria-checked",b.getAttribute("data-theme-opt")===p?"true":"false");});}'
            .'document.addEventListener("click",function(e){var b=e.target.closest("[data-theme-opt]");if(!b||!window.phTheme){return;}var p=b.getAttribute("data-theme-opt");'
            .'if(p===phTheme.get()){return;}phTheme.set(p);paint();if(typeof showToast==="function"){showToast("Thème : "+labels[p],"success");}});'
            .'paint();})();</script>';
    }
}
