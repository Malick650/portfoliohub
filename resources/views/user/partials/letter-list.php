<?php
/**
 * PAGE « LETTRES DE MOTIVATION » — composant liste (utilisé par resources/views/user/lettres.php ; testé seul par tests/cv-studio/e2e/render_letterlist.php)
 * ─────────────────────────────────────────────────────────────────────────────────────────────────────────────
 * Page grise, deux présentations (icône « grille » active en bleu / icône « liste »), carte pointillée « Créer une nouvelle lettre de motivation »,
 * puis une carte par lettre : VIGNETTE DE LA VRAIE LETTRE (le même rendu que l'impression, dans un cadre réduit), menu ⋮ en bas à droite de la vignette,
 * titre en gras (tronqué), « Modifié il y a … ». En mode liste : miniature, titre, date, icônes Aperçu · Partager · Télécharger et ⋮.
 * Styles : public/css/letter-list.css (+ cv-list.css pour le menu ⋮ et les fenêtres, communs avec « Mes CV »). Comportement : public/js/letter/letter-list.js.
 *
 * Variables : $userLetters (lignes de LetterService::summary), $sharedLetters (idem + access, owner_fullname), $letterMax, $limitReached.
 * Constante : BASE_PATH.
 *
 * Sécurité : toute valeur issue de la base passe par $__e() (htmlspecialchars) ; les adresses sont construites ici avec des identifiants entiers ;
 * les vignettes sont des cadres de même origine sans script (sandbox="allow-same-origin").
 */
$__b = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
$__e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$__i = [
    'plus'  => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
    'users' => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>',
    'grid'  => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
    'table' => '<rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="9" y1="10" x2="9" y2="20"/>',
    'pen'     => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/>',
    'eye'   => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    'share' => '<path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="16" y1="11" x2="22" y2="11"/>',
    'download' => '<path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
];
$__svg = static fn (string $n, int $s = 18): string => '<svg viewBox="0 0 24 24" width="' . $s . '" height="' . $s . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($__i[$n] ?? '') . '</svg>';
$__more = '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true" focusable="false"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>';

