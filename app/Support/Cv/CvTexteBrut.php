<?php

declare(strict_types=1);

namespace App\Support\Cv;

use App\Services\Opportunites\Noyau\Pays;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Noyau\Villes;

/**
 * Lecture d'un CV SANS intelligence artificielle (D-090) : secours de l'import quand l'IA ne répond pas ou a atteint sa limite du jour.
 * Le texte du document est rangé par rubriques, dans le même format que la réponse de l'IA. Rien n'est inventé : un champ non trouvé
 * reste vide, et l'utilisateur est prévenu qu'il doit relire.
 */
final class CvTexteBrut
{
    private const RUBRIQUES = [
        'profil' => ['profil', 'profil professionnel', 'a propos', 'a propos de moi', 'resume', 'resume professionnel', 'presentation', 'summary', 'profile', 'about me', 'about', 'professional summary', 'perfil', 'sobre mi', 'resumo', 'perfil profesional', 'perfil profissional', 'uber mich', 'kurzprofil', 'profilo', 'en bref', 'synthese', 'synthese professionnelle', 'synthese du profil', 'mon histoire', 'resume de carriere', 'resume du profil', 'resume de profil', 'ma presentation', 'presentation personnelle', 'qui suis je', 'me presenter', 'a mon sujet', 'mon profil', 'profil du candidat', 'description du profil', 'introduction', 'professional profile', 'personal statement', 'personal profile', 'career profile', 'uber uns', 'chi sono', 'acerca de mi', 'perfil personal'],
        'objectif' => ['objectif', 'objectifs', 'objectif professionnel', 'career objective', 'objective', 'objetivo', 'mon objectif', 'objectif de carriere', 'objectifs de carriere', 'objectifs professionnels', 'objectif vise', 'but professionnel', 'projet professionnel', 'mon projet', 'mon projet professionnel', 'mes objectifs', 'objetivo profesional', 'objetivo profissional', 'berufsziel'],
        'experiences' => ['experience', 'experiences', 'experience professionnelle', 'experiences professionnelles', 'parcours professionnel', 'work experience', 'professional experience', 'employment history', 'work history', 'experiencia', 'experiencia laboral', 'experiencia profesional', 'experiencia profissional', 'stages', 'stages et experiences', 'emplois occupes', 'berufserfahrung', 'beruflicher werdegang', 'praktische erfahrung', 'esperienza', 'esperienze lavorative', 'esperienza professionale', 'mon parcours', 'parcours', 'itineraire professionnel', 'historique professionnel', 'historique d emploi', 'vecu professionnel', 'experiences significatives', 'experience significative', 'experiences cles', 'experience cle', 'experiences de terrain', 'experience de terrain', 'experiences pertinentes', 'experiences marquantes', 'experiences recentes', 'experiences effectuees', 'activites professionnelles', 'activite professionnelle', 'fonctions exercees', 'fonctions occupees', 'responsabilites exercees', 'responsabilites occupees', 'missions realisees', 'missions effectuees', 'jobs d ete', 'jobs etudiants', 'job etudiant', 'petits boulots', 'emplois saisonniers', 'emplois exerces', 'postes et responsabilites', 'expertise professionnelle et parcours', 'mon experience', 'ma carriere', 'etapes professionnelles', 'cheminement professionnel', 'references professionnelles et experiences', 'etats de service', 'etat de service', 'work', 'career summary', 'career path', 'relevant experience', 'experience summary', 'professional background', 'professional history', 'positions held', 'trayectoria profesional', 'trayectoria laboral', 'experiencia de trabajo', 'experiencia de trabalho', 'historico profissional', 'percurso profissional', 'praktika', 'esperienze professionali'],
        'formations' => ['formation', 'formations', 'formation academique', 'formations et diplomes', 'etudes', 'diplomes', 'diplomes et formations', 'parcours academique', 'parcours scolaire', 'cursus', 'education', 'academic background', 'educacion', 'formacion', 'formacion academica', 'formacao', 'formacao academica', 'formations academiques', 'formation et diplomes', 'ausbildung', 'schulbildung', 'studium', 'istruzione', 'istruzione e formazione', 'formation initiale', 'formation continue', 'formation de base', 'formations complementaires', 'formation complementaire', 'etudes faites', 'etudes effectuees', 'mes etudes', 'bagage academique', 'bagage intellectuel', 'diplomes et certifications', 'diplomes certifications', 'formations et certifications', 'formation et certifications', 'formation et certification', 'education et formation', 'education and training', 'historique scolaire', 'parcours etudiant', 'parcours d etudes', 'mon parcours scolaire', 'cheminement academique', 'titres academiques', 'niveau scolaire', 'niveau academique', 'educational background', 'education background', 'academic history', 'degrees', 'estudios realizados', 'estudios', 'formacion complementaria', 'habilitacoes academicas', 'habilitacoes literarias', 'bildungsweg', 'formazione'],
        'competences' => ['competences', 'competences cles', 'competences professionnelles', 'competences techniques', 'savoir faire', 'domaines de competences', 'aptitudes', 'qualites', 'skills', 'key skills', 'technical skills', 'core skills', 'habilidades', 'competencias', 'competences detaillees', 'competences et qualites', 'kenntnisse', 'fahigkeiten', 'competenze', 'ce que je sais faire', 'ce que je maitrise', 'ce que je peux faire', 'talents', 'mes talents', 'competences acquises', 'competences developpees', 'competences operationnelles', 'competences personnelles', 'competences generales', 'competences principales', 'competences specifiques', 'specialites', 'mes specialites', 'specialisations', 'domaines d intervention', 'domaines d activite', 'domaines de maitrise', 'acquis', 'acquis professionnels', 'savoirs', 'savoirs faire', 'savoir etre', 'savoir faire et savoir etre', 'ce que je peux vous apporter', 'ce que je peux apporter', 'ma valeur ajoutee', 'valeur ajoutee', 'areas of expertise', 'what i can do', 'professional skills', 'core competencies', 'habilidades y competencias', 'aptidoes', 'competencias profissionais', 'starken'],
        'logiciels' => ['logiciels', 'outils', 'logiciels maitrises', 'informatique', 'competences informatiques', 'outils informatiques', 'software', 'tools', 'outils numeriques', 'competences numeriques', 'culture numerique', 'environnement technique', 'environnements techniques', 'environnement informatique', 'pack office', 'suite office', 'outils de travail', 'outils et technologies', 'stack technique', 'langages et outils', 'langages de programmation', 'langages informatiques', 'it skills', 'computer skills', 'digital skills', 'technical tools', 'informatica', 'edv kenntnisse', 'ferramentas'],
        'langues' => ['langues', 'langues parlees', 'competences linguistiques', 'languages', 'idiomas', 'sprachen', 'sprachkenntnisse', 'lingue', 'niveau de langue', 'niveau de langues', 'niveaux de langue', 'niveau linguistique', 'maitrise des langues', 'maitrise de langues', 'maitrise linguistique', 'aptitudes linguistiques', 'aptitude linguistique', 'connaissances linguistiques', 'connaissance linguistique', 'connaissances en langues', 'connaissance des langues', 'langues pratiquees', 'langues parlees et ecrites', 'langues lues parlees et ecrites', 'langues lues ecrites parlees', 'langues ecrites et parlees', 'langues nationales', 'langues locales', 'langues vivantes', 'language skills', 'language proficiency', 'competencias linguisticas', 'linguas'],
        'certifications' => ['certifications', 'certification', 'certificats', 'attestations', 'certificates', 'certifications obtenues', 'formations certifiantes', 'formation certifiante', 'certificats et attestations', 'attestations et certificats', 'certifications et licences', 'licenses and certifications', 'licenses certifications', 'certificaciones', 'certificacoes', 'zertifikate'],
        'centres_interet' => ['centres d interet', 'centre d interet', 'loisirs', 'loisirs et centres d interet', 'interets', 'hobbies', 'interests', 'intereses', 'passe temps', 'mes passe temps', 'mes loisirs', 'mes centres d interet', 'interets personnels', 'interet personnel', 'interets et loisirs', 'vie associative et loisirs', 'ce que j aime', 'ce que j aime faire', 'activites sportives', 'activites sportives et culturelles', 'activites culturelles', 'activites personnelles', 'activites annexes', 'activites diverses', 'en dehors du travail', 'hors travail', 'sports et loisirs', 'sport et loisirs', 'culture et loisirs', 'distractions', 'aficiones', 'hobbies and interests', 'passatempos', 'interesses', 'freizeit', 'interessen', 'hobbys'],
        'references_pro' => ['references', 'references professionnelles', 'personnes a contacter', 'personnes de reference', 'referencias', 'referents', 'personnes ressources', 'personne a contacter', 'personne ressource', 'referees', 'ils peuvent parler de moi', 'contacts professionnels', 'referenzen'],
        'projets' => ['projets', 'projets realises', 'realisations', 'projets personnels', 'projects', 'portfolio de projets', 'proyectos', 'projetos', 'projekte', 'projets menes', 'projets et realisations', 'realisations et projets', 'projets academiques', 'projets recents', 'mes projets', 'mes realisations', 'realisations professionnelles', 'principales realisations', 'travaux realises', 'chantiers realises', 'key projects', 'personal projects', 'achievements'],
        // rubriques sans champ dans le formulaire : signalées à l'utilisateur, jamais mêlées à la rubrique d'avant
        'autres' => ['publications', 'distinctions', 'prix et distinctions', 'recompenses', 'awards', 'disponibilite', 'mobilite', 'informations complementaires', 'divers', 'annexes', 'motivation', 'motivations', 'permis', 'permis de conduire', 'autres informations', 'informations diverses', 'informations supplementaires', 'renseignements complementaires', 'engagements', 'engagement associatif', 'declaration', 'declaration sur l honneur', 'attestation sur l honneur', 'certification sur l honneur', 'seminaires', 'seminaires et conferences', 'honneurs', 'memoires', 'travaux de recherche', 'additional information', 'other information'],
        'ignorer' => ['contact', 'contacts', 'coordonnees', 'informations personnelles', 'etat civil', 'personal details', 'personal information', 'contacto', 'contato', 'kontakt', 'contatti', 'contactez moi', 'me contacter', 'pour me contacter', 'mes coordonnees', 'identite', 'identification', 'informations generales', 'information personnelle', 'donnees personnelles', 'details personnels', 'contact information', 'contact details', 'datos personales', 'dados pessoais', 'personliche daten'],
        'libelles' => ['telephone', 'tel', 'email', 'e mail', 'mail', 'adresse', 'address', 'phone', 'linkedin', 'portfolio', 'site web', 'website', 'whatsapp', 'github'],
    ];

