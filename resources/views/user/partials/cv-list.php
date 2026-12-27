<?php
/**
 * PAGE « MES CV » — composant liste (utilisé par resources/views/user/cv-editor.php, aussi testé seul : tests/cv-studio/e2e/render_cvlist.php)
 * ─────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────
 * UNE seule structure HTML, TROIS présentations choisies par l'utilisateur (classe `cvl-mode-*` posée sur <body> par le module
 * public/js/cv-studio/studio.list.js, choix mémorisé dans localStorage) :
 *   • cards  « Cartes »  : cartes blanches avec bandeau de couleur, photo, boutons Modifier / Voir / Partager (affichage par défaut) ;
 *   • tiles  « Grille »  : fond gris façon cv.fr, une feuille A4 miniature par CV, carte pointillée « Créer un nouveau CV » ;
 *   • rows   « Liste »   : une ligne par CV (téléphone : toute la ligne ouvre le CV, le reste est dans le menu ⋮).
 * Toute la présentation est dans public/css/cv-list.css ; le menu ⋮, le renommage et la duplication sont dans studio.list.js
 * (le menu est construit en JavaScript et posé dans <body> : il survit au rafraîchissement en direct de la zone data-live).
 *
 * Variables attendues (fournies par App\Http\Controllers\User\CvController) :
 *   $userCvList  (array de lignes `cv` : id, slug, doc_name, prenom, nom, titre_poste, est_publie, photo_path, updated_at, created_at, nb_modifications)
 *   $sharedCvList (lignes de CV partagés avec moi : + access_level, collab_nb_modifications, owner_fullname)
 *   $cvId, $nb_cvs_total, $cv_limit_reached, $nb_tentatives_modification, $prix_creation_cv, $devise_cv
 * Constante : BASE_PATH.
 *
 * Sécurité : toute valeur issue de la base passe par e() (htmlspecialchars) ; les adresses sont construites ici, jamais reprises telles quelles.
 */
$__b = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
$__e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$__limit = (int) ($nb_tentatives_modification ?? 0);
$__cvId = (int) ($cvId ?? 0);

/* Icônes (trait 2, même famille que le reste du site) */
$__i = [
    'doc'    => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
    'edit'   => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4z"/>',
    'eye'    => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    'share'  => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/>',
    'plus'   => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
    'lock'   => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>',
    'users'  => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>',
    'cards'  => '<rect x="3" y="4" width="8" height="16" rx="2"/><rect x="13" y="4" width="8" height="16" rx="2"/>',
    'tiles'  => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
    'rows'   => '<line x1="9" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="9" y1="18" x2="21" y2="18"/><circle cx="4.5" cy="6" r=".8"/><circle cx="4.5" cy="12" r=".8"/><circle cx="4.5" cy="18" r=".8"/>',
];
$__svg = static fn (string $n, int $s = 18): string => '<svg viewBox="0 0 24 24" width="' . $s . '" height="' . $s . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($__i[$n] ?? '') . '</svg>';
$__more = '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false"><circle cx="12" cy="5" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="12" cy="19" r="1.7"/></svg>';

