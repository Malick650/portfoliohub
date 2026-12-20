<?php
/**
 * Démonstration « Offres d'emploi » de la page d'accueil (D-057).
 * Réplique non cliquable de la page des offres : la recherche se tape seule, un curseur ouvre une offre, la fenêtre de détail défile.
 *
 * @var array  $demoOffres  App\Services\Accueil\Demonstrations::offres()
 * @var string $demoLienOffres
 */
$__cas = $demoOffres['cas'] ?? [];
$__c0 = $__cas[0] ?? null;
$__ic = [
    'pin' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0114 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>',
    'doc' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>',
    'clock' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
    'star' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg>',
    'cal' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
    'brief' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5h6v2"/></svg>',
];
$__carte = static function (array $o, int $i) use ($__ic): string {
    $ini = mb_strtoupper(mb_substr(preg_replace('/^via /', '', $o['emp'] !== '' ? $o['emp'] : $o['titre']) ?? '?', 0, 1));
    return '<article class="dmo-card" data-i="' . $i . '"><span class="dmo-logo">' . htmlspecialchars($ini) . '</span><div class="dmo-c">'
        . '<h3>' . htmlspecialchars($o['titre']) . '</h3>'
        . ($o['emp'] !== '' ? '<p class="dmo-emp">' . htmlspecialchars($o['emp']) . '</p>' : '')
        . ($o['extrait'] !== '' ? '<p class="dmo-ext">' . htmlspecialchars($o['extrait']) . '</p>' : '')
        . '<p class="dmo-meta">' . ($o['contrat'] !== '' ? '<span>' . $__ic['doc'] . htmlspecialchars($o['contrat']) . '</span>' : '')
        . ($o['lieu'] !== '' ? '<span>' . $__ic['pin'] . htmlspecialchars($o['lieu']) . '</span>' : '') . '</p></div>'
        . '<span class="dmo-star">' . $__ic['star'] . '</span>'
        . ($o['quand'] !== '' ? '<span class="dmo-date">' . $__ic['clock'] . htmlspecialchars($o['quand']) . '</span>' : '') . '</article>';
};
?>
<section class="dm dm--first" id="demo-offres" aria-labelledby="dmOffresTitre">
    <div class="container dm-head dm-head--center">
        <p class="dm-kicker">Offres d'emploi, stages et bourses</p>
        <h2 class="dm-title" id="dmOffresTitre">Votre prochain emploi est déjà en ligne.<br>Nous le trouvons pour vous.</h2>
        <p class="dm-sub">
            <?php if (($demoOffres['total'] ?? 0) > 50): ?><strong><?= number_format((int) $demoOffres['total'], 0, ',', ' ') ?> offres actives</strong> en ce moment, rassemblées depuis les sites d'emploi, LinkedIn et Facebook.<?php else: ?>Les offres des sites d'emploi, de LinkedIn et de Facebook, rassemblées au même endroit.<?php endif; ?>
            Tapez un métier, choisissez un pays : le reste, c'est nous.
        </p>
    </div>

    <?php if ($__c0): ?>
    <div class="dm-wide">
        <div class="dm-win dmo" id="dmOffres" inert aria-hidden="true">
            <div class="dmo-tabs"><span class="is-on">Tout</span><span>Emploi</span><span>Stage</span><span>Bourse</span></div>
            <div class="dmo-form">
                <div class="dmo-f dmo-f--q"><span>Que recherchez-vous ?</span><div class="dm-in" data-k="q"><?= htmlspecialchars($__c0['q']) ?></div></div>
                <div class="dmo-f"><span>Ville</span><div class="dm-in is-ph">Toutes les villes</div></div>
                <div class="dmo-f"><span>Pays</span><div class="dm-in dm-select" data-k="pays"><?= htmlspecialchars($__c0['paysNom']) ?></div></div>
                <div class="dmo-go" data-k="go">Rechercher</div>
            </div>
            <div class="dmo-bar">
                <span class="dmo-chip is-on">Toutes les offres</span><span class="dmo-chip">Pour vous</span><span class="dmo-chip">Ce que je cherche</span>
                <span class="dmo-bar-r"><span><?= $__ic['cal'] ?>Publié : toutes dates</span><span><?= $__ic['brief'] ?>Type de poste</span><span><?= $__ic['star'] ?>Offres sauvegardées</span></span>
            </div>
            <?php if (! empty($demoOffres['metiers'])): ?>
            <p class="dmo-hot">Métiers qui recrutent le plus en ce moment :
                <?php foreach ($demoOffres['metiers'] as [$__l, $__n]): ?><span class="dmo-tag"><?= htmlspecialchars($__l) ?> <b><?= (int) $__n ?></b></span><?php endforeach; ?>
            </p>
            <?php endif; ?>
            <p class="dmo-status" data-k="status"><strong><?= (int) $__c0['total'] ?></strong> offres pour « <?= htmlspecialchars($__c0['q']) ?> » · <?= htmlspecialchars($__c0['paysNom']) ?></p>
            <div class="dmo-results">
                <div class="dmo-load" data-k="load"></div>
                <div class="dmo-list" data-k="list"><?php foreach ($__c0['offres'] as $__i => $__o) { echo $__carte($__o, $__i); } ?></div>
                <aside class="dmo-drawer" data-k="drawer">
                    <div class="dmo-dr-head"><span data-k="drTitre"></span><span class="dmo-x" data-k="drClose">×</span></div>
                    <div class="dmo-dr-body" data-k="drBody"></div>
                    <div class="dmo-dr-foot"><span class="dmo-save"><?= $__ic['star'] ?>Sauvegarder</span><span class="dmo-open">Voir l'offre</span></div>
                </aside>
            </div>
            <span class="dm-cursor" data-k="cursor"></span>
        </div>
    </div>
    <script type="application/json" id="dmOffresData"><?= json_encode($__cas, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <?php endif; ?>

    <div class="container dm-cta dm-cta--center">
        <a href="<?= htmlspecialchars($demoLienOffres) ?>" class="btn btn-primary dm-btn">Trouver mon emploi maintenant</a>
        <span>Gratuit, sans inscription pour chercher. Postulez avec votre CV PortfolioHub.</span>
    </div>
</section>