    /** Mots qui font un titre de rubrique : un titre voisin (« Mes principaux atouts ») est reconnu si TOUS ses mots utiles viennent de la même famille. */
    private const FAMILLES = [
        'experiences' => 'experience experiences pro parcours professionnel professionnels professionnelle professionnelles emploi emplois carriere postes poste occupe occupes employment work career history stage stages internship internships anterieur anterieurs anterieures jobs precedent precedents precedentes passees actuel actuels travail travaux benevolat benevole associatif volunteering missions effectuees responsabilites exercees antecedents laboral laborales trabajo',
        'formations' => 'formation formations etude etudes diplome diplomes scolarite scolaire academique academiques universitaire universitaires cursus education qualification qualifications obtenus niveau instruction degrees studies training academic parcours suivies titres estudios',
        'competences' => 'competence competences atout atouts qualite qualites aptitude aptitudes habilete habiletes savoir faire etre force forces expertise expertises capacites points forts skill skills strengths abilities cles techniques personnelles humaines transversales professionnelles metier domaine domaines hard soft connaissances maitrise destrezas capacidades',
        'logiciels' => 'logiciel logiciels outil outils informatique informatiques bureautique software tools maitrise maitrises technologies connaissances utilises competences programmes',
        'langues' => 'langue langues linguistique linguistiques parlee parlees languages language spoken idiome idiomes competences maitrisees etrangeres',
        'profil' => 'profil profile propos moi resume presentation personnel professionnel apercu introduction bio biographie summary about accroche qui suis je',
        'objectif' => 'objectif objectifs but buts projet professionnel carriere ambition ambitions vise recherche',
        'certifications' => 'certification certifications certificat certificats attestation attestations habilitation habilitations licences obtenues',
        'centres_interet' => 'centre centres interet interets loisir loisirs passion passions hobby hobbies activites extra professionnelles sport sports culture interests divertissements extrascolaires',
        'references_pro' => 'reference references referent referents recommandation recommandations professionnelles personnes contacter',
        'projets' => 'projet projets realisation realisations principaux personnels academiques projects realises travaux',
        'ignorer' => 'contact contacts coordonnees informations personnelles renseignements etat civil identite donnees infos generales utiles',
    ];

    /** Mot obligatoire de chaque famille (les autres mots ne suffisent pas : « professionnelles » seul ne dit rien). */
    private const PIVOTS = [
        'experiences' => 'experience|emploi|carriere|stage|internship|employment|benevol|volunteer|antecedent|(?:parcours|work|career|postes?|jobs|missions|travaux) .+|trabajo',
        'formations' => 'formation|etude|diplome|scolar|cursus|education|qualification|instruction|degrees|studies|training|universitaire|(?:parcours|niveau) .+|estudios',
        'competences' => 'competence|atout|qualite|aptitude|habilete|savoir|force|expertise|capacit|points forts|skill|strength|abilities|connaissances|destrezas',
        'logiciels' => 'logiciel|outil|informatique|bureautique|software|tools|technologies', 'langues' => 'langue|linguistique|language|idiome',
        'profil' => 'profil|propos|resume|presentation|apercu|introduction|bio|summary|about|accroche|qui suis je', 'objectif' => 'objectif|but|ambition|projet professionnel',
        'certifications' => 'certifica|attestation|habilitation', 'centres_interet' => 'interet|loisir|passion|hobb|activites extra|interests|divertissement',
        'references_pro' => 'referen|recommandation', 'projets' => 'projet|project|realisation', 'ignorer' => 'contact|coordonnee|informations (?:personnelles|generales|utiles)|renseignement|etat civil|identite|infos',
    ];

    private const MOIS = ['jan' => 1, 'fev' => 2, 'feb' => 2, 'mar' => 3, 'avr' => 4, 'apr' => 4, 'abr' => 4, 'mai' => 5, 'may' => 5, 'juin' => 6, 'jun' => 6,
        'juil' => 7, 'jul' => 7, 'aou' => 8, 'aug' => 8, 'ago' => 8, 'sep' => 9, 'oct' => 10, 'out' => 10, 'nov' => 11, 'dec' => 12, 'dic' => 12, 'dez' => 12, 'ene' => 1, 'okt' => 10];

    private const NOM_MOIS = '(?<!\p{L})(?:jan(?:v(?:ier)?|uary|eiro)?|f[ée]v(?:r(?:ier)?|ereiro)?|feb(?:r(?:uary|ero))?|mar(?:s|ch|zo|ço)?|avr(?:il)?|apr(?:il)?|abr(?:il)?|mai|mayo?|maio'
        . '|juin|june?|jun(?:io|ho)|juil(?:let)?|july?|jul(?:io|ho)|ao[uû]t|aug(?:ust)?|agosto|sept?(?:emb(?:re|er))?|septiembre|setembro|oct(?:ob(?:re|er))?|octubre|outubro'
        . '|nov(?:emb(?:re|er)|iembre|embro)?|d[ée]c(?:emb(?:re|er))?|dic(?:iembre)?|dez(?:embro)?|ene(?:ro)?|januar|februar|m[äa]rz|juni|juli|okt(?:ober)?|dezember)\.?';

    private const JOUR = '(?:(?:(?:\d{1,2}\s+)?' . self::NOM_MOIS . '\s*[\/.\-]?|(?<![\d\p{L}])(?:\d{1,2}(?:\s*[\/.\-]\s*\d{1,2})?\s*[\/.\-]|0\d|1[0-2]))\s*(?:de\s+)?)?(?:19|20)\d{2}';

    private const PRESENT = '(?:à\s+)?(?:aujourd[\'’]?\s?hui|ce jour|pr[ée]sent[e]?|present|actuel(?:lement)?|actual(?:idad)?|atual|now|current|today|en cours|maintenant|heute|oggi)';

