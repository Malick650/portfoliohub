<?php
/** Première étape de l'inscription (D-143) : choix de la formule. Noms, prix et contenus viennent de la base. Variables : $formules, $suite (autres paramètres de l'adresse). */
$titrePage = 'Choisir un abonnement';
$h = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$lien = static fn ($p): string => $h(rtrim((string) BASE_PATH, '/') . '/register?' . http_build_query(['plan' => (int) $p->id] + array_filter($suite, 'is_scalar')));
$erreur = session('errors')?->first();
$gratuite = $formules->contains(fn ($p) => (float) $p->prix === 0.0);
ob_start(); require resource_path('views/public/_haut.php'); echo str_replace('</head>', '<meta name="robots" content="noindex"><style>
.cf{padding-top:112px;padding-bottom:72px}.cf h1{font-size:clamp(1.625rem,3.4vw,2.5rem);line-height:1.15;font-weight:600;letter-spacing:-.02em;text-wrap:balance}
.cf-sous{margin-top:10px;color:var(--d);max-width:56ch}.cf-etape{font-size:.9375rem;color:var(--d);margin-bottom:8px}
.cf-err{margin-top:18px;padding:12px 16px;border-radius:10px;background:#fef2f2;color:#991b1b}
.cf-l{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,270px),1fr));gap:18px;margin-top:28px;align-items:stretch}
.cf-p{display:flex;flex-direction:column;border:1px solid var(--b);border-radius:12px;padding:22px;background:#fff}
.cf-p h2{font-size:1.125rem;font-weight:600;overflow-wrap:anywhere}.cf-prix{margin-top:6px;font-size:1.75rem;font-weight:600;font-variant-numeric:tabular-nums}
.cf-prix small{font-size:1rem;font-weight:400;color:var(--d)}.cf-desc{margin-top:8px;font-size:1rem;color:var(--d)}
.cf-p ul{list-style:none;margin:16px 0 20px}.cf-p li{position:relative;padding:5px 0 5px 26px;font-size:1rem}
.cf-p li::before{content:"";position:absolute;left:4px;top:11px;width:6px;height:11px;border:solid var(--a);border-width:0 2px 2px 0;transform:rotate(45deg)}
.cf-p .gd-b{margin-top:auto;width:100%;min-height:48px;padding:10px 14px;line-height:1.3;text-wrap:balance;text-align:center;justify-content:center}.cf-unite{margin:0 0 18px;padding-top:12px;border-top:1px solid var(--b);font-size:1rem;color:var(--d)}.cf-unite b{display:block;font-weight:600;color:inherit}.cf-bas{margin-top:22px;color:var(--d)}.cf-non{display:inline-flex;align-items:center;min-height:44px;font-weight:600}
@media(max-width:600px){.cf{padding-top:96px;padding-bottom:48px}.cf-l{gap:14px;margin-top:20px}.cf-p{padding:18px}}
.cf-unite ul{display:grid;gap:8px;margin:8px 0 0;padding:0;list-style:none}.cf-unite li small{display:block;font-size:.875rem;opacity:.8}
</style></head>', (string) ob_get_clean()); ?>
<main class="gd-in cf">
    <p class="cf-etape">Étape 1 sur 2</p>
    <h1>Choisissez votre abonnement</h1>
    <p class="cf-sous"><?= $gratuite ? 'Vous pourrez en changer quand vous voulez.' : 'Vous créez ensuite votre compte, puis vous payez.' ?> Aucun prélèvement automatique.</p>
    <?php if ($erreur): ?><p class="cf-err" role="alert"><?= $h($erreur) ?></p><?php endif; ?>
    <div class="cf-l">
    <?php foreach ($formules as $p): $z = (float) $p->prix === 0.0; $jours = (int) $p->duree_jours; ?>
        <section class="cf-p">
            <h2><?= $h($p->nom) ?></h2>
            <div class="cf-prix"><?= $h(\App\Support\Paiement\Devises::montant($p->prix, $p->devise ?? 'XOF')) ?> <small><?= $jours > 0 && ! $z ? 'pour ' . $jours . ' jours' : 'sans limite de durée' ?></small></div>
            <?php if (trim((string) $p->description) !== ''): ?><p class="cf-desc"><?= $h($p->description) ?></p><?php endif; ?>
            <ul><?php foreach (\App\Services\Billing\PlanService::avantages($p) as $a): ?><li><?= $h($a) ?></li><?php endforeach; ?></ul>
            <?php if ($z): ?><div class="cf-unite"><b>Vous payez seulement ce que vous utilisez</b><ul><?php foreach (\App\Services\Billing\Tarifs::lignes() as [$n, $px, $c]): ?><li><?= htmlspecialchars($n) ?> : <strong><?= htmlspecialchars($px) ?></strong><small><?= htmlspecialchars($c) ?></small></li><?php endforeach; ?></ul></div><?php endif; ?>
            <a class="gd-b" href="<?= $lien($p) ?>">Continuer avec le plan <?= $h($p->nom) ?></a>
        </section>
    <?php endforeach; ?>
    </div>
    <p class="cf-bas"><a class="cf-non" href="<?= $lien($formules->first()) ?>">Non merci, continuer mon inscription</a> avec le plan <?= $h($formules->first()->nom) ?>.</p>
    <p class="cf-bas">Déjà un compte ? <a href="<?= $h(rtrim((string) BASE_PATH, '/')) ?>/login">Se connecter</a></p>
</main>
<?php require_once app_path('Legacy/pub__footer_public.php'); ?>
</body>
</html>
