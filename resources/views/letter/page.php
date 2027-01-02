<?php
/**
 * Page HTML d'une lettre de motivation — rendue par App\Support\Letter\LetterTemplates::render().
 *
 * COQUILLE COMMUNE (ce fichier) : police, dimensions de la feuille, morceaux de lettre réutilisables ($part…), script d'ajustement à l'écran.
 * CHAQUE MODÈLE A SA PROPRE PAGE : resources/views/letter/templates/<clé>.php — il définit sa feuille de style ($tplCss) et son balisage complet ($tplBody),
 * en assemblant les morceaux ci-dessous à sa façon (en-tête, colonnes, photo ronde, bandeaux…). Ajouter un modèle = un fichier + une entrée dans LetterTemplates::TEMPLATES.
 *
 * Variables reçues : $c (contenu normalisé) · $template · $lang · $T (phrases fixes de la langue) · $accent · $fontStack · $sigFont · $dateText · $dz (design)
 *                    $preview · $print · $thumb · $title · $base. Tout texte saisi par l'utilisateur est échappé avec $e().
 * Les repères grisés (.lt-ph) n'existent qu'en aperçu et ne s'impriment jamais.
 */
$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
/** Repères grisés de l'aperçu dans la langue de la lettre. */
$__ui = \App\Support\Letter\LetterContent::ui((string) $lang);
$tr = static fn (string $fr): string => $__ui[$fr] ?? $fr;
// Valeur affichée ; en aperçu, un repère grisé remplace un champ vide.
$val = static function (string $v, string $hint) use ($e, $preview, $tr): string {
    if ($v !== '') {
        return $e($v);
    }

    return $preview ? '<span class="lt-ph">' . $e($tr($hint)) . '</span>' : '';
};
$s = $c['sender'];
$r = $c['recipient'];
$fullName = \App\Support\Letter\LetterContent::fullName($s);
$paras = $c['body'] === '' ? [] : preg_split('/\n{2,}/', $c['body']);
$sigName = $c['signature']['text'] !== '' ? $c['signature']['text'] : $fullName;
$place = trim($c['lieu'] . ($c['lieu'] !== '' && $dateText !== '' ? ', ' : '') . (($T['on'] !== '' && $c['lieu'] !== '' && $dateText !== '') ? $T['on'] . ' ' : '') . $dateText);
$pjText = $c['pj'] !== '' ? $T['pj'] . $c['pj'] : '';
$photoUrl = $s['photo'] !== '' ? $base . '/' . implode('/', array_map('rawurlencode', explode('/', $s['photo']))) : '';
$cityLine = trim($s['cp'] . ' ' . $s['ville']);
$rCityLine = trim($r['cp'] . ' ' . $r['ville']);

// Icônes (traits fins, 24×24) pour les lignes de coordonnées.
$ICONS = [
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
    'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
    'phone' => '<path d="M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6A19.8 19.8 0 012.1 4.2 2 2 0 014.1 2h3a2 2 0 012 1.7c.1 1 .4 1.9.7 2.8a2 2 0 01-.5 2.1L8.1 9.9a16 16 0 006 6l1.3-1.3a2 2 0 012.1-.4c.9.3 1.8.6 2.8.7a2 2 0 011.7 2z"/>',
    'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
];
$ico = static fn (string $n): string => '<svg class="lt-i" viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ICONS[$n] . '</svg>';

