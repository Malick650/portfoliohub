<?php

declare(strict_types=1);

namespace App\Support\Cv;

use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Relation\AnalyseAnnonce;

/**
 * Une offre d'emploi envoyée à la place d'un CV (D-131) : au lieu d'un échec, le poste, l'entreprise et les compétences demandées
 * sont proposés à la personne, qui coche ce qu'elle possède. Rien de l'offre n'est pris pour une information personnelle :
 * l'e-mail et le téléphone du recruteur ne vont jamais dans le CV. Aucune IA.
 */
final class OffreImportee
{
    private const INDICES = [
        'titre' => '/ (?:recrutement|offre d emploi|avis de recrutement|appel a candidatures?|poste a pourvoir|job offer|vacancy|we are hiring|nous recrutons|recrute|recherche (?:un|une|des)) /',
        'genre' => '/ (?:f h|h f|m f|f m|h f x) /',
        'postuler' => '/ (?:comment postuler|postulez|pour postuler|dossier de candidature|envoy\w* (?:votre|vos|leur|leurs) (?:cv|curriculum|candidature|dossier)|candidatures? (?:sont|doivent|par|a envoyer)|how to apply|apply now)/',
        'profil' => '/ (?:profil (?:recherche|requis|du candidat|souhaite)|competences (?:requises|recherchees|attendues|exigees)|qualifications requises|required skills|requirements) /',
        'missions' => '/ (?:responsabilites (?:principales|cles)?|missions? principales?|vos missions|taches principales|description du poste|responsibilities) /',
        'diplome' => '/ (?:etre titulaire d|titulaire d un|justifier d|avoir au moins|minimum de? \d+ ans?|au moins \d+ (?:a \d+ )?ans?)/',
        'limite' => '/ (?:date limite|au plus tard|deadline|avant le \d|cloture des candidatures)/',
        'selection' => '/ (?:seules? (?:les candidatures|les candidats|les personnes)|only shortlisted|dossiers? retenus?|candidats? retenus?) /',
    ];

    private const LOGICIELS = ['suite office 365' => 'Microsoft 365', 'office 365' => 'Microsoft 365', 'microsoft 365' => 'Microsoft 365', 'pack office' => 'Pack Office', 'suite office' => 'Pack Office', 'excel' => 'Excel', 'word' => 'Word',
        'powerpoint' => 'PowerPoint', 'sage' => 'Sage', 'sap' => 'SAP', 'odoo' => 'Odoo', 'quickbooks' => 'QuickBooks', 'photoshop' => 'Photoshop', 'illustrator' => 'Illustrator', 'indesign' => 'InDesign', 'canva' => 'Canva', 'figma' => 'Figma',
        'autocad' => 'AutoCAD', 'revit' => 'Revit', 'archicad' => 'ArchiCAD', 'premiere pro' => 'Premiere Pro', 'after effects' => 'After Effects', 'capcut' => 'CapCut', 'davinci resolve' => 'DaVinci Resolve', 'power bi' => 'Power BI',
        'wordpress' => 'WordPress', 'mysql' => 'MySQL', 'python' => 'Python', 'laravel' => 'Laravel', 'react' => 'React', 'docker' => 'Docker', 'salesforce' => 'Salesforce', 'hubspot' => 'HubSpot'];

    public static function est(string $texte): bool
    {
        if (mb_strlen(trim($texte)) < 80) {
            return false;
        }
        $n = ' ' . Texte::normaliser(mb_substr($texte, 0, 12000)) . ' ';
        $pour = count(array_filter(self::INDICES, fn ($re) => (bool) preg_match($re, $n)));
        // un CV : état civil, et un parcours daté
        $contre = (preg_match('/ (?:nee? le|date de naissance|celibataire|mariee?|curriculum vitae de) /', $n) ? 2 : 0)
            + (preg_match_all('/\b(?:19|20)\d{2}\s*(?:[-–—]|à|au|to)\s*(?:(?:19|20)\d{2}|aujourd|présent|present|ce jour)/iu', $texte) >= 2 ? 2 : 0);

        return $pour - $contre >= 3;
    }

