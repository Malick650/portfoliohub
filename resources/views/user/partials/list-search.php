<?php
/**
 * Barre de recherche commune aux pages « Mes CV », « Mes lettres » et « Mes portfolios ».
 * Elle est posée AVANT la zone data-live (le rafraîchissement en direct ne la remplace donc pas) et reste collée sous la barre du haut
 * au défilement (mise en forme : public/css/cv-list.css, comportement : public/js/list-search.js).
 * Variables : $__lsPlaceholder (texte du champ). La recherche porte sur l'attribut data-name de chaque élément de liste.
 */
$__lsBase = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
$__lsPh = htmlspecialchars((string) ($__lsPlaceholder ?? 'Rechercher par nom…'), ENT_QUOTES, 'UTF-8');
$__lsJs = function_exists('public_path') ? (@filemtime(public_path('js/list-search.js')) ?: 1) : 1;
?>
<div class="cvl-search" data-list-search>
 <label class="cvl-search-box">
  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
  <input type="search" class="cvl-search-input" placeholder="<?= $__lsPh ?>" aria-label="<?= $__lsPh ?>" autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="search">
  <button type="button" class="cvl-search-clear" hidden aria-label="Effacer la recherche">&times;</button>
 </label>
 <span class="cvl-search-count" aria-live="polite"></span>
</div>
<p class="cvl-search-none" hidden>Aucun résultat. Essayez un autre nom.</p>
<script src="<?= $__lsBase ?>/js/list-search.js?v=<?= $__lsJs ?>" defer></script>