/** Coordonnées de l'expéditeur : liste de [icône, texte] (uniquement les champs renseignés). */
$contacts = static function () use ($s, $fullName, $cityLine): array {
    $out = [];
    if ($fullName !== '') { $out[] = ['user', $fullName]; }
    if ($s['email'] !== '') { $out[] = ['mail', $s['email']]; }
    if ($s['telephone'] !== '') { $out[] = ['phone', $s['telephone']]; }
    $addr = trim($s['adresse'] . ($s['adresse'] !== '' && $cityLine !== '' ? ', ' : '') . $cityLine);
    if ($addr !== '') { $out[] = ['home', $addr]; }

    return $out;
};
/** Coordonnées en ligne (icône + texte), ou repère grisé en aperçu. */
$partContacts = static function (bool $withName = true) use ($contacts, $ico, $e, $preview, $tr): string {
    $h = '';
    foreach ($contacts() as [$ic, $tx]) {
        if (! $withName && $ic === 'user') { continue; }
        $h .= '<span class="lt-ci">' . $ico($ic) . '<span>' . ($ic === 'mail' ? str_replace('@', '<wbr>@', $e($tx)) : $e($tx)) . '</span></span>';
    }

    return $h !== '' ? $h : ($preview ? '<span class="lt-ph">' . $e($tr('Adresse · e-mail · téléphone')) . '</span>' : '');
};
/** Libellés des coordonnées présentées en fiche (modèles Vertical, Horizontal, Informel), dans la langue de la lettre. */
$LBL = [
    'fr' => ['infos' => 'Informations personnelles', 'nom' => 'Nom', 'email' => 'Adresse e-mail', 'tel' => 'Téléphone', 'adr' => 'Adresse'],
    'en' => ['infos' => 'Personal details', 'nom' => 'Name', 'email' => 'Email address', 'tel' => 'Phone', 'adr' => 'Address'],
    'es' => ['infos' => 'Datos personales', 'nom' => 'Nombre', 'email' => 'Correo electrónico', 'tel' => 'Teléfono', 'adr' => 'Dirección'],
    'de' => ['infos' => 'Persönliche Daten', 'nom' => 'Name', 'email' => 'E-Mail-Adresse', 'tel' => 'Telefon', 'adr' => 'Adresse'],
    'pt' => ['infos' => 'Dados pessoais', 'nom' => 'Nome', 'email' => 'Endereço de e-mail', 'tel' => 'Telefone', 'adr' => 'Morada'],
    'it' => ['infos' => 'Dati personali', 'nom' => 'Nome', 'email' => 'Indirizzo e-mail', 'tel' => 'Telefono', 'adr' => 'Indirizzo'],
][$lang] ?? null;
$LBL ??= ['infos' => 'Informations personnelles', 'nom' => 'Nom', 'email' => 'Adresse e-mail', 'tel' => 'Téléphone', 'adr' => 'Adresse'];
/** Coordonnées en fiche : libellé au-dessus, valeur en dessous (uniquement les champs renseignés ; repère grisé en aperçu si tout est vide). */
$partInfos = static function (bool $withName = true) use ($s, $fullName, $cityLine, $LBL, $e, $preview, $tr): string {
    $addr = trim($s['adresse'] . ($s['adresse'] !== '' && $cityLine !== '' ? ', ' : '') . $cityLine);
    $h = '';
    foreach ([['nom', $withName ? $fullName : ''], ['email', $s['email']], ['tel', $s['telephone']], ['adr', $addr]] as [$k, $v]) {
        // Adresse e-mail : coupure possible avant « @ » (jamais au milieu d'un mot).
        if ($v !== '') { $h .= '<div class="lt-info"><div class="lt-info-l">' . $e($LBL[$k]) . '</div><div class="lt-info-v">' . ($k === 'email' ? str_replace('@', '<wbr>@', $e($v)) : $e($v)) . '</div></div>'; }
    }

    return $h !== '' ? $h : ($preview ? '<div class="lt-ph">' . $e($tr('Adresse · e-mail · téléphone')) . '</div>' : '');
};
$partName = static fn (): string => $val($fullName, $tr('Votre nom'));
/** Emploi recherché affiché sous le nom, seulement si l'utilisateur l'a demandé (« En faire le titre de la lettre »). */
$partTitle = static fn (): string => '';
/** Photo ronde (rien si pas de photo : le modèle s'adapte). */
$partPhoto = static fn (string $cls = ''): string => $photoUrl !== ''
    ? '<span class="lt-photo ' . $e($cls) . '"><img src="' . $e($photoUrl) . '" alt=""></span>' : '';

