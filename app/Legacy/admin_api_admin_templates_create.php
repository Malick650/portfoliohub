<?php
// ── Garde sécurité permission ────────────────────────────────
call_user_func(function() {

    if (!isset($_SESSION['user_id'])) {
        ph_header('Content-Type: application/json'); ph_status(401);
        echo json_encode(['error'=>'Non authentifie']); ph_exit();
    }
    if (!isset($GLOBALS['adminPermissionsLoaded'])) {
        try {
            if (!function_exists('getDB')) require_once __DIR__ . '/../../../config/database.php';
            $pdo_ = getDB();
            $ps = $pdo_->prepare("SELECT permission FROM admin_permissions WHERE admin_id=?");
            $ps->execute([(int)$_SESSION['user_id']]);
            $rows = $ps->fetchAll(PDO::FETCH_COLUMN);
            $GLOBALS['adminHasAllPerms'] = \App\Support\Admin\Droits::estSuper();
            $GLOBALS['adminPermissions'] = $rows;
            $GLOBALS['adminPermissionsLoaded'] = true;
        } catch(Exception $e) { $GLOBALS['adminHasAllPerms'] = false; }
    }
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('templates', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission templates requise', 'code'=>403]); ph_exit();
    }
});

// pages/admin/templates/create.php
// POST /api/admin/templates/create
// Body JSON : { "nom": "..." }

$input = json_decode(file_get_contents('php://input'), true);
$nom   = trim($input['nom'] ?? '');

if ($nom === '') {
    echo json_encode(['success' => false, 'message' => 'Le nom du template est requis.']);
    ph_exit();
}

if (strlen($nom) > 150) {
    echo json_encode(['success' => false, 'message' => 'Le nom ne doit pas dépasser 150 caractères.']);
    ph_exit();
}

