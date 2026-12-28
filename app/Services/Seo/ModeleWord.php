<?php

declare(strict_types=1);

namespace App\Services\Seo;

use ZipArchive;

/**
 * Modèles Word gratuits (D-125) : un vrai fichier .docx, écrit ici sans bibliothèque, à partir des exemples du site.
 * Titres, listes et langue sont de vrais styles Word, sans tableau ni zone de texte : lisible par les logiciels de tri et les lecteurs d'écran.
 */
final class ModeleWord
{
    /** clé => [nom, à quoi il sert, police, couleur des titres, fond du haut (ou ''), centré] */
    public const STYLES = [
        'classique' => ['Classique', 'Noir et blanc, pour l’administration, la banque et les concours.', 'Calibri', '222222', '', false],
        'moderne' => ['Moderne', 'Haut de page en couleur, pour le commerce, l’informatique et les services.', 'Arial', '1534D6', '1534D6', false],
        'elegant' => ['Élégant', 'Titres centrés et police à empattements, pour la direction, le conseil et l’enseignement.', 'Georgia', '6B2D3E', '', true],
    ];

    /** Fichier .docx en mémoire, ou null si l'exemple n'existe pas. */
    public static function cv(string $metier, string $style): ?string
    {
        $c = $metier === 'vierge' ? self::vierge() : self::contenu($metier);
        if ($c === null || ! isset(self::STYLES[$style])) {
            return null;
        }
        $x = self::p('Titre', $c['nom']) . self::p('Poste', $c['poste']) . self::p('Contact', $c['contact'])
            . self::p('Heading1', 'Profil') . self::p('Normal', $c['profil']) . self::p('Heading1', $c['rubrique']);
        foreach ($c['exp'] as [$poste, $lieu, $periode, $points]) {
            $x .= self::p('Heading2', $poste) . self::p('Lieu', $lieu . ', ' . $periode);
            foreach ($points as $l) {
                $x .= self::p('Puce', $l);
            }
        }
        $x .= self::p('Heading1', 'Formation') . implode('', array_map(fn ($l) => self::p('Normal', $l), $c['formation']))
            . self::p('Heading1', 'Compétences') . implode('', array_map(fn ($l) => self::p('Puce', $l), $c['competences']))
            . self::p('Heading1', 'Langues, outils et permis') . self::p('Normal', $c['plus']);

        return self::fichier($x, $style, 'CV ' . $c['poste']);
    }

    public static function lettre(string $metier): ?string
    {
        $m = Metiers::tous()[$metier] ?? null;
        if ($m === null) {
            return null;
        }
        $x = '';
        foreach (['Prénom Nom', 'Votre adresse, ville', 'Téléphone, e-mail', '', 'Nom de l’entreprise', 'Service ou personne à contacter', '', 'Ville, le [date]', '',
            'Objet : candidature au poste ' . $m['ce'], '', 'Madame, Monsieur,', $m['lettre'],
            '[Une phrase sur l’entreprise : ce qui vous a donné envie d’y postuler, tiré de l’annonce ou de son site.]',
            'Je serais heureux d’échanger avec vous sur ce poste. Je vous prie d’agréer, Madame, Monsieur, l’expression de mes salutations distinguées.', '', 'Prénom Nom'] as $l) {
            $x .= self::p('Normal', $l);
        }

        return self::fichier($x, 'classique', 'Lettre de motivation');
    }

    /** @return array<string,mixed>|null */
    private static function contenu(string $metier): ?array
    {
        $m = Metiers::tous()[$metier] ?? null;
        $d = MetiersDetail::un($metier);
        if ($m === null || $d === []) {
            return null;
        }

        return ['nom' => 'Prénom Nom', 'poste' => $m['nom'], 'contact' => 'Ville, pays   |   Téléphone   |   prenom.nom@exemple.com', 'profil' => $m['accroche'],
            'rubrique' => in_array($metier, ['stage', 'sans-experience'], true) ? 'Projets et engagements' : 'Expérience professionnelle',
            'exp' => $d['exp'], 'formation' => $d['formation'], 'competences' => $m['competences'], 'plus' => $d['plus']];
    }

    /** @return array<string,mixed> */
    private static function vierge(): array
    {
        return ['nom' => 'Prénom Nom', 'poste' => 'Poste recherché, avec les mots de l’annonce', 'contact' => 'Ville, pays   |   Téléphone   |   prenom.nom@exemple.com',
            'profil' => '[Deux ou trois phrases : votre métier, votre expérience, ce que vous savez faire de mieux et ce que vous cherchez.]', 'rubrique' => 'Expérience professionnelle',
            'exp' => [['[Poste occupé]', '[Entreprise, ville]', '[mois et année de début à fin]', ['[Une réalisation avec un chiffre : combien, à quelle fréquence, quel résultat]', '[Une responsabilité précise]', '[Un outil ou une méthode que vous utilisiez]']],
                ['[Poste précédent]', '[Entreprise, ville]', '[période]', ['[Une réalisation avec un chiffre]', '[Une responsabilité précise]']]],
            'formation' => ['[Diplôme le plus élevé, établissement, année]', '[Diplôme précédent ou formation courte, année]'],
            'competences' => ['[Compétence demandée dans l’annonce]', '[Logiciel ou machine]', '[Savoir-faire]', '[Qualité prouvée par un exemple]'],
            'plus' => '[Langues avec un niveau de A1 à C2, permis, outils]'];
    }

