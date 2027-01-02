<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Pipeline;

use App\Services\Opportunites\Noyau\Texte;

/**
 * Est-ce vraiment une offre ? (D-132, point 28 des demandes du 02/01/2027). Règles écrites d'après les 2 075 offres réellement
 * enregistrées en production. Sans IA et sans base : le même contrôle sert à l'enregistrement, à l'affichage et aux alertes.
 *  1. ce qui n'est jamais une offre : CV de candidat, appel d'offres, page de site, publication sans poste, prix, article ;
 *  2. un résultat de recherche ou de réseau doit nommer un métier ou dire qu'on recrute.
 */
final class Qualite
{
    /** Racines de métiers et mots de recrutement (texte normalisé). */
    private const METIERS = '/\b(recrut\w*|embauch\w*|recherch\w+|besoin d\w*|cherch\w+|poste|postes|postulez|profils?|candidatures?|offre d emploi|hiring|vacanc\w*|jobs?|h f|f h|m w d|cdi|cdd|interim\w*|freelance|stages?|stagiaires?|intern|interns|internships?|alternan\w*|apprenti\w*'
        . '|assistan\w*|adjoint\w*|charge\w*( e)?( s)? d\w*|chef\w*|responsable\w*|direct\w+|direction|technicien\w*|techno\w*|techni\w*|ingenieur\w*|ingenier\w*|comptab\w*|contable|contador\w*|buchhalt\w*|finanzbuch\w*|chauffeur\w*|conducteur\w*|conduct\w*|livreur\w*|coursier\w*|convoyeur\w*'
        . '|consultan\w*|agents?|manag\w*|gestionnaire\w*|gerant\w*|develop\w*|creat\w+|full ?stack|programm\w*|dev|commercia\w*|conseill\w*|teleconseill\w*|televend\w*|teleoperat\w*|operat\w*|coordin\w*|coordon\w*|secretai\w*|caissi\w*|infirmi\w*|enferm\w*|nurse\w*|medecin\w*|docteur|doctor|dentiste|pharmaci\w*|sage femme\w*|aides?|auxilia\w*|soignant\w*'
        . '|kinesi\w*|laborantin\w*|biolog\w*|enseignan\w*|profess\w*|instituteur\w*|educat\w*|formateur\w*|repetiteur\w*|tuteur|teacher\w*|tutor|trainer|lecturer|jurist\w*|avocat\w*|notaire|legal|audit\w*|analyst\w*|analista|specialist\w*|expert\w*|officer\w*|engineer\w*|accountant\w*|driver\w*|associate\w*|lead|head of|director\w*|administrat\w*|supervis\w*|superviseur\w*|controleur\w*|controller\w*|inspect\w*'
        . '|serveu\w*|barman|barmaid|barista|cuisini\w*|cocinero\w*|cook|commis|patissi\w*|boulang\w*|restaurat\w*|hotes\w*|reception\w*|gouvernante|menag\w*|nettoy\w*|cleaner|nounou\w*|baby sitter|jardinier\w*|gardien\w*|vigile\w*|securite|security|guard'
        . '|vendeu\w*|vente|sales|seller|marchandis\w*|merchandis\w*|promot\w*|magasin\w*|logisti\w*|approvision\w*|achet\w*|buyer|procurement|transitaire|declarant\w*|cariste\w*|manuten\w*|ouvri\w*|manoeuvre\w*|macon\w*|ferraill\w*|carrel\w*|menuisi\w*|charpent\w*|plombi\w*|electri\w*|soud\w*|mecani\w*|mechanic\w*|peintre\w*|topograph\w*|geometre\w*|architect\w*|dessinat\w*|projeteur\w*|designer\w*|graphi\w*|infograph\w*'
        . '|photograph\w*|video\w*|monteu\w*|journalist\w*|redact\w*|writer|editor|traduct\w*|interpret\w*|community|communicat\w*|marketing|marketeur\w*|animat\w*|mannequin|influenc\w*|couturi\w*|styliste\w*|coiffeu\w*|esthetici\w*|masseu\w*|coach\w*|mobilisat\w*|enquet\w*|superintendent|statistic\w*|econom\w*|informatic\w*|reseaux|devops|sysadmin|data|scientist\w*|research\w*|chercheu\w*|doctorant\w*|phd|postdoc\w*'
        . '|agronom\w*|zootechn\w*|veterinai\w*|eleveu\w*|pisciculteu\w*|geolog\w*|geophysi\w*|hydro\w*|environnement\w*|hse|qhse|pilote\w*|steward|marin|capitaine|docker|operatri\w*|opticien\w*|lunetti\w*|psycholog\w*|sociolog\w*|volontai\w*|volunteer\w*|benevol\w*|representan\w*|delegue\w*|apporteur\w*|negociat\w*|courtier\w*|assureu\w*|banqu\w*|credit|tresor\w*|payroll|paie|rh|hr|human resources|ressources humaines|talent\w*|president|executive|ejecutivo|staff|clerk|worker\w*|attache\w*|referent\w*|planificat\w*|evaluat\w*|moderat\w*|support|help ?desk|customer|gestion|finance\w*|financial)\b/';