/** Nom affiché : nom du document (« Renommer »), sinon « Prénom Nom ». */
$__name = static function (array $r): string {
    $d = trim((string) ($r['doc_name'] ?? ''));
    if ($d !== '') {
        return $d;
    }
    $n = trim(trim((string) ($r['prenom'] ?? '')) . ' ' . trim((string) ($r['nom'] ?? '')));

    return $n !== '' ? $n : 'CV sans nom';
};
$__initials = static function (array $r): string {
    $p = trim((string) ($r['prenom'] ?? ''));
    $n = trim((string) ($r['nom'] ?? ''));
    $s = mb_strtoupper(mb_substr($p, 0, 1) . mb_substr($n, 0, 1));

    return $s !== '' ? $s : 'CV';
};
$__date = static function (array $r): string {
    $t = strtotime((string) ($r['updated_at'] ?? $r['created_at'] ?? ''));

    return $t ? \App\Support\Heure::date('d/m/Y', $t) : '';
};
$__photo = static fn (array $r): string => ! empty($r['photo_path']) ? $__b . '/' . ltrim((string) $r['photo_path'], '/') : '';
?>
<?php $__lsPlaceholder = 'Rechercher un CV par nom…'; include resource_path('views/user/partials/list-search.php'); ?>
<section class="cvl" data-live="cvCarousel" aria-label="Mes CV">
<script>try{var __m=localStorage.getItem('ph_cv_view');__m={grid:'cards',list:'rows',cards:'cards',tiles:'tiles',rows:'rows'}[__m]||'tiles';document.body.classList.add('cvl-mode-'+__m);}catch(e){document.body.classList.add('cvl-mode-tiles');}</script>
 <div class="cvl-head">
  <div class="cvl-head-txt">
   <h2 class="cvl-title"><?= $__svg('doc', 20) ?> <span class="cvl-count"><?= (int) ($nb_cvs_total ?? 0) ?></span> <span>CV</span></h2>   <?php /* « Mes CV » est déjà le titre de la barre du haut : ici seulement le nombre, pas de répétition */ ?>
   <p class="cvl-sub">Gérez et modifiez vos curriculum vitae</p>
  </div>
  <div class="cvl-tools">
   <div class="cvl-switch" role="group" aria-label="Affichage de la liste">
    <button type="button" data-view="cards" aria-pressed="false" title="Cartes"><?= $__svg('cards', 17) ?><span>Cartes</span></button>
    <button type="button" data-view="tiles" aria-pressed="true" title="Grille"><?= $__svg('tiles', 17) ?><span>Grille</span></button>
    <button type="button" data-view="rows" aria-pressed="false" title="Liste"><?= $__svg('rows', 17) ?><span>Liste</span></button>
   </div>
   <?php if (empty($cv_limit_reached)): ?>
   <a href="<?= $__b ?>/utilisateur/cv?nouveau=1" class="phb phb--primary phb--sm cvl-head-new"><?= $__svg('plus', 16) ?> <span>Nouveau CV</span></a>
   <?php endif; ?>
  </div>
 </div>

 <ul class="cvl-grid" role="list">
  <?php if (empty($cv_limit_reached)): ?>
  <li class="cvl-item cvl-item--new">
   <a class="cvl-new" href="<?= $__b ?>/utilisateur/cv?nouveau=1">
    <span class="cvl-new-ico"><?= $__svg('plus', 26) ?></span>
    <span class="cvl-new-txt"><strong>Créer un nouveau CV</strong><small>Importez-en un ou partez de zéro</small></span>
   </a>
  </li>
  <?php endif; ?>

  <?php if (empty($userCvList)): ?>
  <li class="cvl-empty">Aucun CV pour le moment. Créez le premier : vous pouvez importer un ancien CV ou une photo, ou partir de zéro.</li>
  <?php else: foreach ($userCvList as $__r):
      $__id = (int) $__r['id'];
      $__pub = ! empty($__r['est_publie']);
      $__nm = $__name($__r);
      $__ph = $__photo($__r);
      $__slug = (string) ($__r['slug'] ?? '');
      $__blocked = false;   // D-036 (lot B) : la modification est toujours permise (enregistrement automatique) ; la limite s'applique au téléchargement.
      $__edit = $__b . '/utilisateur/cv/' . $__id . '/edit';
      $__view = ($__pub && $__slug !== '') ? $__b . '/cv/' . rawurlencode($__slug) : $__b . '/utilisateur/cv/' . $__id . '/preview';
      $__dt = $__date($__r);
  ?>
  <li class="cvl-item<?= $__id === $__cvId ? ' is-current' : '' ?><?= ! empty($__r['template_id']) ? ' has-thumb' : '' ?>" data-cv-id="<?= $__id ?>" data-name="<?= $__e($__nm) ?>" data-edit="<?= $__blocked ? '' : $__e($__edit) ?>" data-view="<?= $__e($__view) ?>" data-can-dup="<?= empty($cv_limit_reached) ? '1' : '0' ?>" data-can-del="<?= ((float) ($user_plan_prix ?? 0)) > 0 ? '1' : '0' ?>">
   <div class="cvl-media">
    <span class="cvl-sheet" aria-hidden="true">
     <span class="cvl-sheet-band"><?php if ($__ph): ?><img src="<?= $__e($__ph) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></span>
     <span class="cvl-avatar"><?php if ($__ph): ?><img src="<?= $__e($__ph) ?>" alt="" loading="lazy" decoding="async"><?php else: ?><?= $__e($__initials($__r)) ?><?php endif; ?></span>
     <span class="cvl-sheet-lines"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>
    </span>
    <?php if (! empty($__r['template_id'])): /* mode « Grille » : le vrai CV en miniature, comme les lettres */ ?>
    <span class="cvl-thumb" aria-hidden="true"><iframe src="<?= $__e($__b . '/utilisateur/cv/' . $__id . '/preview?thumb=1') ?>" loading="lazy" tabindex="-1" sandbox="allow-same-origin" title=""></iframe></span>
    <?php endif; ?>
    <span class="cvl-pill <?= $__pub ? 'is-pub' : 'is-draft' ?>" aria-hidden="true"><?= $__pub ? 'Enregistré' : 'Brouillon' ?></span>
   </div>
   <div class="cvl-body">
    <h3 class="cvl-name"><?php if ($__blocked): ?><span><?= $__e($__nm) ?></span><?php else: ?><a href="<?= $__e($__edit) ?>"><?= $__e($__nm) ?></a><?php endif; ?></h3>
    <p class="cvl-job"><?= $__e(trim((string) ($__r['titre_poste'] ?? '')) ?: 'Curriculum Vitae') ?></p>
    <p class="cvl-meta"><span class="cvl-status <?= $__pub ? 'is-pub' : 'is-draft' ?>"><?= $__pub ? 'Enregistré' : 'Brouillon' ?></span><?php if ($__dt !== ''): ?><span class="cvl-date">Modifié le <time><?= $__e($__dt) ?></time></span><?php endif; ?></p>
   </div>
   <div class="cvl-actions">
    <?php if ($__blocked): ?>
    <span class="phb phb--primary phb--sm cvl-act-edit" aria-disabled="true" title="Limite de modifications atteinte pour ce CV — passez à un plan payant"><?= $__svg('edit', 15) ?> <span>Modifier</span></span>
    <?php else: ?>
    <a class="phb phb--primary phb--sm cvl-act-edit" href="<?= $__e($__edit) ?>"><?= $__svg('edit', 15) ?> <span>Modifier</span></a>
    <?php endif; ?>
    <button type="button" class="phb phb--soft phb--sm cvl-act-view" data-cvl-act="view"><?= $__svg('eye', 15) ?> <span>Voir</span></button>
    <button type="button" class="phb phb--line phb--sm phb--icon cvl-act-share" data-cvl-act="share" title="Partager" aria-label="Partager <?= $__e($__nm) ?>"><?= $__svg('share', 16) ?></button>
    <button type="button" class="phb phb--line phb--sm phb--icon cvl-act-more" data-cvl-act="menu" title="Plus d’actions" aria-label="Plus d’actions pour <?= $__e($__nm) ?>" aria-haspopup="menu" aria-expanded="false"><?= $__more ?></button>
   </div>
   <?php if ($__blocked && $__slug !== ''): ?>
   <a class="cvl-pay" href="<?= $__b ?>/utilisateur/payer_cv/<?= rawurlencode($__slug) ?>" title="Payer <?= $__e(number_format((float) ($prix_creation_cv ?? 0), 0, ',', ' ')) ?> <?= $__e(\App\Support\Paiement\Devises::nom($devise_cv ?? '')) ?> pour réinitialiser votre quota de modifications sur ce CV"><?= $__svg('lock', 15) ?> <span>Payer pour continuer à modifier</span></a>
   <?php endif; ?>
  </li>
  <?php endforeach; endif; ?>
 </ul>