$partRecipient = static function () use ($r, $rCityLine, $e, $preview, $tr): string {
    $lines = [];
    foreach ([['entreprise', 'Entreprise'], ['nom', 'Personne à contacter'], ['fonction', 'Fonction'], ['adresse', 'Adresse']] as [$k, $hint]) {
        if ($r[$k] !== '') { $lines[] = '<div>' . ($k === 'entreprise' ? '<b>' . $e($r[$k]) . '</b>' : $e($r[$k])) . '</div>'; }
        elseif ($preview && $k !== 'fonction') { $lines[] = '<div class="lt-ph">' . $e($tr($hint)) . '</div>'; }
    }
    if ($rCityLine !== '') { $lines[] = '<div>' . $e($rCityLine) . '</div>'; }
    elseif ($preview) { $lines[] = '<div class="lt-ph">' . $e($tr('Code postal, ville')) . '</div>'; }

    return $lines ? '<div class="lt-recipient">' . implode('', $lines) . '</div>' : '';
};
$partPlace = static fn (): string => ($place !== '' || $preview) ? '<p class="lt-place">' . ($place !== '' ? $e($place) : '<span class="lt-ph">' . $e($tr('Lieu, date')) . '</span>') . '</p>' : '';
$partSubject = static fn (): string => ($c['objet'] !== '' || $preview) ? '<p class="lt-subject">' . $e($T['subject']) . ' ' . $val($c['objet'], $tr('Objet de votre lettre')) . '</p>' : '';
$partSalut = static fn (): string => $c['salutation'] !== '' ? '<p class="lt-salut">' . $e($c['salutation']) . '</p>' : '';
$partBody = static function () use ($paras, $e, $preview, $tr): string {
    $h = '<div class="lt-body">';
    if ($paras) { foreach ($paras as $p) { $h .= \App\Support\Letter\LetterContent::blocksHtml($e($p)); } }
    elseif ($preview) { $h .= '<p class="lt-ph">' . $e($tr('Écrivez ici le corps de votre lettre : pourquoi ce poste, pourquoi cette entreprise, ce que vous apportez.')) . '</p>'; }

    return $h . '</div>';
};
// Plus de champ « Formule de politesse » : la formule fait partie du texte de la lettre (proposé par l'IA).
$partClosing = static fn (): string => '';
$partSign = static function () use ($c, $sigName, $e, $preview, $tr): string {
    if ($c['signature']['mode'] === 'aucune') { return ''; }
    // Signature dessinée / tapée / importée (fenêtre identique à celle du CV) : PNG validé par LetterContent::normalize.
    if ($c['signature']['mode'] === 'image' && $c['signature']['image'] !== '') {
        return '<div class="lt-sign"><img class="lt-sigimg" alt="Signature" src="' . $e($c['signature']['image']) . '"></div>';
    }

    return '<div class="lt-sign">' . ($sigName !== '' ? '<span class="lt-sig">' . $e($sigName) . '</span>' : ($preview ? '<span class="lt-ph">' . $e($tr('Signature')) . '</span>' : '')) . '</div>';
};
// Plus de ligne « Pièce jointe » en bas de la lettre (retirée à la demande de l'utilisateur).
$partPj = static fn (): string => '';
/** Tout le texte de la lettre, dans l'ordre : destinataire, lieu et date, objet, appel, corps, politesse, signature, pièce jointe. */
$partMain = static fn (): string => $partRecipient() . $partPlace() . $partSubject() . $partSalut() . $partBody() . $partClosing() . $partSign() . $partPj();

