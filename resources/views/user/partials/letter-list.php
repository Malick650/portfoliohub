<?php
/**
 * PAGE « LETTRES DE MOTIVATION » — composant liste (utilisé par resources/views/user/lettres.php ; testé seul par tests/cv-studio/e2e/render_letterlist.php)
 * ─────────────────────────────────────────────────────────────────────────────────────────────────────────────
 * MÊME STRUCTURE QUE « MES CV » (resources/views/user/partials/cv-list.php) et mêmes classes `cvl-*` (13/12/2026) : les deux listes s'affichent
 * et se manipulent de la même façon. Trois présentations au choix (classe `cvl-mode-*` posée sur <body>, choix mémorisé dans localStorage
 * `ph_letter_view`) :
 *   • cards  « Cartes »  : haut de la vraie lettre, nom, poste visé, date, boutons Modifier · Voir · Partager · ⋮ (par défaut) ;
 *   • tiles  « Grille »  : fond gris, la vraie lettre en feuille A4 miniature, ⋮ sur la feuille, Modifier / Voir au survol ;
 *   • rows   « Liste »   : une ligne par lettre, boutons à droite (téléphone : Modifier et ⋮).
 * Les crochets `ll-*` (ll-item, ll-sheet, data-ll-act…) servent au comportement : public/js/letter/letter-list.js.
 * Styles : public/css/cv-list.css (commun) + public/css/letter-list.css (vignette de la vraie lettre, fenêtres propres aux lettres).
 *
 * Variables : $userLetters (lignes de LetterService::summary), $sharedLetters (idem + access, owner_fullname), $letterMax, $limitReached.
 * Constante : BASE_PATH.
 *
 * Sécurité : toute valeur issue de la base passe par $__e() (htmlspecialchars) ; les adresses sont construites ici avec des identifiants entiers ;
 * les vignettes sont des cadres de même origine sans script (sandbox="allow-same-origin").
 */
$__b = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
$__e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

/* Icônes : les mêmes que la liste des CV */
$__i = [
    'doc'   => '<path d="M4 4h16v16H4z"/><polyline points="22,6 12,13 2,6"/>',
    'edit'  => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4z"/>',
    'eye'   => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/>',
    'plus'  => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
    'users' => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>',
    'cards' => '<rect x="3" y="4" width="8" height="16" rx="2"/><rect x="13" y="4" width="8" height="16" rx="2"/>',
    'tiles' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
    'rows'  => '<line x1="9" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="9" y1="18" x2="21" y2="18"/><circle cx="4.5" cy="6" r=".8"/><circle cx="4.5" cy="12" r=".8"/><circle cx="4.5" cy="18" r=".8"/>',
];
$__svg = static fn (string $n, int $s = 18): string => '<svg viewBox="0 0 24 24" width="' . $s . '" height="' . $s . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($__i[$n] ?? '') . '</svg>';
$__more = '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false"><circle cx="12" cy="5" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="12" cy="19" r="1.7"/></svg>';

