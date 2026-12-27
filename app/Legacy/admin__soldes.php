<?php /* Administration › Retrait : le vrai solde de chaque passerelle, lu chez elle à l'ouverture (D-101). */
$sdListe = \App\Services\Payment\SoldesPasserelles::LISTE;
$sdChef = ! empty($GLOBALS['adminHasAllPerms']);
$sdH = fn (string $v) => htmlspecialchars($v, ENT_QUOTES); ?>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-soldes.css?v=<?= (int) @filemtime(public_path('css/ph-soldes.css')) ?>">
<section class="sd" id="phSoldes" aria-labelledby="sdTitre">
    <div class="sd-tete">
        <div><h2 id="sdTitre">Votre argent chez chaque passerelle</h2><p>Montants lus directement chez elles, sans calcul du site.</p></div>
        <button type="button" class="sd-act" id="sdActualiser"><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg><span>Actualiser</span></button>
    </div>
    <div class="sd-grille">
    <?php foreach ($sdListe as $sdC => $sdP): if (! $sdP['direct']) { continue; } ?>
        <article class="sd-carte" data-passerelle="<?= $sdC ?>" aria-busy="true">
            <header><img src="<?= BASE_PATH ?>/img/passerelles/<?= $sdC ?>.png" alt="" width="44" height="44"><div><h3><?= $sdH($sdP['nom']) ?></h3><span class="sd-heure">Lecture en cours…</span></div></header>
            <div class="sd-corps" aria-live="polite"><span class="sd-attente"></span></div>
            <footer><a href="<?= $sdH($sdP['console']) ?>" target="_blank" rel="noopener noreferrer">Ouvrir <?= $sdH($sdP['nom']) ?></a><?php if ($sdChef): ?><button type="button" data-cle>Clé</button><?php endif; ?></footer>
        </article>
    <?php endforeach; ?>
    </div>
    <h3 class="sd-sous">Solde à consulter sur leur site</h3>
    <ul class="sd-autres">
    <?php foreach ($sdListe as $sdC => $sdP): if ($sdP['direct']) { continue; } ?>
        <li><a href="<?= $sdH($sdP['console']) ?>" target="_blank" rel="noopener noreferrer"><img src="<?= BASE_PATH ?>/img/passerelles/<?= $sdC ?>.png" alt="" width="36" height="36"><span><strong><?= $sdH($sdP['nom']) ?></strong><small><?= $sdH($sdP['note']) ?></small></span><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="9 6 15 12 9 18"/></svg></a></li>
    <?php endforeach; ?>
    </ul>
</section>
<?php if ($sdChef): ?>
<dialog class="sd-fen" id="sdFenetre" aria-labelledby="sdFenT">
    <form id="sdForme" autocomplete="off" novalidate>
        <h2 id="sdFenT"></h2>
        <p id="sdFenAide"></p>
        <label for="sdCle" id="sdFenL"></label>
        <input type="password" id="sdCle" autocomplete="new-password" spellcheck="false" maxlength="3000">
        <p class="sd-err" id="sdErr" role="alert" hidden></p>
        <button type="submit" class="sd-ok" id="sdOk">Vérifier et enregistrer</button>
        <div class="sd-bas"><button type="button" id="sdRetirer" hidden>Retirer la clé</button><button type="button" id="sdFermer">Fermer</button></div>
    </form>
</dialog>
<?php endif; ?>
<script>window.PH_SOLDES = <?= json_encode(['base' => BASE_PATH, 'jeton' => csrf_token(), 'chef' => $sdChef,
    'passerelles' => array_map(fn ($p) => array_intersect_key($p, ['nom' => 1, 'note' => 1, 'cle' => 1, 'page' => 1]), array_filter($sdListe, fn ($p) => $p['direct']))],
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= BASE_PATH ?>/js/ph-soldes.js?v=<?= (int) @filemtime(public_path('js/ph-soldes.js')) ?>"></script>
