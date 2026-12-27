<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Pipeline;

use App\Services\Opportunites\Noyau\Texte;

/**
 * Détails d'une publication lus dans ce que Google en montre (titre, extrait, source, adresse), pour TOUS les réseaux et les sites (D-086).
 * Écrit d'après les vraies réponses reçues : 109 offres LinkedIn, 287 publications Facebook, 123 Instagram, 19 X, 139 pages de sites.
 * Règle : une valeur qui n'est pas écrite reste vide ; un numéro de groupe ou le nom du réseau n'est jamais un employeur.
 */
final class LectureReseaux
{
    private const RESEAUX = ['linkedin', 'linkedin jobs', 'facebook', 'instagram', 'x', 'twitter', 'tiktok', 'telegram'];

    /** @return array{0:string,1:array<string,mixed>}  titre et structure complétés */
    public static function affiner(string $titre, array $structure, array $res, string $url, string $canal): array
    {
        $brut = self::net((string) ($res['title'] ?? ''));
        $texte = self::net((string) ($res['snippet'] ?? ''));
        $titre = self::net($titre);
        $emp = trim((string) ($structure['employeur'] ?? ''));
        if (in_array(mb_strtolower($emp), self::RESEAUX, true) || preg_match('/^[\d\s]{6,}$/', $emp)) {
            $emp = '';
        }
        $lieu = trim((string) preg_replace('/\s*(\.{3}|…)\s*$/u', '', (string) ($structure['lieu'] ?? '')));

        // titre recopié d'un formulaire : « "jobTitle": "Treasury Accountant", "locationName": "Obour… »
        if (preg_match('/"?(?:jobTitle|title)"?\s*:\s*"([^"]{3,120})"/i', $brut, $m)) {
            $titre = $m[1];
            if ($lieu === '' && preg_match('/"?location(?:Name)?"?\s*:\s*"([^"]{2,60})/i', $brut, $m)) {
                $lieu = trim($m[1], ' –-');
            }
        }
        if ($canal === 'linkedin') {
            // l'adresse garde l'intitulé et l'employeur en entier quand Google les coupe : /jobs/view/<poste>-at-<employeur>-<numéro>
            $m = [];
            if (preg_match('#/jobs/view/(.+?)-at-((?:(?!-at-).)+?)-?\d{6,}/?$#u', rawurldecode((string) parse_url($url, PHP_URL_PATH)), $m)) {
                $coupe = $emp === '' || preg_match('/(\.{3}|…)$/u', $emp);
                if ($coupe) {
                    $emp = self::nomPropre($m[2]);
                }
                if (preg_match('/(\.{3}|…)$/u', $titre) || preg_match('/(\.{3}|…)$/u', $brut) && $titre === rtrim($brut, ' .…')) {
                    $titre = mb_strtoupper(mb_substr($m[1], 0, 1)) . str_replace('-', ' ', mb_substr($m[1], 1));
                }
            }
            if ($m !== []) {
                // titre non découpé (« Nurse sa Concentrix — Quezon City ») : l'intitulé s'arrête là où l'adresse l'arrête
                $vise = Texte::normaliser(str_replace('-', ' ', $m[1]));
                $mots = explode(' ', $titre);
                for ($i = 1; $i < count($mots); $i++) {
                    if (Texte::normaliser(implode(' ', array_slice($mots, 0, $i))) === $vise) {
                        $titre = implode(' ', array_slice($mots, 0, $i));
                        break;
                    }
                }
                if ($lieu === '' && preg_match('/\s[—–]\s([^—–|]{2,60})$/u', rtrim($brut, ' .…'), $v)) {
                    $lieu = trim((string) preg_replace('/\s*\|?\s*LinkedIn.*$/iu', '', $v[1]));
                }
            }
            // « Apply for … at … in London, England, United Kingdom. » (même phrase dans chaque langue)
            if ($lieu === '' && preg_match('/^.{0,40}?(?:Apply for|Postulez|Candidatez|Solicita|Candidate-se|Bewerben|Candidati|Solliciteer|Mag-apply para sa|Zgłoś się|تقدم إلى)[^.]*\s(?:in|à|en|em|a|sa|w|في)\s+([^.]{3,70})\./u', $texte, $m)) {
                $lieu = $m[1];
            }
        }
        // X : « Nom on X: "texte" » ; Instagram : « Nom on Instagram: "texte" »
        if (preg_match('/^(.{2,60}?)\s+(?:on|sur|en|auf|su|no|op)\s+(?:X|Twitter|Instagram|TikTok|Threads)\s*:\s*["“«](.{6,})$/u', $brut, $m)) {
            $titre = trim($m[2], " \"”»/X");
        }
        $emojis = $brut . ' ' . $texte;
        if ($emp === '') {
            $emp = self::employeur($emojis);
        }
        if ($lieu === '') {
            $lieu = self::lieu($titre, $canal === 'facebook' ? $brut . ' ' . self::passage($titre, $texte) : $emojis);
        }
        // nom du groupe ou phrase d'accroche à la place du poste : la phrase de l'annonce le remplace
        if (in_array($canal, ['facebook', 'instagram', 'x', 'tiktok', 'telegram'], true) && self::titreSansPoste($titre, (string) ($res['source'] ?? '')) && ($p = self::poste($texte)) !== '') {
            $titre = $p;
        }
        if (($structure['date'] ?? '') === '' && ($d = self::date($emojis)) !== null) {
            $structure['date'] = $d;
        }
        $structure['employeur'] = $emp !== '' ? mb_substr(rtrim($emp, ' .,;:-–—|'), 0, 120) : null;
        $structure['lieu'] = $lieu !== '' ? mb_substr(rtrim($lieu, ' .,;:-–—|'), 0, 120) : null;

        return [trim($titre), $structure];
    }

