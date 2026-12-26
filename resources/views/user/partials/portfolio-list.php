<?php
/**
 * PAGE « MES PORTFOLIOS » — composant liste, calqué sur « Mes CV » (resources/views/user/partials/cv-list.php, D-051)
 * ─────────────────────────────────────────────────────────────────────────────────────────────────────────────
 * Même structure HTML et mêmes classes `cvl-*` que la liste des CV : même feuille de style (public/css/cv-list.css),
 * mêmes trois présentations Cartes / Grille / Liste (classe `cvl-mode-*` sur <body>, choix mémorisé : clé `ph_pf_view`)
 * et même menu ⋮ (Modifier, Voir, Partager, Renommer, Statistiques, Supprimer), tenus par public/js/portfolio-list.js.
 * La zone garde data-live="pfCarousel" : le rafraîchissement en direct (ph_live.js) la remplace sans recharger la page (D-009).
 *
 * Variables (App\Http\Controllers\User\PortfolioController) : $userPortfolioList, $sharedPfList, $portfolioId,
 * $nb_portfolios_total, $nb_portfolios, $nb_portfolios_max, $templates, $user_plan_prix. Toute valeur de la base passe par e().
 */
$__b = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
$__e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$__pfId = (int) ($portfolioId ?? 0);
$__canNew = ((int) ($nb_portfolios_max ?? 0)) === 0 || ((int) ($nb_portfolios ?? 0)) < (int) ($nb_portfolios_max ?? 0);
$__canDel = ((float) ($user_plan_prix ?? 0)) > 0;

$__i = [
    'pf'     => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
    'edit'   => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4z"/>',
    'eye'    => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    'share'  => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/>',
    'plus'   => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
    'users'  => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>',
    'cards'  => '<rect x="3" y="4" width="8" height="16" rx="2"/><rect x="13" y="4" width="8" height="16" rx="2"/>',
    'tiles'  => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
    'rows'   => '<line x1="9" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="9" y1="18" x2="21" y2="18"/><circle cx="4.5" cy="6" r=".8"/><circle cx="4.5" cy="12" r=".8"/><circle cx="4.5" cy="18" r=".8"/>',
];
$__svg = static fn (string $n, int $s = 18): string => '<svg viewBox="0 0 24 24" width="' . $s . '" height="' . $s . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($__i[$n] ?? '') . '</svg>';
$__more = '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false"><circle cx="12" cy="5" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="12" cy="19" r="1.7"/></svg>';