/** « Modifié il y a 12 minutes » (mis à jour toutes les minutes par letter-list.js à partir de l'attribut datetime). */
$__ago = static function (array $r): array {
    $t = strtotime((string) ($r['updated_at'] ?? $r['created_at'] ?? ''));
    if (! $t) {
        return ['', ''];
    }
    $d = max(0, time() - $t);
    if ($d < 60) { $txt = 'il y a quelques secondes'; }
    elseif ($d < 3600) { $n = (int) floor($d / 60); $txt = 'il y a ' . ($n <= 1 ? 'une minute' : $n . ' minutes'); }
    elseif ($d < 86400) { $n = (int) floor($d / 3600); $txt = 'il y a ' . ($n <= 1 ? 'une heure' : $n . ' heures'); }
    elseif ($d < 86400 * 30) { $n = (int) floor($d / 86400); $txt = 'il y a ' . ($n <= 1 ? 'un jour' : $n . ' jours'); }
    else { $txt = 'le ' . \App\Support\Heure::date('d/m/Y', $t); }

    return ['Modifié ' . $txt, date('c', $t)];
};
/** Sous-titre : poste visé · entreprise (comme le métier sous le nom d'un CV). */
$__job = static function (array $r): string {
    $p = trim((string) ($r['poste'] ?? ''));
    $c = trim((string) ($r['entreprise'] ?? ''));
    $s = implode(' · ', array_values(array_filter([$p, $c], static fn ($v) => $v !== '')));

    return $s !== '' ? $s : 'Lettre de motivation';
};
/** Vignette : la vraie lettre (aperçu sans repères grisés), réduite par letter-list.js à la largeur de sa zone. */
$__thumb = static function (int $id, array $r) use ($__b, $__e): string {
    $letter = (($r['page'] ?? 'a4') === 'letter');

    return '<span class="ll-sheet" data-pw="' . ($letter ? 816 : 794) . '" data-ph="' . ($letter ? 1056 : 1123) . '" aria-hidden="true">'
        . '<iframe class="ll-frame" src="' . $__e($__b . '/utilisateur/lettres/' . $id . '/preview?thumb=1') . '" loading="lazy" tabindex="-1" sandbox="allow-same-origin" referrerpolicy="no-referrer" title=""></iframe></span>';
};
?>
<?php $__lsPlaceholder = 'Rechercher une lettre par nom…'; include resource_path('views/user/partials/list-search.php'); ?>
<section class="cvl ll" data-live="letterList" aria-label="Mes lettres de motivation">
<script>try{var __m=localStorage.getItem('ph_letter_view');__m={cards:'cards',tiles:'tiles',rows:'rows'}[__m]||'tiles';document.body.classList.add('cvl-mode-'+__m);}catch(e){document.body.classList.add('cvl-mode-tiles');}</script>
 <div class="cvl-head">
  <div class="cvl-head-txt">
   <h2 class="cvl-title"><?= $__svg('doc', 20) ?> <span class="cvl-count"><?= count($userLetters ?? []) ?></span> <span><?= count($userLetters ?? []) > 1 ? 'Lettres' : 'Lettre' ?></span></h2>
   <p class="cvl-sub">Gérez et modifiez vos lettres de motivation</p>
  </div>
  <div class="cvl-tools">
   <div class="cvl-switch ll-switch" role="group" aria-label="Affichage de la liste">
    <button type="button" data-view="cards" aria-pressed="false" title="Cartes"><?= $__svg('cards', 17) ?><span>Cartes</span></button>
    <button type="button" data-view="tiles" aria-pressed="true" title="Grille"><?= $__svg('tiles', 17) ?><span>Grille</span></button>
    <button type="button" data-view="rows" aria-pressed="false" title="Liste"><?= $__svg('rows', 17) ?><span>Liste</span></button>
   </div>
   <?php if (empty($limitReached)): ?>
   <button type="button" class="phb phb--primary phb--sm cvl-head-new" data-ll-act="new"><?= $__svg('plus', 16) ?> <span>Nouvelle lettre</span></button>
   <?php endif; ?>
  </div>
 </div>

 <ul class="cvl-grid" role="list">
  <?php if (empty($limitReached)): ?>
  <li class="cvl-item cvl-item--new ll-item--new">
   <button type="button" class="cvl-new" data-ll-act="new">
    <span class="cvl-new-ico"><?= $__svg('plus', 26) ?></span>
    <span class="cvl-new-txt"><strong>Créer une nouvelle lettre</strong><small>L'assistant peut la rédiger à partir de votre CV</small></span>
   </button>
  </li>
  <?php endif; ?>

  <?php if (empty($userLetters)): ?>
  <li class="cvl-empty ll-empty">Aucune lettre pour le moment. Créez la première : l'assistant peut la rédiger à partir de votre CV et de l'offre visée.</li>
  <?php else: foreach ($userLetters as $__r):
      $__id = (int) $__r['id'];
      $__nm = (string) $__r['doc_name'];
      $__edit = $__b . '/utilisateur/lettres/' . $__id . '/edit';
      $__view = $__b . '/utilisateur/lettres/' . $__id . '/preview';
      $__print = $__b . '/utilisateur/lettres/' . $__id . '/print';
      [$__agoTxt, $__agoIso] = $__ago($__r);
  ?>
  <li class="cvl-item ll-item" data-lt-id="<?= $__id ?>" data-name="<?= $__e($__nm) ?>" data-edit="<?= $__e($__edit) ?>" data-view="<?= $__e($__view) ?>" data-print="<?= in_array((int) $__id, $lettresBrouillon ?? [], true) ? '' : $__e($__print) ?>" data-can-dup="<?= empty($limitReached) ? '1' : '0' ?>">
   <div class="cvl-media ll-media"><span class="ll-open"><?= $__thumb($__id, $__r) ?></span></div>
   <div class="cvl-body">
    <h3 class="cvl-name ll-name"><a href="<?= $__e($__edit) ?>" title="<?= $__e($__nm) ?>"><?= $__e($__nm) ?></a></h3>
    <p class="cvl-job"><?= $__e($__job($__r)) ?></p>
    <?php if ($__agoTxt !== ''): ?><p class="cvl-meta"><span class="cvl-date"><time datetime="<?= $__e($__agoIso) ?>"><?= $__e($__agoTxt) ?></time></span></p><?php endif; ?>
   </div>
   <div class="cvl-actions">
    <a class="phb phb--primary phb--sm cvl-act-edit" href="<?= $__e($__edit) ?>"><?= $__svg('edit', 15) ?> <span>Modifier</span></a>
    <button type="button" class="phb phb--soft phb--sm cvl-act-view" data-ll-act="view"><?= $__svg('eye', 15) ?> <span>Voir</span></button>
    <button type="button" class="phb phb--line phb--sm phb--icon cvl-act-share" data-ll-act="share" title="Partager" aria-label="Partager <?= $__e($__nm) ?>"><?= $__svg('share', 16) ?></button>
    <button type="button" class="phb phb--line phb--sm phb--icon cvl-act-more" data-ll-act="menu" title="Plus d’actions" aria-label="Plus d’actions pour <?= $__e($__nm) ?>" aria-haspopup="menu" aria-expanded="false"><?= $__more ?></button>
   </div>
  </li>
  <?php endforeach; endif; ?>
 </ul>