    /** @return array<string,mixed> même forme que la réponse de l'IA (form_type « cv » ou « portfolio ») */
    public static function lire(string $texte, string $type = 'cv'): array
    {
        $texte = self::nettoyer($texte);
        $texte = (string) preg_replace('/^[ \t]*[«©][ \t]+(?!.*»)/mu', '• ', $texte);   // puce mal lue sur une photo
        // période coupée par une colonne étroite : « Janv. 2021 – Déc. » puis « 2024 »
        $texte = (string) preg_replace('/((?:19|20)\d{2}\s*(?:[-–—]|à|au|to)(?:\s*\p{L}{3,10}\.?)?)[ \t]*\R[ \t]*(?=(?:\p{L}{3,10}\.?\s*)?(?:19|20)\d{2})/u', '$1 ', $texte);
        $lignes = array_values(array_filter(array_map(fn ($l) => trim((string) preg_replace(['/[ \x{00A0}]+/u', '/ ?\t[ \t]*/', '/[\s▪]+$/u'], [' ', "\t", ''], $l)), preg_split('/\R/u', $texte) ?: []),
            fn ($l) => $l !== '' && ! preg_match('/^--- .* ---$/', $l)));
        [$tete, $r] = self::rubriques($lignes);
        $cv = self::identite($tete, implode("\n", $lignes));
        // le nom écrit au milieu du texte (colonne lue après une autre) : ce qui suit n'appartient plus à la rubrique d'avant
        $noms = [Texte::normaliser($cv['prenom'] . ' ' . $cv['nom']), Texte::normaliser($cv['nom'] . ' ' . $cv['prenom'])];
        if (strlen($noms[0]) > 4) {
            [$tete, $r] = self::rubriques($lignes, $noms);
        }
        $texteDe = fn (array $l): string => str_replace("\t", ' ', implode(' ', array_map(self::sansPuce(...), $l)));
        $cv['profil'] = mb_substr($texteDe($r['profil']), 0, 2000);
        $cv['objectif'] = mb_substr($texteDe($r['objectif']), 0, 1000);
        $cv['experiences'] = array_map(fn ($b) => ['poste' => $b['titre'], 'entreprise' => $b['lieu'], 'ville' => $b['ville'], 'pays' => $b['pays'], 'date_debut' => $b['debut'],
            'date_fin' => $b['fin'], 'description' => $b['texte'], 'en_cours' => $b['en_cours']], self::blocs($r['experiences']));
        $cv['formations'] = array_map(fn ($b) => ['diplome' => $b['titre'], 'etablissement' => $b['lieu'], 'ville' => $b['ville'], 'pays' => $b['pays'],
            'annee_debut' => substr($b['debut'], -4), 'annee_fin' => substr($b['fin'], -4), 'description' => $b['texte']], self::blocs($r['formations']));
        foreach ($cv['formations'] as &$f) {   // une seule année écrite : celle du diplôme
            if ($f['annee_fin'] === '' || $f['annee_fin'] === $f['annee_debut']) {
                [$f['annee_debut'], $f['annee_fin']] = ['', $f['annee_debut']];
            }
        }
        unset($f);
        $cv['competences'] = self::niveaux($r['competences'], 25);
        $cv['logiciels'] = self::niveaux($r['logiciels'], 20);
        $cv['langues'] = self::langues($r['langues']);
        $cv['certifications'] = array_map(fn ($l) => ['titre' => mb_substr(self::sansPuce($l), 0, 150), 'organisme' => '',
            'annee' => preg_match('/\b((?:19|20)\d{2})\b/', $l, $m) ? $m[1] : ''], array_slice($r['certifications'], 0, 10));
        // « Musique Sport Cinéma » : pastilles lues sur une même ligne
        $cv['centres_interet'] = self::liste(array_map(fn ($l) => preg_match('/^\p{Lu}\p{Ll}+(?: \p{Lu}\p{Ll}+){2,}$/u', $l) ? str_replace(' ', ', ', $l) : $l, $r['centres_interet']), 12);
        $cv['references_pro'] = self::references($r['references_pro']);
        $cv['non_ranges'] = array_values(array_filter([$type !== 'portfolio' && $r['projets'] !== [] ? 'Projets' : '', $r['autres'] !== [] ? 'Autres informations' : '']));
        $cv['realisations'] = array_map(fn ($b) => ['titre' => $b['titre'], 'description' => trim($b['lieu'] . ($b['texte'] !== '' ? "\n" . $b['texte'] : '')), 'lien' => '', 'technologies' => ''], self::blocs($r['projets']));

        return $type === 'portfolio' ? self::portfolio($cv) : $cv;
    }

    /**
     * Le texte est-il rangé EN ENTIER, sans doute possible (D-091) ? Identité, titre et dates trouvés, et 19 mots sur 20 du document
     * présents dans une rubrique : l'IA n'est alors pas appelée. Au moindre doute (colonnes mêlées, rubrique inconnue), elle l'est.
     */
    public static function complet(string $texte): bool
    {
        if (mb_strlen(trim($texte)) < 250 || mb_strlen($texte) > 15000) {
            return false;
        }
        $cv = self::lire($texte);
        foreach (['prenom', 'nom', 'titre', 'email'] as $k) {
            if ($cv[$k] === '') {
                return false;
            }
        }
        foreach ($cv['experiences'] as $e) {
            if ($e['poste'] === '' || $e['entreprise'] === '' || $e['date_debut'] === '' || mb_strlen($e['poste']) > 95 || mb_strlen($e['entreprise']) > 70) {
                return false;
            }
        }
        foreach ($cv['formations'] as $f) {
            if ($f['diplome'] === '' || $f['annee_fin'] === '' || mb_strlen($f['diplome']) > 120) {
                return false;
            }
        }
        if ($cv['formations'] === [] || $cv['competences'] === [] || ($cv['experiences'] === [] && $cv['profil'] === '')) {
            return false;
        }
        $mots = fn (string $t): array => array_filter(explode(' ', Texte::normaliser((string) preg_replace('/^--- .* ---$/mu', ' ', $t))), fn ($m) => strlen($m) > 3);
        $rangs = '';
        array_walk_recursive($cv, function ($v) use (&$rangs): void {
            $rangs .= ' ' . (is_string($v) ? $v : '');
        });
        $noms = implode(' ', array_merge(...array_values(self::RUBRIQUES)));
        $connus = array_flip($mots($rangs . ' ' . $noms));
        $tous = $mots($texte);
        $perdus = array_filter($tous, fn ($m) => ! isset($connus[$m]) && ! isset(self::MOIS[substr($m, 0, 3)]) && ! isset(self::MOIS[substr($m, 0, 4)])
            && ! preg_match('/^(?:aujourd|depuis|present|email|mail|telephone|adresse|whatsapp|courant|interm|debutant|avance|bilingue|maternelle|notions|actual|nativ|fluen|begin|colombia|espana|brasil)/', $m));

        return count($tous) >= 25 && count($perdus) <= 0.05 * count($tous);
    }

    /** Assez d'informations pour remplir un formulaire ? (sinon le message d'erreur de l'IA reste le bon) */
    public static function utile(array $cv): bool
    {
        $trouves = count(array_filter([$cv['prenom'] ?? '', $cv['email'] ?? '', $cv['telephone'] ?? '', $cv['titre'] ?? '', $cv['profil'] ?? $cv['bio'] ?? '']))
            + count($cv['experiences'] ?? []) + count($cv['formations'] ?? []) + (($cv['competences'] ?? []) !== [] ? 1 : 0);

        return $trouves >= 3;
    }

