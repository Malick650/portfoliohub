<?php
// pages/utilisateur/cv_template_preview.php
// Route : GET /utilisateur/cv/preview-template/{slug}
// Aperçu d'un modèle CV avec données fictives — accessible aux utilisateurs connectés

requireLogin();

$slug = trim($_GET['slug'] ?? '');

if (!$slug) {
    ph_status(400);
    echo '<p style="color:red;text-align:center;padding:40px">Slug manquant.</p>';
    ph_exit();
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM cv_templates WHERE slug = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$slug]);
    $tpl = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $tpl = null;
}

if (!$tpl) {
    ph_status(404);
?><!DOCTYPE html>
<html lang="fr"><head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>
<meta charset="UTF-8"><title>Modèle introuvable</title>
<style>body{font-family:'Inter',system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f0f2f8;margin:0}
.box{background:#fff;border-radius:16px;padding:48px 40px;text-align:center;box-shadow:0 8px 32px rgba(0,0,0,.1);max-width:420px}
h1{font-size:1.2rem;color:#1e2d50;margin-bottom:8px}
p{color:#5e6e8c;font-size:.85rem;margin-bottom:24px}
a{display:inline-flex;align-items:center;gap:6px;padding:10px 20px;background:#667eea;color:#fff;border-radius:8px;text-decoration:none;font-size:.85rem;font-weight:700}
</style></head><body>
<div class="box">
  <h1>Modèle introuvable</h1>
  <p>Ce modèle CV n'est pas disponible.</p>
  <a href="<?= BASE_PATH ?>/utilisateur/cv">← Retour</a>
</div>
</body></html>
<?php
    ph_exit();
}

// Résoudre le file_path du template CV
// IMPORTANT : ne jamais utiliser le dossier templates/ (portfolio) pour un aperçu CV
$filePath = $tpl['file_path'] ?? '';
$fullPath = '';
$__cvView = \App\Services\Portfolio\TemplateResolver::cvView($filePath, $slug)
    ?? \App\Services\Portfolio\TemplateResolver::cvView(str_replace(['-', '_'], '', strtolower($slug)) . '.php', null);
if ($__cvView) { $fullPath = view()->getFinder()->find($__cvView); }

// Données fictives pour l'aperçu
$cv = [
    'prenom'                  => 'Jean',
    'nom'                     => 'Dupont',
    'titre_poste'             => 'Développeur Web Full Stack',
    'date_naissance'          => '1996-04-12',
    'lieu_naissance'          => 'Cotonou, Bénin',
    'nationalite'             => 'Béninoise',
    'genre'                   => 'homme',
    'situation_matrimoniale'  => 'celibataire',
    'email'                   => 'jean.dupont@email.com',
    'telephone'               => '+229 97 00 00 00',
    'whatsapp'                => '+229 97 00 00 00',
    'localisation'            => 'Cotonou, Bénin',
    'linkedin'                => 'linkedin.com/in/jeandupont',
    'github'                  => 'github.com/jeandupont',
    'portfolio_url'           => 'jeandupont.dev',
    'site_web'                => 'jeandupont.dev',
    'profil_resume'           => 'Développeur passionné avec 5 ans d\'expérience dans la création d\'applications web modernes. Spécialisé en PHP, JavaScript et frameworks modernes.',
    'objectif_professionnel'  => 'Intégrer une équipe dynamique pour contribuer à des projets innovants.',
    'photo_path'              => 'uploads/demo/cv_demo_photo.svg',
    'competences'             => [
        ['nom' => 'PHP / Laravel',          'niveau' => '5'],
        ['nom' => 'JavaScript / Vue.js',    'niveau' => '4'],
        ['nom' => 'MySQL / PostgreSQL',      'niveau' => '4'],
        ['nom' => 'HTML / CSS',             'niveau' => '5'],
        ['nom' => 'Git / DevOps',           'niveau' => '3'],
    ],
    'langues'                 => [
        ['langue' => 'Français',  'niveau' => 'natif'],
        ['langue' => 'Anglais',   'niveau' => 'avance'],
        ['langue' => 'Espagnol',  'niveau' => 'intermediaire'],
    ],
    'formations'              => [
        ['diplome' => 'Master Informatique',          'etablissement' => 'Université d\'Abomey-Calavi', 'ville' => 'Abomey-Calavi', 'pays' => 'Bénin', 'annee_debut' => '2017', 'annee_fin' => '2019', 'description' => 'Spécialisation en génie logiciel et architectures web.'],
        ['diplome' => 'Licence Sciences Informatiques','etablissement' => 'UAC',                        'ville' => 'Cotonou',       'pays' => 'Bénin', 'annee_debut' => '2014', 'annee_fin' => '2017', 'description' => ''],
    ],
    'experiences'             => [
        ['poste' => 'Lead Developer',       'entreprise' => 'TechStart Africa',       'ville' => 'Cotonou', 'pays' => 'Bénin', 'date_debut' => '2021', 'date_fin' => '', 'en_cours' => true,  'description' => 'Conception et développement d\'une plateforme SaaS B2B.'],
        ['poste' => 'Développeur Full Stack','entreprise' => 'Digital Agency Cotonou', 'ville' => 'Cotonou', 'pays' => 'Bénin', 'date_debut' => '2019', 'date_fin' => '2021', 'en_cours' => false, 'description' => 'Développement de sites web et d\'applications mobiles.'],
    ],
    'projets'                 => [
        ['nom' => 'Photoshop', 'niveau' => '4'],
        ['nom' => 'Microsoft Excel', 'niveau' => '5'],
        ['nom' => 'AutoCAD', 'niveau' => '3'],
    ],
    'certifications'          => [
        ['nom' => 'AWS Solutions Architect', 'organisme' => 'Amazon Web Services', 'date' => 'Juin 2022', 'url' => ''],
    ],
    'centres_interet'         => [
        ['interet' => 'Open Source'],['interet' => 'IA'],['interet' => 'Musique'],['interet' => 'Voyage'],
    ],
    'references_pro'          => [
        ['nom' => 'M. Jean Koua', 'poste' => 'Directeur Technique', 'entreprise' => 'TechStart Africa', 'telephone' => '+229 96 00 00 00', 'email' => 'jean.koua@techstart.africa'],
    ],
];

$realTemplateHtml = '';
if ($fullPath) {
    ob_start();
    include $fullPath;
    $realTemplateHtml = ob_get_clean();
}

// Aperçu générique si fichier template introuvable (utilisé seulement si aucun template réel n'a été trouvé)
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Aperçu — <?= htmlspecialchars($tpl['nom']) ?></title>
<link href="/css/polices.css?v=1" rel="stylesheet">
<link rel="stylesheet" href="/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<style>html{font-size:1rem}</style><!-- document à taille fixe : ne suit pas la taille de l'écran (D-106) -->
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--grad:linear-gradient(135deg,#667eea,#764ba2);--toolbar-h:60px;}
body{font-family:'Inter',system-ui,sans-serif;background:#e8e7f8;min-height:100vh;display:flex;flex-direction:column;align-items:center;padding:24px;overflow-x:hidden;padding-top:calc(var(--toolbar-h) + 24px);}
/* ── TOOLBAR REFAITE ── */
.preview-bar{
    position:fixed;top:0;left:0;right:0;height:var(--toolbar-h);
    background:rgba(18,17,42,.96);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);
    color:#fff;padding:0 18px;
    display:flex;align-items:center;justify-content:space-between;
    z-index:9999;border-bottom:1px solid rgba(255,255,255,.07);gap:10px;
}
.preview-bar-left{display:flex;align-items:center;gap:10px;flex:1;min-width:0;}
.preview-bar-logo{
    display:flex;align-items:center;gap:7px;text-decoration:none;flex-shrink:0;
}
.preview-bar-logo-icon{
    width:30px;height:30px;border-radius:9px;
    background:var(--grad);display:flex;align-items:center;justify-content:center;
}
.preview-bar-logo-icon svg{width:15px;height:15px;stroke:#fff;fill:none;stroke-width:2.5;}
.preview-bar-logo-text{
    font-family:'Inter',system-ui,sans-serif;font-size:.88rem;font-weight:800;
    background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;
    white-space:nowrap;
}
.preview-bar-divider{width:1px;height:22px;background:rgba(255,255,255,.1);flex-shrink:0;}
.preview-bar-badge{
    display:flex;align-items:center;gap:5px;
    padding:4px 10px;border-radius:50px;
    background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);
    font-size:.8125rem;font-weight:600;color:rgba(255,255,255,.6);white-space:nowrap;
}
.preview-bar-badge svg{width:11px;height:11px;stroke:rgba(255,255,255,.5);fill:none;flex-shrink:0;}
.preview-bar-name{
    font-size:.88rem;font-weight:700;color:#fff;
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0;
}
.preview-bar-right{display:flex;align-items:center;gap:8px;flex-shrink:0;}
.preview-bar-close{
    display:inline-flex;align-items:center;gap:6px;
    padding:8px 16px;border-radius:50px;
    background:rgba(255,255,255,.08);color:rgba(255,255,255,.75);
    font-size:.8125rem;font-weight:700;text-decoration:none;
    transition:all .2s;border:1px solid rgba(255,255,255,.12);white-space:nowrap;
    cursor:pointer;font-family:'Inter',system-ui,sans-serif;
}
.preview-bar-close:hover{background:rgba(239,68,68,.2);color:#fca5a5;border-color:rgba(239,68,68,.3);}
.preview-bar-close svg{width:14px;height:14px;stroke:currentColor;fill:none;}
.preview-bar-back{
    display:inline-flex;align-items:center;gap:6px;
    padding:8px 16px;border-radius:10px;
    background:var(--grad);color:#fff;
    font-size:.8125rem;font-weight:700;text-decoration:none;
    transition:all .2s;border:none;cursor:pointer;white-space:nowrap;
    box-shadow:0 4px 14px rgba(102,126,234,.35);font-family:'Inter',system-ui,sans-serif;
}
.preview-bar-back:hover{opacity:.88;transform:translateY(-1px);}
.preview-bar-back svg{width:14px;height:14px;stroke:currentColor;fill:none;}
/* Responsive */
@media(max-width:640px){
    :root{--toolbar-h:54px;}
    .preview-bar{padding:0 12px;gap:6px;}
    .preview-bar-logo-text{display:none;}
    .preview-bar-divider{display:none;}
    .preview-bar-badge{display:none;}
    .preview-bar-close span,.preview-bar-back span{display:none;}
    .preview-bar-close,.preview-bar-back{padding:7px 10px;}
}
.cv-card-outer{overflow:hidden;width:100%;}
.cv-card{background:#fff;border-radius:16px;box-shadow:0 12px 40px rgba(0,0,0,.14);width:700px;overflow:hidden;transform-origin:top left;}
.cv-header{padding:40px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;text-align:center}
.cv-avatar{width:80px;height:80px;border-radius:50%;background:rgba(255,255,255,.2);border:3px solid rgba(255,255,255,.4);display:flex;align-items:center;justify-content:center;font-family:'Inter',system-ui,sans-serif;font-size:1.8rem;font-weight:800;color:#fff;margin:0 auto 14px}
.cv-name{font-family:'Inter',system-ui,sans-serif;font-size:1.5rem;font-weight:800;margin-bottom:6px}
.cv-title{opacity:.85;font-size:.88rem}
.cv-body{display:grid;grid-template-columns:1fr 1fr}
.cv-col{padding:24px}
.cv-col:first-child{border-right:1px solid #f0f0f0}
.cv-section-title{font-family:'Inter',system-ui,sans-serif;font-size:.8125rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#667eea;margin-bottom:10px;padding-bottom:5px;border-bottom:2px solid rgba(102,126,234,.15)}
.cv-exp-item{margin-bottom:14px;padding-left:12px;border-left:2px solid rgba(102,126,234,.2)}
.cv-exp-title{font-weight:700;font-size:.83rem;color:#1e2d50}
.cv-exp-sub{font-size:.8125rem;color:#667eea;font-weight:600;margin:2px 0}
.cv-exp-period{font-size:.8125rem;color:#9aa5bb}
.cv-skill{margin-bottom:9px}
.cv-skill-name{font-size:.8125rem;color:#1e2d50;font-weight:600;margin-bottom:3px;display:flex;justify-content:space-between}
.cv-skill-bar{height:4px;background:#f0f0f0;border-radius:4px;overflow:hidden}
.cv-skill-fill{height:100%;background:linear-gradient(90deg,#667eea,#764ba2);border-radius:4px}
.cv-lang-item{display:flex;justify-content:space-between;align-items:center;margin-bottom:7px;font-size:.8125rem}
.cv-lang-level{background:rgba(102,126,234,.1);color:#667eea;padding:2px 8px;border-radius:50px;font-size:.75rem;font-weight:700}
.cv-footer{padding:14px 24px;background:#fafafa;border-top:1px solid #f0f0f0;text-align:center;font-size:.8125rem;color:#9aa5bb}
</style>
</head>
<body>

<div class="preview-bar">
  <div class="preview-bar-left">
    <a href="<?= BASE_PATH ?>/utilisateur/cv" class="preview-bar-logo" title="Retour aux CV">
      <div class="preview-bar-logo-icon">
        <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      </div>
      <span class="preview-bar-logo-text"><?= htmlspecialchars(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') ?></span>
    </a>
    <div class="preview-bar-divider"></div>
    <div class="preview-bar-badge">
      <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
      Aperçu modèle
    </div>
    <span class="preview-bar-name"><?= htmlspecialchars($tpl['nom']) ?></span>
  </div>
  <div class="preview-bar-right">
    <a href="<?= BASE_PATH ?>/utilisateur/cv" class="preview-bar-back">
      <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
      <span>Retour</span>
    </a>
    <button onclick="window.close()" class="preview-bar-close" id="previewBarClose">
      <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      <span>Fermer</span>
    </button>
  </div>
</div>
<script>
// Le modal d'aperçu de la page de création de CV affiche déjà son propre
// en-tête ("Aperçu — nom du modèle") avec sa croix de fermeture. Quand cette
// page est chargée dans son iframe, on masque entièrement cette barre pour
// éviter d'avoir deux en-têtes empilés. Elle reste visible en onglet direct.
if (window.self !== window.top) {
    var pb = document.querySelector('.preview-bar');
    if (pb) pb.style.display = 'none';
    document.body.style.paddingTop = '24px';
}
</script>

<?php if ($realTemplateHtml): ?>
<div class="cv-card-outer" id="cvCardOuter">
<div id="cv-scale-root"><?= $realTemplateHtml ?></div>
</div><!-- /cv-card-outer -->
<?php else: ?>
<div class="cv-card-outer" id="cvCardOuter">
<div class="cv-card" id="cvCardGeneric">
  <div class="cv-header">
    <div class="cv-avatar">JD</div>
    <div class="cv-name">Jean Dupont</div>
    <div class="cv-title">Développeur Web Full Stack</div>
  </div>
  <div class="cv-body">
    <div class="cv-col">
      <div class="cv-section-title">Expériences</div>
      <div class="cv-exp-item">
        <div class="cv-exp-title">Lead Developer</div>
        <div class="cv-exp-sub">TechStart Africa</div>
        <div class="cv-exp-period">2021 — Aujourd'hui</div>
      </div>
      <div class="cv-exp-item">
        <div class="cv-exp-title">Développeur Full Stack</div>
        <div class="cv-exp-sub">Digital Agency Cotonou</div>
        <div class="cv-exp-period">2019 — 2021</div>
      </div>
      <div class="cv-section-title" style="margin-top:18px">Formations</div>
      <div class="cv-exp-item">
        <div class="cv-exp-title">Master Informatique</div>
        <div class="cv-exp-sub">Université d'Abomey-Calavi</div>
        <div class="cv-exp-period">2017 — 2019</div>
      </div>
    </div>
    <div class="cv-col">
      <div class="cv-section-title">Compétences</div>
      <div class="cv-skill"><div class="cv-skill-name"><span>PHP / Laravel</span><span>95%</span></div><div class="cv-skill-bar"><div class="cv-skill-fill" style="width:95%"></div></div></div>
      <div class="cv-skill"><div class="cv-skill-name"><span>JavaScript</span><span>80%</span></div><div class="cv-skill-bar"><div class="cv-skill-fill" style="width:80%"></div></div></div>
      <div class="cv-skill"><div class="cv-skill-name"><span>MySQL</span><span>80%</span></div><div class="cv-skill-bar"><div class="cv-skill-fill" style="width:80%"></div></div></div>
      <div class="cv-skill"><div class="cv-skill-name"><span>HTML / CSS</span><span>95%</span></div><div class="cv-skill-bar"><div class="cv-skill-fill" style="width:95%"></div></div></div>
      <div class="cv-section-title" style="margin-top:18px">Langues</div>
      <div class="cv-lang-item"><span>Français</span><span class="cv-lang-level">Natif</span></div>
      <div class="cv-lang-item"><span>Anglais</span><span class="cv-lang-level">Avancé</span></div>
      <div class="cv-lang-item"><span>Espagnol</span><span class="cv-lang-level">Intermédiaire</span></div>
    </div>
  </div>
  <div class="cv-footer">Aperçu du modèle <strong><?= htmlspecialchars($tpl['nom']) ?></strong> — Données fictives</div>
</div><!-- /cv-card -->
</div><!-- /cv-card-outer -->
<?php endif; ?>

<script>
(function(){
    // Modèle réel rendu via #cv-scale-root (largeur de conception 960px, comme cv_public.php)
    var root  = document.getElementById('cv-scale-root');
    // Aperçu générique de secours via #cvCardGeneric (largeur de conception 700px)
    var card  = document.getElementById('cvCardGeneric');
    var outer = document.getElementById('cvCardOuter');
    var el = root || card;
    var DESIGN_W = root ? 960 : 700;
    function applyScale(){
        if(!el||!outer) return;
        // Largeur réellement disponible dans le conteneur (celui-ci est
        // dans un <body> avec du padding gauche/droite) — PAS window.innerWidth,
        // sinon le contenu mis à l'échelle déborde et se fait couper à droite.
        var vw = outer.clientWidth;
        if(vw < DESIGN_W){
            var sc = vw / DESIGN_W;
            el.style.transform      = 'scale('+sc+')';
            el.style.transformOrigin= 'top left';
            el.style.width          = DESIGN_W + 'px';
            outer.style.height      = Math.ceil(el.offsetHeight * sc) + 'px';
            outer.style.overflow    = 'hidden';
        } else {
            el.style.transform = '';
            el.style.transformOrigin = '';
            el.style.width = '';
            outer.style.height = '';
            outer.style.overflow = '';
        }
    }
    if(document.readyState !== 'loading') applyScale();
    else document.addEventListener('DOMContentLoaded', applyScale);
    window.addEventListener('resize', applyScale);
    window.addEventListener('load',   applyScale);
})();
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
