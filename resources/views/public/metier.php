<?php require __DIR__ . '/_haut.php'; $h = 'htmlspecialchars'; ?>
<main>
<div class="gd-t"><?php $fil = $m['nom']; $parent = ['Modèles de CV', '/modeles-de-cv']; require __DIR__ . '/_fil.php'; ?><div class="gd-in gd-tete gd-seul"><div>
    <h1>Exemple de CV <?= $h($m['ce']) ?></h1>
    <p>Un exemple complet à reprendre, avec la lettre qui l’accompagne. Remplacez chaque ligne par ce que vous avez vraiment fait.</p>
    <a class="gd-b" href="<?= $b ?>/utilisateur/cv">Créer mon CV</a>
    <small>Sans inscription pour commencer</small>
</div></div></div>
<div class="gd-s gd-in gd-ex">
    <article class="gd-feuille">
        <h2><?= $h($m['nom']) ?></h2>
        <p><?= $h($m['accroche']) ?></p>
        <h3><?= in_array($cle, ['stage', 'sans-experience'], true) ? 'Projets et engagements' : 'Expérience' ?></h3>
        <ul><?php foreach ($m['missions'] as $x): ?><li><?= $h($x) ?></li><?php endforeach; ?></ul>
        <h3>Compétences</h3>
        <ul class="gd-puces"><?php foreach ($m['competences'] as $x): ?><li><?= $h($x) ?></li><?php endforeach; ?></ul>
    </article>
    <div>
        <h2>Notre conseil pour ce CV</h2>
        <p><?= $h($m['conseil']) ?></p>
        <h2>La lettre qui va avec</h2>
        <div class="gd-lt">
            <p>Madame, Monsieur,</p>
            <p><?= $h($m['lettre']) ?></p>
            <p>Je serais heureux d’échanger avec vous sur ce poste. Je vous prie d’agréer, Madame, Monsieur, l’expression de mes salutations distinguées.</p>
        </div>
        <a class="gd-b gd-b2" href="<?= $b ?>/utilisateur/lettres">Écrire ma lettre</a>
    </div>
</div>
<?php $g = ['groupe' => 'metier']; require __DIR__ . '/_voisins.php'; ?>
</main>
<?php require __DIR__ . '/_bas.php'; ?>
