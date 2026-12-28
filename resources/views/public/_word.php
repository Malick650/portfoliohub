<?php /* Trois modèles Word et leur aperçu, écrits avec le même contenu que les fichiers (D-125). Attend $b, $h, $wMetier (clé ou « vierge »), $wNom. */
$wM = \App\Services\Seo\Metiers::tous()[$wMetier] ?? null; $wD = \App\Services\Seo\MetiersDetail::un($wMetier); ?>
<ul class="gd-word"><?php foreach (\App\Services\Seo\ModeleWord::STYLES as $wCle => $wS): ?>
<li><div class="wd wd-<?= $h($wCle) ?>" aria-hidden="true"><div class="wd-h"><b>Prénom Nom</b><span><?= $h($wM['nom'] ?? 'Poste recherché') ?></span></div><i>Profil</i><p><?= $h($wM['accroche'] ?? 'Votre métier, votre expérience, ce que vous savez faire de mieux et ce que vous cherchez.') ?></p>
<i>Expérience</i><?php foreach (array_slice($wD['exp'] ?? [['Poste occupé', '', '', ['Une réalisation avec un chiffre', 'Une responsabilité précise']], ['Poste précédent', '', '', ['Une réalisation avec un chiffre']]], 0, 2) as $wE): ?><b><?= $h($wE[0]) ?></b><p><?= implode('<br>', array_map(fn ($x) => '• ' . $h($x), array_slice($wE[3], 0, 3))) ?></p><?php endforeach; ?>
<i>Formation</i><p><?= $h($wD['formation'][0] ?? 'Diplôme, établissement, année') ?></p></div>
<strong><?= $h($wS[0]) ?></strong><p><?= $h($wS[1]) ?></p>
<a class="gd-b gd-b2" href="<?= $b ?>/telecharger/cv-<?= $h($wMetier) ?>-<?= $h($wCle) ?>.docx" rel="nofollow" download>Télécharger en Word<span class="gd-cache"> le modèle <?= $h($wS[0] . ', ' . $wNom) ?></span></a></li>
<?php endforeach; ?></ul>