/** « Modifié il y a 12 minutes » (mis à jour toutes les minutes par letter-list.js à partir de l'attribut datetime). */
$__ago = static function (array $r): array {
    $t = strtotime((string) ($r['updated_at'] ?? $r['created_at'] ?? ''));
    if (! $t) {
        return ['', ''];
    }
    $d = max(0, time() - $t);
    $plural = static fn (int $n, string $w): string => $n <= 1 ? 'une ' . $w : $n . ' ' . $w . ($w === 'mois' ? '' : 's');
    if ($d < 60) { $txt = 'il y a quelques secondes'; }
    elseif ($d < 3600) { $n = (int) floor($d / 60); $txt = 'il y a ' . ($n <= 1 ? 'une minute' : $n . ' minutes'); }
    elseif ($d < 86400) { $n = (int) floor($d / 3600); $txt = 'il y a ' . ($n <= 1 ? 'une heure' : $n . ' heures'); }
    elseif ($d < 86400 * 30) { $n = (int) floor($d / 86400); $txt = 'il y a ' . ($n <= 1 ? 'un jour' : $n . ' jours'); }
    else { $txt = 'le ' . date('d/m/Y', $t); }

    return ['Modifié ' . $txt, date('c', $t)];
};
/** Cadre de la vignette : la vraie lettre (aperçu sans repères grisés), réduite par letter-list.js pour tenir dans la carte. */
$__thumb = static function (int $id, array $r) use ($__b, $__e): string {
    $letter = (($r['page'] ?? 'a4') === 'letter');

    return '<span class="ll-sheet" data-pw="' . ($letter ? 816 : 794) . '" data-ph="' . ($letter ? 1056 : 1123) . '" aria-hidden="true">'
        . '<iframe class="ll-frame" src="' . $__e($__b . '/utilisateur/lettres/' . $id . '/preview?thumb=1') . '" loading="lazy" tabindex="-1" sandbox="allow-same-origin" referrerpolicy="no-referrer" title=""></iframe></span>';
};
?>
<section class="ll" data-live="letterList" aria-label="Mes lettres de motivation">
<script>try{var __m=localStorage.getItem('ph_letter_view');__m={tiles:'tiles',rows:'rows'}[__m]||'tiles';document.body.classList.add('ll-mode-'+__m);}catch(e){document.body.classList.add('ll-mode-tiles');}</script>
 <div class="ll-bar">
  <div class="ll-switch" role="group" aria-label="Affichage de la liste">
   <button type="button" data-view="tiles" aria-pressed="true" title="Grille" aria-label="Affichage en grille"><?= $__svg('grid', 18) ?></button>
   <button type="button" data-view="rows" aria-pressed="false" title="Liste" aria-label="Affichage en liste"><?= $__svg('table', 18) ?></button>
  </div>
 </div>

 <ul class="ll-grid" role="list">
  <?php if (empty($limitReached)): ?>
  <li class="ll-item ll-item--new">
   <button type="button" class="ll-new" data-ll-act="new">
    <span class="ll-new-txt">Créer une nouvelle lettre de motivation</span>
    <span class="ll-new-plus"><?= $__svg('plus', 26) ?></span>
   </button>
  </li>
  <?php endif; ?>

  <?php if (empty($userLetters)): ?>
  <li class="ll-empty">Aucune lettre pour le moment. Créez la première : l'assistant peut la rédiger à partir de votre CV et de l'offre visée.</li>
  <?php else: foreach ($userLetters as $__r):
      $__id = (int) $__r['id'];
      $__nm = (string) $__r['doc_name'];
      $__edit = $__b . '/utilisateur/lettres/' . $__id . '/edit';
      $__view = $__b . '/utilisateur/lettres/' . $__id . '/preview';
      $__print = $__b . '/utilisateur/lettres/' . $__id . '/print';
      [$__agoTxt, $__agoIso] = $__ago($__r);
  ?>
  <li class="ll-item" data-lt-id="<?= $__id ?>" data-name="<?= $__e($__nm) ?>" data-edit="<?= $__e($__edit) ?>" data-view="<?= $__e($__view) ?>" data-print="<?= $__e($__print) ?>" data-can-dup="<?= empty($limitReached) ? '1' : '0' ?>">
   <div class="ll-media">
    <a class="ll-open" href="<?= $__e($__edit) ?>" aria-label="Modifier <?= $__e($__nm) ?>"><?= $__thumb($__id, $__r) ?></a>
    <button type="button" class="ll-more" data-ll-act="menu" title="Plus d’actions" aria-label="Plus d’actions pour <?= $__e($__nm) ?>" aria-haspopup="menu" aria-expanded="false"><?= $__more ?></button>
   </div>
   <div class="ll-body">
    <h3 class="ll-name"><a href="<?= $__e($__edit) ?>" title="<?= $__e($__nm) ?>"><?= $__e($__nm) ?></a></h3>
    <?php if ($__agoTxt !== ''): ?><p class="ll-date"><time datetime="<?= $__e($__agoIso) ?>"><?= $__e($__agoTxt) ?></time></p><?php endif; ?>
    <a class="ll-edit" href="<?= $__e($__edit) ?>"><?= $__svg('pen', 15) ?><span>Modifier la lettre</span></a>
   </div>
   <div class="ll-tools">
    <button type="button" class="ll-ic" data-ll-act="view" title="Aperçu" aria-label="Aperçu de <?= $__e($__nm) ?>"><?= $__svg('eye', 18) ?></button>
    <button type="button" class="ll-ic" data-ll-act="share" title="Partager" aria-label="Partager <?= $__e($__nm) ?>"><?= $__svg('share', 18) ?></button>
    <button type="button" class="ll-ic" data-ll-act="download" title="Télécharger" aria-label="Télécharger <?= $__e($__nm) ?>"><?= $__svg('download', 18) ?></button>
    <button type="button" class="ll-ic ll-ic--more" data-ll-act="menu" title="Plus d’actions" aria-label="Plus d’actions pour <?= $__e($__nm) ?>" aria-haspopup="menu" aria-expanded="false"><?= $__more ?></button>
   </div>
  </li>
  <?php endforeach; endif; ?>
 </ul>