    private static function t(string $v): string
    {
        return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function p(string $style, string $texte): string
    {
        return '<w:p><w:pPr><w:pStyle w:val="' . $style . '"/></w:pPr>' . ($texte === '' ? '' : '<w:r><w:t xml:space="preserve">' . self::t($texte) . '</w:t></w:r>') . '</w:p>';
    }

    private static function styles(string $cle): string
    {
        [, , $police, $couleur, $fond, $centre] = self::STYLES[$cle];
        $jc = $centre ? '<w:jc w:val="center"/>' : '';
        $haut = $fond !== '' ? '<w:shd w:val="clear" w:color="auto" w:fill="' . $fond . '"/>' : '';
        $encre = $fond !== '' ? 'FFFFFF' : $couleur;
        $bord = $centre ? '' : '<w:pBdr><w:bottom w:val="single" w:sz="6" w:space="2" w:color="' . $couleur . '"/></w:pBdr>';
        $s = fn (string $id, string $nom, string $p, string $r, string $apres = 'Normal') => '<w:style w:type="paragraph" w:styleId="' . $id . '"' . ($id === 'Normal' ? ' w:default="1"' : (in_array($id, ['Heading1', 'Heading2'], true) ? '' : ' w:customStyle="1"'))
            . '><w:name w:val="' . $nom . '"/>' . ($id === 'Normal' ? '' : '<w:basedOn w:val="Normal"/><w:next w:val="' . $apres . '"/>') . '<w:qFormat/><w:pPr>' . $p . '</w:pPr><w:rPr>' . $r . '</w:rPr></w:style>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="' . $police . '" w:hAnsi="' . $police . '" w:cs="' . $police . '"/><w:sz w:val="21"/><w:szCs w:val="21"/><w:lang w:val="fr-FR"/></w:rPr></w:rPrDefault></w:docDefaults>'
            . $s('Normal', 'Normal', '<w:spacing w:after="80" w:line="264" w:lineRule="auto"/>', '')
            . $s('Titre', 'Nom', $haut . '<w:spacing w:before="0" w:after="0"/>' . $jc, '<w:b/><w:color w:val="' . $encre . '"/><w:sz w:val="48"/>', 'Poste')
            . $s('Poste', 'Poste', $haut . '<w:spacing w:before="0" w:after="0"/>' . $jc, '<w:color w:val="' . ($fond !== '' ? 'FFFFFF' : '444444') . '"/><w:sz w:val="28"/>', 'Contact')
            . $s('Contact', 'Contact', $haut . '<w:spacing w:before="0" w:after="200"/>' . $jc, '<w:color w:val="' . ($fond !== '' ? 'FFFFFF' : '444444') . '"/><w:sz w:val="20"/>')
            . $s('Heading1', 'heading 1', '<w:keepNext/>' . $bord . '<w:spacing w:before="240" w:after="100"/>' . $jc . '<w:outlineLvl w:val="0"/>', '<w:b/><w:color w:val="' . $couleur . '"/><w:sz w:val="26"/>')
            . $s('Heading2', 'heading 2', '<w:keepNext/><w:spacing w:before="100" w:after="0"/><w:outlineLvl w:val="1"/>', '<w:b/><w:sz w:val="22"/>', 'Lieu')
            . $s('Lieu', 'Lieu et dates', '<w:keepNext/><w:spacing w:after="40"/>', '<w:color w:val="555555"/><w:sz w:val="20"/>', 'Puce')
            . $s('Puce', 'Puce', '<w:numPr><w:numId w:val="1"/></w:numPr><w:spacing w:after="30"/><w:ind w:left="360" w:hanging="240"/>', '', 'Puce')
            . '</w:styles>';
    }

    private static function fichier(string $corps, string $style, string $titre): string
    {
        $w = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';
        $o = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $e = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $app = 'application/vnd.openxmlformats-officedocument.wordprocessingml.';
        $f = [
            '[Content_Types].xml' => $e . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/word/document.xml" ContentType="' . $app . 'document.main+xml"/><Override PartName="/word/styles.xml" ContentType="' . $app . 'styles+xml"/><Override PartName="/word/numbering.xml" ContentType="' . $app . 'numbering+xml"/>'
                . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/></Types>',
            '_rels/.rels' => $e . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $o . '/officeDocument" Target="word/document.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/></Relationships>',
            'word/_rels/document.xml.rels' => $e . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $o . '/styles" Target="styles.xml"/><Relationship Id="rId2" Type="' . $o . '/numbering" Target="numbering.xml"/></Relationships>',
            'docProps/core.xml' => $e . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:title>' . self::t($titre) . '</dc:title><dc:language>fr-FR</dc:language></cp:coreProperties>',
            'word/numbering.xml' => $e . '<w:numbering ' . $w . '><w:abstractNum w:abstractNumId="0"><w:multiLevelType w:val="singleLevel"/><w:lvl w:ilvl="0"><w:start w:val="1"/><w:numFmt w:val="bullet"/><w:lvlText w:val="•"/><w:lvlJc w:val="left"/></w:lvl></w:abstractNum><w:num w:numId="1"><w:abstractNumId w:val="0"/></w:num></w:numbering>',
            'word/styles.xml' => self::styles($style),
            'word/document.xml' => $e . '<w:document ' . $w . '><w:body>' . $corps . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1020" w:right="1080" w:bottom="1020" w:left="1080" w:header="0" w:footer="0" w:gutter="0"/></w:sectPr></w:body></w:document>',
        ];
        $tmp = (string) tempnam(sys_get_temp_dir(), 'phw');
        try {
            $z = new ZipArchive;
            if ($z->open($tmp, ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Modèle Word : archive impossible à créer.');
            }
            foreach ($f as $nom => $contenu) {
                $z->addFromString($nom, $contenu);
            }
            $z->close();

            return (string) file_get_contents($tmp);
        } finally {
            @unlink($tmp);
        }
    }
}