    /** Erreurs de lecture d'une photo, phrases coupées et libellés mis bout à bout sur une même ligne. */
    private static function nettoyer(string $texte): string
    {
        $texte = (string) preg_replace_callback('/((?:19|20)\d{2})(\s*[-–—]\s*)20([67])(\d)\b/u', fn ($m) => (int) $m[1] <= 2010 + (int) $m[4] ? $m[1] . $m[2] . '201' . $m[4] : $m[0], $texte);   // 1 lu 7
        $texte = (string) preg_replace_callback('/\b([ABC])[1Il]\s*[-–\/]\s*([ABC])([12Il])\b/u', fn ($m) => $m[1] . '1-' . $m[2] . ($m[3] === '2' ? '2' : '1'), $texte);   // niveau de langue
        $texte = (string) preg_replace('/ôê|êë/u', 'ê', $texte);   // accent circonflexe lu deux fois (« Hêëvié »)
        // « Naissance : 11/12/2002  Lieu : Hêvié  Genre : Homme » : un libellé par ligne
        $lib = '(?:date de )?naissance|lieu(?: de naissance)?|nationalit[ée]|genre|sexe|situation (?:familiale|matrimoniale)|[âa]ge|t[ée]l(?:[ée]phone)?|e-?mail|adresse|permis';
        $texte = (string) preg_replace_callback('/^.*$/mu', fn ($m) => preg_match_all('/(?<!\p{L})(?:' . $lib . ')\s*:/iu', $m[0]) < 2 ? $m[0]
            : (string) preg_replace('/[\s=~_|•·–—\-]+(?=(?:' . $lib . ')\s*:)/iu', "\n", $m[0]), $texte);

        // parenthèse ouverte sur une ligne et fermée sur la suivante : une seule ligne
        return (string) preg_replace('/^([^\n]{10,140}\([^()\n]*[^()\s])[ \t]*\n(?=[^()\n]{1,120}\))/mu', '$1 ', str_replace("\r", '', $texte));
    }

    /** @return array{0:list<string>,1:array<string,list<string>>} */
    private static function rubriques(array $lignes, array $noms = []): array
    {
        $r = array_fill_keys(array_keys(self::RUBRIQUES), []);
        $tete = [];
        $ici = null;
        $saute = false;
        foreach ($lignes as $num => $l) {
            if ($saute) {
                $saute = false;

                continue;
            }
            // titre coupé par une colonne étroite : « EXPÉRIENCES » puis « PROFESSIONNELLES »
            $deux = isset($lignes[$num + 1]) && mb_strlen($l . $lignes[$num + 1]) < 45 ? Texte::normaliser(self::sansPuce($l) . ' ' . self::sansPuce($lignes[$num + 1])) : '';
            if ($deux !== '' && ! str_contains($l, ':') && in_array($deux, array_merge(...array_values(self::RUBRIQUES)), true)) {
                $l = $deux;
                $saute = true;
            }
            if ($noms !== [] && in_array(Texte::normaliser(self::sansPuce($l)), $noms, true)) {
                $ici = 'ignorer';
                $tete[] = $l;

                continue;
            }
            $avant = $l;
            $suite = '';
            if (preg_match('/^([^:]{3,45})\s*:\s*(.*)$/u', $l, $m) && ! str_starts_with($m[2], '//')) {
                [$avant, $suite] = [$m[1], trim($m[2])];
            }
            $n = Texte::normaliser(self::sansPuce($avant));
            $cle = null;
            foreach (self::RUBRIQUES as $k => $mots) {
                if (in_array($n, $mots, true)) {
                    $cle = $k;
                    break;
                }
            }
            $cle ??= $suite === '' || ! str_contains($n, ' ') ? self::voisine($avant, $n) : null;
            // « Projets personnels » juste sous un poste daté est l'employeur ; « Technologies : PHP » dans un poste ou un projet le décrit
            if (($cle === 'projets' && $ici === 'experiences' && $num > 0 && self::periode($lignes[$num - 1]) !== null)
                || ($cle === 'logiciels' && $suite !== '' && in_array($ici, ['experiences', 'projets'], true) && preg_match('/^(?:technologies|environnement|stack|outils utilises)/', $n) === 1)) {
                $r[$ici][] = $l;

                continue;
            }
            // « Informatique : Word, Excel » à l'intérieur des compétences est une rubrique ; « Résumé des missions » n'en est pas une
            if ($cle === 'libelles') {
                $tete[] = $suite !== '' ? $suite : $l;
                $ici = $suite !== '' ? $ici : 'ignorer';

                continue;
            }
            if ($cle !== null && mb_strlen($avant) <= 45) {
                $ici = $cle;
                if ($suite !== '') {
                    $r[$ici][] = $suite;
                }

                continue;
            }
            $contact = $ici !== 'references_pro' && preg_match('~^(?:[•\-–*]\s*)?(?:\S+@\S+\.\w+|https?://\S+|(?:www|linkedin)\.\S+|\+?\d[\d\s().\-]{7,18}\d)$~u', $l) === 1 && ! preg_match('/^(?:19|20)\d{2}\s*-\s*(?:19|20)\d{2}$/', $l);
            if ($ici === null || $ici === 'ignorer' || $contact) {
                $tete[] = $l;
            } else {
                $r[$ici][] = $l;
            }
        }

        return [$tete, $r];
    }

    /** Titre proche d'une rubrique connue : pluriel, « mes », mot en plus de la même famille, faute de frappe. null au moindre mot étranger. */
    private static function voisine(string $brut, string $n): ?string
    {
        if ($n === '' || mb_strlen($n) > 45 || preg_match('/[\d,;.@]/', rtrim($brut, ' .:')) || preg_match('/^\p{Ll}/u', self::sansPuce($brut))) {
            return null;
        }
        $utiles = array_values(array_diff(explode(' ', $n), ['mes', 'mon', 'ma', 'nos', 'my', 'de', 'des', 'du', 'la', 'le', 'les', 'et', 'en', 'd', 'l', 'and', 'the', 'of', 'a', 'au', 'aux', 'autres', 'principales', 'principaux', 'principale', 'liste', 'y', 'mis', 'e', 'vos', 'votre']));
        if ($utiles === [] || count($utiles) > 5) {
            return null;
        }
        $choix = null;
        foreach (self::FAMILLES as $k => $mots) {
            $mots = explode(' ', $mots);
            $fautes = 0;
            $corriges = [];
            foreach ($utiles as $u) {
                $proche = in_array($u, $mots, true) ? $u : null;
                if ($proche === null && strlen($u) >= 6) {   // une ou deux lettres de travers : « compétance », « expérriences »
                    foreach ($mots as $m) {
                        if (strlen($m) >= 6 && $m[0] === $u[0] && levenshtein($u, $m) <= (strlen($u) >= 9 ? 2 : 1)) {
                            $proche = $m;
                            $fautes++;
                            break;
                        }
                    }
                }
                if ($proche === null) {
                    continue 2;
                }
                $corriges[] = $proche;
            }
            if (preg_match('/\b(?:' . self::PIVOTS[$k] . ')/', implode(' ', $corriges)) === 1 && ($choix === null || $fautes < $choix[1])) {
                $choix = [$k, $fautes];
            }
        }

        return $choix[0] ?? null;
    }

    /** « Portable : 07… », « Courriel : … », « Poste recherché : … » : libellés voisins des champs du formulaire. @return array<string,string> */
    private static function libelles(array $lignes): array
    {
        $noms = [
            'prenom' => 'prenoms?|first name|given name|forename', 'nom' => 'nom|noms|nom de famille|last name|surname|family name|apellidos?',
            'complet' => 'nom et prenoms?|nom prenoms?|prenoms? et nom|noms et prenoms?|full name|name|nombre|nome',
            'titre' => 'poste|poste vise|poste recherche|poste souhaite|emploi recherche|emploi vise|fonction|fonction actuelle|profession|metier|titre|intitule|job title|position|desired position|occupation|cargo',
            'localisation' => 'adresse|adresse actuelle|adresse postale|domicile|lieu de residence|residence|ville|ville de residence|localisation|localite|quartier|address|location|city|direccion|endereco|wohnort|anschrift',
            'telephone' => 'tel|telephone|telephones?|portable|mobile|gsm|cel|cell|cellulaire|numero|numero de telephone|contact|contacts|phone|phone number|appel|telefono|telefone|telefon|handy',
            'nationalite' => 'nationalite|nationality|citoyennete|nacionalidad|nacionalidade',
            'situation' => 'situation|situation matrimoniale|situation familiale|statut matrimonial|etat matrimonial|marital status',
            'lieu_naissance' => 'lieu|lieu de naissance|ne a|nee a|place of birth',
            'genre' => 'sexe|genre|gender|sex',
        ];
        $o = [];
        foreach ($lignes as $l) {
            foreach (preg_split('/\t|\s+[|•]\s+/u', $l) ?: [] as $bout) {
                if (! preg_match('/^\s*(?:[-–—•▪*]\s*)?([^:]{2,32}?)\s*:\s*(\S.{0,110})$/u', $bout, $m) || str_contains($m[2], '://')) {
                    continue;
                }
                $n = Texte::normaliser($m[1]);
                foreach ($noms as $k => $re) {
                    if (! isset($o[$k]) && preg_match('/^(?:' . $re . ')$/', $n) === 1) {
                        $o[$k] = trim($m[2], " \t,;");
                        break;
                    }
                }
            }
        }

        return $o;
    }