    /** @return array{titre:string,employeur:string,lieu:string,date_limite:string,competences:list<string>,logiciels:list<string>,langues:list<string>,texte:string} */
    public static function lire(string $texte): array
    {
        $texte = mb_substr(trim((string) preg_replace('/^--- .* ---$/mu', '', $texte)), 0, 8000);
        $c = AnalyseAnnonce::lire($texte)['champs'];
        $n = ' ' . Texte::normaliser($texte) . ' ';
        $logiciels = [];
        foreach (self::LOGICIELS as $cle => $nom) {
            if (str_contains($n, ' ' . $cle . ' ') && ! ($nom === 'Pack Office' && in_array('Microsoft 365', $logiciels, true)) && ! ($cle === 'word' && ! preg_match('/ (?:excel|office|powerpoint) /', $n))) {
                $logiciels[$nom] = $nom;
            }
        }
        $comp = [];
        foreach (self::rubrique($texte) as $l) {
            $l = self::courte($l);
            if ($l !== '' && ! preg_match('/\b(?:office|excel|word|powerpoint)\b/iu', $l)) {
                $comp[Texte::normaliser($l)] = $l;
            }
        }
        foreach (array_filter(array_map('trim', explode(',', (string) $c['competences']))) as $x) {
            if (! in_array($x, $logiciels, true) && ! isset(self::LOGICIELS[Texte::normaliser($x)]) && mb_strlen($x) >= 3 && count($comp) < 4) {
                $comp[Texte::normaliser($x)] ??= $x;
            }
        }

        $employeur = (string) $c['employeur'];
        if ($employeur === '' && $c['poste'] !== '') {   // affiche : le nom de l'entreprise est écrit juste au-dessus du poste
            $lignes = array_values(array_filter(array_map('trim', explode("\n", $texte))));
            foreach (array_slice($lignes, 1, 7, true) as $k => $l) {
                if (str_contains(Texte::normaliser($l), Texte::normaliser((string) $c['poste'])) || str_contains(Texte::normaliser((string) $c['poste']), Texte::normaliser($l))) {
                    $e = trim($lignes[$k - 1], ' .:-–•=');
                    $employeur = preg_match('/^\p{Lu}/u', $e) && mb_strlen($e) <= 60 && ! preg_match('/\b(?:recrut|offre|avis|poste|urgent|emploi|appel)/iu', $e) ? $e : '';

                    break;
                }
            }
        }

        return ['titre' => trim((string) preg_replace('/\s*\(\s*[hfm]\s*\/\s*[hfm](?:\s*\/\s*x)?\s*\)/iu', '', (string) $c['poste'])), 'employeur' => $employeur, 'lieu' => (string) $c['ville'],
            'date_limite' => (string) $c['date_limite'], 'competences' => array_slice(array_values($comp), 0, 12), 'logiciels' => array_values($logiciels),
            'langues' => array_values(array_filter(array_map('trim', explode(',', (string) $c['langues'])))), 'texte' => $texte];
    }

    /** Points de la rubrique « Compétences requises », phrases coupées recollées. @return list<string> */
    private static function rubrique(string $texte): array
    {
        $dedans = false;
        $out = [];
        foreach (preg_split('/\R/u', $texte) ?: [] as $l) {
            $puce = (bool) preg_match('/^\s*(?:[=•▪*“"«○oO·-]|\d{1,2}[.)])\s+/u', $l);
            $l = trim((string) preg_replace('/^\s*(?:[=•▪*“"«○oO·-]|\d{1,2}[.)])\s+/u', '', $l));
            if ($l === '') {
                continue;
            }
            $n = Texte::normaliser($l);
            if (! $puce && preg_match('/^(?:competences?|qualites?|aptitudes|savoir faire|savoir etre|skills|required skills)(?: (?:requises?|recherchees?|attendues?|exigees?|cles?|techniques|professionnelles|et|aptitudes|qualites|personnelles))*$/', $n)) {
                $dedans = true;

                continue;
            }
            if (! $dedans) {
                continue;
            }
            if (! $puce && preg_match('/^(?:profil|comment postuler|responsabilites|missions?|formation|experience|dossier|candidature|conditions|avantages|date limite|pour postuler|diplome|contact|nb|lieu)\b/', $n)) {
                break;
            }
            if (! $puce && $out !== [] && ! preg_match('/[;.]$/', (string) end($out)) && (preg_match('/^\p{Ll}/u', $l) || preg_match('/\b(?:et|ou|des?|du|les?|la|à|en)$/iu', (string) end($out)))) {
                $out[array_key_last($out)] .= ' ' . $l;
            } else {
                $out[] = $l;
            }
            if (count($out) >= 14) {
                break;
            }
        }

        return $out;
    }

    /** « Bonne connaissance du code CIMA; » → « Code CIMA » : le nom de la compétence, sans la phrase. */
    private static function courte(string $l): string
    {
        $l = trim($l, " \t;,.:-–•“”\"");
        $l = (string) preg_replace('/^(?:(?:tr[èe]s )?bonnes?|excellentes?|solides?|parfaites?|fortes?)\s+/iu', '', $l);
        $l = (string) preg_replace('/^(?:avoir (?:une?|le|la|des)\s+)?(?:ma[îi]trise|connaissances?)\s+(?:des?\s+(?:la\s+|l[\'’])?|du\s+|d[\'’]|en\s+)/iu', '', $l);
        $l = (string) preg_replace('/\s+et (?:des|les|du) (?:contraintes|exigences|obligations)\b.*$/iu', '', $l);
        $l = (string) preg_replace('/(?:\s+(?:et|ou|des?|du|les?|la|à|en))+$/iu', '', $l);
        if (mb_strlen($l) < 3 || mb_strlen($l) > 70 || str_word_count(Texte::normaliser($l)) > 9) {
            return '';
        }

        return mb_strtoupper(mb_substr($l, 0, 1)) . mb_substr($l, 1);
    }
}
