<?php
/**
 * MENU DE L'ESPACE UTILISATEUR — barre latérale (ordinateur) + barre du bas et feuille « Menu » (téléphone).
 *
 * UNE SEULE copie pour toutes les pages utilisateur. Inclusion (à la place de l'ancien <aside class="sidebar">) :
 *
 *     <?php include resource_path('views/user/partials/sidebar.php'); ?>
 *
 * et, dans <head>, juste après ph-typography.css :
 *
 *     <link rel="stylesheet" href="…/css/ph-sidebar.css?v=…">
 *
 * Le contenu du menu (libellés, adresses, icônes, groupes) est dans config/ph_nav.php ; les données de la page
 * (nom, avatar, plan, badges) sont normalisées par App\Support\Ui\UserNav ; ce fichier ne fait QUE du rendu.
 * Variables facultatives de la page : $ph_nav_active ('cv', 'support'…) et $ph_nav_hide_mobile (true = pas de barre du bas).
 * Guide complet : docs/SIDEBAR.md
 */
$__phs = \App\Support\Ui\UserNav::context(get_defined_vars());
$__phsE = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
// Icône : l'intérieur du <svg> vient de config/ph_nav.php (contenu de confiance, jamais saisi par un utilisateur).
$__phsIc = static fn (string $name, string $cls = 'phs-ic'): string => '<svg class="'.$cls.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.($__phs['icons'][$name] ?? '').'</svg>';
$__phsB = $__phs['base'];
$__phsAvatar = static function (array $u, string $cls) use ($__phsE): string {
    return '<span class="'.$cls.'" aria-hidden="true">'.($u['avatar'] !== '' ? '<img src="'.$__phsE($u['avatar']).'" alt="" loading="lazy" decoding="async">' : '<span class="js-phs-initials">'.$__phsE($u['initials']).'</span>').'</span>';
};
$__phsBadge = static function (array $it, string $variant) use ($__phs, $__phsE): string {
    if ($it['badge'] === 'support') {
        $n = (int) $__phs['supportUnread'];

        // id unique « supportBadgeSidebar » conservé : les scripts des pages le mettent à jour en direct ; ph-sidebar.js recopie vers la version mobile.
        return '<span class="phs-badge phs-badge--alert'.($variant === 'desktop' ? '' : ' js-phs-support').'"'.($variant === 'desktop' ? ' id="supportBadgeSidebar"' : '').($n > 0 ? '' : ' style="display:none"').'>'.($n > 9 ? '9+' : $n).'</span>';
    }
    if ($it['soon']) {
        return '<span class="phs-badge phs-badge--soon">Bientôt</span>';
    }

    return $it['badge'] ? '<span class="phs-badge">'.$__phsE($it['badge']).'</span>' : '';
};
// Contenu du menu du compte : partagé par la barre latérale (ordinateur) et la page « Menu » (téléphone). $__p évite les id en double.
$__phsCompte = static function (string $__p) use ($__phs, $__phsB, $__phsE, $__phsIc): void {
?>
            <?php if (! $__phs['guest'] && $__phs['user']['email'] !== ''): ?>
            <div class="phs-menu-mail js-phs-email"><?= $__phsE($__phs['user']['email']) ?></div>
            <?php endif; ?>
            <?php if (! $__phs['guest']): ?>
            <a class="phs-menu-item" role="menuitem" href="<?= $__phsB ?>/utilisateur/parametres"><?= $__phsIc('settings') ?>Paramètres</a>
            <?php endif; ?>
            <button type="button" class="phs-menu-item" role="menuitem" data-phs-sub="<?= $__p ?>phsSubTheme" aria-expanded="false" aria-controls="<?= $__p ?>phsSubTheme"><svg class="phs-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>Thème<?= $__phsIc('chevron-right', 'phs-ic phs-menu-chev') ?></button>
            <div class="phs-menu-sub" id="<?= $__p ?>phsSubTheme" hidden><button type="button" class="phs-menu-item" role="menuitemradio" data-fly-theme="system">Système<span class="phs-menu-end ph-fly-check">✓</span></button><button type="button" class="phs-menu-item" role="menuitemradio" data-fly-theme="light">Clair<span class="phs-menu-end ph-fly-check">✓</span></button><button type="button" class="phs-menu-item" role="menuitemradio" data-fly-theme="dark">Sombre<span class="phs-menu-end ph-fly-check">✓</span></button></div>
            <button type="button" class="phs-menu-item" role="menuitem" data-phs-sub="<?= $__p ?>phsSubLang" aria-expanded="false" aria-controls="<?= $__p ?>phsSubLang"><?= $__phsIc('globe') ?>Langue<?= $__phsIc('chevron-right', 'phs-ic phs-menu-chev') ?></button>
            <div class="phs-menu-sub" id="<?= $__p ?>phsSubLang" hidden>
                <div class="phs-menu-item" aria-current="true">Français<span class="phs-menu-end">✓</span></div>
                <div class="phs-menu-item is-soon" aria-disabled="true">English<span class="phs-badge phs-badge--soon">Bientôt</span></div>
            </div>
            <?php if ($__phs['aide']): ?>
            <button type="button" class="phs-menu-item" role="menuitem" data-phs-sub="<?= $__p ?>phsSubAide" aria-expanded="false" aria-controls="<?= $__p ?>phsSubAide"><?= $__phsIc('help') ?>Aide<?= $__phsIc('chevron-right', 'phs-ic phs-menu-chev') ?></button>
            <div class="phs-menu-sub phs-aide" id="<?= $__p ?>phsSubAide" hidden>
                <button type="button" class="phs-menu-item" role="menuitem" data-ph-visite><span class="phs-aide-ic"><?= $__phsIc('sparkles') ?></span><span class="phs-aide-tx"><b>Visite guidée</b><small>Les boutons de cette page, un par un</small></span></button>
                <?php foreach ($__phs['aide'] as $__a): ?>
                <a class="phs-menu-item" role="menuitem" href="<?= $__phsE($__a['href']) ?>"<?= $__a['externe'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><span class="phs-aide-ic"><?= $__phsIc($__a['icon']) ?></span><span class="phs-aide-tx"><b><?= $__phsE($__a['label']) ?></b><small><?= $__phsE($__a['desc']) ?></small></span></a>
                <?php endforeach; ?>
                <button type="button" class="phs-menu-item" role="menuitem" data-assistant><span class="phs-aide-ic"><?= $__phsIc('help') ?></span><span class="phs-aide-tx"><b>Assistant</b><small>Posez une question, réponse tout de suite</small></span></button>
            </div>
            <?php endif; ?>
            <div class="phs-menu-sep" role="separator"></div>
            <?php if (! $__phs['guest']): ?>
            <a class="phs-menu-item" role="menuitem" href="<?= $__phsB ?>/utilisateur/abonnement"><?= $__phsIc('shield') ?>Abonnement actuel</a>
            <?php endif; ?>
            <a class="phs-menu-item" role="menuitem" href="#installer" data-ph-installer><?= $__phsIc('install') ?>Installer l'application</a>
            <div class="phs-menu-sep" role="separator"></div>
            <?php if ($__phs['guest']): ?>
            <a class="phs-menu-item" role="menuitem" href="<?= $__phsB ?>/register" data-ph-guest-signup><?= $__phsIc('sparkles') ?>Créer un compte</a>
            <a class="phs-menu-item" role="menuitem" href="<?= $__phsB ?>/login" data-ph-guest-login><?= $__phsIc('log-out') ?>Se connecter</a>
            <?php else: ?>
            <button type="button" class="phs-menu-item phs-menu-item--danger" role="menuitem" data-phs-logout><?= $__phsIc('log-out') ?>Se déconnecter</button>
            <?php endif; ?>
<?php
};
?>
<?= \App\Support\Ui\Theme::head() ?>
<link rel="stylesheet" href="<?= $__phsB ?>/css/ph-entete.css?v=<?= (int) @filemtime(public_path('css/ph-entete.css')) ?>">
<?php
// Droits du plan d'abonnement (D-047) : l'interface masque ce que le plan n'inclut pas (le serveur refuse de toute façon, middleware plan.droit).
$__phsPlan = \App\Services\Billing\PlanDroits::pourInterface(function_exists('auth') ? auth()->user() : null);
?>
<script>window.PH_PLAN = <?= json_encode($__phsPlan) ?>;<?php if (! $__phsPlan['ia']): ?> document.documentElement.classList.add('ph-sans-ia');<?php endif; ?><?php foreach (['extraction', 'adaptation', 'lettre'] as $__phsD): if (! $__phsPlan[$__phsD]): ?> document.documentElement.classList.add('ph-sans-<?= $__phsD ?>');<?php endif; endforeach; ?></script>
<script src="<?= $__phsB ?>/js/ph-achat.js?v=<?= (int) @filemtime(public_path('js/ph-achat.js')) ?>"></script>
<!-- ═══════════ MENU (composant partagé : config/ph_nav.php · docs/SIDEBAR.md) ═══════════ -->
<aside class="phs" id="sidebar" aria-label="Navigation principale">
    <a class="phs-brand" href="<?= $__phsB ?>/">
        <span class="phs-logo" aria-hidden="true">
            <?= \App\Support\Ui\Plateforme::symbole() ?>
        </span>
        <span class="phs-brand-tx"><b><?= $__phsE($__phs['appName']) ?></b><small>Créez votre présence digitale</small></span>
    </a>

    <?php if ($__phs['guest']): ?>
    <a class="phs-plan phs-plan--guest" href="<?= $__phsB ?>/register?next=<?= $__phsE(rawurlencode(parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/')) ?>" data-ph-guest-signup>
        <span class="phs-plan-ic"><?= $__phsIc('sparkles') ?></span>
        <span class="phs-plan-tx"><b>Créer un compte</b><small class="is-upgrade">Garde votre travail</small></span>
        <?= $__phsIc('chevron-right', 'phs-ic phs-ic--sm phs-muted') ?>
    </a>
    <?php else: ?>
    <a class="phs-plan" href="<?= $__phsB ?>/utilisateur/abonnement" title="<?= $__phsE($__phs['plan']['canUpgrade'] ? 'Passer au '.$__phs['plan']['premiumName'] : 'Votre abonnement') ?>">
        <span class="phs-plan-ic"><?= $__phsIc('sparkles') ?></span>
        <span class="phs-plan-tx">
            <b><?= $__phs['plan']['name'] === 'Aucun plan' ? '' : 'Plan ' ?><?= $__phsE($__phs['plan']['name']) ?></b>
            <small<?= $__phs['plan']['canUpgrade'] ? ' class="is-upgrade"' : '' ?>><?= $__phs['plan']['canUpgrade'] ? 'Passer au '.$__phsE($__phs['plan']['premiumName']) : 'Abonnement actif' ?></small>
        </span>
        <?= $__phsIc('chevrons', 'phs-ic phs-ic--sm phs-muted') ?>
    </a>
    <?php endif; ?>

    <?php /* Source du compteur Support : « Support » est dans « Mes outils », la bulle et les menus lisent cet élément. */ ?>
    <span style="display:none"><?= $__phsBadge(['badge' => 'support', 'soon' => false], 'desktop') ?></span>

    <nav class="phs-nav" aria-label="Menu principal">
        <?php foreach ($__phs['groups'] as $__g):
            // ordinateur (19/12/2026) : seuls l'espace de travail et Paramètres restent ici ; le reste est dans « Mes outils » (barre du haut)
            $__g['items'] = array_values(array_filter($__g['items'], fn ($i) => ! $i['outils'] && $i['key'] !== 'parametres')); // « Paramètres » est dans le menu du compte (en bas)
            if ($__g['items'] === []) { continue; } ?>
        <div class="phs-group" style="flex-grow:<?= max(1, count($__g['items'])) ?>">
            <div class="phs-label"><?= $__phsE($__g['label']) ?></div>
            <?php foreach ($__g['items'] as $__it): ?>
                <?php if ($__it['href'] === null): ?>
                <button type="button" class="phs-item<?= $__it['soon'] ? ' is-soon' : '' ?>"<?= $__it['key'] === 'lettre' ? ' id="navLettreMotivation"' : '' ?> data-phs-soon title="Bientôt disponible">
                    <?= $__phsIc($__it['icon']) ?><span class="phs-item-tx"><?= $__phsE($__it['label']) ?></span><?= $__phsBadge($__it, 'desktop') ?>
                </button>
                <?php else: ?>
                <a class="phs-item<?= $__it['active'] ? ' is-active' : '' ?>" href="<?= $__phsE($__it['href']) ?>"<?= $__it['active'] ? ' aria-current="page"' : '' ?>>
                    <?= $__phsIc($__it['icon']) ?><span class="phs-item-tx"><?= $__phsE($__it['label']) ?></span><?= $__phsBadge($__it, 'desktop') ?>
                </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </nav>

    <div class="phs-foot">
        <div class="phs-menu" id="phsUserMenu" role="menu" aria-label="Compte">
            <?php $__phsCompte(''); ?>
        </div>
        <button type="button" class="phs-user" id="phsUserBtn" aria-haspopup="menu" aria-expanded="false" aria-controls="phsUserMenu">
            <?= $__phsAvatar($__phs['user'], 'phs-avatar') ?>
            <span class="phs-user-tx"><b class="js-phs-name"><?= $__phs['guest'] ? 'Visiteur' : $__phsE($__phs['user']['name'] !== '' ? $__phs['user']['name'] : 'Mon compte') ?></b><small class="js-phs-email"><?= $__phs['guest'] ? 'Sans compte' : $__phsE($__phs['user']['email']) ?></small></span>
            <?= $__phsIc('chevrons', 'phs-ic phs-ic--sm phs-muted') ?>
        </button>
    </div>
</aside>

<!-- ═══════════ ORDINATEUR : « Mes outils » et « Aide » dans la barre du haut (posés dans .topbar-right de chaque page par le script ci-dessous) ═══════════ -->
<template id="phtModele">
<div class="pht">
    <div class="pht-dd">
        <button type="button" class="pht-btn" aria-haspopup="menu" aria-expanded="false" data-pht="outils"><?= $__phsIc('layout-grid', 'pht-ic pht-ic--accent') ?><span>Mes outils</span><?= $__phsIc('chevron-down', 'pht-ic pht-ic--sm') ?></button>
        <div class="pht-menu pht-menu--large" role="menu" aria-label="Mes outils" hidden>
            <div class="pht-head">Tous mes outils</div>
            <div class="pht-cols">
                <?php foreach ([['Mon espace de travail', 'file-text', $__phs['espace']], ['Suivi et compte', 'bar-chart', $__phs['outils']]] as [$__ttl, $__tic, $__lst]): if (! $__lst) { continue; } ?>
                <div class="pht-col">
                    <div class="pht-sec"><?= $__phsIc($__tic, 'pht-ic pht-ic--sm pht-ic--accent') ?><?= $__phsE($__ttl) ?></div>
                    <?php foreach ($__lst as $__it): if ($__it['href'] === null) { continue; } ?>
                    <a class="pht-item<?= $__it['active'] ? ' is-active' : '' ?>" role="menuitem" href="<?= $__phsE($__it['href']) ?>">
                        <span class="pht-item-ic"><?= $__phsIc($__it['icon'], 'pht-ic') ?></span>
                        <span class="pht-item-tx"><b><?= $__phsE($__it['label']) ?><?= $__phsBadge($__it, 'top') ?></b><?php if ($__it['desc'] !== ''): ?><small><?= $__phsE($__it['desc']) ?></small><?php endif; ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php if ($__phs['aide']): ?>
    <div class="pht-dd">
        <button type="button" class="pht-btn" aria-haspopup="menu" aria-expanded="false" data-pht="aide"><?= $__phsIc('help', 'pht-ic') ?><span>Aide</span></button>
        <div class="pht-menu pht-menu--right" role="menu" aria-label="Aide" hidden>
            <button type="button" class="pht-item" role="menuitem" data-ph-visite style="width:100%;border:0;background:none;font:inherit;text-align:left;cursor:pointer">
                <span class="pht-item-ic"><?= $__phsIc('sparkles', 'pht-ic') ?></span>
                <span class="pht-item-tx"><b>Visite guidée de cette page</b><small>Les boutons utiles, montrés un par un</small></span>
            </button>
            <?php foreach ($__phs['aide'] as $__a): ?>
            <a class="pht-item" role="menuitem" href="<?= $__phsE($__a['href']) ?>"<?= $__a['externe'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                <span class="pht-item-ic"><?= $__phsIc($__a['icon'], 'pht-ic') ?></span>
                <span class="pht-item-tx"><b><?= $__phsE($__a['label']) ?></b><?php if ($__a['desc'] !== ''): ?><small><?= $__phsE($__a['desc']) ?></small><?php endif; ?></span>
            </a>
            <?php endforeach; ?>
            <button type="button" class="pht-item" role="menuitem" data-assistant style="width:100%;border:0;background:none;font:inherit;text-align:left;cursor:pointer">
                <span class="pht-item-ic"><?= $__phsIc('help', 'pht-ic') ?></span>
                <span class="pht-item-tx"><b>Assistant</b><small>Posez une question, réponse tout de suite</small></span>
            </button>
        </div>
    </div>
    <?php endif; ?>
</div>
</template>
<script>
/* « Mes outils » et « Aide » : insérés au début de la zone droite de la barre du haut de la page (.topbar-right), affichés sur ordinateur
 * seulement (CSS, ph-sidebar.css). Un seul menu ouvert à la fois ; Échap ou un clic ailleurs le ferme. Aucune recharge (D-009). */
(function () {
  function poser() {
    var zone = document.querySelector('.topbar-right'), modele = document.getElementById('phtModele');
    if (!zone || !modele || zone.querySelector('.pht')) return;
    // éditeurs de CV et de portfolio : barre du haut réservée au document (D-051, 19/12/2026)
    if (document.body.classList.contains('cv-editor-mode') || document.body.classList.contains('pf-editor-mode')) return;
    zone.insertBefore(modele.content.cloneNode(true), zone.firstChild);
    var racine = zone.querySelector('.pht');
    function fermer(sauf) {
      racine.querySelectorAll('.pht-btn').forEach(function (b) { if (b !== sauf) { b.setAttribute('aria-expanded', 'false'); b.nextElementSibling.hidden = true; } });
    }
    racine.addEventListener('click', function (e) {
      var b = e.target.closest('.pht-btn'); if (!b) return;
      var ouvert = b.getAttribute('aria-expanded') === 'true';
      fermer(b); b.setAttribute('aria-expanded', ouvert ? 'false' : 'true'); b.nextElementSibling.hidden = ouvert;
      if (!ouvert) { var p = b.nextElementSibling.querySelector('.pht-item'); if (p && e.detail === 0) p.focus(); }
    });
    document.addEventListener('click', function (e) { if (!racine.contains(e.target)) fermer(null); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fermer(null); });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', poser); else poser();
})();
</script>
<?php if (! $__phs['hideMobile']): ?>
<?php
// Rang de l'onglet « sous l'arche » (0 = premier ; « Menu » = dernier ; -1 = page sans onglet actif). Voir docs/SIDEBAR.md § Barre du bas.
$__phsN = count($__phs['bar']) + 1;
$__phsAt = -1;
foreach (array_values($__phs['bar']) as $__phsK => $__phsIt) {
    if ($__phsIt['active']) { $__phsAt = $__phsK; break; }
}
if ($__phsAt < 0 && $__phs['sheetActive']) { $__phsAt = $__phsN - 1; }
?>
<!-- ═══════════ TÉLÉPHONE : barre fixe en bas (pas de menu « hamburger ») — pilule de verre + arche qui glisse vers l'onglet choisi ═══════════ -->
<nav class="phs-bar is-pending<?= $__phsAt < 0 ? ' is-none' : '' ?>" id="phsBar" aria-label="Navigation mobile" data-n="<?= $__phsN ?>" data-active="<?= $__phsAt ?>" style="--n:<?= $__phsN ?>;--i:<?= max(0, $__phsAt) ?>">
    <?php /* Bosse lumineuse (viewBox 140 × 60 étirée à 1,4 onglet) : épaules en S arrondies de 50 unités (tangentes horizontales aux deux bouts), sommet doux de 40, trait de 2 px constant. Se lit : pied gauche → montée → sommet → descente → pied droit. */ ?>
    <span class="phs-arch" aria-hidden="true"><svg viewBox="0 0 140 60" preserveAspectRatio="none" focusable="false">
        <defs>
            <linearGradient id="phsArchStroke" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="140" y2="0"><stop offset="0" stop-color="#173dff"/><stop offset="1" stop-color="#1230d6"/></linearGradient>
            <linearGradient id="phsArchFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#173dff" stop-opacity=".16"/><stop offset="1" stop-color="#1230d6" stop-opacity="0"/></linearGradient>
        </defs>
        <path d="M0 59C24 59 25 2 50 2H90C115 2 116 59 140 59Z" fill="url(#phsArchFill)"/>
        <path d="M0 59C24 59 25 2 50 2H90C115 2 116 59 140 59" fill="none" stroke="url(#phsArchStroke)" stroke-width="2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
    </svg></span>
    <span class="phs-lines" aria-hidden="true"><span class="phs-line phs-line--l"></span><span class="phs-line phs-line--r"></span></span>
    <?php foreach (array_values($__phs['bar']) as $__phsK => $__it): ?>
        <?php if ($__it['href'] === null): ?>
        <button type="button" class="phs-tab" data-i="<?= $__phsK ?>" data-phs-soon>
            <span class="phs-tab-ic"><?= $__phsIc($__it['icon']) ?></span><span class="phs-tab-tx"><?= $__phsE($__it['barLabel']) ?></span>
        </button>
        <?php else: ?>
        <a class="phs-tab<?= $__it['active'] ? ' is-active is-on' : '' ?>" data-i="<?= $__phsK ?>" href="<?= $__phsE($__it['href']) ?>"<?= $__it['active'] ? ' aria-current="page"' : '' ?>>
            <span class="phs-tab-ic"><?= $__phsIc($__it['icon']) ?></span><span class="phs-tab-tx"><?= $__phsE($__it['barLabel']) ?></span>
        </a>
        <?php endif; ?>
    <?php endforeach; ?>
    <button type="button" class="phs-tab<?= $__phs['sheetActive'] ? ' is-active is-on' : '' ?>" data-i="<?= $__phsN - 1 ?>" id="phsMoreBtn" aria-haspopup="dialog" aria-expanded="false" aria-controls="phsSheet">
        <span class="phs-tab-ic"><?= $__phsIc('grid-dots') ?><i class="phs-dot js-phs-support-dot"<?= $__phs['supportUnread'] > 0 ? '' : ' hidden' ?>></i></span><span class="phs-tab-tx">Menu</span>
    </button>
</nav>
<script>
/* Continuité du glissement d'une page à l'autre : la page précédente a noté où se trouvait l'arche (sessionStorage « phs.bar.i »).
 * On y repose l'arche AVANT le premier affichage, puis on la fait glisser jusqu'à l'onglet de CETTE page. Ce script est volontairement
 * autonome et minuscule (il doit s'exécuter tout de suite, avant ph-sidebar.js qui est différé). La barre est masquée (« is-pending »)
 * jusqu'ici pour qu'elle n'apparaisse jamais, même une image, à sa position finale avant d'être repositionnée ; sans JS le CSS la révèle seul.
 * Sans stockage : l'arche est simplement déjà au bon endroit. */
(function () {
  var nav = document.getElementById('phsBar');
  try {
    var to = nav ? parseInt(nav.getAttribute('data-active'), 10) : -1;
    var n = nav ? parseInt(nav.getAttribute('data-n'), 10) : 0;
    var from = parseInt(window.sessionStorage.getItem('phs.bar.i'), 10);
    if (!nav || to < 0 || !(from >= 0 && from < n) || from === to) return;
    var tabs = nav.querySelectorAll('.phs-tab');
    var put = function (i) {
      nav.style.setProperty('--i', i);
      for (var k = 0; k < tabs.length; k++) tabs[k].classList.toggle('is-on', k === i);
    };
    // « is-boot » coupe les transitions le temps de poser la position de départ : si le navigateur a déjà calculé le style (position finale),
    // le repositionnement ne doit pas lui-même s'animer. On force ce calcul, puis on rend les transitions avant d'aller à l'onglet de la page.
    nav.classList.add('is-boot');
    put(from);
    void nav.offsetWidth;
    nav.classList.remove('is-boot');
    window.requestAnimationFrame(function () { window.requestAnimationFrame(function () { put(to); }); });
  } catch (e) { /* stockage indisponible : l'arche reste à sa place, sans glissement */ }
  finally { if (nav) nav.classList.remove('is-pending'); }
})();
</script>

<div class="phs-scrim" id="phsScrim"></div>
<div class="phs-sheet phs-sheet--full" id="phsSheet" role="dialog" aria-modal="true" aria-label="Menu" aria-hidden="true">
    <div class="phs-full-head">
        <a class="phs-brand" href="<?= $__phsB ?>/">
            <span class="phs-logo" aria-hidden="true"><?= $__phsIc('layout-grid') ?></span>
            <span class="phs-brand-tx"><b><?= $__phsE($__phs['appName']) ?></b><small>Créez votre présence digitale</small></span>
        </a>
        <button type="button" class="phs-close" id="phsSheetClose" aria-label="Fermer"><?= $__phsIc('x') ?></button>
    </div>
    <a class="phs-plan" href="<?= $__phsB ?><?= $__phs['guest'] ? '/register' : '/utilisateur/abonnement' ?>"<?= $__phs['guest'] ? ' data-ph-guest-signup' : '' ?>>
        <span class="phs-plan-ic"><?= $__phsIc('sparkles') ?></span>
        <?php if ($__phs['guest']): ?><span class="phs-plan-tx"><b>Créer un compte</b><small class="is-upgrade">Garde votre travail</small></span><?php else: ?>
        <span class="phs-plan-tx"><b><?= $__phs['plan']['name'] === 'Aucun plan' ? '' : 'Plan ' ?><?= $__phsE($__phs['plan']['name']) ?></b><small<?= $__phs['plan']['canUpgrade'] ? ' class="is-upgrade"' : '' ?>><?= $__phs['plan']['canUpgrade'] ? 'Passer au '.$__phsE($__phs['plan']['premiumName']) : 'Abonnement actif' ?></small></span><?php endif; ?>
        <?= $__phsIc('chevron-right', 'phs-ic phs-ic--sm phs-muted') ?>
    </a>
    <nav class="phs-full-nav" aria-label="Toutes les options">
        <?php foreach ($__phs['groups'] as $__g):
            // tout ce que « Mes outils » liste sur ordinateur est ici ; « Paramètres » reste dans le menu du compte (en bas)
            $__g['items'] = array_values(array_filter($__g['items'], fn ($i) => $i['key'] !== 'parametres'));
            if ($__g['items'] === []) { continue; } ?>
        <div class="phs-label"><?= $__phsE($__g['label']) ?></div>
            <?php foreach ($__g['items'] as $__it): ?>
                <?php if ($__it['href'] === null): ?>
                <button type="button" class="phs-item is-soon" data-phs-soon><?= $__phsIc($__it['icon']) ?><span class="phs-item-tx"><?= $__phsE($__it['label']) ?></span><?= $__phsBadge($__it, 'mobile') ?></button>
                <?php else: ?>
                <a class="phs-item<?= $__it['active'] ? ' is-active' : '' ?>" href="<?= $__phsE($__it['href']) ?>"<?= $__it['active'] ? ' aria-current="page"' : '' ?>><?= $__phsIc($__it['icon']) ?><span class="phs-item-tx"><?= $__phsE($__it['label']) ?></span><?= $__phsBadge($__it, 'mobile') ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
    <div class="phs-foot">
        <div class="phs-menu phs-menu--sheet" id="phsSheetMenu" role="menu" aria-label="Compte">
            <?php $__phsCompte('m-'); ?>
        </div>
        <button type="button" class="phs-user" id="phsSheetUserBtn" aria-haspopup="menu" aria-expanded="false" aria-controls="phsSheetMenu">
            <?= $__phsAvatar($__phs['user'], 'phs-avatar') ?>
            <span class="phs-user-tx"><b class="js-phs-name"><?= $__phs['guest'] ? 'Visiteur' : $__phsE($__phs['user']['name'] !== '' ? $__phs['user']['name'] : 'Mon compte') ?></b><small class="js-phs-email"><?= $__phs['guest'] ? 'Sans compte' : $__phsE($__phs['user']['email']) ?></small></span>
            <?= $__phsIc('chevrons', 'phs-ic phs-ic--sm phs-muted') ?>
        </button>
    </div>
</div>
<?php if (! empty($__phs['fab'])): ?>
<!-- Bouton flottant « + » : feuille de création (CV, portfolio, offres, lettre) — téléphone uniquement -->
<button type="button" class="phs-fab" id="phsFab" aria-haspopup="dialog" aria-expanded="false" aria-controls="phsCreate" aria-label="Créer">
    <?= $__phsIc('plus') ?>
</button>
<div class="phs-sheet phs-sheet--create" id="phsCreate" role="dialog" aria-modal="true" aria-label="Créer" aria-hidden="true">
    <div class="phs-grip" aria-hidden="true"></div>
    <div class="phs-list">
        <?php foreach ($__phs['create'] as $__c): ?>
            <?php if ($__c['href'] === null): ?>
            <button type="button" class="phs-row" data-phs-soon><span class="phs-row-ic"><?= $__phsIc($__c['icon']) ?></span><span class="phs-row-tx"><?= $__phsE($__c['label']) ?></span><span class="phs-soon">Bientôt</span></button>
            <?php else: ?>
            <a class="phs-row" href="<?= $__phsE($__c['href']) ?>"><span class="phs-row-ic"><?= $__phsIc($__c['icon']) ?></span><span class="phs-row-tx"><?= $__phsE($__c['label']) ?></span></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <button type="button" class="phs-btn phs-btn--wide" id="phsCreateClose">Non, merci</button>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- ═══════════ CONFIRMATION DE DÉCONNEXION (commune au bureau et au téléphone) ═══════════ -->
<div class="phs-dlg-scrim" id="phsLogout" aria-hidden="true">
    <div class="phs-dlg" role="alertdialog" aria-modal="true" aria-labelledby="phsLogoutTitle" aria-describedby="phsLogoutSub">
        <span class="phs-dlg-ic"><?= $__phsIc('log-out') ?></span>
        <div class="phs-dlg-title" id="phsLogoutTitle">Se déconnecter ?</div>
        <div class="phs-dlg-sub" id="phsLogoutSub">Vous allez quitter votre espace. Toutes vos données sont sauvegardées automatiquement.</div>
        <form method="POST" action="<?= $__phsB ?>/logout" class="phs-dlg-actions">
            <?= function_exists('csrf_field') ? csrf_field() : '' ?>
            <button type="button" class="phs-btn" data-phs-logout-cancel>Annuler</button>
            <button type="submit" class="phs-btn phs-btn--danger">Se déconnecter</button>
        </form>
    </div>
</div>
<div class="phs-toast" id="phsToast" role="status" aria-live="polite"></div>
<script src="<?= $__phsB ?>/js/ph-sidebar.js?v=<?= (int) @filemtime(public_path('js/ph-sidebar.js')) ?>" defer></script>
<?php if ($__phs['guest']): ?>
<!-- Compte visiteur (D-040) : bandeau « sans compte » + fenêtre « Créez votre compte » quand une action en demande un -->
<link rel="stylesheet" href="<?= $__phsB ?>/css/ph-guest.css?v=<?= (int) @filemtime(public_path('css/ph-guest.css')) ?>">
<script>window.PH_GUEST = { base: <?= json_encode($__phsB) ?> };</script>
<script src="<?= $__phsB ?>/js/ph-guest.js?v=<?= (int) @filemtime(public_path('js/ph-guest.js')) ?>" defer></script>
<?php endif; ?>

<?php include resource_path('views/user/partials/popups-assets.php'); ?>

<?php /* messages d’abonnement fixes + fenêtres explicatives */ ?>
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-bandeau-fixe.js?v=<?= (int) @filemtime(public_path('js/ph-bandeau-fixe.js')) ?>" defer></script>
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-explique.js?v=<?= (int) @filemtime(public_path('js/ph-explique.js')) ?>" defer></script>
