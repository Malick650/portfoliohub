<?php
/**
 * Démonstration « Lettre de motivation » de la page d'accueil (D-057).
 * Réplique non cliquable de l'éditeur de lettre : choix du CV, choix de l'offre, rédaction par l'assistant, modèles, couleurs, signature.
 * Données fictives (aucune lettre réelle n'est montrée).
 *
 * @var string $demoLienLettre
 */
$__ico = static fn (string $d): string => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>';
$__chev = $__ico('<path d="M6 9l6 6 6-6"/>');
$__corps = [
    "Comptable rigoureuse, je suis titulaire d'une licence en comptabilité et j'accompagne depuis trois ans une quarantaine de clients du Cabinet Alpha Conseil dans leur tenue comptable et leurs déclarations fiscales.",
    "Votre offre de Comptable a retenu toute mon attention : la gestion de la paie, le suivi de la trésorerie et la préparation des bilans correspondent exactement à mon expérience et à ce que je souhaite approfondir chez vous.",
    "Je serais heureuse de vous présenter de vive voix ce que je peux apporter à votre équipe. Je vous prie d'agréer, Madame, Monsieur, l'expression de mes salutations distinguées.",
];
?>
<section class="dm" id="demo-lettre" aria-labelledby="dmLettreTitre">
    <div class="container dm-head">
        <p class="dm-kicker">Lettre de motivation</p>
        <h2 class="dm-title" id="dmLettreTitre">Une lettre sur mesure pour chaque offre,<br>rédigée avec vous en 30 secondes.</h2>
        <p class="dm-sub">Choisissez votre CV et l'offre visée : l'assistant écrit une lettre qui parle de vous et du poste. Vous relisez, vous ajustez, vous signez.</p>
    </div>
    <div class="dm-wide">
        <div class="dm-win dme dml" id="dmLettre" inert aria-hidden="true" data-corps="<?= htmlspecialchars(json_encode($__corps, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">
            <div class="dme-top">
                <span class="dme-back"><?= $__ico('<path d="M19 12H5M12 19l-7-7 7-7"/>') ?>Lettres</span>
                <span class="dme-name"><b data-k="titreDoc">Nouvelle lettre</b><?= $__ico('<path d="M17.5 19H9a7 7 0 116.7-9h1.8a4.5 4.5 0 010 9z"/>') ?><small>Enregistré</small></span>
                <span class="dme-acts">
                    <span class="dme-pill">FR <?= $__chev ?></span>
                    <span class="dme-primary" data-k="download"><?= $__ico('<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>') ?>Télécharger</span>
                </span>
            </div>
            <div class="dme-body">
                <div class="dme-form" data-k="form">
                    <div class="dme-card">
                        <div class="dme-card-h"><span class="dme-card-ic"><?= $__ico('<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/>') ?></span><div><p class="dme-card-t">Mes CV</p><p class="dme-card-s">L'assistant s'appuie sur votre parcours</p></div></div>
                        <span class="dml-pick" data-k="pickCv"><?= $__ico('<path d="M12 5v14M5 12h14"/>') ?><span data-k="cvLabel">Sélectionner un CV</span></span>
                    </div>
                    <div class="dme-card">
                        <div class="dme-card-h"><span class="dme-card-ic"><?= $__ico('<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5h6v2"/>') ?></span><div><p class="dme-card-t">Emploi recherché</p><p class="dme-card-s">Une offre de la plateforme ou la vôtre</p></div></div>
                        <span class="dml-pick" data-k="pickOffre"><?= $__ico('<path d="M12 5v14M5 12h14"/>') ?><span data-k="offreLabel">Sélectionner une offre</span></span>
                    </div>
                    <div class="dme-card">
                        <div class="dme-card-h"><span class="dme-card-ic"><?= $__ico('<path d="M4 20h4L18.5 9.5a2.1 2.1 0 00-3-3L5 17v3z"/>') ?></span><div><p class="dme-card-t">Texte de la lettre</p><p class="dme-card-s">Écrivez ou laissez l'assistant proposer</p></div></div>
                        <span class="dml-ai" data-k="ai"><?= $__ico('<path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>') ?>Suggestions de l'IA</span>
                        <div class="dml-text" data-k="texte"></div>
                    </div>
                    <div class="dme-card">
                        <div class="dme-card-h"><span class="dme-card-ic"><?= $__ico('<path d="M3 17c3-4 5-6 7-6s1 5 3 5 3-3 4-3 2 2 4 2"/>') ?></span><div><p class="dme-card-t">Signature</p><p class="dme-card-s">Dessinez-la ou importez une image</p></div></div>
                    </div>
                </div>
                <div class="dme-view dml-view">
                    <div class="dml-tools">
                        <span class="dml-tool" data-k="models"><?= $__ico('<rect x="5" y="3" width="14" height="18" rx="2"/>') ?>Modèles</span>
                        <span class="dml-tool" data-k="colors"><?= $__ico('<circle cx="12" cy="12" r="9"/><circle cx="8.5" cy="10" r="1.2"/><circle cx="12" cy="7.5" r="1.2"/><circle cx="15.5" cy="10" r="1.2"/>') ?>Couleurs</span>
                        <span class="dml-tool"><?= $__ico('<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/>') ?>Mise en page</span>
                        <span class="dml-tool"><?= $__ico('<path d="M4 6h16M4 12h16M4 18h16"/>') ?>Espacement</span>
                        <span class="dml-swatches" data-k="swatches"><i style="background:#1230d6"></i><i style="background:#0f766e"></i><i style="background:#7c2d12"></i><i style="background:#111827"></i></span>
                    </div>
                    <div class="dml-stage">
                        <div class="dml-paper" data-k="paper">
                            <div class="dml-band"></div>
                            <div class="dml-from" data-k="from"><b>Aïcha Dossou</b><span>Comptable</span><span>Cotonou, Bénin · +229 97 11 22 33</span><span>aicha.dossou@exemple.com</span></div>
                            <div class="dml-to" data-k="to"><b>Cabinet Lumière Audit</b><span>Service des ressources humaines</span><span>Cotonou, Bénin</span></div>
                            <p class="dml-date">Cotonou, le <?= (int) date('j') . ' ' . ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'][(int) date('n') - 1] . ' ' . date('Y') ?></p>
                            <p class="dml-obj" data-k="obj"><b>Objet :</b> candidature au poste de Comptable</p>
                            <p class="dml-salut">Madame, Monsieur,</p>
                            <div class="dml-corps" data-k="corps"><?php foreach ($__corps as $__p): ?><p><?= htmlspecialchars($__p) ?></p><?php endforeach; ?></div>
                            <div class="dml-sign"><svg viewBox="0 0 220 70" aria-hidden="true"><path data-k="sign" d="M8 48c14-22 26-34 34-30 9 5-10 33-2 34 8 1 18-26 27-24 7 2-4 22 3 23 7 1 12-14 20-13 6 1 2 12 8 12s14-10 22-9c7 1 2 9 9 9 10 0 24-8 34-9 8-1 18 2 30 1"/></svg><span>Aïcha Dossou</span></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="dme-toast" data-k="toast"><?= $__ico('<path d="M20 6L9 17l-5-5"/>') ?>Lettre prête : PDF téléchargé</div>
            <span class="dm-cursor" data-k="cursor"></span>
        </div>
    </div>
    <div class="container dm-cta">
        <a href="<?= htmlspecialchars($demoLienLettre) ?>" class="btn btn-primary dm-btn">Rédiger ma lettre maintenant</a>
        <span>Une lettre différente pour chaque candidature, sans page blanche.</span>
    </div>
</section>
