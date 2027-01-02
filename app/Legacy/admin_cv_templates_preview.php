<?php
// pages/admin/cv_templates/preview.php
// Route : GET /admin/cv_templates/preview/{slug}
// Affiche un aperçu du template CV avec des données fictives pour l'administrateur

requireAdmin();

$slug = trim($_GET['slug'] ?? '');

if (!$slug) {
    ph_status(400);
    echo '<p style="color:red;text-align:center;padding:40px">Slug manquant.</p>';
    ph_exit();
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM cv_templates WHERE slug = ? LIMIT 1");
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
<meta charset="UTF-8"><title>Template introuvable</title>
<style>body{font-family:'Inter',system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f0f2f8;margin:0}
.box{background:#fff;border-radius:16px;padding:48px 40px;text-align:center;box-shadow:0 8px 32px rgba(0,0,0,.1);max-width:420px}
.icon{width:64px;height:64px;background:rgba(239,71,111,.1);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 20px}
.icon svg{width:32px;height:32px;stroke:#ef476f;fill:none;stroke-width:2}
h1{font-size:1.2rem;color:#1e2d50;margin-bottom:8px}
p{color:#5e6e8c;font-size:.85rem;margin-bottom:24px}
a{display:inline-flex;align-items:center;gap:6px;padding:10px 20px;background:#7b2fff;color:#fff;border-radius:8px;text-decoration:none;font-size:.85rem;font-weight:700}
</style></head><body>
<div class="box">
  <div class="icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>
  <h1>Template introuvable</h1>
  <p>Le template CV avec le slug <strong><?= htmlspecialchars($slug) ?></strong> n'existe pas en base de données.</p>
  <a href="<?= BASE_PATH ?>/admin/templates?tab=cv">← Retour aux templates</a>
</div>
</body></html>
<?php
    ph_exit();
}

// Données fictives pour l'aperçu
$cv = [
    'prenom'                  => 'Jean',
    'nom'                     => 'Dupont',
    'titre_poste'             => 'Développeur Web Full Stack',
    'email'                   => 'jean.dupont@email.com',
    'telephone'               => '+229 97 00 00 00',
    'localisation'            => 'Cotonou, Bénin',
    'linkedin'                => 'linkedin.com/in/jeandupont',
    'github'                  => 'github.com/jeandupont',
    'site_web'                => 'jeandupont.dev',
    'profil_resume'           => 'Développeur passionné avec 5 ans d\'expérience dans la création d\'applications web modernes. Spécialisé en PHP, JavaScript et frameworks modernes. Rigoureux, créatif et toujours à la recherche de nouvelles technologies pour optimiser les performances.',
    'objectif_professionnel'  => 'Intégrer une équipe dynamique pour contribuer à des projets innovants tout en continuant à développer mes compétences.',
    'photo_path'              => null,
    'competences'             => [
        ['nom' => 'PHP / Laravel', 'niveau' => '5'],
        ['nom' => 'JavaScript / Vue.js', 'niveau' => '4'],
        ['nom' => 'MySQL / PostgreSQL', 'niveau' => '4'],
        ['nom' => 'HTML / CSS', 'niveau' => '5'],
        ['nom' => 'Git / DevOps', 'niveau' => '3'],
    ],
    'langues'                 => [
        ['nom' => 'Français', 'langue' => 'Français', 'niveau' => 'natif'],
        ['nom' => 'Anglais', 'langue' => 'Anglais', 'niveau' => 'avance'],
        ['nom' => 'Espagnol', 'langue' => 'Espagnol', 'niveau' => 'intermediaire'],
    ],
    'formations'              => [
        ['diplome' => 'Master Informatique', 'etablissement' => 'Université d\'Abomey-Calavi', 'annee_debut' => '2017', 'annee_fin' => '2019', 'description' => 'Spécialisation en génie logiciel et systèmes distribués.'],
        ['diplome' => 'Licence Sciences Informatiques', 'etablissement' => 'UAC', 'annee_debut' => '2014', 'annee_fin' => '2017', 'description' => ''],
    ],
    'experiences'             => [
        ['poste' => 'Lead Developer', 'entreprise' => 'TechStart Africa', 'date_debut' => '2021', 'date_fin' => 'Aujourd\'hui', 'en_cours' => true, 'description' => 'Conception et développement d\'une plateforme SaaS B2B. Management d\'une équipe de 4 développeurs. Mise en place de l\'architecture microservices.'],
        ['poste' => 'Développeur Full Stack', 'entreprise' => 'Digital Agency Cotonou', 'date_debut' => '2019', 'date_fin' => '2021', 'en_cours' => false, 'description' => 'Développement de sites web et d\'applications mobiles pour des clients locaux et internationaux.'],
        ['poste' => 'Développeur Junior', 'entreprise' => 'WebSolutions BJ', 'date_debut' => '2018', 'date_fin' => '2019', 'en_cours' => false, 'description' => 'Intégration HTML/CSS, développement PHP et maintenance de sites existants.'],
    ],
    'projets'                 => [
        ['nom' => 'Portfolio Builder', 'lien' => '', 'description' => 'Application permettant de créer des portfolios professionnels en quelques minutes.'],
        ['nom' => 'GestionStock Pro', 'lien' => '', 'description' => 'Logiciel de gestion de stock pour PME avec tableau de bord analytique.'],
    ],
    'certifications'          => [
        ['nom' => 'AWS Solutions Architect', 'organisme' => 'Amazon Web Services', 'annee' => '2022'],
        ['nom' => 'Google Analytics Certified', 'organisme' => 'Google', 'annee' => '2021'],
    ],
    'centres_interet'         => [
        ['nom' => 'Open Source', 'interet' => 'Open Source'],
        ['nom' => 'Intelligence Artificielle', 'interet' => 'Intelligence Artificielle'],
        ['nom' => 'Musique', 'interet' => 'Musique'],
        ['nom' => 'Voyage', 'interet' => 'Voyage'],
        ['nom' => 'Photographie', 'interet' => 'Photographie'],
    ],
    'references_pro'          => [
        ['nom' => 'Marie Kossou', 'poste' => 'CTO, TechStart Africa', 'contact' => 'marie@techstart.bj'],
    ],
];

// Résoudre le file_path du template
$filePath = $tpl['file_path'] ?? '';

// Normalisation du chemin
$fullPath = '';
$__cvView = \App\Services\Portfolio\TemplateResolver::cvView($filePath, $slug)
    ?? \App\Services\Portfolio\TemplateResolver::cvView(str_replace(['-', '_'], '', strtolower((string)$slug)) . '.php', null);
if ($__cvView) { $fullPath = view()->getFinder()->find($__cvView); }

// Si on a trouvé le fichier template, on l'inclut directement
if ($fullPath) {
    // Inclure le template tel quel (il génère sa propre page HTML complète)
    // Feuille entière à la largeur de l'écran (téléphone), comme l'aperçu des lettres ; un cadre masqué (largeur 0) garde son échelle.
    ob_start();
    include $fullPath;
    $ajuster = '<style>@media print{body{zoom:1!important}}</style><script>(function(){var b=document.body,d=document.documentElement,W=0;function f(){var w=d.clientWidth;if(w<50){return;}if(!W){W=Math.max(794,d.scrollWidth);}b.style.minWidth=W+"px";b.style.zoom=Math.min(1,w/W);}f();addEventListener("load",f);addEventListener("resize",f);})();</script>';
    $html = (string) ob_get_clean();
    $fin = strripos($html, '</body>');
    echo $fin === false ? $html . $ajuster : substr($html, 0, $fin) . $ajuster . substr($html, $fin);
    ph_exit();
}

// Sinon, afficher un aperçu générique élégant avec infos du template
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
body{font-family:'Inter',system-ui,sans-serif;background:#f0f2f8;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:24px}
.admin-bar{position:fixed;top:0;left:0;right:0;background:#1a1f36;color:#fff;padding:10px 24px;display:flex;align-items:center;justify-content:space-between;z-index:100;font-size:.82rem}
.admin-bar-left{display:flex;align-items:center;gap:12px;font-weight:700}
.admin-bar-left svg{width:16px;height:16px;stroke:rgba(255,255,255,.7);fill:none;stroke-width:2}
.admin-bar a{color:rgba(255,255,255,.7);text-decoration:none;font-weight:600;display:flex;align-items:center;gap:6px}
.admin-bar a:hover{color:#fff}
.preview-notice{margin-top:70px;background:rgba(123,47,255,.1);border:1px solid rgba(123,47,255,.3);border-radius:12px;padding:16px 24px;text-align:center;max-width:700px;width:100%;margin-bottom:24px}
.preview-notice p{font-size:.82rem;color:#4a5568}
.preview-notice strong{color:#7b2fff}
.cv-card{background:#fff;border-radius:16px;box-shadow:0 12px 40px rgba(0,0,0,.12);max-width:700px;width:100%;overflow:hidden}
.cv-header{padding:40px 40px 32px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;text-align:center}
.cv-avatar{width:90px;height:90px;border-radius:50%;background:rgba(255,255,255,.2);border:3px solid rgba(255,255,255,.4);display:flex;align-items:center;justify-content:center;font-family:'Inter',system-ui,sans-serif;font-size:2rem;font-weight:800;color:#fff;margin:0 auto 16px}
.cv-name{font-family:'Inter',system-ui,sans-serif;font-size:1.6rem;font-weight:800;margin-bottom:6px}
.cv-title{opacity:.85;font-size:.9rem;font-weight:600}
.cv-contacts{display:flex;flex-wrap:wrap;justify-content:center;gap:12px;margin-top:16px}
.cv-contact{display:flex;align-items:center;gap:6px;font-size:.8125rem;opacity:.8}
.cv-contact svg{width:13px;height:13px;stroke:#fff;fill:none;stroke-width:2;opacity:.7}
.cv-body{display:grid;grid-template-columns:1fr 1fr;gap:0}
.cv-col{padding:28px 28px}
.cv-col:first-child{border-right:1px solid #f0f0f0}
.cv-section-title{font-family:'Inter',system-ui,sans-serif;font-size:.8125rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#7b2fff;margin-bottom:12px;padding-bottom:6px;border-bottom:2px solid rgba(123,47,255,.15)}
.cv-profil{font-size:.8125rem;color:#5a5a72;line-height:1.65;margin-bottom:24px}
.cv-exp-item{margin-bottom:16px;padding-left:14px;border-left:2px solid rgba(123,47,255,.2)}
.cv-exp-title{font-weight:700;font-size:.85rem;color:#1e2d50}
.cv-exp-sub{font-size:.8125rem;color:#7b2fff;font-weight:600;margin:2px 0}
.cv-exp-period{font-size:.8125rem;color:#9aa5bb;margin-bottom:4px}
.cv-exp-desc{font-size:.8125rem;color:#5a5a72;line-height:1.5}
.cv-skill{margin-bottom:10px}
.cv-skill-name{font-size:.8125rem;color:#1e2d50;font-weight:600;margin-bottom:4px;display:flex;justify-content:space-between}
.cv-skill-bar{height:5px;background:#f0f0f0;border-radius:5px;overflow:hidden}
.cv-skill-fill{height:100%;background:linear-gradient(90deg,#7b2fff,#4361ee);border-radius:5px}
.cv-lang-item{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;font-size:.8125rem}
.cv-lang-name{color:#1e2d50;font-weight:600}
.cv-lang-level{background:rgba(123,47,255,.1);color:#7b2fff;padding:2px 8px;border-radius:50px;font-size:.75rem;font-weight:700}
.cv-tag{display:inline-block;background:rgba(123,47,255,.08);color:#7b2fff;padding:4px 10px;border-radius:50px;font-size:.8125rem;margin:3px 2px;border:1px solid rgba(123,47,255,.15);font-weight:600}
.cv-footer{padding:16px 28px;background:#fafafa;border-top:1px solid #f0f0f0;text-align:center;font-size:.8125rem;color:#9aa5bb}
.cv-formation-item{margin-bottom:14px}
.cv-form-title{font-weight:700;font-size:.82rem;color:#1e2d50}
.cv-form-school{font-size:.8125rem;color:#7b2fff;font-weight:600}
.cv-form-year{font-size:.8125rem;color:#9aa5bb}
@media(max-width:600px){.cv-body{grid-template-columns:1fr}.cv-col:first-child{border-right:none;border-bottom:1px solid #f0f0f0}.cv-header{padding:28px 20px 20px}.cv-col{padding:20px}}
</style>
</head>
<body>

<div class="admin-bar">
  <div class="admin-bar-left">
    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
    Aperçu Admin — <?= htmlspecialchars($tpl['nom']) ?>
  </div>
  <a href="<?= BASE_PATH ?>/admin/templates?tab=cv">
    <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
    Retour aux templates
  </a>
</div>

<div class="preview-notice" style="margin-top:70px">
  <p>Le fichier template <strong><?= htmlspecialchars($tpl['file_path'] ?: '—') ?></strong> est introuvable sur le serveur.<br>
  Aperçu générique affiché avec des données fictives.</p>
</div>

<div class="cv-card">
  <div class="cv-header">
    <div class="cv-avatar">JD</div>
    <div class="cv-name">Jean Dupont</div>
    <div class="cv-title">Développeur Web Full Stack</div>
    <div class="cv-contacts">
      <div class="cv-contact"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>jean.dupont@email.com</div>
      <div class="cv-contact"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.64a19.79 19.79 0 01-3.07-8.67A2 2 0 012 .85h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.09 8.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0120 16h2.92z"/></svg>+229 97 00 00 00</div>
      <div class="cv-contact"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>Cotonou, Bénin</div>
    </div>
  </div>

  <div class="cv-body">
    <div class="cv-col">
      <div class="cv-section-title">Profil</div>
      <p class="cv-profil">Développeur passionné avec 5 ans d'expérience dans la création d'applications web modernes. Spécialisé en PHP, JavaScript et frameworks modernes.</p>

      <div class="cv-section-title">Expériences</div>
      <div class="cv-exp-item">
        <div class="cv-exp-title">Lead Developer</div>
        <div class="cv-exp-sub">TechStart Africa</div>
        <div class="cv-exp-period">2021 — Aujourd'hui</div>
        <div class="cv-exp-desc">Conception et développement d'une plateforme SaaS B2B. Management d'une équipe de 4 développeurs.</div>
      </div>
      <div class="cv-exp-item">
        <div class="cv-exp-title">Développeur Full Stack</div>
        <div class="cv-exp-sub">Digital Agency Cotonou</div>
        <div class="cv-exp-period">2019 — 2021</div>
        <div class="cv-exp-desc">Développement de sites web et d'applications mobiles pour des clients locaux et internationaux.</div>
      </div>

      <div class="cv-section-title" style="margin-top:20px">Formations</div>
      <div class="cv-formation-item">
        <div class="cv-form-title">Master Informatique</div>
        <div class="cv-form-school">Université d'Abomey-Calavi</div>
        <div class="cv-form-year">2017 — 2019</div>
      </div>
      <div class="cv-formation-item">
        <div class="cv-form-title">Licence Sciences Informatiques</div>
        <div class="cv-form-school">UAC</div>
        <div class="cv-form-year">2014 — 2017</div>
      </div>
    </div>

    <div class="cv-col">
      <div class="cv-section-title">Compétences</div>
      <div class="cv-skill"><div class="cv-skill-name"><span>PHP / Laravel</span><span>95%</span></div><div class="cv-skill-bar"><div class="cv-skill-fill" style="width:95%"></div></div></div>
      <div class="cv-skill"><div class="cv-skill-name"><span>JavaScript / Vue.js</span><span>80%</span></div><div class="cv-skill-bar"><div class="cv-skill-fill" style="width:80%"></div></div></div>
      <div class="cv-skill"><div class="cv-skill-name"><span>MySQL / PostgreSQL</span><span>80%</span></div><div class="cv-skill-bar"><div class="cv-skill-fill" style="width:80%"></div></div></div>
      <div class="cv-skill"><div class="cv-skill-name"><span>HTML / CSS</span><span>95%</span></div><div class="cv-skill-bar"><div class="cv-skill-fill" style="width:95%"></div></div></div>
      <div class="cv-skill"><div class="cv-skill-name"><span>Git / DevOps</span><span>60%</span></div><div class="cv-skill-bar"><div class="cv-skill-fill" style="width:60%"></div></div></div>

      <div class="cv-section-title" style="margin-top:20px">Langues</div>
      <div class="cv-lang-item"><span class="cv-lang-name">Français</span><span class="cv-lang-level">Natif</span></div>
      <div class="cv-lang-item"><span class="cv-lang-name">Anglais</span><span class="cv-lang-level">Avancé</span></div>
      <div class="cv-lang-item"><span class="cv-lang-name">Espagnol</span><span class="cv-lang-level">Intermédiaire</span></div>

      <div class="cv-section-title" style="margin-top:20px">Certifications</div>
      <div class="cv-formation-item">
        <div class="cv-form-title">AWS Solutions Architect</div>
        <div class="cv-form-school">Amazon Web Services · 2022</div>
      </div>
      <div class="cv-formation-item">
        <div class="cv-form-title">Google Analytics Certified</div>
        <div class="cv-form-school">Google · 2021</div>
      </div>

      <div class="cv-section-title" style="margin-top:20px">Centres d'intérêt</div>
      <div>
        <span class="cv-tag">Open Source</span>
        <span class="cv-tag">IA</span>
        <span class="cv-tag">Musique</span>
        <span class="cv-tag">Voyage</span>
        <span class="cv-tag">Photo</span>
      </div>
    </div>
  </div>

  <div class="cv-footer">
    Aperçu admin — Template : <strong><?= htmlspecialchars($tpl['nom']) ?></strong> (slug: <?= htmlspecialchars($tpl['slug']) ?>) — Données fictives à titre d'illustration
  </div>
</div>

<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
