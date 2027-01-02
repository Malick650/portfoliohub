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
$nomRecu = trim(strip_tags((string) ($p['nom'] ?? '')));
$demanderNom = $creer && mb_strlen($nomRecu) < 2;   // le nom n'est demandé que si le service ne l'a pas donné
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
:root{--bg:#f2f1ef;--text:#101426;--muted:#565d70;--accent:#1534d6;--accent-2:#1029ad;--bord:#dcdee6;--error:#b91c1c}
body{font-family:Inter,system-ui,sans-serif;background:var(--bg);color:var(--text);min-height:100vh;min-height:100svh;line-height:1.55;overflow-x:clip}
a{color:var(--accent)}a:focus-visible,button:focus-visible,input:focus-visible{outline:3px solid var(--accent);outline-offset:3px}
.oc{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.05fr);min-height:100vh;min-height:100svh}
.oc-g{background:#1534d6;color:#fff;padding:3rem clamp(2rem,5vw,4.5rem) 0;display:flex;flex-direction:column;overflow:hidden}
.oc-m{display:inline-flex;align-items:center;gap:.625rem;font-weight:600;font-size:1.05rem;color:inherit;text-decoration:none;align-self:flex-start}
.oc-m i,.oc-lien span:last-child{color:#fff}
.oc-g .oc-m i{background:#fff;color:#1534d6}
.oc-m i{width:2.25rem;height:2.25rem;border-radius:.625rem;background:var(--accent);display:grid;place-items:center}
.oc-g h2{font-size:clamp(1.7rem,3vw,2.7rem);line-height:1.12;font-weight:600;letter-spacing:-.025em;margin-top:clamp(2.5rem,9vh,6rem);max-width:13em;text-wrap:balance}
.oc-g p{margin-top:1rem;color:#e4e9ff;max-width:38ch}
.oc-vues{position:relative;flex:1;min-height:20rem;margin-top:3rem}
.oc-vues>.vrai{position:absolute;top:1.75rem;width:46%;border-radius:.5rem;box-shadow:0 20px 50px rgba(0,0,0,.35);background:#fff}
.oc-vues>.vrai:nth-child(1){left:0;transform:rotate(-7deg)}.oc-vues>.vrai:nth-child(3){right:0;transform:rotate(7deg)}.oc-vues>.vrai:nth-child(2){left:27%;top:0;z-index:1}
.oc-d{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:3rem 1.5rem}
.oc-c{width:100%;max-width:27.5rem}
.oc-m--tel{display:none;margin-bottom:2.25rem}
.oc-lien{display:flex;align-items:center;margin-bottom:1.75rem}
.oc-lien span{width:3.5rem;height:3.5rem;border-radius:1rem;background:#fff;border:1px solid var(--bord);display:grid;place-items:center}
.oc-lien span:last-child{background:var(--accent);border-color:var(--accent)}.oc-lien span:last-child svg{width:1.625rem;height:1.625rem}
.oc-lien i{width:2.25rem;height:.125rem;background:var(--accent)}
h1{font-size:clamp(1.75rem,4vw,2.2rem);line-height:1.15;font-weight:600;letter-spacing:-.025em;text-wrap:balance}
.intro{color:var(--muted);margin-top:.625rem}
.who{display:flex;align-items:center;gap:1rem;margin:1.625rem 0 1.375rem;padding:1rem;background:#fff;border:1px solid var(--bord);border-radius:1rem}
.who img,.who .ini{width:3.75rem;height:3.75rem;border-radius:50%;flex:0 0 auto;object-fit:cover;background:#e6ebff;color:var(--accent);display:grid;place-items:center;font-weight:600;font-size:1.4rem}
.who div{min-width:0}.who b{display:block;font-weight:600;font-size:1.08rem;overflow-wrap:anywhere}.who div span{display:block;color:var(--muted);font-size:.92rem;overflow-wrap:anywhere}
label.f{display:block;font-size:.92rem;font-weight:600;margin-bottom:.5rem}
input[type=text]{width:100%;min-height:3.25rem;padding:.75rem 1rem;border:1.5px solid var(--bord);border-radius:.75rem;font:inherit;font-size:1rem;background:#fff;color:inherit;margin-bottom:1.125rem}
input[type=text]:focus{border-color:var(--accent);outline:0;box-shadow:0 0 0 4px rgba(21,52,214,.14)}
.chk{display:flex;gap:.75rem;align-items:flex-start;margin-bottom:1.375rem;font-size:.92rem;color:var(--muted);cursor:pointer}
.chk input{width:1.375rem;height:1.375rem;margin-top:1px;accent-color:var(--accent);flex:0 0 auto}
.chk a{font-weight:600}
.btn{display:flex;align-items:center;justify-content:center;width:100%;min-height:3.375rem;padding:.75rem 1.25rem;border-radius:.625rem;border:0;font:inherit;font-weight:600;cursor:pointer;text-decoration:none;transition:background .2s}
.btn-p{background:var(--accent);color:#fff}.btn-p:hover{background:var(--accent-2)}.btn-p[aria-busy=true]{opacity:.7;cursor:progress}
.oc-autre{display:flex;justify-content:center;flex-wrap:wrap;gap:0 1.75rem;margin-top:.625rem}
.oc-autre>*{min-height:3rem;display:inline-flex;align-items:center;background:none;border:0;font:inherit;font-weight:600;font-size:.95rem;color:var(--accent);cursor:pointer;text-decoration:none;padding:0 .25rem}
.oc-autre button{color:var(--muted)}.oc-autre>*:hover{text-decoration:underline}
.alert{padding:.875rem 1rem;border-radius:.75rem;background:#fef2f2;border:1px solid #fecaca;color:var(--error);font-size:.92rem;margin-top:1.25rem}
.note{margin-top:1.125rem;padding-top:1.125rem;border-top:1px solid var(--bord);font-size:.875rem;color:var(--muted)}
@media(max-width:900px){.oc{grid-template-columns:minmax(0,1fr)}.oc-g{display:none}.oc-m--tel{display:inline-flex}.oc-d{padding:1.5rem 1.25rem 2.25rem;justify-content:flex-start}}
</style>
<link rel="stylesheet" href="<?= $base ?>/css/ph-vrai.css?v=<?= (int) @filemtime(public_path('css/ph-vrai.css')) ?>">
<script src="<?= $base ?>/js/ph-vrai.js?v=<?= (int) @filemtime(public_path('js/ph-vrai.js')) ?>" defer></script>
</head>
<body>
<main class="oc">
<section class="oc-g" aria-hidden="true">
  <span class="oc-m"><i><?= \App\Support\Ui\Plateforme::symbole() ?></i><?= $h($appName) ?></span>
  <h2><?= $creer ? 'Encore une étape, et votre espace est ouvert' : 'Vos documents vous attendent' ?></h2>
  <p>CV, lettres, portfolio et offres d’emploi, réunis au même endroit.</p>
  <div class="oc-vues"><?php foreach (['lettre-elegant' => ['lettre', 'elegant'], 'cv-classique' => ['cv', 'cvclassique'], 'cv-moderne' => ['cv', 'cvmoderne']] as $f => $m): ?><span class="vrai" data-l="794" data-vrai="<?= $base . \App\Services\Seo\Galerie::vrai(...$m) ?>"><img src="<?= $base ?>/img/galerie/<?= $f ?>.webp" alt=""></span><?php endforeach; ?></div>
</section>
<section class="oc-d"><div class="oc-c">
  <a class="oc-m oc-m--tel" href="<?= $base ?>/"><i><?= \App\Support\Ui\Plateforme::symbole() ?></i><?= $h($appName) ?></a>
  <div class="oc-lien" aria-hidden="true"><span><?php if (($p['provider'] ?? '') === 'google'): ?><svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg><?php else: ?><svg width="26" height="26" viewBox="0 0 24 24" fill="#1877F2" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg><?php endif; ?></span><i></i><span><?= \App\Support\Ui\Plateforme::symbole() ?></span></div>

  <h1><?= $connexion ? 'Confirmer la connexion' : ($lier ? 'Relier votre compte ' . $h($fournisseur) : 'Créer votre compte') ?></h1>
  <p class="intro"><?= $connexion
      ? 'Vous allez ouvrir ce compte ' . $h($appName) . ' avec ' . $h($fournisseur) . '. Vérifiez que c\'est bien le vôtre.'
      : ($lier
      ? 'Un compte ' . $h($appName) . ' existe déjà avec cette adresse e-mail. Confirmez pour le relier à ' . $h($fournisseur) . ' : vous pourrez ensuite vous connecter en un clic.'
      : 'Tout est déjà rempli. Vous vous connecterez avec ' . $h($fournisseur) . ', sans mot de passe à retenir.') ?></p>

  <?php if ($erreurs): ?><div class="alert" role="alert"><?= $h(implode(' ', $erreurs)) ?></div><?php endif; ?>

  <div class="who">
    <?php if (! empty($p['photo'])): ?><img src="<?= $h($p['photo']) ?>" alt="" referrerpolicy="no-referrer"><?php else: ?><span class="ini" aria-hidden="true"><?= $h(mb_strtoupper(mb_substr(($nomRecu !== '' ? $nomRecu : ($p['email'] ?? '?')), 0, 1))) ?></span><?php endif; ?>
    <div><b><?= $h($compteLie !== null ? $compteLie : $nomRecu) ?></b><span><?= $h($p['email'] ?? '') ?></span></div>
  </div>

  <form method="POST" action="<?= $base ?>/auth/confirmer">
    <?= csrf_field() ?>
    <?php if ($creer): ?>
    <?php if ($demanderNom): ?><label class="f" for="fullname">Votre nom</label>
    <input type="text" id="fullname" name="fullname" value="<?= $h(old('fullname', '')) ?>" maxlength="100" required autocomplete="name"><?php endif; ?>
    <label class="chk"><input type="checkbox" name="cgu" value="1" required>
      <span>J'accepte les <a href="<?= $base ?>/cgu" target="_blank" rel="noopener">conditions d'utilisation</a> et la <a href="<?= $base ?>/confidentialite" target="_blank" rel="noopener">politique de confidentialité</a>.</span></label>
    <?php endif; ?>
    <button type="submit" class="btn btn-p" name="action" value="confirmer"><?= $connexion ? 'Me connecter' : ($lier ? 'Relier et me connecter' : 'Créer mon compte') ?></button>
    <div class="oc-autre"><a href="<?= $base ?>/auth/<?= $h($p['provider']) ?>?autre=1<?= $creer ? '&amp;inscription=1' . (! empty($p['plan']) ? '&amp;plan=' . (int) $p['plan'] : '') : '' ?>">Changer de compte <?= $h($fournisseur) ?></a><button type="submit" name="action" value="annuler" formnovalidate>Annuler</button></div>
  </form>

  <p class="note">Seuls votre nom, votre adresse e-mail et votre photo de profil sont reçus de <?= $h($fournisseur) ?>. Rien n'est publié sur votre compte <?= $h($fournisseur) ?>.</p>
</div></section>
</main>
<script>/* Un second appui pendant l'envoi ne relance rien. */
document.querySelector('form').addEventListener('submit',function(e){if(this.dataset.parti){e.preventDefault();return;}this.dataset.parti='1';if(e.submitter){e.submitter.setAttribute('aria-busy','true');}});
window.addEventListener('pageshow',function(){delete document.querySelector('form').dataset.parti;var b=document.querySelector('[aria-busy]');if(b){b.removeAttribute('aria-busy');}});</script>
</body>
</html>
