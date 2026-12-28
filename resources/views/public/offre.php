<?php require __DIR__ . '/_haut.php'; $h = 'htmlspecialchars'; $pays = \App\Services\Jobs\JobSearchEngine::countryName((string) $o->pays); $cp = \App\Services\Seo\PaysEmploi::cle((string) $o->pays);
$niveau = $o->niveau_etudes !== null ? \App\Services\Opportunites\Relation\DepotOffre::NIVEAUX[(int) $o->niveau_etudes] ?? '' : '';
$faits = array_filter(['Employeur' => $o->employeur, 'Lieu' => implode(', ', array_filter([$o->ville, $pays])) . ($o->teletravail ? ', télétravail possible' : ''), 'Contrat' => $o->type_contrat, 'Niveau' => $niveau,
    'Expérience' => $o->experience_min ? (int) $o->experience_min . ((int) $o->experience_min > 1 ? ' ans' : ' an') . ' au moins' : '', 'Date limite' => $o->date_limite ? date('d/m/Y', strtotime((string) $o->date_limite)) : '', 'Publiée le' => date('d/m/Y', strtotime((string) $o->created_at))]); ?>
<main>
<div class="gd-t"><?php $fil = $o->titre; $parent = $cp ? ['Emploi ' . \App\Services\Seo\PaysEmploi::ou((string) $o->pays), '/offres-d-emploi/' . $cp] : ['Offres d’emploi', '/offres-d-emploi']; require __DIR__ . '/_fil.php'; ?><div class="gd-in gd-tete gd-seul gd-offre"><div>
    <h1><?= $h($o->titre) ?></h1>
    <p><?= $h($o->employeur . ', ' . ($o->ville ?: $pays)) ?></p>
    <a class="gd-b" href="#postuler">Postuler</a>
    <small>Postuler est toujours gratuit.</small>
</div></div></div>
<div class="gd-s gd-in gd-ex">
    <article><h2>Le poste</h2><?php foreach (preg_split('/\n{2,}/', $o->texte) ?: [] as $p): ?><p class="gd-txt"><?= nl2br($h(trim($p)), false) ?></p><?php endforeach; ?>
        <?php if ($o->competences): ?><h2 class="gd-h">Compétences demandées</h2><ul class="gd-puces"><?php foreach ($o->competences as $x): ?><li><?= $h($x) ?></li><?php endforeach; ?></ul><?php endif; ?></article>
    <div><h2>En résumé</h2><dl class="gd-recu"><?php foreach ($faits as $k => $x): ?><div><dt><?= $h($k) ?></dt><dd><?= $h((string) $x) ?></dd></div><?php endforeach; ?></dl></div>
</div>
<section class="gd-s gd-in gd-deux" id="postuler">
    <h2>Postuler</h2>
    <div><p>Envoyez votre CV et une courte lettre directement au recruteur<?= $o->date_limite ? ', avant le ' . date('d/m/Y', strtotime((string) $o->date_limite)) : '' ?>.</p>
    <ul class="gd-li"><?php if ($o->contact_email): ?><li>E-mail : <a href="mailto:<?= $h($o->contact_email) ?>?subject=<?= rawurlencode('Candidature : ' . $o->titre) ?>"><?= $h($o->contact_email) ?></a></li><?php endif; ?>
        <?php if ($o->contact_tel): ?><li>Téléphone : <a href="tel:<?= $h((string) preg_replace('/[^0-9+]/', '', $o->contact_tel)) ?>"><?= $h($o->contact_tel) ?></a></li><?php endif; ?>
        <?php if (preg_match('#^https?://#i', (string) $o->lien_source)): ?><li>Formulaire du recruteur, sur <a href="<?= $h($o->lien_source) ?>" rel="nofollow ugc noopener noreferrer" target="_blank"><?= $h((string) parse_url((string) $o->lien_source, PHP_URL_HOST)) ?></a>, un autre site que le nôtre</li><?php endif; ?></ul>
    <p class="gd-act gd-gauche"><a class="gd-b" href="<?= $b ?>/utilisateur/cv">Préparer mon CV</a><a class="gd-b gd-b2" href="<?= $b ?>/utilisateur/lettres">Écrire ma lettre</a></p></div>
</section>
<section class="gd-s gd-in gd-deux">
    <h2>Restez prudent</h2>
    <ul class="gd-li"><li>Ne payez jamais pour un dossier, une formation, une tenue ou un visa.</li><li>Ne donnez ni mot de passe, ni code reçu par SMS, ni code secret Mobile Money.</li><li>Une demande étrange ? <a href="<?= $b ?>/contact">Signalez cette offre</a>, nous la retirerons.</li></ul>
</section>
<?php $g = ['groupe' => 'pays']; $cle = 'offres-d-emploi/' . $cp; require __DIR__ . '/_voisins.php'; ?>
</main>
<?php require __DIR__ . '/_bas.php'; ?>
