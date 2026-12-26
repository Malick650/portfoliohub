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
    box-shadow: none !important;
    border-radius: 0 !important;
}

.cv-print-scale-wrap {
    margin: 0 !important;
}

/* Couleurs de fond forcées */
* {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
    color-adjust: exact !important;
}

/* Plusieurs pages : on évite de couper une ligne, un titre ou une section
   marquée « à garder sur une page ». Les colonnes, elles, doivent pouvoir
   se couper, sinon elles seraient repoussées entières sur la page 2. */
li, p, img, .cvx-keep {
    break-inside: avoid;
    page-break-inside: avoid;
}
h1, h2, h3, h4 {
    break-after: avoid;
    page-break-after: avoid;
}

@page {
    size: A4;
    margin: 10mm 0;
}
@page :first {
    margin-top: 0;
}
html.cv-print-one-page {
    overflow: hidden !important;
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
// Deux modes, selon le réglage « Longueur du CV » (variable CSS --cv-one-page) :
//  • « Tenir sur 1 page » : le CV est réduit (cv-fit.js) jusqu'à tenir sur une feuille A4 ;
//  • « Plusieurs pages A4 » : il garde sa taille et le navigateur le découpe en pages.
// Dans les deux cas, il est mis en page sur 960 px (comme la page publique) puis ramené à la largeur A4.
$fitJs = (string) @file_get_contents(public_path('js/cv-studio/cv-fit.js'));
$printScript = '
<script id="cv-fit">' . str_ireplace('</script', '<\/script', $fitJs) . '</script>
<script id="cv-auto-print">
(function(){
    var PAGE_W = 960;     // largeur de mise en page du CV
    var A4_W   = 793.7;   // 210mm à 96dpi

    function layout(){
        var root = document.querySelector(".cv") || document.querySelector(".page");
        if(!root) return;
        var onePage = getComputedStyle(document.documentElement).getPropertyValue("--cv-one-page").trim() === "1";

        var wrapper = root.parentElement;
        if(!wrapper.classList.contains("cv-print-scale-wrap")){
            wrapper = document.createElement("div");
            wrapper.className = "cv-print-scale-wrap";
            root.parentNode.insertBefore(wrapper, root);
            wrapper.appendChild(root);
        }
        wrapper.style.zoom = A4_W / PAGE_W;
        wrapper.style.width = PAGE_W + "px";

        root.style.setProperty("max-width", "none", "important");
        root.style.setProperty("margin", "0", "important");
        root.style.width = PAGE_W + "px";

        document.documentElement.classList.toggle("cv-print-one-page", onePage);

        var page = document.getElementById("cv-print-page");
        if(!page){
            page = document.createElement("style");
            page.id = "cv-print-page";
            document.head.appendChild(page);
        }

        if(onePage){
            page.textContent = "@page{size:A4;margin:0}@page :first{margin:0}";
            window.cvFitOnePage(root, PAGE_W);
            // Quelques pixels en trop ne doivent pas créer une 2e feuille.
            wrapper.style.height = Math.floor(PAGE_W * 297 / 210) - 3 + "px";
            wrapper.style.overflow = "hidden";
        } else {
            page.textContent = "";
            wrapper.style.height = "";
            wrapper.style.overflow = "visible";
            // La première feuille reste remplie jusqu en bas (colonne latérale comprise), sans page blanche en trop.
            root.style.setProperty("min-height", Math.floor(PAGE_W * 287 / 210) - 4 + "px", "important");
        }
    }

    function doPrint(){
        var ready = (document.fonts && document.fonts.ready) ? document.fonts.ready : Promise.resolve();
        ready.then(function(){
            setTimeout(function(){
                layout();
                setTimeout(function(){ window.print(); }, 150);
            }, 150);
        });
    }

    if(document.readyState === "complete"){
        doPrint();
    } else {
        window.addEventListener("load", doPrint);
    }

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
