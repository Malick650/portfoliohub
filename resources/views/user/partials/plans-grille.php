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
            'Modifications par document' => fn ($p) => $limite($p['nb_tentatives_modification'] ?? 0),
            'Recherches d’offres, chaque jour' => fn ($p) => $quota($p, 'recherches_jour'),
            'Recherches en direct sur Internet, chaque jour' => fn ($p) => (string) $appels($p)['jour'],
            'Recherches en direct sur Internet, chaque mois' => fn ($p) => (string) $appels($p)['mois'],
            'Lettres enregistrées' => fn ($p) => $quota($p, 'lettres_max'),
            'Lettres par IA, chaque mois' => fn ($p) => $quota($p, 'lettres_ia_mois'),
            'Documents lus par l’IA, chaque mois' => fn ($p) => $quota($p, 'imports_ia_mois'),
            'CV adaptés à une offre, chaque mois' => fn ($p) => $quota($p, 'adaptations_mois'),
            'Suggestions de texte, chaque mois' => fn ($p) => $quota($p, 'textes_ia_mois'),
            'Traductions, chaque mois' => fn ($p) => $quota($p, 'traductions_mois'),
        ],
        'Tarifs à l’unité' => [
            'Création d’un portfolio' => fn ($p) => (float) $p['prix'] > 0 || (float) ($p['prix_creation_portfolio'] ?? 0) == 0 ? 'Inclus' : $__e(\App\Support\Paiement\Devises::prix($p['prix_creation_portfolio'], $p['devise'])),
            'Création d’un CV' => fn ($p) => (float) $p['prix'] > 0 || (float) ($p['prix_creation_cv'] ?? 500) == 0 ? 'Inclus' : $__e(\App\Support\Paiement\Devises::prix($p['prix_creation_cv'] ?? 500, $p['devise'])),
        ],
        'Fonctions' => [
            'Suggestions et analyse par l’IA' => fn ($p) => $droit($p, 'ia_active'),
            'Lecture de documents par l’IA' => fn ($p) => $droit($p, 'extraction_active'),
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
            <div class="ab-plan-price"><?php [$__n, $__m] = \App\Support\Paiement\Devises::parts($plan['prix'], $plan['devise']); ?><?= $__e($__n) ?> <small><?= $__e($__m) ?></small></div>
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
                <?php elseif ($plan['deja_utilise'] ?? false): ?><button type="button" class="phb phb--soft" disabled>Déjà utilisé</button>
                <?php else: ?><a href="<?= $__lien($plan) ?>" class="phb <?= $isFree ? 'phb--line' : 'phb--primary' ?>"<?php if ($isFree): ?> data-free-id="<?= (int) $plan['id'] ?>" data-free-name="<?= $__e($plan['nom']) ?>"<?php endif; ?>><?= $isFree ? 'Continuer avec le plan ' . $__e($plan['nom']) : 'Souscrire' ?></a><?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php $__lignes = rescue(fn () => \App\Services\Billing\Tarifs::lignes(), [], false); if ($__lignes): /* D-144 : mêmes prix et quantités que ceux réglés par l'administrateur */ ?>
<section class="ab-unite" aria-labelledby="abUnite">
    <h3 id="abUnite">Payer un seul service</h3>
    <p>Sans changer de plan, ou quand vous avez utilisé tout ce qu’il comprend. L’achat reste disponible jusqu’à ce que vous l’utilisiez.</p>
    <ul>
        <?php foreach ($__lignes as [$__n, $__prix, $__c]): ?><li><span><b><?= $__e($__n) ?></b><small><?= $__e($__c) ?></small></span><strong><?= $__e($__prix) ?></strong></li><?php endforeach; ?>
    </ul>
</section>
<style>
.ab-unite{margin-top:1.75rem;padding:1.5rem;border:1px solid var(--border-card,rgba(16,24,40,.12));border-radius:1rem;background:var(--surface,#fff);text-align:left}
.ab-unite h3{margin:0;font-size:1.1rem;font-weight:600;color:var(--text,#101828)}.ab-unite>p{max-width:62ch;margin:.375rem 0 1rem;font-size:.9375rem;line-height:1.55;color:var(--text-3,#5b6474)}
.ab-unite ul{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,20rem),1fr));gap:0 2.25rem;margin:0;padding:0;list-style:none}
.ab-unite li{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;padding:.875rem 0;border-top:1px solid var(--border-card,rgba(16,24,40,.12))}
.ab-unite li span{min-width:0}.ab-unite li b{display:block;font-size:.9375rem;font-weight:600;color:var(--text,#101828)}.ab-unite li small{display:block;margin-top:.125rem;font-size:.875rem;line-height:1.45;color:var(--text-3,#5b6474)}
.ab-unite li strong{flex:none;font-size:.9375rem;font-weight:600;white-space:nowrap;color:var(--text,#101828)}
@media(max-width:640px){.ab-unite{padding:1.125rem 1rem}}
</style>
<?php endif; ?>