</section>

<?php if (! empty($sharedCvList)): ?>
<section class="cvl cvl--shared" data-live="cvShared" aria-label="CV partagés avec moi">
 <div class="cvl-head">
  <div class="cvl-head-txt">
   <h2 class="cvl-title"><?= $__svg('users', 20) ?> <span>Partagés avec moi</span> <span class="cvl-count"><?= count($sharedCvList) ?></span></h2>
  </div>
 </div>
 <ul class="cvl-grid" role="list">
  <?php foreach ($sharedCvList as $__r):
      $__id = (int) $__r['id'];
      $__nm = $__name($__r);
      $__ph = $__photo($__r);
      $__slug = (string) ($__r['slug'] ?? '');
      $__access = (string) ($__r['access_level'] ?? 'view');
      $__canEdit = $__access === 'edit';
      /* Quota de modification du COLLABORATEUR (son propre abonnement), pas celui du propriétaire */
      $__blocked = false;   // D-036 (lot B) : idem pour un CV partagé avec droit de modification.
      $__edit = $__b . '/utilisateur/cv/' . $__id . '/edit';
      $__view = $__slug !== '' ? $__b . '/cv/' . rawurlencode($__slug) : '';
      $__dt = $__date($__r);
  ?>
  <li class="cvl-item cvl-item--shared" data-cv-id="<?= $__id ?>" data-name="<?= $__e($__nm) ?>" data-shared="1" data-edit="<?= ($__canEdit && ! $__blocked) ? $__e($__edit) : '' ?>" data-view="<?= $__e($__view) ?>">
   <div class="cvl-media">
    <span class="cvl-sheet" aria-hidden="true">
     <span class="cvl-sheet-band"><?php if ($__ph): ?><img src="<?= $__e($__ph) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></span>
     <span class="cvl-avatar"><?php if ($__ph): ?><img src="<?= $__e($__ph) ?>" alt="" loading="lazy" decoding="async"><?php else: ?><?= $__e($__initials($__r)) ?><?php endif; ?></span>
     <span class="cvl-sheet-lines"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>
    </span>
    <span class="cvl-pill is-pub" aria-hidden="true"><?= $__canEdit ? 'Modification' : 'Lecture seule' ?></span>
   </div>
   <div class="cvl-body">
    <h3 class="cvl-name"><?php if ($__canEdit && ! $__blocked): ?><a href="<?= $__e($__edit) ?>"><?= $__e($__nm) ?></a><?php elseif ($__view !== ''): ?><a href="<?= $__e($__view) ?>" data-cvl-act="view"><?= $__e($__nm) ?></a><?php else: ?><span><?= $__e($__nm) ?></span><?php endif; ?></h3>
    <p class="cvl-job">Par <?= $__e($__r['owner_fullname'] ?? 'un utilisateur') ?></p>
    <p class="cvl-meta"><span class="cvl-status is-pub"><?= $__canEdit ? 'Modification' : 'Lecture seule' ?></span><?php if ($__dt !== ''): ?><span class="cvl-date">Modifié le <time><?= $__e($__dt) ?></time></span><?php endif; ?></p>
   </div>
   <div class="cvl-actions">
    <?php if ($__canEdit && $__blocked): ?>
    <span class="phb phb--primary phb--sm cvl-act-edit" aria-disabled="true" title="Limite de modifications atteinte pour votre plan"><?= $__svg('edit', 15) ?> <span>Modifier</span></span>
    <?php elseif ($__canEdit): ?>
    <a class="phb phb--primary phb--sm cvl-act-edit" href="<?= $__e($__edit) ?>"><?= $__svg('edit', 15) ?> <span>Modifier</span></a>
    <?php endif; ?>
    <?php if ($__view !== ''): ?>
    <button type="button" class="phb phb--soft phb--sm cvl-act-view" data-cvl-act="view"><?= $__svg('eye', 15) ?> <span>Aperçu</span></button>
    <?php endif; ?>
    <button type="button" class="phb phb--line phb--sm phb--icon cvl-act-more" data-cvl-act="menu" title="Plus d’actions" aria-label="Plus d’actions pour <?= $__e($__nm) ?>" aria-haspopup="menu" aria-expanded="false"><?= $__more ?></button>
   </div>
   <?php if ($__blocked && $__slug !== ''): ?>
   <a class="cvl-pay" href="<?= $__b ?>/utilisateur/payer_cv/<?= rawurlencode($__slug) ?>" title="Payer <?= $__e(number_format((float) ($prix_creation_cv ?? 0), 0, ',', ' ')) ?> <?= $__e(\App\Support\Paiement\Devises::nom($devise_cv ?? '')) ?> pour réinitialiser votre quota de modifications"><?= $__svg('lock', 15) ?> <span>Payer pour continuer à modifier</span></a>
   <?php endif; ?>
  </li>
  <?php endforeach; ?>
 </ul>
</section>
<?php endif; ?>
