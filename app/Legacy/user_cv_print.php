<?php
// pages/utilisateur/cv_print.php
// Route : GET /utilisateur/cv/{id}/print
// Page d'impression/téléchargement PDF — rendu natif sans transform, qualité maximale

if (isset($_SESSION['user_id'])) checkUserStillExists();

if (empty($_SESSION['user_id'])) {
    ph_header('Location: ' . BASE_PATH . '/login');
    ph_exit();
}

$cvId   = (int)($_GET['cv_id'] ?? 0);
$userId = (int)$_SESSION['user_id'];

if (!$cvId) {
    ph_status(400);
    abort(404);
    ph_exit();
}

try {
    $pdo = getDB();

    $stmt = $pdo->prepare("
        SELECT c.*, t.nom AS template_nom, t.slug AS template_slug, t.file_path AS template_file
        FROM cv c
        JOIN cv_templates t ON t.id = c.template_id
        WHERE c.id = ? AND c.user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$cvId, $userId]);
    $cvRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cvRow) {
        ph_status(404);
        abort(404);
        ph_exit();
    }

    $jsonFields = ['competences','langues','formations','experiences','projets',
                   'certifications','centres_interet','references_pro'];
    foreach ($jsonFields as $field) {
        if (isset($cvRow[$field]) && is_string($cvRow[$field])) {
            $cvRow[$field] = json_decode($cvRow[$field], true) ?: [];
        }
    }

    $cv = $cvRow;
    $cvNom = htmlspecialchars(trim(($cv['prenom'] ?? '') . ' ' . ($cv['nom'] ?? '')) ?: 'CV');

    // Résolution du fichier template
    $templateFilePath = $cv['template_file'] ?? '';
    $__v = \App\Services\Portfolio\TemplateResolver::cvView($templateFilePath, null)
        ?? \App\Services\Portfolio\TemplateResolver::cvView(str_replace('-', '', (string)$templateFilePath), null);
    if (!$__v) { ph_status(500); ph_exit(); }
    $templateFile = view()->getFinder()->find($__v); // vue du modèle (resources/views/cv/templates)

} catch (Exception $e) {
    // abort(404) lance une exception HTTP : on la laisse passer pour garder le vrai code (404), pas une erreur 500.
    if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
        throw $e;
    }
    // Jamais de détail technique au visiteur ; jamais d'exit() natif (il court-circuiterait Laravel) : voir docs/ETAT_ACTUEL.md, P-13.
    \Illuminate\Support\Facades\Log::error('[user_cv_print] ' . $e->getMessage(), ['cv_id' => $cvId, 'exception' => $e]);
    ph_status(500);
    echo 'Erreur : impossible de préparer l\'impression de ce CV pour le moment. Veuillez réessayer.';
    ph_exit();
}

// ── Buffer le template pour injecter les overrides print APRÈS ses propres styles ──
ob_start();
require $templateFile;
$templateHTML = ob_get_clean();

// ── Injecter le bloc de styles print juste avant </head> du template ──
$printOverrides = '
<style id="cv-print-overrides">
/* ════════════════════════════════════════════════
   OVERRIDES PDF — rendu natif A4, aucun transform
   ════════════════════════════════════════════════ */

/* Supprimer tout ce qui n\'est pas le CV */
.cv-toolbar, .cv-toolbar-actions, .preview-bar,
#print-controls, .no-print { display: none !important; }

/* Reset body pour impression propre */
html, body {
    margin: 0 !important;
    padding: 0 !important;
    background: #fff !important;
    overflow: visible !important;
    width: 100% !important;
}

/* Le CV garde ses dimensions naturelles ; c\'est le script cv-auto-print qui
   l\'enveloppe dans .cv-print-scale-wrap et applique le scale si besoin. */
.cv, .page {
    max-width: 100% !important;
    box-shadow: none !important;
    border-radius: 0 !important;
    margin: 0 !important;
}

.cv-print-scale-wrap {
    margin: 0 auto !important;
}

/* Couleurs de fond forcées */
* {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
    color-adjust: exact !important;
}

/* Aucun saut de page parasite À L\'INTÉRIEUR des blocs de contenu
   (colonnes, sections...). En revanche on NE met PAS .cv/.page/
   .cv-print-scale-wrap ici : pour un CV trop long qui déborde sur
   plusieurs pages, il doit pouvoir se couper entre les pages — sinon
   le navigateur essaie de le garder entier sur une seule page, ce qui
   casse la pagination (voir cv-auto-print plus bas). */
.sd, .mn, .main-col, .side-col, .mc, .sc {
    page-break-inside: avoid;
    break-inside: avoid;
}

@page {
    size: A4;
    margin: 0;
}
</style>';

// Injecter avant </head>
if (stripos($templateHTML, '</head>') !== false) {
    $templateHTML = str_ireplace('</head>', $printOverrides . '</head>', $templateHTML);
} else {
    // Si pas de </head>, injecter au tout début
    $templateHTML = $printOverrides . $templateHTML;
}