    private static function identite(array $tete, string $tout): array
    {
        [$lieux, $tete, $tout] = [$tete, array_map(fn ($l) => str_replace("\t", ' ', $l), $tete), str_replace("\t", ' ', $tout)];
        $o = ['prenom' => '', 'nom' => '', 'titre' => '', 'localisation' => '', 'nationalite' => '', 'date_naissance' => '', 'lieu_naissance' => '', 'genre' => '',
            'situation_matrimoniale' => '', 'email' => '', 'telephone' => '', 'whatsapp' => ''];
        if (preg_match('/[\w.+\-]+@[\w\-]+(?:\.[\w\-]+)+/u', $tout, $m)) {
            $o['email'] = rtrim($m[0], '.');
        }
        $haut = implode("\n", $tete) !== '' ? implode("\n", $tete) : mb_substr($tout, 0, 800);
        if (preg_match('/(?<![\d\/])(?:\+|00)?\d[\d\s().\-]{6,18}\d(?![\d\/])/u', (string) preg_replace('/\b\d{1,2}[\/.\-]\d{1,2}[\/.\-]\d{4}\b/', ' ', $haut), $m)) {
            $o['telephone'] = trim((string) preg_replace('/\s+/', ' ', $m[0]));
        }
        if (preg_match('/whats\s?app\s*:?\s*((?:\+|00)?\d[\d\s.\-]{6,18}\d)/iu', $tout, $m)) {
            $o['whatsapp'] = trim($m[1]);
        }
        if (preg_match('/n[ée](?:\(?e\)?)?\s+le\s+(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})(?:\s+[àa]\s+(\p{Lu}[\p{L}\' \-]{1,40}))?/u', $tout, $m)
            || preg_match('/(?:(?:date de )?naissance|date of birth|d\.?n\.?)\s*:?\s*(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})/iu', $tout, $m)) {
            $o['date_naissance'] = sprintf('%02d/%02d/%s', $m[1], $m[2], $m[3]);
            $o['lieu_naissance'] = trim($m[4] ?? '');
        }
        foreach (['nationalite' => '/nationalit[ée]\s*:?\s*(\p{L}[\p{L} \-]{2,30})/iu'] as $k => $re) {
            if (preg_match($re, $haut, $m)) {
                $o[$k] = trim($m[1]);
            }
        }
        foreach (['celibataire' => 'c[ée]libataire', 'marie' => 'mari[ée]e?', 'divorce' => 'divorc[ée]e?', 'veuf' => 'veuf|veuve'] as $k => $re) {
            if (preg_match('/\b(?:' . $re . ')\b/iu', $haut)) {
                $o['situation_matrimoniale'] = $k;
                break;
            }
        }
        // nom : ligne de 2 à 5 mots, sans chiffre ni signe ; le ou les mots en MAJUSCULES sont le nom.
        // Le titre du poste est parfois écrit AVANT le nom, ou la colonne des contacts passe avant : l'adresse e-mail et le métier départagent.
        $mail = Texte::normaliser((string) preg_replace('/@.*$/', '', $o['email']));
        $sources = array_merge(array_slice($tete, 0, 30), $mail === '' ? [] : array_slice(explode("\n", $tout), 0, 200));
        $choix = null;
        foreach ($sources as $i => $l) {
            $l = self::sansPuce(trim((string) preg_replace('/^(?:nom(?: et pr[ée]noms?)?|name|full name|m\.|mr\.?|mme\.?|mlle\.?)\s*:?\s*/iu', '', $l)));
            if (preg_match('/^(?:curriculum|cv\b|r[ée]sum[ée]\b)/iu', $l) || ! preg_match('/^\p{Lu}[\p{L}\'’.\-]*(?:\s+\p{L}[\p{L}\'’.\-]*){1,4}$/u', $l) || mb_strlen($l) > 50) {
                continue;
            }
            $mots = array_filter(explode(' ', Texte::normaliser($l)), fn ($m) => strlen($m) >= 3);
            $dansMail = count(array_filter($mots, fn ($m) => $mail !== '' && str_contains(str_replace(' ', '', $mail), $m)));
            if ($i >= 6 && $dansMail === 0) {
                continue;
            }
            $note = 4 * min(2, $dansMail) - (self::metier($l) ? 5 : 0) - (Villes::detecter($l) !== null && $dansMail === 0 ? 3 : 0) - min(2, $i / 20);
            if ($choix === null || $note > $choix[0]) {
                $choix = [$note, $i, $l];
            }
        }
        if ($choix !== null && $choix[0] > -3) {
            [, $i, $l] = $choix;
            $mots = preg_split('/\s+/', $l) ?: [];
            $maj = array_values(array_filter($mots, fn ($m) => mb_strlen($m) > 1 && mb_strtoupper($m) === $m));
            if ($maj !== [] && count($maj) < count($mots)) {
                $o['nom'] = implode(' ', $maj);
                $o['prenom'] = implode(' ', array_values(array_diff($mots, $maj)));
            } else {
                $o['prenom'] = mb_convert_case($mots[0], MB_CASE_TITLE);
                $o['nom'] = implode(' ', array_slice($mots, 1));
                // « Traoré Mariam » avec mariam@… ou mariam.traore@… : le nom de famille est écrit en premier
                $rang = fn (string $m): int|false => strpos(str_replace(' ', '', $mail), str_replace(' ', '', Texte::normaliser($m)) ?: '?');
                if (count($mots) === 2 && ($fin = $rang($mots[1])) !== false && (($debut = $rang($mots[0])) === false || $fin < $debut)) {
                    [$o['prenom'], $o['nom']] = [mb_convert_case($mots[1], MB_CASE_TITLE), $mots[0]];
                }
            }
            // titre du poste : ligne voisine (dessous d'abord, puis dessus), courte, sans contact ; un métier reconnu l'emporte
            $titre = fn (string $t): bool => mb_strlen($t) >= 4 && mb_strlen($t) <= 90 && ! preg_match('/[@\d|]|:|https?|n[ée]e? le|[.!?]$/iu', $t) && Villes::detecter($t) === null
                && $t !== $l && ! in_array(Texte::normaliser($t), array_merge(...array_values(self::RUBRIQUES)), true);
            $pres = array_values(array_filter([$sources[$i + 1] ?? '', $sources[$i + 2] ?? '', $sources[$i - 1] ?? ''], $titre));
            $o['titre'] = array_values(array_filter($pres, fn ($t) => self::metier($t)))[0] ?? $pres[0] ?? '';
            if ($o['titre'] !== '' && preg_match('/\s(?:de|du|des|en|et|d[\'’]|of|and|the|da|do)$/iu', $o['titre'])) {   // titre coupé sur deux lignes
                $o['titre'] .= ' ' . ($sources[(int) array_search($o['titre'], $sources, true) + 1] ?? '');
            }
        }
        foreach ($lieux as $l) {
            foreach (preg_split('/\s*[|•·;\t]\s*/u', $l) ?: [] as $bout) {
                if (! str_contains($bout, '@') && ($v = Villes::detecter($bout)) !== null) {
                    $o['localisation'] = $v[0] . ', ' . Pays::nom($v[1]);
                    break 2;
                }
            }
        }
        if ($o['localisation'] === '') {   // quartier ou ville inconnus, mais pays écrit : « Hêvié Tchangbé, Bénin », même à côté du téléphone
            foreach ($lieux as $l) {
                $l = trim((string) preg_replace(['/\S+@\S+/u', '/(?:\+|00)?\d[\d\s().\-]{6,18}\d/u'], ' ', $l), " \t|•·,;-");
                if (preg_match('/^\p{Lu}[\p{L}\'’ \-]{2,40},\s*(\p{L}[\p{L}\'’ \-]{2,30})$/u', $l, $m) && Pays::code($m[1], false) !== '') {
                    $o['localisation'] = $l;
                    break;
                }
            }
        }
        $o['titre'] = self::casse($o['titre']);
        $res = fn (string $re) => preg_match($re, $tout, $m) ? $m[0] : '';
        // libellés écrits en toutes lettres : ils l'emportent sur les déductions
        $lib = self::libelles($lieux);
        $mot = fn (string $v): bool => preg_match('/^\p{L}[\p{L}\'’. \-]{0,60}$/u', $v) === 1;
        if ($mot($lib['nom'] ?? '') && $mot($lib['prenom'] ?? '')) {
            [$o['nom'], $o['prenom']] = [$lib['nom'], $lib['prenom']];
        } elseif ($mot($entier = $lib['complet'] ?? (isset($lib['prenom']) ? '' : $lib['nom'] ?? '')) && str_contains($entier, ' ')) {
            $m = preg_split('/\s+/', $entier) ?: [];
            $maj = array_values(array_filter($m, fn ($x) => mb_strlen($x) > 1 && mb_strtoupper($x) === $x));
            [$o['nom'], $o['prenom']] = $maj !== [] && count($maj) < count($m) ? [implode(' ', $maj), implode(' ', array_values(array_diff($m, $maj)))] : [implode(' ', array_slice($m, 1)), $m[0]];
        }
        if (($lib['titre'] ?? '') !== '' && mb_strlen($lib['titre']) <= 90) {
            $o['titre'] = $lib['titre'];
        }
        if (($lib['localisation'] ?? '') !== '' && ! str_contains($lib['localisation'], '@')) {
            $v = Villes::detecter($lib['localisation']);
            $o['localisation'] = $v !== null ? $v[0] . ', ' . Pays::nom($v[1]) : $lib['localisation'];
        }
        if (preg_match('/(?:\+|00)?\d[\d\s().\-]{6,18}\d/', $lib['telephone'] ?? '', $m)) {
            $o['telephone'] = trim((string) preg_replace('/\s+/', ' ', $m[0]));
        }
        foreach (['nationalite', 'lieu_naissance'] as $k) {
            if ($o[$k] === '' && $mot($lib[$k] ?? '')) {
                $o[$k] = $lib[$k];
            }
        }
        if (preg_match('/^(?:(f|femme|feminin|female|woman)|(m|h|homme|masculin|male|man))$/', Texte::normaliser($lib['genre'] ?? ''), $m)) {
            $o['genre'] = $m[1] !== '' ? 'femme' : 'homme';
        }
        $o['reseaux'] = ['linkedin' => $res('#(?:https?://)?(?:[a-z]{2,3}\.)?linkedin\.com/in/[\w%\-]+#iu'), 'github' => $res('#(?:https?://)?github\.com/[\w\-]+#iu'), 'portfolio' => ''];

        return $o;
    }