$__name = static function (array $r): string {
    $d = trim((string) ($r['doc_name'] ?? ''));
    if ($d !== '') {
        return $d;
    }
    $n = trim(trim((string) ($r['prenom'] ?? '')) . ' ' . trim((string) ($r['nom'] ?? '')));

    return $n !== '' ? $n : 'Portfolio sans nom';
};
$__initials = static function (array $r): string {
    $s = mb_strtoupper(mb_substr(trim((string) ($r['prenom'] ?? '')), 0, 1) . mb_substr(trim((string) ($r['nom'] ?? '')), 0, 1));

    return $s !== '' ? $s : 'P';
};
$__date = static function (array $r): string {
    $t = strtotime((string) ($r['updated_at'] ?? $r['created_at'] ?? ''));

    return $t ? date('d/m/Y', $t) : '';
};
$__photo = static fn (array $r): string => ! empty($r['photo_path']) ? $__b . '/' . ltrim((string) $r['photo_path'], '/') : '';
/* Couleur du bandeau : celle du modèle du portfolio (comme l'ancienne carte), sinon celle du site */
$__bands = [];
foreach (($templates ?? []) as $__t) {
    if (! empty($__t['file_path']) && function_exists('extractTemplateColors')) {
        $__pal = extractTemplateColors((string) $__t['file_path']);
        $__bands[(int) $__t['id']] = (string) ($__pal['heroBg'] ?? '');
    }
}
?>
<?php $__lsPlaceholder = 'Rechercher un portfolio par nom…'; include resource_path('views/user/partials/list-search.php'); ?>
<section class="cvl cvl--pf" data-live="pfCarousel" aria-label="Mes portfolios">
<script>try{var __m=localStorage.getItem('ph_pf_view');__m={cards:'cards',tiles:'tiles',rows:'rows'}[__m]||'tiles';document.body.classList.add('cvl-mode-'+__m);}catch(e){document.body.classList.add('cvl-mode-tiles');}</script>
 <div class="cvl-head">
  <div class="cvl-head-txt">
   <h2 class="cvl-title"><?= $__svg('pf', 20) ?> <span class="cvl-count"><?= (int) ($nb_portfolios_total ?? 0) ?></span> <span>Portfolio<?= ((int) ($nb_portfolios_total ?? 0)) > 1 ? 's' : '' ?></span></h2>
   <p class="cvl-sub">Gérez et modifiez vos portfolios</p>
  </div>
  <div class="cvl-tools">
   <div class="cvl-switch" role="group" aria-label="Affichage de la liste">
    <button type="button" data-view="cards" aria-pressed="false" title="Cartes"><?= $__svg('cards', 17) ?><span>Cartes</span></button>
    <button type="button" data-view="tiles" aria-pressed="true" title="Grille"><?= $__svg('tiles', 17) ?><span>Grille</span></button>
    <button type="button" data-view="rows" aria-pressed="false" title="Liste"><?= $__svg('rows', 17) ?><span>Liste</span></button>
   </div>
   <?php if ($__canNew): ?>
   <a href="<?= $__b ?>/utilisateur/portfolios?nouveau=1" class="phb phb--primary phb--sm cvl-head-new"><?= $__svg('plus', 16) ?> <span>Nouveau portfolio</span></a>
   <?php else: ?>
   <span class="cvl-limit">Limite de portfolios atteinte</span>
   <?php endif; ?>
  </div>
 </div>

 <ul class="cvl-grid" role="list">
  <?php if ($__canNew): ?>
  <li class="cvl-item cvl-item--new">
   <a class="cvl-new" href="<?= $__b ?>/utilisateur/portfolios?nouveau=1">
    <span class="cvl-new-ico"><?= $__svg('plus', 26) ?></span>
    <span class="cvl-new-txt"><strong>Créer un nouveau portfolio</strong><small>Importez un CV ou partez de zéro</small></span>
   </a>
  </li>
  <?php endif; ?>

  <?php if (empty($userPortfolioList)): ?>
  <li class="cvl-empty">Aucun portfolio pour le moment. Créez le premier : vous pouvez importer un CV, une photo ou partir de zéro.</li>
  <?php else: foreach ($userPortfolioList as $__r):
      $__id = (int) $__r['id'];
      $__pub = ! empty($__r['est_publie']);
      $__nm = $__name($__r);
      $__ph = $__photo($__r);
      $__slug = (string) ($__r['slug'] ?? '');
      $__edit = $__b . '/utilisateur/portfolios?portfolio_id=' . $__id;
      $__view = $__slug !== '' ? $__b . '/portfolio/' . rawurlencode($__slug) : '';
      $__dt = $__date($__r);
      $__band = $__bands[(int) ($__r['template_id'] ?? 0)] ?? '';
      $__bandCss = preg_match('/^[#(),.%\sa-zA-Z0-9-]{1,200}$/', $__band) ? 'background:' . $__band : '';
  ?>
  <li class="cvl-item<?= $__id === $__pfId ? ' is-current' : '' ?>" data-pf-id="<?= $__id ?>" data-name="<?= $__e($__nm) ?>" data-edit="<?= $__e($__edit) ?>" data-view="<?= $__e($__view) ?>" data-stats="<?= $__e($__b . '/utilisateur/stats?tab=portfolios&pf=' . $__id) ?>" data-can-del="<?= $__canDel ? '1' : '0' ?>">
   <div class="cvl-media">
    <span class="cvl-sheet" aria-hidden="true">
     <span class="cvl-sheet-band"<?= $__bandCss !== '' ? ' style="' . $__e($__bandCss) . '"' : '' ?>><?php if ($__ph): ?><img src="<?= $__e($__ph) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></span>
     <span class="cvl-avatar"><?php if ($__ph): ?><img src="<?= $__e($__ph) ?>" alt="" loading="lazy" decoding="async"><?php else: ?><?= $__e($__initials($__r)) ?><?php endif; ?></span>
     <span class="cvl-sheet-lines"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>
    </span>
    <span class="cvl-pill <?= $__pub ? 'is-pub' : 'is-draft' ?>" aria-hidden="true"><?= $__pub ? 'Publié' : 'Brouillon' ?></span>
   </div>
   <div class="cvl-body">
    <h3 class="cvl-name"><a href="<?= $__e($__edit) ?>"><?= $__e($__nm) ?></a></h3>
    <p class="cvl-job"><?= $__e(trim((string) ($__r['titre'] ?? '')) ?: (trim((string) ($__r['template_nom'] ?? '')) !== '' ? 'Modèle ' . $__r['template_nom'] : 'Portfolio')) ?></p>
    <p class="cvl-meta"><span class="cvl-status <?= $__pub ? 'is-pub' : 'is-draft' ?>"><?= $__pub ? 'Publié' : 'Brouillon' ?></span><?php if ($__dt !== ''): ?><span class="cvl-date">Modifié le <time><?= $__e($__dt) ?></time></span><?php endif; ?></p>
   </div>
   <div class="cvl-actions">
    <a class="phb phb--primary phb--sm cvl-act-edit" href="<?= $__e($__edit) ?>"><?= $__svg('edit', 15) ?> <span>Modifier</span></a>
    <?php if ($__view !== ''): ?>
    <button type="button" class="phb phb--soft phb--sm cvl-act-view" data-pfl-act="view"><?= $__svg('eye', 15) ?> <span>Voir</span></button>
    <?php endif; ?>
    <button type="button" class="phb phb--line phb--sm phb--icon cvl-act-share" data-pfl-act="share" title="Partager" aria-label="Partager <?= $__e($__nm) ?>"><?= $__svg('share', 16) ?></button>
    <button type="button" class="phb phb--line phb--sm phb--icon cvl-act-more" data-pfl-act="menu" title="Plus d’actions" aria-label="Plus d’actions pour <?= $__e($__nm) ?>" aria-haspopup="menu" aria-expanded="false"><?= $__more ?></button>
   </div>
  </li>
  <?php endforeach; endif; ?>
 </ul>
