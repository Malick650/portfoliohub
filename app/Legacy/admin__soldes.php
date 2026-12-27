<?php /* Administration › Retrait : le vrai solde de chaque passerelle, lu chez elle à l'ouverture (D-101). */
$sdListe = \App\Services\Payment\SoldesPasserelles::LISTE;
$sdChef = ! empty($GLOBALS['adminHasAllPerms']);
$sdH = fn (string $v) => htmlspecialchars($v, ENT_QUOTES); ?>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-soldes.css?v=<?= (int) @filemtime(public_path('css/ph-soldes.css')) ?>">
<section class="sd" id="phSoldes" aria-labelledby="sdTitre">
    <div class="sd-tete">
        <div><h2 id="sdTitre">Votre argent chez chaque passerelle</h2><p>Appuyez sur une passerelle pour voir son montant.</p></div>
        <button type="button" class="sd-act" id="sdActualiser"><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg><span>Actualiser</span></button>
    </div>
    <div class="sd-choix" role="group" aria-label="Passerelles">
    <?php foreach ($sdListe as $sdC => $sdP): ?>
        <div class="sd-onglet" data-onglet="<?= $sdC ?>">
            <button type="button" data-choix="<?= $sdC ?>" aria-pressed="false" aria-controls="sd-<?= $sdC ?>"><img src="<?= BASE_PATH ?>/img/passerelles/<?= $sdC ?>.png" alt="" width="40" height="40"><strong><?= $sdH($sdP['nom']) ?></strong><small class="sd-court"><?= $sdP['direct'] ? 'Lecture…' : '' ?></small></button>
            <a class="sd-ouvrir" href="<?= $sdH($sdP['console']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Ouvrir le site de <?= $sdH($sdP['nom']) ?>" title="Ouvrir <?= $sdH($sdP['nom']) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h5"/></svg></a>
        </div>
    <?php endforeach; ?>
    </div>
    <?php foreach ($sdListe as $sdC => $sdP): ?>
        <article class="sd-carte" id="sd-<?= $sdC ?>" <?= $sdP['direct'] ? 'data-passerelle' : 'data-calcul' ?>="<?= $sdC ?>" aria-busy="<?= $sdP['direct'] ? 'true' : 'false' ?>" hidden>
            <header><h3><?= $sdH($sdP['nom']) ?></h3><span class="sd-heure"><?= $sdP['direct'] ? 'Lecture en cours…' : 'Calculé par le site' ?></span></header>
            <div class="sd-corps" aria-live="polite"><?php if ($sdP['direct']): ?><span class="sd-attente"></span><?php endif; ?></div>
            <?php if ($sdP['direct'] && $sdChef): ?><footer><button type="button" data-cle>Clé</button></footer><?php endif; ?>
        </article>
    <?php endforeach; ?>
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
<script>window.PH_SOLDES = <?= json_encode(['calculs' => array_map(fn ($m) => ['moneroo' => \App\Support\Paiement\Soldes::retirable($m)] + (\App\Support\Paiement\Soldes::parPasserelle()[$m] ?? []), ['live' => 'live', 'sandbox' => 'sandbox']),
    'base' => BASE_PATH, 'jeton' => csrf_token(), 'chef' => $sdChef,
    'passerelles' => array_map(fn ($p) => array_intersect_key($p, ['nom' => 1, 'note' => 1, 'cle' => 1, 'page' => 1]), array_filter($sdListe, fn ($p) => $p['direct']))],
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= BASE_PATH ?>/js/ph-soldes.js?v=<?= (int) @filemtime(public_path('js/ph-soldes.js')) ?>"></script>