try {
    $pdo = getDB();

    // ── Unicité du nom ───────────────────────────────────────
    $check = $pdo->prepare("SELECT id FROM templates WHERE nom = ?");
    $check->execute([$nom]);
    if ($check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Un template avec ce nom existe déjà.']);
        ph_exit();
    }

    // ── Générer le nom de fichier à partir du nom du template ──
    // Ex : "Portfolio Pro" → "portfolio-pro.php"
    $fileName = strtolower(trim($nom));
    $fileName = \Illuminate\Support\Str::ascii($fileName);   // Translitération accents
    $fileName = preg_replace('/[^a-z0-9]+/', '-', $fileName);           // Remplacer tout sauf alphanum par -
    $fileName = trim($fileName, '-') . '.php';                          // Nettoyer les tirets en bord

    if ($fileName === '.php') {
        echo json_encode(['success' => false, 'message' => 'Le nom doit contenir des lettres ou des chiffres.']);
        ph_exit();
    }

    // Chemin relatif (stocké en BDD, depuis la racine du projet)
    $relPath  = 'pages/utilisateur/templates/' . $fileName;

    // Chemin absolu sur le serveur
    $absDir   = resource_path('views/portfolio/templates');
    $absPath  = $absDir . '/' . $fileName;

    // ── Créer le dossier si nécessaire ───────────────────────
    if (!is_dir($absDir)) {
        if (!mkdir($absDir, 0755, true)) {
            echo json_encode(['success' => false, 'message' => 'Impossible de créer le dossier templates.']);
            ph_exit();
        }
    }

    // ── Créer le fichier PHP stub si absent ──────────────────
    if (!file_exists($absPath)) {
        // SÉCURITÉ : le nom est inséré dans un commentaire PHP du fichier généré -> uniquement lettres, chiffres, espace, _ . -
        $nomSafe = trim(preg_replace('/[^\\p{L}\\p{N} _.\\-]/u', '', (string)$nom));
        $stub = <<<PHP
<?php
/**
 * Template : {$nomSafe}
 * Créé automatiquement par PortfolioHub.
 *
 * Ce fichier est inclus par :
 *   - pages/portfolio_public.php   (mode public via slug)
 *   - pages/utilisateur/portfolios/preview.php  (mode prévisualisation connecté)
 *
 * Variable disponible :
 *   \$portfolio  — tableau associatif contenant toutes les données du portfolio
 *                  (prenom, nom, titre, bio, photo_path, competences (array),
 *                   langues (array), pourquoi_moi (array), formations (array),
 *                   experiences (array), projets (array), services (array),
 *                   formations_proposees (array), email, whatsapp, telephone,
 *                   facebook, instagram, linkedin, nb_projets, nb_clients,
 *                   nb_annees, stat_custom, slug)
 *   \$mode       — 'public' | 'preview'
 *
 * Personnalisez librement la mise en page ci-dessous.
 */

if (!isset(\$portfolio)) {
    ph_status(400);
    ph_exit();
}

\$fullName = htmlspecialchars(trim((\$portfolio['prenom'] ?? '') . ' ' . (\$portfolio['nom'] ?? '')));
\$titre    = htmlspecialchars(\$portfolio['titre']    ?? '');
\$bio      = htmlspecialchars(\$portfolio['bio']      ?? '');
\$loc      = htmlspecialchars(\$portfolio['localisation'] ?? '');

// Décoder les JSON si encore sous forme de chaîne (sécurité)
foreach (['competences','langues','pourquoi_moi','formations','experiences','projets','services','formations_proposees'] as \$f) {
    if (isset(\$portfolio[\$f]) && is_string(\$portfolio[\$f])) {
        \$portfolio[\$f] = json_decode(\$portfolio[\$f], true) ?: [];
    }
    if (!isset(\$portfolio[\$f])) \$portfolio[\$f] = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= \$fullName ?> — Portfolio</title>
  <meta name="description" content="<?= htmlspecialchars(mb_substr(\$portfolio['bio'] ?? '', 0, 160)) ?>">
  <link href="/css/polices.css?v=1" rel="stylesheet">
  <style>
    /* ── Variables & reset ── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --primary: #667eea; --secondary: #764ba2;
      --grad: linear-gradient(135deg,#667eea,#764ba2);
      --bg: #f4f3ff; --card: #fff;
      --text: #1a1a2c; --text-2: #4a5568; --text-3: #64708a;
      --radius: 14px; --shadow: 0 4px 20px rgba(102,126,234,.10);
    }
    body { font-family: 'Nunito', sans-serif; background: var(--bg); color: var(--text); }
    a { color: inherit; text-decoration: none; }

    /* ── Hero ── */
    .hero { background: var(--grad); padding: 60px 20px 44px; text-align: center; position: relative; overflow: hidden; }
    .hero::before { content:''; position:absolute; top:-60px; right:-60px; width:200px; height:200px; border-radius:50%; background:rgba(255,255,255,.07); }
    .hero::after  { content:''; position:absolute; bottom:-40px; left:-30px; width:140px; height:140px; border-radius:50%; background:rgba(255,255,255,.05); }
    .avatar { width:96px; height:96px; border-radius:50%; border:4px solid rgba(255,255,255,.4); background:rgba(255,255,255,.2); margin:0 auto 16px; display:flex; align-items:center; justify-content:center; font-size:2rem; font-weight:800; color:#fff; overflow:hidden; position:relative; z-index:1; box-shadow:0 8px 24px rgba(0,0,0,.2); }
    .avatar img { width:100%; height:100%; object-fit:cover; }
    .hero h1 { font-family:var(--font-display-alt); font-size:2rem; font-weight:800; color:#fff; margin-bottom:6px; position:relative; z-index:1; }
    .hero .subtitle { font-size:1rem; color:rgba(255,255,255,.8); position:relative; z-index:1; }
    .hero .location { font-size:.8125rem; color:rgba(255,255,255,.6); margin-top:8px; position:relative; z-index:1; }

    /* ── Layout ── */
    .container { max-width:800px; margin:0 auto; padding:36px 20px 60px; }
    .section-label { font-size:.8125rem; font-weight:700; letter-spacing:.12em; text-transform:uppercase; color:var(--accent-texte, var(--primary)); display:flex; align-items:center; gap:8px; margin-bottom:14px; opacity:.8; }
    .section-label::after { content:''; flex:1; height:1px; background:rgba(102,126,234,.15); }
    .section { margin-bottom:32px; }
    .card { background:var(--card); border-radius:var(--radius); padding:20px; box-shadow:var(--shadow); border:1px solid rgba(102,126,234,.08); }
    .card + .card { margin-top:12px; }
    .card-title { font-family:var(--font-display-alt); font-size:.95rem; font-weight:700; color:var(--text); margin-bottom:6px; }
    .card-sub { font-size:.82rem; color:var(--text-2); line-height:1.65; }

    /* ── Stats ── */
    .stats { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:32px; }
    .stat { flex:1; min-width:100px; background:var(--card); border-radius:var(--radius); padding:16px; text-align:center; box-shadow:var(--shadow); border:1px solid rgba(102,126,234,.08); }
    .stat-val { font-family:var(--font-display-alt); font-size:1.5rem; font-weight:800; color:var(--accent-texte, var(--primary)); }
    .stat-lbl { font-size:.8125rem; color:var(--text-3); font-weight:600; margin-top:3px; }

    /* ── Tags ── */
    .tags { display:flex; flex-wrap:wrap; gap:7px; }
    .tag { font-size:.8125rem; background:rgba(102,126,234,.1); color:var(--accent-texte, var(--primary)); padding:5px 12px; border-radius:50px; font-weight:700; }

    /* ── Photos ── */
    .photos-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(130px,1fr)); gap:10px; margin-top:12px; }
    .photos-grid img { width:100%; aspect-ratio:4/3; object-fit:cover; border-radius:8px; border:1px solid rgba(0,0,0,.06); }

    /* ── Contact ── */
    .contact-list { display:flex; flex-direction:column; gap:10px; }
    .contact-item { display:flex; align-items:center; gap:10px; font-size:.85rem; color:var(--text-2); transition:.18s; }
    .contact-item:hover { color:var(--accent-texte, var(--primary)); }
    .contact-item svg { width:16px; height:16px; color:var(--accent-texte, var(--primary)); flex-shrink:0; }

    /* ── Bouton ── */
    .btn-link { display:inline-flex; align-items:center; gap:6px; background:var(--grad); color:#fff; padding:8px 16px; border-radius:10px; font-size:.8125rem; font-weight:700; margin-top:10px; transition:.2s; }
    .btn-link:hover { transform:translateY(-1px); box-shadow:0 6px 16px rgba(102,126,234,.3); }

    /* ── Footer ── */
    .footer { text-align:center; padding:24px 20px; font-size:.8125rem; color:var(--text-3); border-top:1px solid rgba(102,126,234,.1); }

    @media(max-width:600px) { .hero h1 { font-size:1.5rem; } .stats { gap:8px; } }
  </style>
</head>
<body>

<!-- Hero -->
<div class="hero">
  <div class="avatar">
    <?php if (!empty(\$portfolio['photo_path'])): ?>
      <img src="/<?= htmlspecialchars(\$portfolio['photo_path']) ?>" alt="Photo de profil">
    <?php else: ?>
      <?= mb_strtoupper(mb_substr(\$portfolio['prenom'] ?? 'P', 0, 1) . mb_substr(\$portfolio['nom'] ?? '', 0, 1)) ?>
    <?php endif; ?>
  </div>
  <h1><?= \$fullName ?></h1>
  <?php if (\$titre): ?><p class="subtitle"><?= \$titre ?></p><?php endif; ?>
  <?php if (\$loc):   ?><p class="location"><?= \$loc ?></p><?php endif; ?>
</div>

<div class="container">

  <?php if (\$bio): ?>
  <div class="section">
    <div class="section-label">À propos</div>
    <p style="font-size:.95rem;color:var(--text-2);line-height:1.8;"><?= nl2br(\$bio) ?></p>
  </div>
  <?php endif; ?>

  <?php if (\$portfolio['nb_projets'] || \$portfolio['nb_clients'] || \$portfolio['nb_annees'] || \$portfolio['stat_custom']): ?>
  <div class="stats">
    <?php if (\$portfolio['nb_projets']): ?><div class="stat"><div class="stat-val"><?= (int)\$portfolio['nb_projets'] ?>+</div><div class="stat-lbl">Projets</div></div><?php endif; ?>
    <?php if (\$portfolio['nb_clients']): ?><div class="stat"><div class="stat-val"><?= (int)\$portfolio['nb_clients'] ?>+</div><div class="stat-lbl">Clients</div></div><?php endif; ?>
    <?php if (\$portfolio['nb_annees']):  ?><div class="stat"><div class="stat-val"><?= (int)\$portfolio['nb_annees'] ?>+</div><div class="stat-lbl">Années exp.</div></div><?php endif; ?>
    <?php if (\$portfolio['stat_custom']): ?><div class="stat"><div class="stat-val" style="font-size:1rem"><?= htmlspecialchars(\$portfolio['stat_custom']) ?></div><div class="stat-lbl">Bonus</div></div><?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (!empty(\$portfolio['competences'])): ?>
  <div class="section">
    <div class="section-label">Compétences</div>
    <div class="tags"><?php foreach (\$portfolio['competences'] as \$c): ?><span class="tag"><?= htmlspecialchars(\$c) ?></span><?php endforeach; ?></div>
  </div>
  <?php endif; ?>

  <?php if (!empty(\$portfolio['langues'])): ?>
  <div class="section">
    <div class="section-label">Langues</div>
    <div class="tags"><?php foreach (\$portfolio['langues'] as \$l): ?><span class="tag"><?= htmlspecialchars(\$l) ?></span><?php endforeach; ?></div>
  </div>
  <?php endif; ?>

  <?php if (!empty(\$portfolio['pourquoi_moi'])): ?>
  <div class="section">
    <div class="section-label">Pourquoi me choisir ?</div>
    <?php foreach (\$portfolio['pourquoi_moi'] as \$item): if (empty(\$item['titre'])) continue; ?>
      <div class="card" style="margin-bottom:10px">
        <div class="card-title"><?= htmlspecialchars(\$item['titre']) ?></div>
        <?php if (!empty(\$item['description'])): ?><div class="card-sub"><?= nl2br(htmlspecialchars(\$item['description'])) ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if (!empty(\$portfolio['formations'])): ?>
  <div class="section">
    <div class="section-label">Formation académique</div>
    <?php foreach (\$portfolio['formations'] as \$f): if (empty(\$f['filiere'])) continue; ?>
      <div class="card" style="margin-bottom:10px">
        <div class="card-title"><?= htmlspecialchars(\$f['filiere']) ?></div>
        <div class="card-sub"><?= htmlspecialchars(implode(' · ', array_filter([\$f['ecole']??'',\$f['annee']??'',\$f['diplome']??'']))) ?></div>
        <?php if (!empty(\$f['image_path'])): ?><img src="/<?= htmlspecialchars(\$f['image_path']) ?>" alt="Diplôme" style="max-width:120px;border-radius:6px;margin-top:10px;border:1px solid rgba(0,0,0,.08)"><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if (!empty(\$portfolio['experiences'])): ?>
  <div class="section">
    <div class="section-label">Expérience professionnelle</div>
    <?php foreach (\$portfolio['experiences'] as \$e): if (empty(\$e['lieu'])) continue; ?>
      <div class="card" style="margin-bottom:10px">
        <div class="card-title"><?= htmlspecialchars(\$e['lieu']) ?></div>
        <div class="card-sub"><?= htmlspecialchars(implode(' · ', array_filter([\$e['duree']??'',!empty(\$e['attestation'])?'Attestation : '.\$e['attestation']:'']))) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if (!empty(\$portfolio['projets'])): ?>
  <div class="section">
    <div class="section-label">Projets réalisés</div>
    <?php foreach (\$portfolio['projets'] as \$p): if (empty(\$p['titre'])) continue; ?>
      <div class="card" style="margin-bottom:10px">
        <div class="card-title"><?= htmlspecialchars(\$p['titre']) ?></div>
        <?php if (!empty(\$p['description'])): ?><div class="card-sub"><?= nl2br(htmlspecialchars(\$p['description'])) ?></div><?php endif; ?>
        <?php if (!empty(\$p['photos'])): ?>
          <div class="photos-grid"><?php foreach (array_slice(\$p['photos'],0,6) as \$ph): ?><img src="/<?= htmlspecialchars(\$ph) ?>" alt="Photo"><?php endforeach; ?></div>
        <?php endif; ?>
        <?php if (!empty(\$p['video_path'])): ?>
          <video controls style="width:100%;border-radius:8px;margin-top:10px;max-height:260px" preload="metadata"><source src="/<?= htmlspecialchars(\$p['video_path']) ?>"></video>
        <?php elseif (!empty(\$p['video_lien'])): ?>
          <a href="<?= htmlspecialchars(\$p['video_lien']) ?>" target="_blank" rel="noopener" class="btn-link">▶ Voir la vidéo démo</a>
        <?php endif; ?>
        <?php if (!empty(\$p['lien_projet'])): ?><a href="<?= htmlspecialchars(\$p['lien_projet']) ?>" target="_blank" rel="noopener" class="btn-link">Voir le projet en ligne</a><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if (!empty(\$portfolio['services'])): ?>
  <div class="section">
    <div class="section-label">Services proposés</div>
    <?php foreach (\$portfolio['services'] as \$s): if (empty(\$s['titre'])) continue; ?>
      <div class="card" style="margin-bottom:10px">
        <div class="card-title"><?= htmlspecialchars(\$s['titre']) ?></div>
        <?php if (!empty(\$s['description'])): ?><div class="card-sub"><?= nl2br(htmlspecialchars(\$s['description'])) ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if (!empty(\$portfolio['formations_proposees'])): ?>
  <div class="section">
    <div class="section-label">Formations proposées</div>
    <?php foreach (\$portfolio['formations_proposees'] as \$fp): if (empty(\$fp['titre'])) continue; ?>
      <div class="card" style="margin-bottom:10px">
        <div class="card-title"><?= htmlspecialchars(\$fp['titre']) ?></div>
        <?php if (!empty(\$fp['description'])): ?><div class="card-sub"><?= nl2br(htmlspecialchars(\$fp['description'])) ?></div><?php endif; ?>
        <?php if (!empty(\$fp['prix'])): ?><div style="margin-top:8px;font-size:.82rem;font-weight:700;color:var(--accent-texte, var(--primary))"><?= htmlspecialchars(\$fp['prix']) ?></div><?php endif; ?>
        <?php if (!empty(\$fp['lien_inscription'])): ?><a href="<?= htmlspecialchars(\$fp['lien_inscription']) ?>" target="_blank" rel="noopener" class="btn-link">S'inscrire</a><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Contact -->
  <div class="section">
    <div class="section-label">Contact</div>
    <div class="contact-list">
      <?php if (\$portfolio['email']): ?>
        <a class="contact-item" href="mailto:<?= htmlspecialchars(\$portfolio['email']) ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          <?= htmlspecialchars(\$portfolio['email']) ?>
        </a>
      <?php endif; ?>
      <?php if (\$portfolio['whatsapp']): \$wc = preg_replace('/\D/','',\$portfolio['whatsapp']); ?>
        <a class="contact-item" href="https://wa.me/<?= \$wc ?>" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>
          WhatsApp : <?= htmlspecialchars(\$portfolio['whatsapp']) ?>
        </a>
      <?php endif; ?>
      <?php if (\$portfolio['telephone']): ?>
        <a class="contact-item" href="tel:<?= htmlspecialchars(\$portfolio['telephone']) ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.01 1.18 2 2 0 012 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
          <?= htmlspecialchars(\$portfolio['telephone']) ?>
        </a>
      <?php endif; ?>
      <?php if (\$portfolio['facebook']): \$u = str_starts_with(\$portfolio['facebook'],'http') ? \$portfolio['facebook'] : 'https://'.\$portfolio['facebook']; ?>
        <a class="contact-item" href="<?= htmlspecialchars(\$u) ?>" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg>
          Facebook
        </a>
      <?php endif; ?>
      <?php if (\$portfolio['instagram']): \$u = str_starts_with(\$portfolio['instagram'],'http') ? \$portfolio['instagram'] : 'https://instagram.com/'.ltrim(\$portfolio['instagram'],'@'); ?>
        <a class="contact-item" href="<?= htmlspecialchars(\$u) ?>" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
          Instagram
        </a>
      <?php endif; ?>
      <?php if (\$portfolio['linkedin']): \$u = str_starts_with(\$portfolio['linkedin'],'http') ? \$portfolio['linkedin'] : 'https://'.\$portfolio['linkedin']; ?>
        <a class="contact-item" href="<?= htmlspecialchars(\$u) ?>" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg>
          LinkedIn
        </a>
      <?php endif; ?>
    </div>
  </div>

</div>

<div class="footer">Propulsé par <strong style="color:var(--accent-texte, var(--primary))"><?= htmlspecialchars(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') ?></strong></div>

</body>
</html>
PHP;

        if (file_put_contents($absPath, $stub) === false) {
            echo json_encode(['success' => false, 'message' => 'Impossible de créer le fichier template : ' . $relPath]);
            ph_exit();
        }

        // Permissions lecture/exécution
        chmod($absPath, 0644);
    }

    // ── Insérer en BDD avec le file_path ─────────────────────
    $stmt = $pdo->prepare("INSERT INTO templates (nom, file_path, nb_utilisations) VALUES (?, ?, 0)");
    $stmt->execute([$nom, $relPath]);

    $newId = (int)$pdo->lastInsertId();

    echo json_encode([
        'success'   => true,
        'message'   => 'Template créé avec succès.',
        'id'        => $newId,
        'file_path' => $relPath,
        'file_name' => $fileName,
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => phErreur($e)]);
}