    /** Jamais une offre, quelle que soit la source (titre normalisé). */
    private const JAMAIS = '/^(avis d )?appels? d offres?\b|\b(profils? cv|cv n|cvtheque|demandes? d emploi|request for (quotation|proposals?|expression\w*)|rfq|rfp|rfe|eoi|expression of interest|manifestation d interet|tenders?|supply of|fourniture de|ami pour|logiciel de recrutement|nos references|licence professionnelle|mot du (directeur|president)|recherche d offres d emploi|talents et besoins|pour tout vos recrutements|regarde ca|info concours|avis d attribution|plan de passation'
        . '|other posts?|ressources partenaires|les outils|actualites?|voir le contenu|republique du|ministere de|communique|hackathon|webinaires?|webinars?|abonne|abonnez|suivez nous|notre annee|inscrivez vous|base de donnees de candidats|entretien individuel|referentiel|rapport annuel|resultats? (du|de la|des)|remise (des|de) (prix|diplomes)'
        . '|travailler a|comment (un|une|les|trouver|reussir|rediger|postuler|devenir|travailler|faire)|how to|pourquoi|les (meilleur\w*|secteurs|metiers|entreprises) |top \d+|modeles? de (cv|lettre)|exemples? de (cv|lettre)|conseils? (pour|aux)|astuces?|attention aux? (arnaque|fausse)\w*|fausses? offres?)\b/';

    /** Lieux publics où tout le monde écrit : le titre doit nommer un métier. */
    private const RESEAUX = ['facebook', 'instagram', 'tiktok', 'x', 'linkedin', 'telegram'];