    private static function net(string $s): string
    {
        $s = html_entity_decode((string) preg_replace('/&(amp|quot|lt|gt|nbsp)(?!;)/', '&$1;', $s), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace(['/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2069}\x{FEFF}]/u', '/\s+/u'], ['', ' '], $s));
    }

    private static function nomPropre(string $slug): string
    {
        return implode(' ', array_map(fn ($m) => mb_strlen($m) <= 3 && ! in_array($m, ['de', 'du', 'des', 'la', 'le', 'les', 'and', 'et', 'of', 'the', 'for', 'von', 'und'], true)
            ? mb_strtoupper($m) : mb_convert_case($m, MB_CASE_TITLE), explode('-', $slug)));
    }

    /** « 🏢 ACME », « Entreprise : ACME », « ACME recrute », « ACME is hiring »… */
    public static function employeur(string $t): string
    {
        $fin = '(?=\s*(?:[.;|\n•·!]|\s[-–—]\s|[\x{2190}-\x{2BFF}\x{1F000}-\x{1FAFF}]|\.{3}|…|$))';
        $motifs = [
            '/🏢\s*:?\s*(?:Entreprise|Soci[ée]t[ée]|Company|Employeur|الشركة)?\s*:?\s*(.{2,60}?)' . $fin . '/u',
            '/(?:^|[\s•▪️\-*])(?:Entreprise|Soci[ée]t[ée]|Employeur|Structure|Organisation|Company|Employer|Hiring Company|Empresa|Unternehmen|Azienda|Bedrijf|Firma|Şirket|Компания|Perusahaan|الشركة|اسم الشركة)\s*[:：]\s*(.{2,60}?)' . $fin . '/u',
            '/(?:^|[.!?•|»"“]\s*)(\p{Lu}[\p{L}\p{N}&\'’.\-]*(?:\s+(?:de|du|des|d[\'’]|la|le|les|and|et|of|&|\p{Lu}[\p{L}\p{N}&\'’.\-]*)){0,5})\s+(?:recrute|recherche (?:un|une|des)|embauche|is (?:now )?hiring|is looking for|is recruiting|contrata|est[áa] contratando|busca|sucht|stellt ein|assume|cerca|zoekt|zatrudni|szuka|angajeaz[ăa]|caut[ăa])\b/u',
        ];
        foreach ($motifs as $m) {
            if (preg_match($m, $t, $x)) {
                $v = trim($x[1], " \t\"'«»“”:-–*");
                if (mb_strlen($v) >= 2 && ! preg_match('/^(nous|on|we|our|notre|votre|une?|the|a|an|le|la|les|une? (entreprise|soci[ée]t[ée]).*|confidentielle?|client|qui|urgent|recrutement|offre|emploi|job|poste|avis|photo|post|facebook|instagram|linkedin|x)$/iu', $v)) {
                    return $v;
                }
            }
        }

        return '';
    }