    /**
     * Postes ou diplômes d'une rubrique : une ligne datée (ou courte, sans puce) ouvre un bloc, les lignes à puce le décrivent.
     *
     * @return list<array{titre:string,lieu:string,ville:string,pays:string,debut:string,fin:string,en_cours:bool,texte:string}>
     */
    private static function blocs(array $lignes): array
    {
        // date seule sous un titre trop long, quand les autres dates sont au bout de leur titre : remise à sa place
        $avec = array_filter($lignes, fn ($l) => ($d = self::periode($l)) !== null && $d['reste'] !== '');
        if (count($avec) >= 2) {
            foreach ($lignes as $i => $l) {
                if ($i > 0 && isset($lignes[$i - 1]) && ($d = self::periode($l)) !== null && $d['reste'] === '' && self::periode($lignes[$i - 1]) === null) {
                    $lignes[$i - 1] .= ' ' . $l;
                    unset($lignes[$i]);
                }
            }
            $lignes = array_values($lignes);
        }
        $out = [];
        $b = null;
        $fermer = function () use (&$out, &$b): void {
            if ($b !== null && ($b['tete'] !== [] || $b['desc'] !== [])) {
                $out[] = $b;
            }
            $b = null;
        };
        // liste sans puce : la place de la première date (1re, 2e ou 3e ligne) dit où commence chaque bloc ; les lignes suivantes décrivent
        $puces = array_filter($lignes, fn ($l) => preg_match('/^\s*(?:[-–—•▪●◦*✓➢➤»]|\d+[.)])\s+/u', $l) === 1);
        $datees = array_keys(array_filter($lignes, fn ($l) => self::periode($l) !== null));
        $debuts = [];
        if ($puces === [] && isset($datees[0]) && $datees[0] <= 2) {
            foreach ($datees as $k => $d) {
                $debuts[$k === 0 || $d - $datees[0] <= $datees[$k - 1] ? ($k === 0 ? 0 : $d) : $d - $datees[0]] = $d;
            }
        }
        foreach ($lignes as $num => $l) {
            $puce = preg_match('/^\s*(?:[-–—•▪●◦*✓➢➤»·]|\d+[.)])\s+/u', $l) === 1;
            $date = self::periode($l);
            $sans = self::sansPuce($date !== null ? $date['reste'] : $l);
            if ($debuts !== []) {
                if (isset($debuts[$num])) {
                    $fermer();
                    $b = ['tete' => [], 'date' => null, 'desc' => [], 'fin' => $debuts[$num]];
                }
                $b['date'] ??= $date;
                if ($sans !== '') {
                    $n = count(array_filter($b['tete'], fn ($x) => ! str_starts_with($x, '·')));
                    $ou = $num <= $b['fin'] || str_starts_with($l, '·') || $n < 2 && ! preg_match('/[.;]$/u', $sans) ? 'tete' : 'desc';
                    $der = count($b['desc']) - 1;
                    if ($ou === 'desc' && $der >= 0 && (preg_match('/^\p{Ll}/u', $sans) || preg_match('/[,:]$/u', $b['desc'][$der]))) {   // phrase coupée par la largeur de la page
                        $b['desc'][$der] .= ' ' . $sans;
                    } else {
                        $b[$ou][] = str_starts_with($l, '·') ? $l : $sans;
                    }
                }

                continue;
            }
            if (! $puce || $date !== null) {
                $phrase = ! $date && (mb_strlen($l) > 95 || preg_match('/[.;]$/u', $l) || preg_match('/^\p{Ll}/u', $l));
                if ($phrase && $b !== null) {
                    $b['desc'][] = $sans;

                    continue;
                }
                // nouveau bloc : une autre date, ou un titre après une description
                if ($b === null || $b['desc'] !== [] || ($date !== null && $b['date'] !== null) || count($b['tete']) >= 3) {
                    $fermer();
                    $b = ['tete' => [], 'date' => null, 'desc' => []];
                }
                $b['date'] = $date ?? $b['date'];
                if ($sans !== '') {
                    $b['tete'][] = $sans;
                }

                continue;
            }
            $b ??= ['tete' => [], 'date' => null, 'desc' => []];
            $b['desc'][] = $sans;
        }
        $fermer();

        return array_map(function (array $b): array {
            $parts = [];
            // « Développeur - Application de gestion » puis une ligne qui nomme l'employeur ou l'école : le tiret fait partie du titre
            if (count($b['tete']) === 2 && preg_match('/\s[–—\-]\s/u', $b['tete'][0])
                && (! self::etablissement($b['tete'][0]) && self::etablissement($b['tete'][1]) || preg_match('/^(?:projets? personnels?|freelance|independante?|auto entrepreneu(?:r|se)|a mon compte|benevolat)$/', Texte::normaliser($b['tete'][1])))) {
                [$parts, $b['tete']] = [array_map(self::net(...), $b['tete']), []];
            }
            foreach ($b['tete'] as $t) {
                foreach (preg_split('/\s+[–—|\-]\s+(?![^()]*\))|\s*\|\s*|,\s+(?![^()]*\))|\s{3,}|\t|\s+(?:chez|at)\s+|\s*[•·]\s*/u', $t) ?: [] as $p) {
                    $p = self::net($p);
                    if ($p !== '') {
                        $parts[] = $p;
                    }
                }
            }
            $ville = $pays = '';
            foreach ($parts as $i => $p) {
                if ($i >= 1 && mb_strlen($p) <= 30 && ($v = Villes::detecter($p)) !== null && Texte::normaliser($v[0]) === Texte::normaliser($p)) {
                    [$ville, $pays] = [$v[0], Pays::nom($v[1])];
                    unset($parts[$i]);
                    break;
                }
            }
            $parts = array_values(array_filter($parts, fn ($p) => $pays === '' || Texte::normaliser($p) !== Texte::normaliser($pays)));

            // entreprise ou école écrite avant le poste ou le diplôme : remises à leur place
            if (isset($parts[1]) && ! self::metier($parts[0]) && ! self::diplome($parts[0]) && (self::metier($parts[1]) || self::diplome($parts[1]) || self::etablissement($parts[0]))
                && ! self::etablissement($parts[1])) {
                [$parts[0], $parts[1]] = [$parts[1], $parts[0]];
            }

            return ['titre' => mb_substr($parts[0] ?? '', 0, 150), 'lieu' => mb_substr($parts[1] ?? '', 0, 150), 'ville' => $ville, 'pays' => $pays,
                'debut' => $b['date']['debut'] ?? '', 'fin' => $b['date']['fin'] ?? '', 'en_cours' => $b['date']['en_cours'] ?? false,
                'texte' => mb_substr(implode("\n", array_merge(array_slice($parts, 2), $b['desc'])), 0, 2000)];
        }, array_slice($out, 0, 15));
    }

