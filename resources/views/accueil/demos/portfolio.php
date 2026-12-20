<?php
/**
 * Démonstration « Créateur de portfolio » de la page d'accueil (D-057).
 * Réplique non cliquable de l'éditeur ; à droite, un VRAI modèle de portfolio (démonstration publique) mis à jour à chaque lettre.
 *
 * @var list<array{slug:string,nom:string,url:string}> $demoModelesPf
 * @var string $demoLienPf
 */
$__ico = static fn (string $d): string => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>';
$__chev = $__ico('<path d="M6 9l6 6 6-6"/>');
$__dots = $__ico('<circle cx="12" cy="5" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="12" cy="19" r="1.4"/>');
$__hote = htmlspecialchars(request()->getHost());
?>
<section class="dm" id="demo-portfolio" aria-labelledby="dmPfTitre">
    <div class="container dm-head">
        <p class="dm-kicker">Créateur de portfolio</p>
        <h2 class="dm-title" id="dmPfTitre">Votre site professionnel en ligne aujourd'hui,<br>sans écrire une ligne de code.</h2>
        <p class="dm-sub">Coach, consultant, artisan, freelance : présentez vos services, vos réalisations et vos avis clients. Un lien à partager sur WhatsApp, LinkedIn ou votre carte de visite.</p>
    </div>
    <div class="dm-wide">
        <div class="dm-win dme dmp" id="dmPf" inert aria-hidden="true" data-modeles="<?= htmlspecialchars(json_encode($demoModelesPf, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">
            <div class="dme-top">
                <span class="dme-back"><?= $__ico('<path d="M19 12H5M12 19l-7-7 7-7"/>') ?>Portfolio</span>
                <span class="dme-name"><b data-k="titreDoc">Portfolio sans titre</b></span>
                <span class="dme-acts">
                    <span class="dme-ib"><?= $__ico('<path d="M9 14L4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 010 11H11"/>') ?></span>
                    <span class="dme-ib"><?= $__ico('<path d="M15 14l5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 000 11H13"/>') ?></span>
                    <span class="dme-pill">FR <?= $__chev ?></span>
                    <span class="dme-primary" data-k="publish"><?= $__ico('<path d="M5 3h11l3 3v15H5z"/><path d="M8 3v5h7V3M8 21v-7h8v7"/>') ?>Enregistrer</span>
                </span>
            </div>
            <div class="dme-body">
                <div class="dme-form" data-k="form">
                    <div class="dme-import">
                        <p class="dme-import-t">Gagnez du temps : ne retapez rien</p>
                        <p class="dme-import-s">Ajoutez un CV, vos diplômes ou une présentation de votre activité : nous remplissons votre portfolio.</p>
                        <span class="dme-import-b"><?= $__ico('<path d="M12 16V4M7 9l5-5 5 5M5 20h14"/>') ?>Importer mes documents</span>
                    </div>
                    <div class="dmp-profil">
                        <p class="dme-card-t">Mon Profil</p>
                        <p class="dme-card-s">Ces informations apparaîtront sur votre portfolio</p>
                        <div class="dmp-prog"><span>Complétion du profil</span><em data-k="pct">10%</em><i><b data-k="bar"></b></i></div>
                    </div>
                    <div class="dme-card dmp-photo"><span class="dmp-av" data-k="ini">MK</span><div><p class="dme-card-t">Photo de profil</p><p class="dme-card-s">JPG, PNG ou WebP · Max 5 MB</p></div><span class="dmp-chg">Changer la photo</span></div>
                    <div class="dme-card">
                        <div class="dme-card-h"><div><p class="dme-card-t">Informations personnelles</p><p class="dme-card-s">Nom complet, titre, localisation</p></div><span class="dme-ib"><?= $__dots ?></span><span class="dme-round"><?= $__ico('<path d="M18 15l-6-6-6 6"/>') ?></span></div>
                        <div class="dme-row"><label class="dme-f"><span>Prénom(s)</span><span class="dm-in" data-k="prenom">Marie</span></label><label class="dme-f"><span>Nom</span><span class="dm-in" data-k="nom">Kouassi</span></label></div>
                        <label class="dme-f"><span>Titre / Poste</span><span class="dm-in" data-k="titre">Designer UI/UX &amp; Développeuse Front-End</span></label>
                        <label class="dme-f"><span>Localisation</span><span class="dm-in" data-k="ville">Cotonou, Bénin</span></label>
                        <label class="dme-f"><span>Slug (identifiant unique)</span><span class="dm-in" data-k="slug">marie-kouassi</span></label>
                        <p class="dmp-url">URL : <b><?= $__hote ?>/portfolio/<span data-k="url">marie-kouassi</span></b></p>
                    </div>
                </div>
                <div class="dme-view dmp-view">
                    <div class="dmp-vh">
                        <p><b>Aperçu en direct</b><small>le site tel qu'il sera publié</small></p>
                        <span class="dmp-seg"><span class="is-on" data-k="desk"><?= $__ico('<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>') ?></span><span data-k="phone"><?= $__ico('<rect x="7" y="3" width="10" height="18" rx="2"/><path d="M11 18h2"/>') ?></span></span>
                        <span class="dme-ib"><?= $__ico('<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>') ?></span>
                    </div>
                    <div class="dme-stage dmp-stage" data-k="stage"><div class="dme-wait">Chargement du modèle…</div></div>
                    <div class="dmp-models"><span class="dmp-mb" data-k="models"><?= $__ico('<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>') ?>Modèles</span><small data-k="modelName"></small></div>
                    <div class="dme-pop dmp-pop" data-k="pop"><p>Modèles</p><div data-k="popList"></div></div>
                </div>
            </div>
            <div class="dme-toast" data-k="toast"><?= $__ico('<path d="M20 6L9 17l-5-5"/>') ?>Portfolio enregistré : votre site est prêt à être publié</div>
            <span class="dm-cursor" data-k="cursor"></span>
        </div>
    </div>
    <div class="container dm-cta">
        <a href="<?= htmlspecialchars($demoLienPf) ?>" class="btn btn-primary dm-btn">Créer mon portfolio maintenant</a>
        <span>Des modèles prêts à l'emploi, un lien personnel, visible sur ordinateur comme sur téléphone.</span>
    </div>
</section>