    /**
     * Google assemble parfois plusieurs publications d'un même groupe dans un seul extrait, séparées par « ... » : la ville de l'une
     * n'est pas celle de l'autre (offre d'Ankara montrée à Istanbul). Seul le passage de l'annonce titrée compte pour le lieu (D-089).
     */
    public static function passage(string $titre, string $texte): string
    {
        $morceaux = preg_split('/\s*(?:\.{3}|…|·)\s*/u', $texte, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $debut = mb_substr(Texte::normaliser($titre), 0, 22);
        if (count($morceaux) < 2 || mb_strlen($debut) < 10) {
            return $texte;
        }
        $bons = array_filter($morceaux, fn ($m) => str_contains(Texte::normaliser($m), $debut));

        return $bons === [] ? $texte : implode(' ', $bons);
    }

    /** « 📍 Lomé », « Lieu : Lomé », « Location: Cairo », « based in Cairo », « … - Ustrzyki Dolne, Poland ». */
    public static function lieu(string $titre, string $t): string
    {
        $fin = '(?=\s*(?:[.;|\n•·!()]|\s[-–—]\s|[\x{2190}-\x{2BFF}\x{1F000}-\x{1FAFF}]|\.{3}|…|$|\s(?:Type|Contrat|Salaire|Salary|Date|Contact|Pour|Tel|Tél|Email|Job|Employment|Experience|We|The|Nous|Role)\b))';
        $motifs = [
            '/📍\s*:?\s*(?:Lieu|Location|Localisation|Ville|المكان|الموقع)?\s*(?:du poste|de travail)?\s*:?\s*([\p{L}][^📍]{1,59}?)' . $fin . '/u',
            '/(?:^|[\s•▪️\-*])(?:Lieu(?: du poste| de travail| d[\'’]affectation)?|Localisation|Localit[ée]|Ville|Location|Job Location|Work Location|Duty Station|Ubicaci[óo]n|Lugar de trabajo|Local(?:iza[çc][ãa]o)?|Standort|Arbeitsort|Einsatzort|Sede|Luogo|Locatie|Standplaats|Miejsce pracy|Lokalizacja|Loca[țt]ie|Konum|Город|Место работы|Lokasi|Penempatan|مكان العمل|أماكن العمل|الموقع|المكان|المدينة)\s*[:：]\s*[-–]?\s*(\p{L}.{1,58}?)' . $fin . '/u',
            '/\b(?:based in|located in|on[- ]site (?:role )?(?:based )?in|on-site role located in|bas[ée]e? (?:sur site )?à|situ[ée]e? à|avec sede en|con sede en|con sede a|mit Sitz in)\s+(\p{Lu}[\p{L}\'’\-]+(?:[ ,]+\p{Lu}[\p{L}\'’\-]+){0,3})/u',
        ];
        foreach ($motifs as $m) {
            if (preg_match($m, $t, $x)) {
                $v = trim($x[1], " \t\"'«»:-–*,");
                if (mb_strlen($v) >= 2 && ! preg_match('/https?:|@|\d{5,}/', $v)) {
                    return $v;
                }
            }
        }
        // titre terminé par « - Ville, Pays »
        if (preg_match('/\s[-–—]\s(\p{Lu}[\p{L}\'’ \-]{2,40},\s*\p{Lu}[\p{L}\'’, \-]{2,50})$/u', $titre, $x)) {
            return trim($x[1]);
        }

        return '';
    }

    /** Titre qui n'est qu'un nom de groupe, un mot du réseau ou une formule vide. */
    private static function titreSansPoste(string $titre, string $source): bool
    {
        $t = Texte::normaliser($titre);
        $groupe = Texte::normaliser((string) preg_replace('/^\s*(Facebook|Instagram|X|TikTok|Telegram)\s*·\s*/u', '', $source));
        if ($t === '' || ($groupe !== '' && ($t === $groupe || str_starts_with($groupe, $t))) || preg_match('/^(post|photo by|video by|reel by|publication|statut|status|tweet)\b/', $t)) {
            return true;
        }

        // « Offres d'emploi au Togo », « Jobs in Dubai », « وظائف مصر » : nom de groupe, pas un poste
        return (bool) preg_match('/^(les )?(offres? d emplois?|emplois?( et stages?)?|jobs?( vacancies)?|vacancies|empleos?|vagas?( de emprego)?|recrutements?|avis de recrutement|وظائف|loker|lowongan kerja)( (au|en|a|in|em|de|du|di|w) )?[\p{L} ]{0,30}$/u', $t)
            && str_word_count($t) <= 6;
    }

    /** Phrase de l'extrait qui annonce le poste. */
    private static function poste(string $texte): string
    {
        $mots = '/(poste|recrute|recherche|recrutement|hiring|vacanc|looking for|position|job title|needed|wanted|se busca|vacante|contrata|vaga|gesucht|wir suchen|cercasi|vacature|gezocht|aran[ıi]yor|praca|angaj[ăa]m|требуется|вакансия|dibutuhkan|lowongan|مطلوب|وظيفة|تعلن)/iu';
        if (preg_match('/(?:Poste|Job Title|Position|Intitul[ée]|Puesto|Cargo|Stelle|المسمى الوظيفي|الوظيفة)\s*[:：]\s*(.{3,90}?)(?=\s*(?:[.;|•·]|[\x{2190}-\x{2BFF}\x{1F000}-\x{1FAFF}]|▫|\.{3}|…|$))/u', $texte, $m)) {
            return trim($m[1], " \t\"'«»:-–*");
        }
        foreach (preg_split('/(?:\.{3}|…|(?<=[.!?])\s|\s[·|•]\s|;\s)/u', $texte) ?: [] as $ph) {
            $ph = trim($ph, " \t\"'«»:-–*▫️");
            if (mb_strlen($ph) >= 12 && mb_strlen($ph) <= 160 && preg_match($mots, $ph)) {
                return mb_substr($ph, 0, 110);
            }
        }

        return '';
    }

    /** « Photo by … on December 22, 2026 », « 10m · Public », « 3h · Public », « 2d · Public ». */
    public static function date(string $t): ?string
    {
        if (preg_match('/\b(?:on|·)\s+((?:January|February|March|April|May|June|July|August|September|October|November|December) \d{1,2}, 20\d{2})\b/', $t, $m)) {
            return Extracteur::dateRelative($m[1]);
        }
        if (preg_match('/(?<![\d.])(\d{1,2})\s?(m|min|h|d|j|w|sem)\s*·\s*(?:Public|Publique|Público|Öffentlich|عام)/u', $t, $m)) {
            $j = in_array($m[2], ['d', 'j'], true) ? (int) $m[1] : (in_array($m[2], ['w', 'sem'], true) ? 7 * (int) $m[1] : 0);

            return date('Y-m-d', strtotime("-$j days"));
        }

        return null;
    }
}