</section>

<?php if (! empty($sharedLetters)): ?>
<section class="ll ll--shared" data-live="letterShared" aria-label="Lettres partagées avec moi">
 <h2 class="ll-sub"><?= $__svg('users', 18) ?> <span>Partagées avec moi</span> <span class="ll-count"><?= count($sharedLetters) ?></span></h2>
 <ul class="ll-grid" role="list">
  <?php foreach ($sharedLetters as $__r):
      $__id = (int) $__r['id'];
      $__nm = (string) $__r['doc_name'];
      $__canEdit = ($__r['access'] ?? 'view') === 'edit';
      $__edit = $__b . '/utilisateur/lettres/' . $__id . '/edit';
      $__view = $__b . '/utilisateur/lettres/' . $__id . '/preview';
      $__print = $__b . '/utilisateur/lettres/' . $__id . '/print';
      [$__agoTxt, $__agoIso] = $__ago($__r);
      $__rights = $__canEdit ? 'Modification' : 'Lecture seule';
      $__href = $__canEdit ? $__edit : $__view;
  ?>
  <li class="ll-item ll-item--shared" data-lt-id="<?= $__id ?>" data-name="<?= $__e($__nm) ?>" data-shared="1" data-edit="<?= $__canEdit ? $__e($__edit) : '' ?>" data-view="<?= $__e($__view) ?>" data-print="<?= $__e($__print) ?>">
   <div class="ll-media">
    <a class="ll-open" href="<?= $__e($__href) ?>"<?= $__canEdit ? '' : ' data-ll-act="view"' ?> aria-label="<?= $__canEdit ? 'Modifier ' : 'Voir ' ?><?= $__e($__nm) ?>"><?= $__thumb($__id, $__r) ?></a>
    <button type="button" class="ll-more" data-ll-act="menu" title="Plus d’actions" aria-label="Plus d’actions pour <?= $__e($__nm) ?>" aria-haspopup="menu" aria-expanded="false"><?= $__more ?></button>
   </div>
   <div class="ll-body">
    <h3 class="ll-name"><a href="<?= $__e($__href) ?>"<?= $__canEdit ? '' : ' data-ll-act="view"' ?> title="<?= $__e($__nm) ?>"><?= $__e($__nm) ?></a></h3>
    <p class="ll-date"><?= $__e($__rights) ?> · par <?= $__e($__r['owner_fullname'] ?? 'un utilisateur') ?><?php if ($__agoTxt !== ''): ?> · <time datetime="<?= $__e($__agoIso) ?>"><?= $__e($__agoTxt) ?></time><?php endif; ?></p>
    <a class="ll-edit" href="<?= $__e($__href) ?>"<?= $__canEdit ? '' : ' data-ll-act="view"' ?>><?= $__svg($__canEdit ? 'pen' : 'eye', 15) ?><span><?= $__canEdit ? 'Modifier la lettre' : 'Lire la lettre' ?></span></a>
   </div>
   <div class="ll-tools">
    <button type="button" class="ll-ic" data-ll-act="view" title="Aperçu" aria-label="Aperçu de <?= $__e($__nm) ?>"><?= $__svg('eye', 18) ?></button>
    <button type="button" class="ll-ic" data-ll-act="download" title="Télécharger" aria-label="Télécharger <?= $__e($__nm) ?>"><?= $__svg('download', 18) ?></button>
    <button type="button" class="ll-ic ll-ic--more" data-ll-act="menu" title="Plus d’actions" aria-label="Plus d’actions pour <?= $__e($__nm) ?>" aria-haspopup="menu" aria-expanded="false"><?= $__more ?></button>
   </div>
  </li>
  <?php endforeach; ?>
 </ul>
</section>
<?php endif; ?>