</section>

<?php if (! empty($sharedPfList)): ?>
<section class="cvl cvl--shared cvl--pf" aria-label="Portfolios partagés avec moi">
 <div class="cvl-head">
  <div class="cvl-head-txt">
   <h2 class="cvl-title"><?= $__svg('users', 20) ?> <span>Partagés avec moi</span> <span class="cvl-count"><?= count($sharedPfList) ?></span></h2>
  </div>
 </div>
 <ul class="cvl-grid" role="list">
  <?php foreach ($sharedPfList as $__r):
      $__id = (int) $__r['id'];
      $__nm = $__name($__r);
      $__ph = $__photo($__r);
      $__slug = (string) ($__r['slug'] ?? '');
      $__canEdit = ($__r['access_level'] ?? 'view') === 'edit';
      $__edit = $__b . '/utilisateur/portfolios?portfolio_id=' . $__id;
      $__view = $__slug !== '' ? $__b . '/portfolio/' . rawurlencode($__slug) : '';
      $__dt = $__date($__r);
  ?>
  <li class="cvl-item cvl-item--shared" data-pf-id="<?= $__id ?>" data-name="<?= $__e($__nm) ?>" data-shared="1" data-edit="<?= $__canEdit ? $__e($__edit) : '' ?>" data-view="<?= $__e($__view) ?>">
   <div class="cvl-media">
    <span class="cvl-sheet" aria-hidden="true">
     <span class="cvl-sheet-band"><?php if ($__ph): ?><img src="<?= $__e($__ph) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></span>
     <span class="cvl-avatar"><?php if ($__ph): ?><img src="<?= $__e($__ph) ?>" alt="" loading="lazy" decoding="async"><?php else: ?><?= $__e($__initials($__r)) ?><?php endif; ?></span>
     <span class="cvl-sheet-lines"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>
    </span>
    <span class="cvl-pill is-pub" aria-hidden="true"><?= $__canEdit ? 'Modification' : 'Lecture seule' ?></span>
   </div>
   <div class="cvl-body">
    <h3 class="cvl-name"><?php if ($__canEdit): ?><a href="<?= $__e($__edit) ?>"><?= $__e($__nm) ?></a><?php else: ?><span><?= $__e($__nm) ?></span><?php endif; ?></h3>
    <p class="cvl-job">Par <?= $__e($__r['owner_fullname'] ?? 'un utilisateur') ?></p>
    <p class="cvl-meta"><span class="cvl-status is-pub"><?= $__canEdit ? 'Modification' : 'Lecture seule' ?></span><?php if ($__dt !== ''): ?><span class="cvl-date">Modifié le <time><?= $__e($__dt) ?></time></span><?php endif; ?></p>
   </div>
   <div class="cvl-actions">
    <?php if ($__canEdit): ?>
    <a class="phb phb--primary phb--sm cvl-act-edit" href="<?= $__e($__edit) ?>"><?= $__svg('edit', 15) ?> <span>Modifier</span></a>
    <?php endif; ?>
    <?php if ($__view !== ''): ?>
    <button type="button" class="phb phb--soft phb--sm cvl-act-view" data-pfl-act="view"><?= $__svg('eye', 15) ?> <span>Aperçu</span></button>
    <?php endif; ?>
    <button type="button" class="phb phb--line phb--sm phb--icon cvl-act-more" data-pfl-act="menu" title="Plus d’actions" aria-label="Plus d’actions pour <?= $__e($__nm) ?>" aria-haspopup="menu" aria-expanded="false"><?= $__more ?></button>
   </div>
  </li>
  <?php endforeach; ?>
 </ul>
</section>
<?php endif; ?>
