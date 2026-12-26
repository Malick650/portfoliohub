<?php
/**
 * CV de contrôle : TOUS les champs du formulaire remplis avec des repères uniques, pour chaque modèle et chaque disposition.
 *   php tests/cv-studio/e2e/cv_complets.php <user_id>   écrit le SQL (base locale de test uniquement) sur la sortie ; adresses /cv/plein-<modèle>-<disposition>
 */
$P = fn (string $s) => '<p>' . $s . '</p>';
$sig = 'data:image/png;base64,' . base64_encode((function () { $i = imagecreatetruecolor(200, 80); imagesavealpha($i, true); imagefill($i, 0, 0, imagecolorallocatealpha($i, 0, 0, 0, 127)); imageline($i, 10, 60, 190, 20, imagecolorallocate($i, 0, 0, 160)); ob_start(); imagepng($i); return ob_get_clean(); })());
$base = [
    'prenom' => 'Zprenom', 'nom' => 'Znom', 'titre_poste' => 'Ztitre poste', 'email' => 'zmail@exemple.test', 'telephone' => '+229 01001001', 'whatsapp' => '+229 02002002',
    'localisation' => 'Zadresse', 'nationalite' => 'Znationalite', 'date_naissance' => '1991-03-14', 'lieu_naissance' => 'Zlieu', 'genre' => 'femme', 'situation_matrimoniale' => 'Zsituation',
    'profil_resume' => $P('Zprofil resume'), 'objectif_professionnel' => $P('Zobjectif'), 'linkedin' => 'https://linkedin.com/in/zlinkedin', 'github' => 'https://github.com/zgithub',
    'portfolio_url' => 'https://zportfolio.test', 'site_web' => 'https://zsiteweb.test',
    'competences' => [['nom' => 'Zcompetence1', 'niveau' => '5'], ['nom' => 'Zcompetence2', 'niveau' => '2']],
    'langues' => [['langue' => 'Zlangue1', 'niveau' => 'avance'], ['langue' => 'Zlangue2', 'niveau' => 'Zniveaulibre', 'niveau_mode' => 'custom']],
    'formations' => [['diplome' => 'Zdiplome', 'etablissement' => 'Zecole', 'ville' => 'Zvilleform', 'pays' => 'Zpaysform', 'annee_debut' => '2011', 'annee_fin' => '2014', 'description' => $P('Zdescform')]],
    'experiences' => [['poste' => 'Zposte', 'entreprise' => 'Zentreprise', 'ville' => 'Zvilleexp', 'pays' => 'Zpaysexp', 'date_debut' => '2017', 'date_fin' => '2019', 'type' => 'stage', 'description' => $P('Zdescexp') . '<ul><li>Zpuceexp</li></ul>']],
    'projets' => [['nom' => 'Zlogiciel', 'niveau' => '4']],
    'certifications' => [['nom' => 'Zcertif', 'organisme' => 'Zorganisme', 'date' => '2023', 'url' => 'https://zcertif.test']],
    'centres_interet' => [['interet' => 'Zinteret']],
    'references_pro' => [['nom' => 'Zrefnom', 'poste' => 'Zrefposte', 'entreprise' => 'Zrefentreprise', 'telephone' => '+229 03003003', 'email' => 'zref@exemple.test']],
];
$entree = fn (string $s) => ['items' => [['poste' => "Z{$s}poste", 'employeur' => "Z{$s}employeur", 'ville' => "Z{$s}ville", 'debut' => '2015', 'fin' => '2016', 'description' => $P("Z{$s}desc")]]];
$ajouts = ['added' => ['cours', 'stages', 'activites', 'qualites', 'realisations', 'custom1', 'custom2', 'signature', 'pied'], 'extras' => [
    'cours' => $entree('cours'), 'stages' => $entree('stages'), 'activites' => $entree('activites'), 'qualites' => ['items' => [['nom' => 'Zqualite']]], 'realisations' => ['html' => $P('Zrealisation')],
    'custom1' => ['kind' => 'entry', 'title' => 'Zrubrique1'] + $entree('custom'), 'custom2' => ['kind' => 'text', 'title' => 'Zrubrique2', 'html' => $P('Ztextelibre')],
    'signature' => ['city' => 'Zvillesig', 'date' => '2026-12-20', 'image' => $sig], 'pied' => ['html' => $P('Zpied')],
]];
$cles = ['profil', 'experiences', 'formations', 'certifications', 'competences', 'competences_det', 'logiciels', 'langues', 'interets', 'references', 'activites', 'stages', 'cours', 'qualites', 'realisations', 'signature', 'pied', 'custom1', 'custom2'];
$cote = fn (bool $b) => array_map(fn () => ['side' => $b], array_flip($cles));
$styles = ['experiences' => 'timeline', 'formations' => 'cards', 'certifications' => 'date_first', 'competences' => 'ring', 'competences_det' => 'bar', 'logiciels' => 'ten', 'langues' => 'slider', 'interets' => 'text', 'references' => 'quotes', 'activites' => 'timeline', 'stages' => 'cards', 'cours' => 'date_first'];
$cfg = ['m' => $ajouts, 'g' => $ajouts + ['opts' => $cote(true)], 'd' => $ajouts + ['opts' => $cote(false)], 's' => $ajouts + ['opts' => array_map(fn ($s) => ['style' => $s], $styles)]];
$h = fn ($v) => $v === null ? 'NULL' : "X'" . bin2hex(is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string) $v) . "'";
echo "DELETE FROM cv WHERE slug LIKE 'plein-%';\n";
for ($t = 1; $t <= 9; $t++) {
    foreach ($cfg as $k => $c) {
        $l = $base + ['user_id' => (int) ($argv[1] ?? 0), 'template_id' => $t, 'modele_paye_id' => $t, 'slug' => "plein-$t-$k", 'est_publie' => 1, 'section_config' => $c];
        echo 'INSERT INTO cv (' . implode(',', array_keys($l)) . ') VALUES (' . implode(',', array_map($h, $l)) . ");\n";
    }
}