    /** Motif de refus, ou chaîne vide si c'est une offre. */
    public static function refus(string $titre, string $texte = '', string $canal = '', string $url = '', string $service = 'emploi', bool $sure = false): string
    {
        $t = Texte::normaliser($titre);
        if ($t === '' || preg_match('/^(details? de l annonce|details? de l offre|annonce|offre|accueil|home|index|page \d+|categorie\b.*|publications?|photos?|videos?|reels?)$/', $t)) {
            return 'sans_titre';
        }
        // « Nom de la personne's Post » : LinkedIn n'a pas donné l'intitulé
        if (preg_match('/[\x27’`]s? post$/iu', trim($titre))) {
            return 'sans_titre';
        }
        if (preg_match('/^[a-z]?\d{4,}( [a-z0-9]+)*$/', $t) && ! preg_match('/ \p{L}{5,}/u', $t)) {
            return 'sans_titre';   // « P177461-8adac3a1… » : nom d'un fichier
        }
        if (preg_match(self::JAMAIS, $t) && ! ($service === 'bourse' && preg_match('/^(appel|call|bourse|scholarship)/', $t) && ! preg_match('/\b(supply|fourniture|rf[qpe]|tenders?)\b/', $t))) {
            return 'pas_une_offre';
        }
        // prix, concours d'écriture, édition d'un événement : ni un emploi, ni un stage
        if ($service !== 'bourse' && preg_match('/\b(prix|edition \d{4}|\d+ ?(e|eme|ere) edition|concours (de|d) (beaute|ecriture|innovation|chant))\b/', $t) && ! preg_match('/\b(recrut\w*|h f|poste)\b/', $t)) {
            return 'pas_une_offre';
        }
        // une personne qui se présente (« 23 ans. Bac +12… », « Bonsoir… moi je vis au Bénin »)
        if (preg_match('/^(\d{2} ans\b|bonsoir|bonjour|salut|svp|moi |je |j ai )/', $t)) {
            return 'pas_une_offre';
        }
        if ($sure || $service === 'bourse' || preg_match('/[^\p{Latin}\p{Common}\p{Mn}]/u', $titre)) {
            return '';   // source structurée, bourse (ses propres contrôles) ou autre alphabet : le titre suffit
        }
        if (! preg_match(self::METIERS, $t)) {
            return 'sans_metier';
        }
        // réseau : un mot de métier dans une phrase ne suffit pas, la publication doit parler de recrutement
        if (in_array($canal, self::RESEAUX, true) && ! str_contains($url, '/jobs/view')) {
            $x = $t . ' ' . Texte::normaliser(mb_substr($texte, 0, 1200));
            if (preg_match('/^.{0,60}\bcherche$|quand on dit|^veuillez lire/', $t)) {
                return 'pas_une_offre';
            }
            if (! preg_match('/\b(recrut\w*|embauch\w*|recherch\w+|besoin d\w*|cherch\w+|postul\w+|candidat\w*|poste|postes|offre (d emploi|de stage)|stagiaires?|hiring|vacanc\w*|apply|cv|cdi|cdd|h f|f h)\b/', $x)) {
                return 'pas_une_offre';
            }
        }

        return '';
    }

    /** Le texte (normalisé) contient-il un mot de métier ou de recrutement ? */
    public static function nommeMetier(string $normalise): bool
    {
        return (bool) preg_match(self::METIERS, $normalise);
    }

    /** Titre nettoyé : compteur de vues, points de suspension, émojis de début ; « Détails de l'annonce » remplacé par l'intitulé écrit dans le texte. */
    public static function titre(string $titre, string $texte = ''): string
    {
        $t = trim((string) preg_replace('/\s+/u', ' ', $titre));
        if (preg_match('/^d[ée]tails? de l[\x27’ ](annonce|offre)$/iu', $t)) {
            $x = trim((string) preg_replace('/^\s*recrutements?\s*(?:\R|\s{2,})/iu', '', $texte));
            $x = trim((string) (preg_split('/\s{2,}|\R|\b(?:Publi[ée]e? par|Cat[ée]gorie)\b/u', $x)[0] ?? ''));
            $t = mb_strlen($x) >= 8 && mb_strlen($x) <= 160 ? $x : $t;
        }
        $t = (string) preg_replace(['/\s*[-–|]?\s*\d[\d\s]*\s*(views?|vues?)\s*$/iu', '/\s*(\.{3,}|…)\s*$/u', '/^[^\p{L}\p{N}("«\[]+/u'], '', $t);

        return trim($t) !== '' ? trim($t) : trim($titre);
    }

    /** Employeur : les mentions d'un site (« Du même annonceur », « Incognito ») ne sont pas un nom d'entreprise. */
    public static function employeur(string $e): string
    {
        $n = Texte::normaliser($e);

        return preg_match('/^(du meme annonceur|meme annonceur|incognito|anonyme|confidentiel(le)?|confidential|non precise|entreprise|employeur|recruteur|n a|comptabilite h f|h f)$/', $n) ? '' : trim($e);
    }
}
