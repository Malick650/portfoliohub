<?php require __DIR__ . '/_haut.php'; $h = 'htmlspecialchars'; $debut = in_array($cle, ['stage', 'sans-experience'], true); $wMetier = $cle; $wNom = 'CV ' . $m['ce']; $cheminPage = 'exemple-cv/' . $cle;
$vives = \App\Services\Seo\OffresVivantes::metier($cle); ?>
<main>
<div class="gd-t"><?php $fil = $m['nom']; $parent = ['Modèles de CV', '/modeles-de-cv']; require __DIR__ . '/_fil.php'; ?><div class="gd-in gd-tete gd-seul"><div>
    <h1>Exemple de CV <?= $h($m['ce']) ?></h1>
    <p>Un CV complet à reprendre en ligne ou dans Word, avec les phrases qui convainquent, les erreurs à éviter et la lettre.</p>
    <p class="gd-act gd-gauche"><a class="gd-b" href="<?= $b ?>/utilisateur/cv">Créer mon CV en ligne</a><a class="gd-b gd-b2" href="#word">Télécharger en Word</a></p>
    <small>Sans inscription pour commencer. Les modèles Word sont gratuits.</small>
</div></div></div>
<div class="gd-s gd-in gd-ex">
    <article class="gd-feuille">
        <h2><?= $h($m['nom']) ?></h2>
        <p><?= $h($m['accroche']) ?></p>
        <h3><?= $debut ? 'Projets et engagements' : 'Expérience' ?></h3>
        <?php foreach ($d['exp'] as [$poste, $lieu, $periode, $points]): ?><p class="gd-poste"><strong><?= $h($poste) ?></strong><span><?= $h($lieu . ', ' . $periode) ?></span></p><ul><?php foreach ($points as $x): ?><li><?= $h($x) ?></li><?php endforeach; ?></ul><?php endforeach; ?>
        <h3>Formation</h3>
        <ul><?php foreach ($d['formation'] as $x): ?><li><?= $h($x) ?></li><?php endforeach; ?></ul>
        <h3>Compétences</h3>
        <ul class="gd-puces"><?php foreach ($m['competences'] as $x): ?><li><?= $h($x) ?></li><?php endforeach; ?></ul>
        <h3>Langues, outils et permis</h3>
        <p><?= $h($d['plus']) ?></p>
        <small class="gd-note">Personne et entreprises fictives. Remplacez chaque ligne par ce que vous avez vraiment fait, et accordez les mots au féminin si besoin.</small>
    </article>
    <div>
        <h2>Notre conseil pour ce CV</h2>
        <p><?= $h($m['conseil']) ?></p>
        <h2><?= $debut ? 'Missions et engagements à citer' : 'Missions à citer' ?></h2>
        <ul class="gd-li"><?php foreach ($m['missions'] as $x): ?><li><?= $h($x) ?></li><?php endforeach; ?></ul>
        <h2>La lettre qui va avec</h2>
        <div class="gd-lt">
            <p>Madame, Monsieur,</p>
            <p><?= $h($m['lettre']) ?></p>
            <p>Je serais heureux d’échanger avec vous sur ce poste. Je vous prie d’agréer, Madame, Monsieur, l’expression de mes salutations distinguées.</p>
        </div>
        <p class="gd-act gd-gauche"><a class="gd-b" href="<?= $b ?>/utilisateur/lettres">Écrire ma lettre</a><a class="gd-b gd-b2" href="<?= $b ?>/telecharger/lettre-<?= $h($cle) ?>.docx" rel="nofollow" download>La lettre en Word</a></p>
    </div>
</div>
<section class="gd-s gd-in" id="word">
    <h2>Trois modèles Word à télécharger</h2>
    <p class="gd-ch">Gratuits, sans compte ni adresse e-mail. Ils s’ouvrent dans Word, Google Docs et LibreOffice, et le texte ci-dessus y est déjà.</p>
    <?php require __DIR__ . '/_word.php'; ?>
</section>
<section class="gd-s gd-in gd-deux">
    <h2><?= $debut ? 'L’accroche selon votre parcours' : 'L’accroche selon votre expérience' ?></h2>
    <div class="gd-acc"><h3><?= $debut ? 'Vous commencez tout juste' : 'Débutant' ?></h3><p><?= $h($d['debutant']) ?></p><h3><?= $debut ? 'Vous avez déjà quelques missions' : 'Confirmé' ?></h3><p><?= $h($d['confirme']) ?></p></div>
</section>
<section class="gd-s gd-in gd-deux">
    <h2>Des phrases qui convainquent</h2>
    <div class="gd-tab" tabindex="0" role="region" aria-label="Phrases faibles et phrases qui convainquent"><table><thead><tr><th scope="col">Trop vague</th><th scope="col">À écrire plutôt</th></tr></thead><tbody><?php foreach ($d['phrases'] as [$x, $y]): ?><tr><td><?= $h($x) ?></td><th scope="row"><?= $h($y) ?></th></tr><?php endforeach; ?></tbody></table></div>
</section>
<section class="gd-s gd-in gd-deux">
    <h2>Les mots à reprendre de l’annonce</h2>
    <div><p class="gd-ch">N’utilisez que ceux qui sont vrais pour vous. Certains recruteurs passent les CV dans un logiciel qui cherche ces mots.</p><ul class="gd-puces"><?php foreach ($d['mots'] as $x): ?><li><?= $h($x) ?></li><?php endforeach; ?></ul></div>
</section>
<section class="gd-s gd-in gd-deux">
    <h2>Les erreurs à éviter</h2>
    <ul class="gd-li"><?php foreach ($d['erreurs'] as $x): ?><li><?= $h($x) ?></li><?php endforeach; ?></ul>
</section>
<section class="gd-s gd-in gd-deux">
    <h2>À préparer pour l’entretien</h2>
    <ul class="gd-li"><?php foreach ($d['entretien'] as $x): ?><li><?= $h($x) ?></li><?php endforeach; ?></ul>
</section>
<?php if ($vives['total'] >= 3): ?>
<section class="gd-s gd-in">
    <h2><?= $debut ? 'Annonces récentes pour vous' : 'Annonces récentes pour ce métier' ?></h2>
    <ul class="gd-off"><?php foreach ($vives['offres'] as $o): ?><li><a href="<?= $b ?>/utilisateur/offres-emploi" rel="nofollow"><strong><?= $h($o['titre']) ?></strong><span><?= $h($o['employeur']) ?></span><em><?= $h($o['ville'] !== '' ? $o['ville'] : \App\Services\Jobs\JobSearchEngine::countryName($o['pays'])) ?></em></a></li><?php endforeach; ?></ul>
</section>
<?php endif; ?>
<section class="gd-s gd-in gd-deux">
    <h2>Questions fréquentes</h2>
    <div class="gd-faq"><?php foreach ($d['faq'] as $i => [$q, $r]): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= $h($q) ?></summary><p><?= $h($r) ?></p></details><?php endforeach; ?></div>
</section>
<?php $g = ['groupe' => 'metier']; require __DIR__ . '/_voisins.php'; require __DIR__ . '/_auteur.php'; ?>
</main>
<?php require __DIR__ . '/_bas.php'; ?>