</section>

<?php if (! empty($sharedLetters)): ?>
<section class="cvl cvl--shared ll ll--shared" data-live="letterShared" aria-label="Lettres partagées avec moi">
 <div class="cvl-head">
  <div class="cvl-head-txt">
   <h2 class="cvl-title"><?= $__svg('users', 20) ?> <span>Partagées avec moi</span> <span class="cvl-count"><?= count($sharedLetters) ?></span></h2>
  </div>
 </div>
 <ul class="cvl-grid" role="list">
  <?php foreach ($sharedLetters as $__r):
      $__id = (int) $__r['id'];
      $__nm = (string) $__r['doc_name'];
      $__canEdit = ($__r['access'] ?? 'view') === 'edit';
      $__edit = $__b . '/utilisateur/lettres/' . $__id . '/edit';
      $__view = $__b . '/utilisateur/lettres/' . $__id . '/preview';
      $__print = $__b . '/utilisateur/lettres/' . $__id . '/print';
      [$__agoTxt, $__agoIso] = $__ago($__r);
      $__rights = $__canEdit ? 'Modification' : 'Lecture seule';
  ?>
  <li class="cvl-item cvl-item--shared ll-item ll-item--shared" data-lt-id="<?= $__id ?>" data-name="<?= $__e($__nm) ?>" data-shared="1" data-edit="<?= $__canEdit ? $__e($__edit) : '' ?>" data-view="<?= $__e($__view) ?>" data-print="<?= in_array((int) $__id, $lettresBrouillon ?? [], true) ? '' : $__e($__print) ?>">
   <div class="cvl-media ll-media"><span class="ll-open"><?= $__thumb($__id, $__r) ?></span></div>
   <div class="cvl-body">
    <h3 class="cvl-name ll-name"><?php if ($__canEdit): ?><a href="<?= $__e($__edit) ?>" title="<?= $__e($__nm) ?>"><?= $__e($__nm) ?></a><?php else: ?><a href="<?= $__e($__view) ?>" data-ll-act="view" title="<?= $__e($__nm) ?>"><?= $__e($__nm) ?></a><?php endif; ?></h3>
    <p class="cvl-job">Par <?= $__e($__r['owner_fullname'] ?? 'un utilisateur') ?></p>
    <p class="cvl-meta"><span class="cvl-status is-pub"><?= $__e($__rights) ?></span><?php if ($__agoTxt !== ''): ?><span class="cvl-date"><time datetime="<?= $__e($__agoIso) ?>"><?= $__e($__agoTxt) ?></time></span><?php endif; ?></p>
   </div>
   <div class="cvl-actions">
    <?php if ($__canEdit): ?>
    <a class="phb phb--primary phb--sm cvl-act-edit" href="<?= $__e($__edit) ?>"><?= $__svg('edit', 15) ?> <span>Modifier</span></a>
    <?php endif; ?>
    <button type="button" class="phb phb--soft phb--sm cvl-act-view" data-ll-act="view"><?= $__svg('eye', 15) ?> <span>Aperçu</span></button>
    <button type="button" class="phb phb--line phb--sm phb--icon cvl-act-more" data-ll-act="menu" title="Plus d’actions" aria-label="Plus d’actions pour <?= $__e($__nm) ?>" aria-haspopup="menu" aria-expanded="false"><?= $__more ?></button>
   </div>
  </li>
  <?php endforeach; ?>
 </ul>
</section>
<?php endif; ?>
