<?php /* Grille des plans, commune à la page Abonnement et à l'accueil. */
$__lien = $__lien ?? static fn (array $p): string => $__base . '/utilisateur/paiement/' . (int) $p['id']; ?>
<?php
    $oui = '<span class="am-oui"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Oui</span>';
    $non = '<span class="am-non">Non</span>';
    $droit = fn (array $p, string $k) => array_key_exists($k, $p) && ! (int) $p[$k] ? $non : $oui;
    $quota = fn (array $p, string $k) => isset($p[$k]) ? (string) (int) $p[$k] : 'Illimité';
    $limite = fn ($v) => (int) $v === 0 ? 'Illimité' : (string) (int) $v;
    $appels = fn (array $p) => array_key_exists('offres_temps_reel', $p) && ! (int) $p['offres_temps_reel'] ? ['jour' => 0, 'mois' => 0]
        : \App\Services\Billing\QuotaRecherche::limitesDe(isset($p['appels_jour']) ? (int) $p['appels_jour'] : null, isset($p['appels_mois']) ? (int) $p['appels_mois'] : null);
    // Lignes de la grille : libellé => valeur (HTML sûr) pour une offre
    $grille = [
        'Limites' => [
            'Durée' => fn ($p) => (int) $p['duree_jours'] === 0 ? 'Illimitée' : (int) $p['duree_jours'] . ' jours',
            'Portfolios' => fn ($p) => isset($p['portfolios_inclus']) && ! (int) $p['portfolios_inclus'] ? $non : $limite($p['nombre_portfolios_max']),
            'CV' => fn ($p) => isset($p['cv_inclus']) && ! (int) $p['cv_inclus'] ? $non : $limite($p['nombre_cv_max'] ?? 0),
            'Modifications par CV ou portfolio' => fn ($p) => $limite($p['nb_tentatives_modification'] ?? 0),
            'Recherches d’offres, chaque jour' => fn ($p) => $quota($p, 'recherches_jour'),
            'Recherches en direct sur Internet, chaque jour' => fn ($p) => (string) $appels($p)['jour'],
            'Recherches en direct sur Internet, chaque mois' => fn ($p) => (string) $appels($p)['mois'],
            'Lettres enregistrées' => fn ($p) => $quota($p, 'lettres_max'),
            'Lettres par IA, chaque mois' => fn ($p) => $quota($p, 'lettres_ia_mois'),
            'Documents lus par l’IA, chaque mois' => fn ($p) => $quota($p, 'imports_ia_mois'),
            'CV adaptés à une offre, chaque mois' => fn ($p) => $quota($p, 'adaptations_mois'),
            'Suggestions de texte, chaque mois' => fn ($p) => $quota($p, 'textes_ia_mois'),
            'Traductions, chaque mois' => fn ($p) => $quota($p, 'traductions_mois'),
            'Traduction supplémentaire' => fn ($p) => (float) ($p['prix_traduction'] ?? 0) > 0 ? number_format((float) $p['prix_traduction'], 0, ',', ' ') . ' ' . htmlspecialchars(\App\Support\Paiement\Devises::nom($p['devise'])) : '<span class="am-non">Non vendue</span>',
        ],
        'Tarifs à l’unité' => [
            'Création d’un portfolio' => fn ($p) => (float) $p['prix'] > 0 || (float) ($p['prix_creation_portfolio'] ?? 0) == 0 ? 'Gratuit' : $__fmt($p['prix_creation_portfolio']) . ' ' . $__e(\App\Support\Paiement\Devises::nom($p['devise'])),
            'Création d’un CV' => fn ($p) => (float) $p['prix'] > 0 || (float) ($p['prix_creation_cv'] ?? 500) == 0 ? 'Gratuit' : $__fmt($p['prix_creation_cv'] ?? 500) . ' ' . $__e(\App\Support\Paiement\Devises::nom($p['devise'])),
        ],
        'Fonctions' => [
            'Intelligence artificielle' => fn ($p) => $droit($p, 'ia_active'),
            'Offres d’emploi en direct' => fn ($p) => $droit($p, 'offres_temps_reel'),
            'Alertes de nouvelles offres' => fn ($p) => $droit($p, 'offres_alertes'),
        ],
    ];
?>
<?php if (empty($allPlans)): ?>
    <p class="ab-vide">Aucune offre pour le moment. Revenez bientôt.</p>
<?php else: ?>
    <div class="ab-plans" id="cardsGrid">
        <?php foreach ($allPlans as $plan):
            $isCurrent = $currentSub && (int) ($currentSub['id'] ?? 0) === (int) $plan['id'] && ($currentSub['is_active'] ?? false);
            $isFree = (float) $plan['prix'] == 0; ?>
        <article class="ab-plan<?= $isCurrent ? ' is-current' : '' ?>">
            <div class="ab-plan-top">
            <header class="ab-plan-head">
                <h3><?= $__e($plan['nom']) ?></h3>
                <?php if ($isCurrent): ?><span class="ab-plan-tag">Plan actuel</span><?php endif; ?>
            </header>
            <div class="ab-plan-price"><?php if ($isFree): ?>Gratuit<?php else: ?><?= $__fmt($plan['prix']) ?> <small><?= $__e(\App\Support\Paiement\Devises::nom($plan['devise'])) ?></small><?php endif; ?></div>
            <?php if (! empty($plan['description'])): ?><p class="ab-plan-desc"><?= $__e($plan['description']) ?></p><?php endif; ?>
            </div>
            <table class="ab-t">
                <?php foreach ($grille as $groupe => $lignes): ?>
                <tbody>
                    <tr class="ab-g"><th colspan="2" scope="colgroup"><?= $groupe ?></th></tr>
                    <?php foreach ($lignes as $libelle => $valeur): ?>
                    <tr><th scope="row"><?= $libelle ?></th><td><?= $valeur($plan) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
                <?php endforeach; ?>
            </table>
            <div class="ab-plan-action">
                <?php if ($isCurrent): ?><button type="button" class="phb phb--soft" disabled>Plan actuel</button>
                <?php else: ?><a href="<?= $__lien($plan) ?>" class="phb <?= $isFree ? 'phb--line' : 'phb--primary' ?>"<?php if ($isFree): ?> data-free-id="<?= (int) $plan['id'] ?>" data-free-name="<?= $__e($plan['nom']) ?>"<?php endif; ?>><?= $isFree ? 'Activer gratuitement' : 'Souscrire' ?></a><?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
        