    /** Commence par un nom de métier courant ? (français, anglais, espagnol, portugais, allemand) */
    private static function metier(string $t): bool
    {
        return preg_match('/^(?:(?:jeune|chef|cheffe|senior|junior|lead|head|premier|premiere|aide|sous|adjoint|adjointe|futur|future|stagiaire|apprenti|apprentie|freelance)\b\s*)*'
            . '(?:chef|cheffe|stagiaire|apprenti|apprentie|aide|adjointe?|responsable|assistante?|secretaire|comptable|directeur|directrice|gerante?|manager|ingenieure?|technicien(?:ne)?|agente?|charge|chargee|conseill(?:er|ere)'
            . '|consultante?|developpeu(?:r|se)|designer|graphiste|infographiste|community|chauffeur|conducteur|conductrice|livreur|vendeu(?:r|se)|caissi(?:er|ere)|commercial|commerciale|serveu(?:r|se)|cuisini(?:er|ere)|barman|reception(?:niste)?'
            . '|hotesse|infirmi(?:er|ere)|medecin|sage femme|pharmacien(?:ne)?|aide soignante?|enseignante?|professeure?|instituteur|institutrice|formateur|formatrice|animateur|animatrice|educateur|educatrice|journaliste|redacteur|redactrice'
            . '|traducteur|traductrice|juriste|avocate?|notaire|auditeur|auditrice|controleu(?:r|se)|analyste|data|administrateur|administratrice|coordinateur|coordinatrice|coordonnateur|superviseu(?:r|se)|magasini(?:er|ere)|cariste|manutentionnaire|logisticien(?:ne)?'
            . '|macon|plombier|electricien(?:ne)?|soudeu(?:r|se)|menuisier|peintre|carreleur|mecanicien(?:ne)?|couturi(?:er|ere)|coiffeu(?:r|se)|estheticienne|gardien(?:ne)?|vigile|securite|nounou|femme de|valet|ouvri(?:er|ere)|operateur|operatrice|architecte|geometre|topographe|agronome'
            . '|acheteu(?:r|se)|recruteu(?:r|se)|gestionnaire|tresori(?:er|ere)|economiste|statisticien(?:ne)?|photographe|videaste|monteu(?:r|se)|webmaster|chercheu(?:r|se)|benevole|volontaire|product|project|software|web|full stack|frontend|backend'
            . '|accountant|engineer|teacher|nurse|driver|sales|marketing|officer|executive|supervisor|cashier|waiter|waitress|cook|cleaner|clerk|receptionist|intern|trainee|developer|analyst|specialist|coordinator|administrator|warehouse|customer|human resources'
            . '|contador|contadora|ingeniero|ingeniera|engenheiro|engenheira|desarrollador|vendedor|vendedora|profesora?|professora|enfermer[ao]|conductor|motorista|asistente|assistente|auxiliar|gerente|cocinero|camarero'
            . '|krankenpfleger(?:in)?|verkaufer(?:in)?|fahrer(?:in)?|lehrer(?:in)?|buchhalter(?:in)?|koch|kochin|entwickler(?:in)?|techniker(?:in)?)\b/', Texte::normaliser($t)) === 1;
    }

    private static function etablissement(string $t): bool
    {
        return preg_match('/\b(?:sarl|sarlu|sas|sasu|suarl|gie|ltd|limited|inc|llc|gmbh|plc|corp|company|group|groupe|holding|banque|bank|societe|compagnie|entreprise|entreprises|ets|etablissements?|cabinet|agence|clinique|hopital|hospital|centre|ministere|mairie|ong|association'
            . '|universite|university|universidad|universidade|institut|institute|instituto|ecole|school|college|lycee|faculte|isep|club|academie|complexe|college|ceg|hotel|restaurant|pharmacie|laboratoire|supermarche|transports?|industries|klinik|schule|startup|boutique)\b/', Texte::normaliser($t)) === 1;
    }

    private static function diplome(string $t): bool
    {
        return preg_match('/^(?:master|licence|bts|dut|bachelor|baccalaureat|bac|bepc|cap|bep|brevet|doctorat|phd|ingenieur|diplome|diploma|certificat|certificate|maitrise|deug|dea|dess|mba|bt|cfa|cqp|hnd|degree|bsc|ba|msc|ma|licenciatura|grado|mestrado|ensino|tecnico|formation|permis|ausbildung|abitur|laurea)\b/', Texte::normaliser($t)) === 1;
    }

    /** « janvier 2021 à aujourd'hui », « 03/2018 – 12/2020 », « 2017 », « depuis 2019 ». @return array{debut:string,fin:string,en_cours:bool,reste:string}|null */
    private static function periode(string $l): ?array
    {
        $sep = '\s*(?:[-–—]|à|au|to|until|jusqu[\'’]?\s?(?:à|au)?|al?|até)\s*';
        if (preg_match('/[(\[]?\s*(?:de|du|depuis|from|desde|since)?\s*(' . self::JOUR . ')(?:' . $sep . '(' . self::JOUR . '|' . self::PRESENT . '))?\s*[)\]]?/iu', $l, $m, PREG_OFFSET_CAPTURE)) {
            $fin = $m[2][0] ?? '';
            $cours = ($fin !== '' && ! preg_match('/\d{4}/', $fin)) || ($fin === '' && preg_match('/\b(?:depuis|since|desde)\b/iu', $m[0][0]) === 1);
            $reste = substr($l, 0, (int) $m[0][1]) . ' ' . substr($l, (int) $m[0][1] + strlen($m[0][0]));

            return ['debut' => self::mois($m[1][0]), 'fin' => $cours || $fin === '' ? '' : self::mois($fin), 'en_cours' => $cours, 'reste' => self::net($reste)];
        }

        return null;
    }

    private static function mois(string $d): string
    {
        preg_match('/(?:19|20)\d{2}/', $d, $a);
        if (preg_match('/(\d{1,2})\s*[\/.\-]\s*(?:19|20)\d{2}/', $d, $m) && (int) $m[1] >= 1 && (int) $m[1] <= 12) {
            return sprintf('%02d/%s', $m[1], $a[0]);
        }
        $n = Texte::normaliser((string) preg_replace('/\d/', ' ', $d));
        foreach (['juil' => 7, 'juin' => 6] + self::MOIS as $k => $v) {
            if ($n !== '' && str_starts_with($n, (string) $k)) {
                return sprintf('%02d/%s', $v, $a[0]);
            }
        }

        return $a[0];
    }

    /** Signes autour d'un titre retirés ; une parenthèse n'est retirée que si l'autre manque : « Brevet (BEPC) » reste entier. */
    private static function net(string $t): string
    {
        $t = (string) preg_replace('/^[\s,;:.\-–—|)]+|[\s,;:.\-–—|(]+$/u', '', $t);
        $t = preg_match('/^\(([^()]*)\)?$/u', $t, $m) ? $m[1] : $t;
        $d = substr_count($t, '(') - substr_count($t, ')');

        return trim($d < 0 ? (string) preg_replace('/\)(?=[^)]*$)/u', '', $t) : ($d > 0 ? (string) preg_replace('/^(.*)\(/us', '$1', $t) : $t));
    }