// ── Script auto-print injecté avant </body> ──
// Mesure la hauteur réelle du CV et le compresse automatiquement (transform:scale)
// pour qu'il tienne sur 1 page A4, quel que soit l'appareil (mobile compris,
// où il n'existe pas de réglage manuel d'échelle dans la boîte de dialogue d'impression).
$printScript = '
<script id="cv-auto-print">
(function(){
    // Masquer la scrollbar pendant l\'impression
    document.documentElement.style.overflow = "hidden";

    // Hauteur/largeur utiles d\'une page A4 en pixels CSS (96dpi), marges déjà à 0 via @page
    var A4_HEIGHT_PX = 1122.5; // 297mm
    var A4_WIDTH_PX  = 793.7;  // 210mm
    var MIN_SCALE_Y  = 0.55;   // ne jamais descendre sous ce seuil en hauteur (lisibilité)

    function fitToOnePage(){
        var root = document.querySelector(".cv") || document.querySelector(".page");
        if(!root) return;

        // Reset avant mesure (sinon les recalculs successifs — ex. resize —
        // repartent d\'une taille déjà transformée et faussent la mesure)
        root.style.transform = "none";
        root.style.zoom = "";
        root.style.width = "";
        var existingWrapper = root.parentElement;
        if(existingWrapper && existingWrapper.classList.contains("cv-print-scale-wrap")){
            existingWrapper.style.height = "";
            existingWrapper.style.width = "";
            existingWrapper.style.overflow = "";
        }

        var rect = root.getBoundingClientRect();
        var contentWidth  = rect.width;
        var contentHeight = rect.height;
        if(!contentWidth || !contentHeight) return;

        // On enveloppe .cv dans un conteneur externe pour le scale : ainsi .cv garde
        // sa largeur d\'origine en interne (grille/colonnes intactes) et c\'est le
        // wrapper qui occupe l\'espace exact de la page imprimée.
        var wrapper = root.parentElement;
        if(!wrapper.classList.contains("cv-print-scale-wrap")){
            wrapper = document.createElement("div");
            wrapper.className = "cv-print-scale-wrap";
            root.parentNode.insertBefore(wrapper, root);
            wrapper.appendChild(root);
        }

        // scaleX : toujours nécessaire pour que le CV couvre exactement toute
        // la largeur de la page A4, quelle que soit sa largeur naturelle (900,
        // 920, 960px...). C\'est ce qui empêche les marges vides sur les côtés.
        var scaleX = A4_WIDTH_PX / contentWidth;
        var scaleY = A4_HEIGHT_PX / contentHeight;

        // Le CV peut-il vraiment tenir sur UNE SEULE page sans devenir
        // illisible (sous le seuil MIN_SCALE_Y) ?
        if(scaleY >= MIN_SCALE_Y){
            // ── Cas normal : ça tient sur une page ──────────────────────
            // On peut se permettre un scale NON uniforme (x différent de y)
            // via transform, car il n\'y aura pas de 2e page à repaginer.
            if(scaleY > 1) scaleY = 1;

            var scaledWidth  = contentWidth  * scaleX; // = A4_WIDTH_PX
            var scaledHeight = contentHeight * scaleY;

            wrapper.style.height = scaledHeight + "px";
            wrapper.style.width  = scaledWidth + "px";
            wrapper.style.overflow = "hidden";
            wrapper.style.marginLeft = "0px";

            root.style.transformOrigin = "top left";
            root.style.transform = "scale(" + scaleX + "," + scaleY + ")";
            root.style.width = contentWidth + "px";
        } else {
            // ── Cas CV trop long : impossible de tenir sur une page sans
            // passer sous le seuil de lisibilité. Forcer quand même un
            // transform:scale(x,y) ici est ce qui causait le bug signalé :
            // `transform` ne modifie que le RENDU visuel, jamais la mise en
            // page réelle. Résultat, quand le contenu débordait sur une 2e
            // feuille à l\'impression, le moteur de pagination du navigateur
            // continuait de calculer cette 2e page à partir de la taille
            // D\'ORIGINE (non réduite) du CV — d\'où une page 2 décalée,
            // collée sur un côté, qui ne couvrait plus toute la largeur A4.
            //
            // On bascule donc sur `zoom`, qui — contrairement à `transform`
            // — modifie réellement la mise en page. Le navigateur repagine
            // alors correctement CHAQUE page suivante à la largeur A4
            // pleine, et le CV s\'étale simplement sur plusieurs pages au
            // lieu d\'un rendu cassé sur une seule.
            wrapper.style.height = "";
            wrapper.style.width  = "";
            wrapper.style.overflow = "visible";
            wrapper.style.marginLeft = "0px";

            root.style.transform = "none";
            root.style.width = "";
            root.style.zoom = scaleX;
        }
    }

    function doPrint(){
        // Vérifie que les polices Google Fonts sont chargées
        if(document.fonts && document.fonts.ready){
            document.fonts.ready.then(function(){
                setTimeout(function(){
                    fitToOnePage();
                    setTimeout(function(){ window.print(); }, 80);
                }, 100);
            });
        } else {
            setTimeout(function(){
                fitToOnePage();
                setTimeout(function(){ window.print(); }, 80);
            }, 600);
        }
    }

    if(document.readyState === "complete"){
        doPrint();
    } else {
        window.addEventListener("load", doPrint);
    }

    // Recalcule si la fenêtre change de taille avant l\'impression (mobile : rotation, etc.)
    window.addEventListener("resize", function(){
        clearTimeout(window.__cvFitTimer);
        window.__cvFitTimer = setTimeout(fitToOnePage, 200);
    });

    // Fermer la fenêtre après impression (fonctionne si ouvert en popup)
    window.addEventListener("afterprint", function(){
        setTimeout(function(){ window.close(); }, 300);
    });
})();
</script>';

if (stripos($templateHTML, '</body>') !== false) {
    $templateHTML = str_ireplace('</body>', $printScript . '</body>', $templateHTML);
} else {
    $templateHTML .= $printScript;
}

// ── Corriger le titre de la page ──
$templateHTML = preg_replace(
    '/<title>[^<]*<\/title>/i',
    '<title>CV — ' . $cvNom . '</title>',
    $templateHTML,
    1
);

echo $templateHTML;
ph_exit();
