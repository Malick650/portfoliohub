<?php
/**
 * Confirmation avant de se connecter, de créer un compte ou de relier un compte existant avec Google / Facebook.
 * Variables : $p (profil transmis : provider, email, nom, photo, lier), $fournisseur (« Google » / « Facebook »), $compteLie (nom du compte existant ou null),
 * $connexion (vrai : compte déjà relié, il reste à confirmer la connexion).
 * Tout est échappé ; la photo est une adresse https vérifiée par OAuthController::photo().
 */
$h = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$base = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
$appName = function_exists('getAppName') ? getAppName() : APP_NAME;
$erreurs = isset($errors) ? $errors->all() : [];
$connexion = ! empty($connexion);
$lier = ! $connexion && $compteLie !== null;
$creer = ! $connexion && ! $lier;
$nomSaisi = old('fullname', $p['nom'] ?? '');
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title><?= $connexion ? 'Confirmer la connexion' : ($lier ? 'Relier votre compte' : 'Créer votre compte') ?> – <?= $h($appName) ?></title>
<link rel="stylesheet" href="<?= $base ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#F2F1EF;--card:#fff;--text:#1A1916;--muted:#6B6860;--light:#9E9C98;--accent:#173dff;--accent-2:#1230d6;--border:rgba(0,0,0,.08);--error:#B91C1C}
body{font-family:'DM Sans',system-ui,sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:100px 16px 40px}
a{color:inherit}
.nav{position:fixed;top:12px;left:50%;transform:translateX(-50%);width:calc(100% - 32px);max-width:1080px;height:64px;background:rgba(242,241,239,.88);backdrop-filter:blur(20px);border:1px solid var(--border);border-radius:28px;display:flex;align-items:center;justify-content:space-between;padding:0 20px;z-index:10}
.nav-logo{display:flex;align-items:center;gap:10px;font-weight:600;font-size:1.05rem;text-decoration:none}
.nav-logo i{width:34px;height:34px;background:var(--accent);border-radius:10px;display:flex;align-items:center;justify-content:center}
.card{background:var(--card);border:1px solid var(--border);border-radius:24px;box-shadow:0 16px 64px rgba(0,0,0,.08);padding:40px 40px 32px;width:100%;max-width:470px}
.prov{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:50px;background:#F1F4FF;border:1px solid #CFD8FF;color:var(--accent);font-size:.8rem;font-weight:600;margin-bottom:18px}
h1{font-size:1.45rem;font-weight:700;margin-bottom:8px}
.intro{color:var(--muted);font-size:.9rem;line-height:1.6;margin-bottom:22px}
.who{display:flex;align-items:center;gap:14px;padding:14px;border:1px solid var(--border);border-radius:16px;background:#FAFAF9;margin-bottom:22px}
.who img,.who .ini{width:52px;height:52px;border-radius:50%;flex:0 0 auto;object-fit:cover;background:#E6EBFF;color:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.2rem}
.who b{display:block;font-size:.98rem}
.who span{display:block;color:var(--muted);font-size:.85rem;overflow-wrap:anywhere}
label.f{display:block;font-size:.82rem;font-weight:600;margin-bottom:6px}
input[type=text]{width:100%;padding:12px 14px;border:1.5px solid var(--border);border-radius:12px;font:inherit;font-size:.95rem;background:#fff;outline:none;transition:border-color .2s,box-shadow .2s}
input[type=text]:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(23,61,255,.15)}
.chk{display:flex;gap:10px;align-items:flex-start;margin:18px 0 22px;font-size:.85rem;color:var(--muted);line-height:1.5;cursor:pointer}
.chk input{width:18px;height:18px;margin-top:2px;accent-color:var(--accent);flex:0 0 auto}
.chk a{color:var(--accent);font-weight:600}
.btn{width:100%;padding:14px;border-radius:50px;border:none;font:inherit;font-size:1rem;font-weight:700;cursor:pointer;transition:transform .2s,box-shadow .2s,background .2s}
.btn-p{background:var(--accent);color:#fff;box-shadow:0 4px 20px rgba(23,61,255,.3)}
.btn-p:hover{background:var(--accent-2);transform:translateY(-1px)}
.btn-s{background:transparent;color:var(--muted);margin-top:10px;font-weight:600;font-size:.9rem}
.btn-s:hover{color:var(--text);background:rgba(0,0,0,.04)}
.alert{padding:12px 14px;border-radius:10px;background:#FEF2F2;border:1px solid #FECACA;color:var(--error);font-size:.86rem;margin-bottom:18px;line-height:1.5}
.note{margin-top:18px;font-size:.78rem;color:var(--light);line-height:1.55;text-align:center}
@media (max-width:520px){.card{padding:28px 20px 24px}}
</style>
</head>
<body>
<nav class="nav">
  <a class="nav-logo" href="<?= $base ?>/"><i><?= \App\Support\Ui\Plateforme::symbole() ?></i><?= $h($appName) ?></a>
</nav>

<main class="card">
  <div class="prov">
    <?php if (($p['provider'] ?? '') === 'google'): ?>
    <svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
    <?php else: ?>
    <svg width="15" height="15" viewBox="0 0 24 24" fill="#1877F2" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
    <?php endif; ?>
    Avec <?= $h($fournisseur) ?>
  </div>

  <h1><?= $connexion ? 'Confirmer la connexion' : ($lier ? 'Relier votre compte ' . $h($fournisseur) : 'Créer votre compte') ?></h1>
  <p class="intro"><?= $connexion
      ? 'Vous allez ouvrir ce compte ' . $h($appName) . ' avec ' . $h($fournisseur) . '. Vérifiez que c\'est bien le vôtre.'
      : ($lier
      ? 'Un compte ' . $h($appName) . ' existe déjà avec cette adresse e-mail. Confirmez pour le relier à ' . $h($fournisseur) . ' : vous pourrez ensuite vous connecter en un clic.'
      : 'Vérifiez les informations transmises par ' . $h($fournisseur) . ', puis confirmez. Aucun mot de passe à retenir : vous vous connecterez avec ' . $h($fournisseur) . '.') ?></p>

  <?php if ($erreurs): ?><div class="alert" role="alert"><?= $h(implode(' ', $erreurs)) ?></div><?php endif; ?>

  <div class="who">
    <?php if (! empty($p['photo'])): ?><img src="<?= $h($p['photo']) ?>" alt="" referrerpolicy="no-referrer"><?php else: ?><span class="ini" aria-hidden="true"><?= $h(mb_strtoupper(mb_substr((string) ($p['nom'] ?? '?'), 0, 1))) ?></span><?php endif; ?>
    <div><b><?= $h($compteLie !== null ? $compteLie : ($p['nom'] ?? '')) ?></b><span><?= $h($p['email'] ?? '') ?></span></div>
  </div>

  <form method="POST" action="<?= $base ?>/auth/confirmer">
    <?= csrf_field() ?>
    <?php if ($creer): ?>
    <label class="f" for="fullname">Nom affiché</label>
    <input type="text" id="fullname" name="fullname" value="<?= $h($nomSaisi) ?>" maxlength="100" required autocomplete="name">
    <label class="chk"><input type="checkbox" name="cgu" value="1" required>
      <span>J'accepte les <a href="<?= $base ?>/cgu" target="_blank" rel="noopener">conditions d'utilisation</a> et la <a href="<?= $base ?>/confidentialite" target="_blank" rel="noopener">politique de confidentialité</a>.</span></label>
    <?php endif; ?>
    <button type="submit" class="btn btn-p" name="action" value="confirmer" style="<?= $creer ? '' : 'margin-top:4px' ?>"><?= $connexion ? 'Me connecter' : ($lier ? 'Relier et me connecter' : 'Créer mon compte') ?></button>
    <button type="submit" class="btn btn-s" name="action" value="annuler" formnovalidate>Annuler</button>
    <a class="btn btn-s" style="display:block;text-align:center;text-decoration:none" href="<?= $base ?>/auth/<?= $h($p['provider']) ?>?autre=1<?= $creer ? '&amp;inscription=1' . (! empty($p['plan']) ? '&amp;plan=' . (int) $p['plan'] : '') : '' ?>">Changer de compte <?= $h($fournisseur) ?></a>
  </form>

  <p class="note">Seuls votre nom, votre adresse e-mail et votre photo de profil sont reçus de <?= $h($fournisseur) ?>. Rien n'est publié sur votre compte <?= $h($fournisseur) ?>.</p>
</main>
</body>
</html>