    /** « DÉVELOPPEUR WEB JUNIOR » → « Développeur Web Junior » ; les sigles restent. */
    private static function casse(string $t): string
    {
        if (mb_strlen($t) < 12 || mb_strtoupper($t) !== $t || ! str_contains($t, ' ')) {
            return $t;
        }

        return (string) preg_replace_callback('/\p{L}+/u', fn ($m) => preg_match('/^(?:DE|DU|DES|ET|EN|LA|LE|LES|AU|AUX|D|L|OF|AND)$/u', $m[0]) ? mb_strtolower($m[0])
            : (mb_strlen($m[0]) <= 3 && $m[0] !== 'WEB' ? $m[0] : mb_convert_case($m[0], MB_CASE_TITLE)), $t);
    }

    /** Compétences avec leur niveau quand le document le donne (« PHP 80 % », ou « 80 % » sur la ligne suivante). @return list<array{nom:string,niveau:int}> */
    private static function niveaux(array $lignes, int $max): array
    {
        $out = [];
        foreach ($lignes as $l) {
            foreach (preg_split('/\s*[,;•|\t]\s*/u', (string) preg_replace('/(\d\s?%)\s+(?=\p{L})/u', '$1, ', self::sansPuce($l))) ?: [] as $x) {
                if (preg_match('/^(.{2,60}?)??\s*[(:–—\-]?\s*(\d{1,3})\s?%\)?$/u', trim($x), $m)) {
                    $nom = trim($m[1] ?? '', " \t.:-–—");
                    if ($nom === '' && $out !== []) {
                        $out[array_key_last($out)]['niveau'] = min(100, (int) $m[2]);
                    } elseif ($nom !== '') {
                        $out[mb_strtolower($nom)] = ['nom' => $nom, 'niveau' => min(100, (int) $m[2])];
                    }

                    continue;
                }
                foreach (self::liste([$x], 25) as $nom) {
                    $out[mb_strtolower($nom)] ??= ['nom' => $nom, 'niveau' => 75];
                }
            }
        }

        return array_slice(array_values($out), 0, $max);
    }

    /** @return list<string> */
    private static function liste(array $lignes, int $max): array
    {
        $out = [];
        foreach ($lignes as $l) {
            $l = (string) preg_replace('/^[^:,]{3,30}:\s*/u', '', self::sansPuce($l));   // « Bureautique : Word, Excel »
            foreach (preg_split('/\s*[,;•|\/]\s*|\s+[-–—]\s+|\t|\s{3,}/u', $l) ?: [] as $x) {
                $x = trim((string) preg_replace('/^[▪•\s]+|[▪•\s]+$/u', '', $x), " \t.:-–—");
                if (mb_strlen($x) >= 2 && mb_strlen($x) <= 60) {
                    $out[mb_strtolower($x)] ??= $x;
                }
            }
        }

        return array_slice(array_values($out), 0, $max);
    }

    /** @return list<array{nom:string,niveau:string}> */
    private static function langues(array $lignes): array
    {
        $niveaux = ['Langue maternelle' => 'maternelle|native|natif|mother tongue|nativo|muttersprache|madrelingua', 'Bilingue' => 'bilingue|bilingual', 'Courant' => 'courant|couramment|fluent|avance|c1|c2|fluido|fluente|fliessend|verhandlungssicher|parle lu ecrit|lu parle ecrit',
            'Intermédiaire' => 'intermediaire|intermediate|moyen|b1|b2|bon|intermedio|professionnel|gut', 'Débutant' => 'debutant|notions|beginner|basic|basique|elementaire|a1|a2|scolaire|basico'];
        $out = [];
        foreach ($lignes as $l) {
            foreach (preg_split('/\s*[,;•|]\s*(?![^(]*\))/u', str_replace("\t", ' ', self::sansPuce($l))) ?: [] as $x) {
                $n = Texte::normaliser($x);
                $niv = '';
                foreach ($niveaux as $k => $re) {
                    if (preg_match('/\b(?:' . $re . ')\b/', $n)) {
                        $niv = $k;
                        break;
                    }
                }
                $nom = trim((string) preg_replace('/\s*[(:–—\-].*$/u', '', $x));
                $nom = trim((string) preg_replace('/\s+(?:langue\s+)?(?:maternelle|courant|bilingue|interm[ée]diaire|d[ée]butant|avanc[ée]|fluent|native?|natif|basic|muttersprache|flie(?:ß|ss)end|gut|notions|scolaire|[abc][12]\b).*$/iu', '', $nom));
                if (preg_match('/^\p{L}[\p{L} \'’]{2,24}$/u', $nom)) {
                    $out[mb_strtolower($nom)] = ['nom' => mb_strtoupper(mb_substr($nom, 0, 1)) . mb_substr($nom, 1), 'niveau' => $niv];
                }
            }
        }

        return array_slice(array_values($out), 0, 10);
    }

    private static function references(array $lignes): array
    {
        $out = [];
        foreach (array_slice($lignes, 0, 8) as $l) {
            $l = self::sansPuce($l);
            $mail = preg_match('/[\w.+\-]+@[\w\-]+(?:\.[\w\-]+)+/u', $l, $m) ? $m[0] : '';
            $tel = preg_match('/(?:\+|00)?\d[\d\s.\-]{6,18}\d/', $l, $m) ? trim($m[0]) : '';
            $p = array_values(array_filter(array_map(fn ($x) => trim($x, ' ,;:-–—'), preg_split('/,\s+|\s+[-–—|]\s+/u', trim(str_replace([$mail, $tel], '', $l))) ?: [])));
            if (($p[0] ?? '') !== '' && mb_strlen($p[0]) <= 60 && ($mail !== '' || $tel !== '' || count($p) >= 2)) {
                $out[] = ['nom' => $p[0], 'poste' => $p[1] ?? '', 'entreprise' => $p[2] ?? '', 'telephone' => $tel, 'email' => $mail];
            }
        }

        return $out;
    }

    private static function sansPuce(string $l): string
    {
        return trim((string) preg_replace('/^\s*(?:[-–—•▪●◦*✓➢➤»·]|\d+[.)])\s+/u', '', $l));
    }

    private static function portfolio(array $cv): array
    {
        // « projets personnels » présentés comme des postes : dans un portfolio, ce sont des projets
        $perso = array_filter($cv['experiences'], fn ($e) => preg_match('/^projets? (?:personnels?|academiques?|scolaires?|etudiants?)$/', Texte::normaliser($e['entreprise'])) === 1);
        $cv['experiences'] = array_values(array_diff_key($cv['experiences'], $perso));
        foreach ($perso as $e) {
            $techno = preg_match('/\bTechnologies\s*:\s*(.{2,200}?)\.?\s*$/su', $e['description'], $m) ? $m[1] : '';
            $cv['realisations'][] = ['titre' => (string) preg_replace('/^.{3,60}?\s[–—\-]\s(?=.{4})/u', '', $e['poste']), 'lien' => '', 'technologies' => $techno,
                'description' => $techno === '' ? $e['description'] : trim((string) preg_replace('/\s*\bTechnologies\s*:.*$/su', '', $e['description']))];
        }

        return ['prenom' => $cv['prenom'], 'nom' => $cv['nom'], 'titre' => $cv['titre'], 'localisation' => $cv['localisation'], 'bio' => $cv['profil'], 'email' => $cv['email'],
            'telephone' => $cv['telephone'], 'whatsapp' => $cv['whatsapp'], 'facebook' => '', 'instagram' => '', 'linkedin' => $cv['reseaux']['linkedin'],
            'competences' => array_column($cv['competences'], 'nom'), 'langues' => array_column($cv['langues'], 'nom'),
            'experiences' => array_map(fn ($e) => ['lieu' => $e['entreprise'], 'date_debut' => '', 'date_fin' => '', 'duree' => trim($e['date_debut'] . ($e['date_fin'] !== '' ? ' - ' . $e['date_fin'] : ''))], $cv['experiences']),
            'formations' => array_map(fn ($f) => ['filiere' => $f['diplome'], 'ecole' => $f['etablissement'], 'annee' => $f['annee_debut'] === $f['annee_fin'] ? $f['annee_fin'] : trim($f['annee_debut'] . ($f['annee_debut'] !== '' && $f['annee_fin'] !== '' ? '–' : '') . $f['annee_fin'])], $cv['formations']),
            'projets' => array_values(array_filter($cv['realisations'], fn ($p) => $p['titre'] !== ''))];
    }
}
