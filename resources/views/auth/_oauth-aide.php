<?php
/** Que faire après un refus de Google / Facebook : boutons sous le message, sur la connexion et l'inscription. */
$phIns = request()->is('register') ? '&amp;inscription=1' : '';
$phBtn = 'class="btn-social" style="margin:0 0 .625rem;width:100%;justify-content:center;text-align:center"';
?>
<?php if (session('oauth_redemander')): ?>
<a href="<?= BASE_PATH ?>/auth/facebook?redemander=1<?= $phIns ?>" <?= $phBtn ?>>Autoriser Facebook à transmettre mon e-mail</a>
<?php elseif (session('oauth_sans_email')): ?>
<a href="https://accountscenter.facebook.com/personal_info" target="_blank" rel="noopener noreferrer" <?= $phBtn ?>>1. Ajouter une adresse à mon compte Facebook</a>
<a href="<?= BASE_PATH ?>/auth/facebook?redemander=1<?= $phIns ?>" <?= $phBtn ?>>2. C’est fait, réessayer avec Facebook</a>
<?php endif; ?>