// Réglages de design (valeurs déjà validées par LetterTemplates::design : jamais de CSS libre).
$page = $dz['page'] === 'letter' ? ['w' => '215.9mm', 'h' => '279.4mm', 'size' => 'letter', 'px' => 816] : ['w' => '210mm', 'h' => '297mm', 'size' => 'A4', 'px' => 794];
$mx = ['s' => '14mm', 'm' => '20mm', 'l' => '26mm'][$dz['margin']];
$my = ['s' => '12mm', 'm' => '18mm', 'l' => '24mm'][$dz['margin']];
$tplFile = resource_path('views/letter/templates/' . $template . '.php');
$tplCss = '';
$tplBody = '';
include $tplFile;     // → $tplCss (feuille de style du modèle) et $tplBody (balisage de la page)
?><!DOCTYPE html>
<html lang="<?= $e($lang) ?>" data-page="<?= $e($dz['page']) ?>" data-pdf-nom="<?= $e($title) ?>" data-pdf-auteur="<?= $e($fullName) ?>"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($title) ?></title>
<?php if (! empty($fontGoogle) && preg_match('/^[A-Za-z0-9+:;@,.]+$/', (string) $fontGoogle) === 1): ?><link rel="stylesheet" href="<?= $e($base) ?>/css/polices.css?v=1">
<?php endif; ?>
<style>
@font-face{font-family:'Dancing Script';font-weight:100 900;font-display:swap;src:url(<?= $e($base) ?>/fonts/signature/dancing-script.woff2) format('woff2')}
@font-face{font-family:'Great Vibes';font-weight:100 900;font-display:swap;src:url(<?= $e($base) ?>/fonts/signature/great-vibes.woff2) format('woff2')}
@font-face{font-family:'Kaushan Script';font-weight:100 900;font-display:swap;src:url(<?= $e($base) ?>/fonts/signature/kaushan-script.woff2) format('woff2')}
@page{size:<?= $page['size'] ?>;margin:0}
*{box-sizing:border-box}
html,body{margin:0;padding:0;background:<?= $e($dz['paper']) ?>}
body{--accent:<?= $e($accent) ?>;--tint:<?= $e($tint) ?>;--dark:<?= $e($dark) ?>;--mx:<?= $mx ?>;--my:<?= $my ?>;--pw:<?= $page['w'] ?>;--ph:<?= $page['h'] ?>;--lh:<?= number_format($dz['lh'], 2, '.', '') ?>;--sect:<?= number_format(\App\Support\Cv\CvStudioConfig::spacing()['section'][$dz['gs']], 2, '.', '') ?>;
 font-family:<?= $fontStack ?>;font-size:<?= number_format(10.5 * \App\Support\Cv\CvStudioConfig::fontSizes()[$dz['fs']], 2, '.', '') ?>pt;line-height:var(--lh);color:<?= $e($dz['ink']) ?>;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.sheet{position:relative;width:var(--pw);min-height:var(--ph);margin:0 auto;background-color:<?= $e($dz['paper']) ?>;<?php if ($dz['bg'] !== '' && ($__bgUrl = \App\Support\Cv\CvBackgrounds::cssUrl($dz['bg'], $accent)) !== null): ?>background-image:<?= $__bgUrl ?>;background-repeat:repeat;<?php endif; ?>overflow-wrap:anywhere}
p{margin:0}
.lt-i{flex:0 0 auto;vertical-align:-1.5px}
.lt-ci{display:inline-flex;align-items:center;gap:1.6mm;margin-right:5mm;white-space:nowrap}
.lt-photo{display:block;overflow:hidden;border-radius:50%;background:#e5e7eb}
.lt-photo img{display:block;width:100%;height:100%;object-fit:cover}
.lt-jobtitle{font-weight:600}
.lt-recipient{margin-top:calc(12mm * var(--sect))}
.lt-place{margin-top:calc(8mm * var(--sect))}
.lt-subject{margin-top:calc(8mm * var(--sect));font-weight:600}
.lt-salut{margin-top:calc(8mm * var(--sect))}
.lt-body{margin-top:calc(5mm * var(--sect));text-align:<?= $dz['align'] === 'justify' ? 'justify' : 'left' ?>}
.lt-body>*+*{margin-top:<?= number_format(3.2 * \App\Support\Cv\CvStudioConfig::spacing()['paragraph'][$dz['gp']], 2, '.', '') ?>mm}
.lt-body ul,.lt-body ol{margin:0;padding-left:6mm}
.lt-body li{margin:0 0 .8mm}
.lt-body .lt-h{margin:0;font-size:1.06em;font-weight:700;color:var(--dark)}
.lt-body strong{font-weight:700}
.lt-body em{font-style:italic}
.lt-close{margin-top:calc(7mm * var(--sect))}
.lt-sign{margin-top:calc(9mm * var(--sect));min-height:16mm}
.lt-sig{font-family:'<?= $e($sigFont) ?>',cursive;font-size:25pt;line-height:1.1;color:var(--accent)}
.lt-sigimg{display:block;max-width:64mm;max-height:24mm;object-fit:contain}
.lt-pj{margin-top:calc(9mm * var(--sect));font-size:9pt;color:#5b6272}
.lt-ph{color:#9aa1b2;font-style:italic;font-weight:400}
@media print{.lt-ph{display:none}.sheet{margin:0;box-shadow:none}}
<?php if (! $print && ! $thumb): ?>
@media screen{html{background:#f0efec}.sheet{box-shadow:0 2px 14px rgba(26,26,46,.14)}}
@media print{body{zoom:1!important}}
<?php endif; ?>
<?php if ($thumb): ?>
html{overflow:hidden}.lt-ph{display:none}
<?php endif; ?>
</style>
<style><?= $tplCss ?></style>
</head>
<body class="lt lt-<?= $e($template) ?>"><div class="sheet">
<?= $tplBody ?>
<?php if (! empty($filigrane)): ?><div class="lt-wm" aria-hidden="true" style="display:block!important;position:absolute;inset:0;z-index:500;pointer-events:none;background:url('<?= \App\Support\Filigrane::image() ?>') repeat;-webkit-print-color-adjust:exact;print-color-adjust:exact"></div><?= $preview ? \App\Support\Filigrane::garde('lt-wm') : '' ?>
<?php endif; ?></div>
<?php if ($print): /* « ?pdf=1 » : lue par ph-pdf.js, qui enregistre le fichier sans fenêtre d'impression (D-068) */ ?><script>if(!/[?&]pdf=1/.test(location.search))window.addEventListener('load',function(){setTimeout(function(){window.print()},350)});</script>
<?php elseif (! $thumb): ?><script>/* Écran étroit (téléphone, panneau d'aperçu) : la feuille (<?= (int) $page['px'] ?> px) est réduite pour tenir en largeur, sans défilement horizontal. */
(function(){var W=<?= (int) $page['px'] ?>;function fit(){var w=document.documentElement.clientWidth;if(w<50){return;}/* cadre masqué (largeur 0) : on garde le zoom précédent, jamais 0 */var k=Math.min(1,w/W);document.body.style.zoom=k<1?String(k):'';}fit();addEventListener('resize',fit);})();</script><?php endif; ?>
</body></html>
