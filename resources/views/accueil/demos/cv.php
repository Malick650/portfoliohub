<?php
/**
 * Démonstration « Créateur de CV » de la page d'accueil (D-057).
 * Réplique non cliquable de l'éditeur ; à droite, un VRAI modèle de CV (aperçu public, données fictives) mis à jour à chaque lettre.
 *
 * @var list<array{slug:string,nom:string,url:string}> $demoModelesCv
 * @var string $demoLienCv
 */
$__ico = static fn (string $d): string => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>';
$__chev = $__ico('<path d="M6 9l6 6 6-6"/>');
$__dots = $__ico('<circle cx="12" cy="5" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="12" cy="19" r="1.4"/>');
$__ferme = static fn (string $titre, string $sous, string $icone) => '<div class="dme-card is-closed"><div class="dme-card-h"><span class="dme-card-ic">' . $icone . '</span><div><p class="dme-card-t">' . $titre . '</p><p class="dme-card-s">' . $sous . '</p></div><span class="dme-round">' . '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>' . '</span></div></div>';
?>
<section class="dm" id="demo-cv" aria-labelledby="dmCvTitre">
    <div class="container dm-head">
        <p class="dm-kicker">Créateur de CV</p>
        <h2 class="dm-title" id="dmCvTitre">Un CV qui décroche des entretiens,<br>prêt en 5 minutes.</h2>
        <p class="dm-sub">Vous remplissez à gauche, votre CV se met en page à droite, à chaque lettre. Changez de modèle en un clic, réglez l'en-tête, téléchargez en PDF.</p>
    </div>
    <div class="dm-wide">
        <div class="dm-win dme" id="dmCv" inert aria-hidden="true" data-modeles="<?= htmlspecialchars(json_encode($demoModelesCv, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">
            <div class="dme-top">
                <span class="dme-back"><?= $__ico('<path d="M19 12H5M12 19l-7-7 7-7"/>') ?>CV</span>
                <span class="dme-name"><b data-k="titreDoc">Jean Dupont</b><?= $__ico('<path d="M17.5 19H9a7 7 0 116.7-9h1.8a4.5 4.5 0 010 9z"/>') ?><small>Enregistré</small></span>
                <span class="dme-acts">
                    <span class="dme-ib"><?= $__ico('<path d="M9 14L4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 010 11H11"/>') ?></span>
                    <span class="dme-ib"><?= $__ico('<path d="M15 14l5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 000 11H13"/>') ?></span>
                    <span class="dme-pill">FR <?= $__chev ?></span>
                    <span class="dme-ib"><?= $__dots ?></span>
                    <span class="dme-primary" data-k="download"><?= $__ico('<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>') ?>Télécharger</span>
                </span>
            </div>
            <div class="dme-body">
                <div class="dme-form" data-k="form">
                    <div class="dme-import">
                        <p class="dme-import-t">Gagnez du temps : ne retapez rien</p>
                        <p class="dme-import-s">Vous avez déjà un CV ? Ajoutez-le et nous remplissons le formulaire à votre place.</p>
                        <span class="dme-import-b"><?= $__ico('<path d="M12 16V4M7 9l5-5 5 5M5 20h14"/>') ?>Importer mon CV</span>
                    </div>
                    <div class="dme-card">
                        <div class="dme-card-h"><div><p class="dme-card-t">Informations personnelles</p><p class="dme-card-s">Ces informations apparaîtront sur votre CV</p></div><span class="dme-ib"><?= $__dots ?></span><span class="dme-round"><?= $__ico('<path d="M18 15l-6-6-6 6"/>') ?></span></div>
                        <div class="dme-grid">
                            <div class="dme-photo"><?= $__ico('<rect x="3" y="6" width="18" height="14" rx="2"/><circle cx="12" cy="13" r="3.5"/><path d="M8 6l1.5-2h5L16 6"/>') ?></div>
                            <div class="dme-fields">
                                <div class="dme-row"><label class="dme-f"><span>Prénom</span><span class="dm-in" data-k="prenom">Jean</span></label><label class="dme-f"><span>Nom de famille</span><span class="dm-in" data-k="nom">Dupont</span></label></div>
                                <label class="dme-f"><span>Titre / Poste visé</span><span class="dm-in" data-k="titre">Développeur Web Full Stack</span></label>
                            </div>
                        </div>
                        <label class="dme-f"><span>Localisation</span><span class="dm-in" data-k="ville">Cotonou, Bénin</span></label>
                        <div class="dme-chips"><span>+ Date de naissance</span><span>+ Lieu de naissance</span><span>+ Nationalité</span><span>+ Genre</span></div>
                        <div class="dme-head">
                            <p class="dme-head-t">Taille et style de l'en-tête <small>Taille d'origine</small></p>
                            <div class="dme-sliders">
                                <div class="dme-sl" data-k="slNom"><span>Nom et prénom <i data-k="bold">B</i><i>I</i></span><span class="dme-range"><b data-k="knob"></b></span><em data-k="pct">100 %</em></div>
                                <div class="dme-sl"><span>Titre du poste <i>B</i><i>I</i></span><span class="dme-range"><b style="left:30%"></b></span><em>100 %</em></div>
                                <div class="dme-sl"><span>Coordonnées <i>B</i><i>I</i></span><span class="dme-range"><b style="left:30%"></b></span><em>100 %</em></div>
                            </div>
                        </div>
                    </div>
                    <div class="dme-card" data-k="coord">
                        <div class="dme-card-h"><span class="dme-card-ic"><?= $__ico('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>') ?></span><div><p class="dme-card-t">Coordonnées</p><p class="dme-card-s">Vos contacts professionnels</p></div><span class="dme-ib"><?= $__dots ?></span></div>
                        <div class="dme-row"><label class="dme-f"><span>Email</span><span class="dm-in" data-k="email">jean.dupont@email.com</span></label><label class="dme-f"><span>Téléphone</span><span class="dm-in" data-k="tel">+229 97 00 00 00</span></label></div>
                        <div class="dme-chips"><span>+ WhatsApp</span><span>+ LinkedIn</span><span>+ GitHub</span><span>+ Site internet</span></div>
                    </div>
                    <?= $__ferme('Profil professionnel', 'Résumé et objectif de carrière', $__ico('<path d="M4 20h4L18.5 9.5a2.1 2.1 0 00-3-3L5 17v3z"/>')) ?>
                    <?= $__ferme('Expériences professionnelles', 'Vos postes et missions', $__ico('<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5h6v2"/>')) ?>
                    <?= $__ferme('Formations académiques', 'Diplômes et établissements', $__ico('<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 2 9 2 12 0v-5"/>')) ?>
                    <?= $__ferme('Compétences', 'Vos savoir-faire', $__ico('<path d="M13 2L3 14h9l-1 8 10-12h-9z"/>')) ?>
                </div>
                <div class="dme-view">
                    <div class="dme-stage" data-k="stage"><div class="dme-wait">Chargement du modèle…</div></div>
                    <div class="dme-tools">
                        <span class="dme-tool" data-k="models"><?= $__ico('<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6"/>') ?><?= $__chev ?></span>
                        <span class="dme-tool" data-k="fonts"><b>Aa</b><?= $__chev ?></span>
                        <span class="dme-tool"><?= $__ico('<path d="M4 6h16M4 12h10M4 18h16"/>') ?><?= $__chev ?></span>
                        <span class="dme-tool"><?= $__ico('<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M12 3v18"/>') ?><?= $__chev ?></span>
                        <span class="dme-tool"><?= $__ico('<path d="M19 11l-8-8-8 8 8 8z"/><path d="M20 15s2 2.3 2 3.5a2 2 0 01-4 0c0-1.2 2-3.5 2-3.5z"/>') ?><?= $__chev ?></span>
                        <span class="dme-tool dme-tool--end"><?= $__ico('<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>') ?></span>
                    </div>
                    <div class="dme-pop" data-k="pop"><p>Modèles</p><div data-k="popList"></div></div>
                </div>
            </div>
            <div class="dme-toast" data-k="toast"><?= $__ico('<path d="M20 6L9 17l-5-5"/>') ?>Votre CV est prêt : PDF téléchargé</div>
            <span class="dm-cursor" data-k="cursor"></span>
        </div>
    </div>
    <div class="container dm-cta">
        <a href="<?= htmlspecialchars($demoLienCv) ?>" class="btn btn-primary dm-btn">Créer mon CV gratuitement</a>
        <span>Des dizaines de modèles professionnels. Importez votre ancien CV : nous remplissons tout.</span>
    </div>
</section>
