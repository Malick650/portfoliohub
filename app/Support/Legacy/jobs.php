<?php
// ============================================================
// config/jobs.php — Offres d'emploi
//  1) Tables (créées à la volée, comme le reste du projet)
//  2) Normalisation de texte + dictionnaires (métiers, compétences)
//  3) Profil unifié (CV + portfolios) -> score sur 100 par offre
//  4) Conseils d'amélioration du profil
//  5) Import RSS/Atom (sources ajoutées par l'admin)
// ============================================================

if (defined('JOBS_LIB_LOADED')) return;
define('JOBS_LIB_LOADED', true);

// Poids des critères (total = 100)
const JOBS_WEIGHTS = [
    'poste'       => 30,
    'competences' => 30,
    'preuves'     => 10,
    'lieu'        => 10,
    'etudes'      => 8,
    'experience'  => 7,
    'langues'     => 5,
];
const JOBS_MIN_SCORE_RECO = 35;   // seuil d'affichage des offres « recommandées »
const JOBS_GOOD_SCORE     = 70;   // seuil « très bon match »

const JOBS_CONTRATS = ['CDI', 'CDD', 'Stage', 'Alternance', 'Freelance', 'Consultance', 'Concours', 'Autre'];
const JOBS_NIVEAUX  = [
    0 => 'Aucun diplôme exigé',
    1 => 'BEPC / CAP',
    2 => 'BAC',
    3 => 'BAC+2 (BTS, DUT)',
    4 => 'BAC+3 (Licence)',
    5 => 'BAC+5 (Master, Ingénieur)',
    6 => 'Doctorat',
];

// ------------------------------------------------------------
// 1) TABLES
// ------------------------------------------------------------
function jobsEnsureTables($pdo = null): void
{
    // Tables créées par les migrations Laravel (job_sources, job_offers, job_user_actions, job_import_log).
}

// ------------------------------------------------------------
// 2) NORMALISATION
// ------------------------------------------------------------
function jobsAscii(string $s): string
{
    $s = mb_strtolower($s, 'UTF-8');
    return strtr($s, [
        'à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ã'=>'a','å'=>'a',
        'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
        'î'=>'i','ï'=>'i','í'=>'i','ì'=>'i',
        'ô'=>'o','ö'=>'o','ó'=>'o','ò'=>'o','õ'=>'o',
        'ù'=>'u','û'=>'u','ü'=>'u','ú'=>'u',
        'ç'=>'c','ñ'=>'n','œ'=>'oe','æ'=>'ae','’'=>"'",'‘'=>"'",
    ]);
}

/** Texte en minuscules, sans accents, mots séparés par un seul espace. */
function jobsNorm(?string $s): string
{
    if ($s === null || $s === '') return '';
    $s = jobsAscii($s);
    $s = str_replace(['c++', 'c#', '.net', 'node.js', 'next.js', 'vue.js', 'react.js', 'express.js', 'nuxt.js'],
                     ['cplusplus', 'csharp', 'dotnet', 'nodejs', 'nextjs', 'vuejs', 'reactjs', 'expressjs', 'nuxtjs'], $s);
    $s = preg_replace('/[^a-z0-9\s]/', ' ', $s);
    return trim(preg_replace('/\s+/', ' ', $s));
}

function jobsStopwords(): array
{
    static $sw = null;
    if ($sw === null) {
        $sw = array_flip(explode(' ',
            'le la les un une des de du d l et ou en au aux a pour par sur dans avec sans chez the of and or to in for at on h f hf poste offre recrute recrutement recherche cherche'));
    }
    return $sw;
}

function jobsTokens(string $norm): array
{
    $sw = jobsStopwords();
    $out = [];
    foreach (explode(' ', $norm) as $t) {
        if ($t === '' || strlen($t) < 2 || isset($sw[$t])) continue;
        $out[$t] = true;
    }
    return array_keys($out);
}

/** La phrase (déjà normalisée) apparaît-elle comme suite de mots entière dans le texte (normalisé) ? */
function jobsHasPhrase(string $haystackNorm, string $phraseNorm): bool
{
    if ($phraseNorm === '' || $haystackNorm === '') return false;
    return strpos(' ' . $haystackNorm . ' ', ' ' . $phraseNorm . ' ') !== false;
}

function jobsDice(array $a, array $b): float
{
    if (!$a || !$b) return 0.0;
    $inter = count(array_intersect($a, $b));
    return (2.0 * $inter) / (count($a) + count($b));
}

// ---- Familles de métiers (synonymes d'intitulés) ----
function jobsRoleFamilies(): array
{
    static $f = null;
    if ($f !== null) return $f;
    $raw = [
        'dev_web'      => ['developpeur web', 'programmeur web', 'web developer', 'ingenieur web', 'developpeur php', 'developpeur full stack', 'developpeur fullstack', 'developpeur backend', 'developpeur back end', 'developpeur frontend', 'developpeur front end', 'integrateur web', 'webmaster', 'developpeur laravel', 'developpeur javascript', 'developpeur wordpress', 'full stack developer', 'software developer', 'developpeur logiciel', 'developpeur informatique', 'developpeur'],
        'dev_mobile'   => ['developpeur mobile', 'developpeur android', 'developpeur ios', 'developpeur flutter', 'mobile developer', 'developpeur react native'],
        'design_ui'    => ['ui ux', 'designer ui', 'designer ux', 'ux designer', 'ui designer', 'product designer', 'web designer', 'webdesigner'],
        'design_graph' => ['graphiste', 'designer graphique', 'infographiste', 'graphic designer', 'directeur artistique', 'motion designer', 'maquettiste', 'pao'],
        'video'        => ['monteur video', 'videaste', 'cameraman', 'realisateur video', 'video editor', 'photographe', 'photographe videaste', 'motion'],
        'community'    => ['community manager', 'gestionnaire de communaute', 'social media manager', 'charge de communaute', 'animateur reseaux sociaux'],
        'marketing'    => ['marketing digital', 'charge de marketing', 'responsable marketing', 'digital marketer', 'growth', 'chef de produit', 'traffic manager', 'charge de marketing digital', 'assistant marketing', 'seo', 'content manager'],
        'communication'=> ['charge de communication', 'responsable communication', 'communication officer', 'attache de presse', 'chargee de communication', 'assistant communication'],
        'redaction'    => ['redacteur', 'journaliste', 'copywriter', 'redacteur web', 'content writer', 'traducteur', 'correcteur'],
        'compta'       => ['comptable', 'assistant comptable', 'aide comptable', 'accountant', 'chef comptable', 'controleur de gestion', 'agent comptable', 'caissier comptable', 'comptabilite'],
        'finance'      => ['analyste financier', 'charge de finance', 'responsable financier', 'daf', 'tresorier', 'auditeur', 'audit', 'financial analyst', 'credit analyst', 'charge de credit', 'agent de credit', 'microfinance'],
        'admin'        => ['assistant administratif', 'secretaire', 'secretaire de direction', 'assistant de direction', 'office manager', 'agent administratif', 'administrative assistant', 'secretaire comptable', 'assistante administrative', 'receptionniste', 'agent d accueil', 'standardiste'],
        'saisie'       => ['agent de saisie', 'operateur de saisie', 'data entry', 'saisie de donnees'],
        'commercial'   => ['commercial', 'agent commercial', 'charge de clientele', 'conseiller commercial', 'delegue commercial', 'responsable commercial', 'sales', 'business developer', 'vendeur', 'attache commercial', 'chef de vente', 'technico commercial', 'representant commercial', 'promoteur des ventes', 'conseiller de vente', 'chargee de clientele', 'relation client', 'service client', 'customer service', 'teleconseiller', 'chargé de clientele'],
        'rh'           => ['ressources humaines', 'charge de recrutement', 'responsable rh', 'assistant rh', 'gestionnaire de paie', 'drh', 'charge des ressources humaines', 'human resources', 'recruteur'],
        'logistique'   => ['logisticien', 'responsable logistique', 'gestionnaire de stock', 'magasinier', 'charge de logistique', 'approvisionneur', 'supply chain', 'agent logistique', 'transit', 'declarant en douane', 'agent de transit'],
        'projet'       => ['chef de projet', 'project manager', 'coordinateur de projet', 'charge de projet', 'responsable de projet', 'project officer', 'program officer', 'charge de programme', 'coordonnateur', 'coordinateur', 'responsable de programme', 'assistant de projet', 'gestionnaire de projet', 'chef de mission'],
        'suivi_eval'   => ['suivi evaluation', 'suivi et evaluation', 'responsable suivi evaluation', 'monitoring evaluation', 'charge du suivi evaluation', 'meal officer', 'charge de suivi'],
        'data'         => ['data analyst', 'analyste de donnees', 'data scientist', 'business intelligence', 'bi analyst', 'data engineer', 'statisticien', 'analyste statisticien', 'data manager', 'gestionnaire de donnees', 'ingenieur data', 'charge d etudes statistiques'],
        'reseau'       => ['technicien reseau', 'ingenieur reseau', 'administrateur reseau', 'network engineer', 'technicien telecom', 'ingenieur telecom', 'technicien informatique', 'technicien support', 'support informatique', 'helpdesk', 'technicien maintenance informatique', 'administrateur systeme', 'sysadmin', 'devops', 'ingenieur systeme', 'it support', 'technicien it', 'responsable informatique', 'charge de securite informatique', 'cybersecurite'],
        'genie_civil'  => ['ingenieur genie civil', 'ingenieur btp', 'conducteur de travaux', 'technicien genie civil', 'chef de chantier', 'ingenieur travaux', 'technicien btp', 'topographe', 'metreur', 'architecte', 'dessinateur projeteur', 'dessinateur', 'ingenieur batiment'],
        'electro'      => ['electricien', 'technicien electricien', 'electrotechnicien', 'technicien electrique', 'ingenieur electricien', 'electromecanicien', 'technicien maintenance', 'mecanicien', 'frigoriste', 'plombier', 'soudeur', 'technicien de maintenance industrielle', 'ingenieur electrique', 'technicien en electricite', 'technicien solaire', 'installateur solaire', 'technicien energie'],
        'sante'        => ['infirmier', 'infirmiere', 'sage femme', 'medecin', 'pharmacien', 'technicien de laboratoire', 'laborantin', 'aide soignant', 'agent de sante', 'assistant medical', 'preparateur en pharmacie', 'technicien de sante', 'major', 'kinesitherapeute', 'dentiste', 'biologiste'],
        'enseignement' => ['enseignant', 'professeur', 'instituteur', 'formateur', 'tuteur', 'maitre', 'educateur', 'animateur', 'moniteur', 'chargé de cours', 'charge de cours', 'trainer', 'enseignant chercheur', 'repetiteur'],
        'juridique'    => ['juriste', 'assistant juridique', 'avocat', 'conseiller juridique', 'responsable juridique', 'legal officer', 'clerc', 'notaire', 'huissier', 'charge du contentieux', 'paralegal'],
        'agri'         => ['agronome', 'ingenieur agronome', 'technicien agricole', 'technicien superieur en agriculture', 'conseiller agricole', 'agent de vulgarisation', 'ingenieur agricole', 'animateur agricole', 'zootechnicien', 'veterinaire', 'agroeconomiste', 'agribusiness', 'agent agricole', 'technicien d elevage', 'agro-industrie'],
        'hotellerie'   => ['serveur', 'serveuse', 'cuisinier', 'chef cuisinier', 'commis de cuisine', 'barman', 'receptionniste hotel', 'gouvernante', 'agent d hotellerie', 'maitre d hotel', 'responsable restaurant', 'patissier', 'boulanger', 'chef de rang', 'responsable hebergement', 'manager restaurant'],
        'transport'    => ['chauffeur', 'conducteur', 'livreur', 'coursier', 'chauffeur livreur', 'chauffeur poids lourd', 'agent de livraison', 'chef de parc', 'coursier moto', 'pilote', 'moto taxi'],
        'securite'     => ['agent de securite', 'gardien', 'agent de surveillance', 'vigile', 'superviseur securite', 'responsable securite', 'hse', 'qhse', 'responsable hse', 'agent hse', 'charge hse'],
        'direction'    => ['directeur general', 'directeur', 'responsable d agence', 'chef d agence', 'gerant', 'manager', 'directeur d exploitation', 'directeur commercial', 'directeur technique', 'chef de service', 'responsable de departement', 'chef de departement', 'responsable de site', 'chef d equipe', 'superviseur', 'general manager', 'country director', 'directeur pays', 'chef de bureau', 'responsable'],
        'banque'       => ['agent bancaire', 'caissier', 'chargé de clientele bancaire', 'conseiller bancaire', 'gestionnaire de compte', 'charge d affaires', 'banquier', 'teller', 'guichetier', 'agent de banque', 'directeur d agence bancaire', 'chef d agence bancaire', 'operations bancaires', 'back office', 'charge de conformite', 'compliance officer'],
        'assurance'    => ['agent d assurance', 'conseiller en assurance', 'gestionnaire sinistres', 'charge de sinistres', 'courtier', 'souscripteur', 'actuaire', 'inspecteur d assurance', 'commercial assurance'],
        'immobilier'   => ['agent immobilier', 'negociateur immobilier', 'gestionnaire immobilier', 'conseiller immobilier', 'gestionnaire de patrimoine', 'syndic'],
        'ong'          => ['assistant de programme', 'charge de plaidoyer', 'travailleur social', 'assistant social', 'animateur communautaire', 'agent de terrain', 'enqueteur', 'charge de protection', 'conseiller psychosocial', 'agent humanitaire', 'chargé de mobilisation', 'mobilisateur', 'volontaire', 'consultant', 'consultant national', 'consultant international', 'expert', 'chargé de recherche', 'chercheur', 'assistant de recherche', 'stagiaire recherche'],
        'qualite'      => ['responsable qualite', 'controleur qualite', 'charge qualite', 'ingenieur qualite', 'auditeur qualite', 'qualiticien', 'quality manager', 'quality assurance', 'agent qualite'],
        'production'   => ['operateur de production', 'ouvrier', 'technicien de production', 'chef de production', 'conducteur de ligne', 'agent de production', 'responsable de production', 'technicien de fabrication', 'ingenieur production', 'agent de fabrication', 'operateur machine', 'manoeuvre', 'ouvrier qualifie'],
        'stagiaire'    => ['stagiaire', 'stage', 'intern', 'internship', 'apprenti', 'alternant', 'junior', 'jeune diplome'],
        'ia_ml'        => ['ingenieur ia', 'machine learning', 'intelligence artificielle', 'ai engineer', 'ml engineer', 'prompt engineer', 'ingenieur machine learning', 'data scientist junior'],
        'tester'       => ['testeur', 'qa engineer', 'test engineer', 'ingenieur test', 'testeur logiciel', 'quality assurance engineer', 'qa tester', 'testeur qa', 'analyste fonctionnel', 'business analyst', 'analyste d affaires', 'product owner', 'scrum master'],
        'cloud'        => ['ingenieur cloud', 'cloud engineer', 'architecte cloud', 'architecte solution', 'architecte logiciel', 'ingenieur infrastructure', 'sre', 'ingenieur devops', 'devops engineer', 'ingenieur securite', 'security engineer', 'architecte systemes'],
    ];
    $f = [];
    foreach ($raw as $fam => $phrases) {
        foreach ($phrases as $p) {
            $np = jobsNorm($p);
            if ($np !== '') $f[$fam][$np] = true;
        }
    }
    foreach ($f as $fam => $set) $f[$fam] = array_keys($set);
    return $f;
}

/** Familles de métiers détectées dans un texte (déjà normalisé). */
function jobsFamiliesOf(string $norm): array
{
    $out = [];
    foreach (jobsRoleFamilies() as $fam => $phrases) {
        foreach ($phrases as $p) {
            if (jobsHasPhrase($norm, $p)) { $out[$fam] = true; break; }
        }
    }
    return array_keys($out);
}

// ---- Synonymes de compétences : canonique => variantes ----
function jobsSkillSynonyms(): array
{
    return [
        'php'          => ['php', 'php7', 'php8'],
        'mysql'        => ['mysql', 'mariadb', 'sql'],
        'postgresql'   => ['postgresql', 'postgres', 'postgre'],
        'javascript'   => ['javascript', 'js', 'ecmascript', 'es6'],
        'typescript'   => ['typescript'],
        'html'         => ['html', 'html5'],
        'css'          => ['css', 'css3', 'sass', 'scss'],
        'laravel'      => ['laravel'],
        'symfony'      => ['symfony'],
        'wordpress'    => ['wordpress', 'woocommerce', 'elementor'],
        'react'        => ['react', 'reactjs', 'react native'],
        'vuejs'        => ['vue', 'vuejs'],
        'angular'      => ['angular', 'angularjs'],
        'nodejs'       => ['nodejs', 'node', 'express', 'expressjs'],
        'python'       => ['python', 'django', 'flask'],
        'java'         => ['java', 'spring', 'spring boot'],
        'csharp'       => ['csharp', 'dotnet', 'asp net'],
        'cplusplus'    => ['cplusplus'],
        'flutter'      => ['flutter', 'dart'],
        'android'      => ['android', 'kotlin'],
        'ios'          => ['ios', 'swift'],
        'git'          => ['git', 'github', 'gitlab'],
        'docker'       => ['docker', 'kubernetes', 'k8s'],
        'linux'        => ['linux', 'ubuntu', 'debian', 'centos'],
        'reseaux'      => ['reseau', 'reseaux', 'cisco', 'ccna', 'mikrotik', 'routage', 'tcp ip', 'lan wan'],
        'supervision'  => ['supervision', 'monitoring', 'zabbix', 'nagios', 'grafana', 'prometheus'],
        'cybersecurite'=> ['cybersecurite', 'securite informatique', 'pentest', 'securite des systemes'],
        'cloud'        => ['cloud', 'aws', 'azure', 'gcp', 'google cloud'],
        'api'          => ['api', 'api rest', 'rest', 'restful', 'webservices', 'web services'],
        'ia'           => ['intelligence artificielle', 'machine learning', 'deep learning', 'ia', 'ai', 'nlp'],
        'data'         => ['data analysis', 'analyse de donnees', 'data analyst', 'power bi', 'powerbi', 'tableau', 'looker', 'bi'],
        'excel'        => ['excel', 'tableur', 'google sheets', 'sheets', 'tableaux croises dynamiques', 'vba'],
        'bureautique'  => ['bureautique', 'word', 'powerpoint', 'microsoft office', 'office', 'pack office', 'google workspace', 'libreoffice'],
        'comptabilite' => ['comptabilite', 'comptable', 'sage', 'ciel compta', 'tva', 'bilan', 'ohada', 'syscohada', 'tenue de comptabilite', 'saari', 'sage saari', 'tompro'],
        'paie'         => ['paie', 'gestion de la paie', 'etablissement des bulletins de paie'],
        'gestion de projet' => ['gestion de projet', 'project management', 'pmp', 'agile', 'scrum', 'kanban', 'prince2', 'suivi de projet', 'pilotage de projet', 'cadre logique'],
        'suivi evaluation' => ['suivi evaluation', 'suivi et evaluation', 'monitoring evaluation', 'meal', 'kobo', 'kobotoolbox', 'odk', 'collecte de donnees'],
        'redaction'    => ['redaction', 'redaction de rapports', 'redaction web', 'redaction de propositions', 'copywriting', 'redaction de projets', 'montage de projets'],
        'marketing digital' => ['marketing digital', 'webmarketing', 'digital marketing', 'e marketing', 'emailing', 'google ads', 'facebook ads', 'meta ads', 'publicite en ligne', 'sea', 'sem', 'growth marketing'],
        'seo'          => ['seo', 'referencement', 'referencement naturel'],
        'reseaux sociaux' => ['reseaux sociaux', 'community management', 'social media', 'facebook', 'instagram', 'tiktok', 'linkedin', 'animation de communaute'],
        'photoshop'    => ['photoshop', 'adobe photoshop', 'retouche photo'],
        'illustrator'  => ['illustrator', 'adobe illustrator', 'vectoriel'],
        'canva'        => ['canva'],
        'figma'        => ['figma', 'adobe xd', 'sketch', 'maquettage', 'wireframe', 'prototypage'],
        'montage video'=> ['montage video', 'premiere pro', 'after effects', 'davinci resolve', 'final cut', 'capcut', 'montage'],
        'photographie' => ['photographie', 'photographe', 'lightroom'],
        'autocad'      => ['autocad', 'revit', 'archicad', 'sketchup', 'dessin technique', 'covadis', 'dao', 'cao'],
        'topographie'  => ['topographie', 'levee topographique', 'gps', 'sig', 'qgis', 'arcgis', 'cartographie', 'sig cartographie'],
        'btp'          => ['btp', 'genie civil', 'conduite de travaux', 'chantier', 'beton arme', 'metre', 'estimation des couts', 'suivi de chantier', 'batiment'],
        'electricite'  => ['electricite', 'electricite batiment', 'electricite industrielle', 'automatisme', 'api siemens', 'schemas electriques', 'installations electriques', 'cablage'],
        'solaire'      => ['solaire', 'photovoltaique', 'energie solaire', 'energies renouvelables', 'panneaux solaires'],
        'maintenance'  => ['maintenance', 'maintenance industrielle', 'maintenance preventive', 'depannage', 'maintenance electrique', 'maintenance mecanique', 'gmao'],
        'logistique'   => ['logistique', 'gestion de stock', 'gestion des stocks', 'supply chain', 'approvisionnement', 'transit', 'douane', 'inventaire', 'entreposage', 'gestion d entrepot'],
        'vente'        => ['vente', 'prospection', 'negociation', 'force de vente', 'vente terrain', 'techniques de vente', 'prise de commandes', 'fidelisation', 'developpement commercial', 'sales'],
        'relation client' => ['relation client', 'service client', 'accueil', 'sav', 'support client', 'customer service', 'gestion des reclamations', 'centre d appel', 'call center'],
        'rh'           => ['ressources humaines', 'recrutement', 'gestion du personnel', 'rh', 'formation du personnel', 'administration du personnel', 'paie et rh'],
        'juridique'    => ['droit', 'droit des affaires', 'droit du travail', 'contrats', 'redaction juridique', 'contentieux', 'droit ohada', 'juridique', 'conformite'],
        'finance'      => ['finance', 'analyse financiere', 'tresorerie', 'budget', 'controle de gestion', 'audit', 'gestion financiere', 'reporting financier', 'microfinance', 'credit', 'gestion budgetaire'],
        'enseignement' => ['enseignement', 'pedagogie', 'formation', 'animation de formation', 'ingenierie pedagogique', 'tutorat', 'cours particuliers', 'elearning', 'e learning'],
        'sante'        => ['soins infirmiers', 'soins', 'sante publique', 'hygiene', 'premiers secours', 'sante communautaire', 'epidemiologie', 'pharmacie', 'laboratoire'],
        'agriculture'  => ['agriculture', 'agronomie', 'agroecologie', 'elevage', 'agribusiness', 'production agricole', 'cultures maraicheres', 'transformation agroalimentaire', 'agroforesterie'],
        'hotellerie'   => ['restauration', 'hotellerie', 'cuisine', 'service en salle', 'patisserie', 'cuisine africaine', 'bar', 'accueil hotel'],
        'conduite'     => ['permis b', 'permis c', 'permis d', 'conduite', 'permis de conduire', 'chauffeur'],
        'communication'=> ['communication', 'relations publiques', 'communication institutionnelle', 'plaidoyer', 'communication de crise', 'relations presse', 'communication interne', 'communication externe'],
        'leadership'   => ['leadership', 'management d equipe', 'gestion d equipe', 'encadrement', 'management', 'supervision d equipe', 'coordination d equipe'],
        'negociation'  => ['negociation', 'negociateur'],
        'anglais'      => ['anglais professionnel', 'anglais courant', 'english'],
        'saisie'       => ['saisie de donnees', 'saisie', 'data entry', 'traitement de texte', 'dactylographie'],
        'archivage'    => ['archivage', 'classement', 'gestion documentaire', 'gestion des archives'],
        'erp'          => ['erp', 'sap', 'odoo', 'dynamics', 'crm', 'salesforce', 'zoho', 'hubspot'],
        'e-commerce'   => ['e commerce', 'ecommerce', 'boutique en ligne', 'shopify', 'prestashop', 'magento'],
        'mobile money' => ['mobile money', 'momo', 'moov money', 'mtn momo', 'transfert d argent', 'monnaie electronique', 'fintech'],
        'qualite'      => ['qualite', 'iso 9001', 'iso 14001', 'iso 45001', 'haccp', 'controle qualite', 'management de la qualite', 'amelioration continue', 'lean'],
        'hse'          => ['hse', 'qhse', 'securite au travail', 'sante securite environnement', 'prevention des risques', 'securite industrielle', 'evaluation des risques'],
        'environnement'=> ['environnement', 'developpement durable', 'gestion des dechets', 'etude d impact', 'eies', 'changement climatique', 'rse', 'responsabilite societale'],
        'statistiques' => ['statistiques', 'spss', 'stata', 'r studio', 'sphinx', 'enquete', 'econometrie', 'sondage', 'analyse statistique', 'sas'],
        'recherche'    => ['recherche', 'recherche documentaire', 'revue de litterature', 'recherche qualitative', 'recherche quantitative', 'etude de marche', 'etudes de marche'],
        'traduction'   => ['traduction', 'interpretation', 'traducteur', 'relecture', 'correction'],
        'secretariat'  => ['secretariat', 'gestion d agenda', 'organisation de voyages', 'accueil telephonique', 'gestion du courrier', 'prise de notes', 'compte rendu', 'assistanat de direction', 'assistanat'],
        'ia generative'=> ['chatgpt', 'ia generative', 'prompt engineering', 'llm', 'openai', 'claude'],
    ];
}

function jobsSkillIndex(): array
{
    static $idx = null;
    if ($idx !== null) return $idx;
    $idx = [];
    foreach (jobsSkillSynonyms() as $canon => $variants) {
        $c = jobsNorm($canon);
        $idx[$c] = $c;
        foreach ($variants as $v) {
            $nv = jobsNorm($v);
            // Les variantes très courtes/ambiguës ne servent qu'en correspondance exacte, pas en extraction libre
            if ($nv !== '' && !isset($idx[$nv])) $idx[$nv] = $c;
        }
    }
    return $idx;
}

/** Variantes trop ambiguës pour l'extraction dans du texte libre (mais fiables sur une compétence saisie à part). */
function jobsAmbiguousVariants(): array
{
    return array_flip(['js', 'bi', 'ia', 'ai', 'sql', 'sea', 'sem', 'api', 'node', 'express', 'office', 'sheets', 'word', 'tableau', 'sage', 'sas', 'bar', 'vente', 'sales', 'montage', 'accueil', 'droit',
                       'credit', 'audit', 'budget', 'soins', 'cuisine', 'recherche', 'formation', 'management', 'communication', 'conduite', 'qualite', 'finance', 'maintenance', 'rest', 'meal', 'chantier', 'saisie', 'classement',
                       'rh', 'recrutement', 'sig', 'cao', 'dao', 'gps', 'lan wan', 'enquete', 'sondage', 'lean', 'r studio', 'reseau', 'batiment', 'laboratoire', 'pharmacie', 'hygiene', 'elevage', 'transit', 'douane', 'inventaire',
                       'shopify', 'dart', 'swift', 'spring', 'flask', 'sketch', 'growth marketing', 'conformite', 'juridique', 'contrats', 'facebook', 'instagram', 'tiktok', 'linkedin']) + array_flip([]);
}

function jobsCanonSkill(string $label): string
{
    $n = jobsNorm($label);
    if ($n === '') return '';
    $idx = jobsSkillIndex();
    return $idx[$n] ?? $n;
}

/** Compétences connues repérées dans un texte libre. */
function jobsExtractSkills(string $text): array
{
    $n = jobsNorm($text);
    if ($n === '') return [];
    $amb = jobsAmbiguousVariants();
    $found = [];
    foreach (jobsSkillIndex() as $variant => $canon) {
        if (isset($amb[$variant])) continue;
        if (jobsHasPhrase($n, $variant)) $found[$canon] = true;
    }
    return array_keys($found);
}

// ---- Niveau d'études ----
function jobsLevelFromText(string $text): ?int
{
    $t = jobsAscii($text);
    $t = preg_replace('/\s+/', ' ', $t);
    $lvl = null;
    $set = function (int $v) use (&$lvl) { if ($lvl === null || $v > $lvl) $lvl = $v; };
    if (preg_match('/doctorat|\bphd\b|doctorant/', $t)) $set(6);
    if (preg_match('/\bmaster\b|ingenieur|bac ?\+ ?5|bac ?\+ ?6|bac ?\+ ?7|\bdea\b|\bdess\b|\bmba\b|\bm2\b|\bmsc\b|diplome d\'ingenieur|grade de master/', $t)) $set(5);
    if (preg_match('/bac ?\+ ?4|maitrise|\bm1\b/', $t)) $set(4);
    if (preg_match('/licence|bachelor|bac ?\+ ?3|\bl3\b|\bl2\b/', $t)) $set(4);
    if (preg_match('/\bbts\b|\bdut\b|\bdeug\b|\bdts\b|bac ?\+ ?2|technicien superieur|\bdeust\b|\bdtc\b/', $t)) $set(3);
    if (preg_match('/baccalaureat|\bbac\b(?! ?\+)|\bdtb\b|\bgt\b|\bbaccalaureat\b|serie [a-d]\b|terminale/', $t)) $set(2);
    if (preg_match('/\bbepc\b|\bcap\b|\bbep\b|brevet|\bcepe\b|\bcep\b/', $t)) $set(1);
    return $lvl;
}

// ---- Langues ----
function jobsCanonLang(string $label): string
{
    $n = jobsNorm($label);
    $map = [
        'francais' => 'francais', 'french' => 'francais', 'fr' => 'francais',
        'anglais' => 'anglais', 'english' => 'anglais', 'en' => 'anglais',
        'allemand' => 'allemand', 'german' => 'allemand',
        'espagnol' => 'espagnol', 'spanish' => 'espagnol',
        'portugais' => 'portugais', 'portuguese' => 'portugais',
        'arabe' => 'arabe', 'arabic' => 'arabe',
        'chinois' => 'chinois', 'mandarin' => 'chinois', 'chinese' => 'chinois',
        'fon' => 'fon', 'fongbe' => 'fon',
        'yoruba' => 'yoruba', 'goun' => 'goun', 'dendi' => 'dendi', 'bariba' => 'bariba', 'adja' => 'adja', 'mina' => 'mina',
    ];
    foreach ($map as $k => $v) if (jobsHasPhrase($n, $k)) return $v;
    return $n;
}

// ---- Villes du Bénin (détection du lieu dans un texte) ----
function jobsBeninCities(): array
{
    return ['cotonou', 'porto novo', 'parakou', 'abomey calavi', 'calavi', 'bohicon', 'abomey', 'ouidah', 'natitingou', 'djougou', 'lokossa', 'kandi', 'savalou', 'dassa zoume', 'save', 'malanville', 'pobe', 'ketou', 'sakete', 'allada', 'come', 'grand popo', 'aplahoue', 'dogbo', 'cove', 'banikoara', 'tanguieta', 'nikki', 'sème podji', 'seme podji', 'godomey', 'akpakpa', 'fidjrosse', 'cadjehoun', 'ganhi', 'vedoko'];
}

// ------------------------------------------------------------
// 3) PROFIL UNIFIÉ (CV + PORTFOLIOS)
// ------------------------------------------------------------
function jobsJson($v): array
{
    if (is_array($v)) return $v;
    if (!is_string($v) || $v === '') return [];
    $d = json_decode($v, true);
    return is_array($d) ? $d : [];
}

/** Récupère tout le texte (feuilles de type chaîne) d'une structure JSON, en ignorant images/base64. */
function jobsFlatten($v, int $depth = 0): string
{
    if ($depth > 5 || $v === null) return '';
    if (is_string($v)) {
        if (strncmp($v, 'data:', 5) === 0 || preg_match('#^(https?://|/uploads/)#', $v)) return '';
        return mb_substr($v, 0, 800) . ' ';
    }
    if (is_numeric($v)) return '';
    if (is_array($v)) {
        $o = '';
        foreach ($v as $x) $o .= jobsFlatten($x, $depth + 1);
        return $o;
    }
    return '';
}

function jobsParseDate($s): ?int
{
    if (!is_string($s) || trim($s) === '') return null;
    $t = jobsAscii(trim($s));
    $months = ['janvier'=>1,'fevrier'=>2,'mars'=>3,'avril'=>4,'mai'=>5,'juin'=>6,'juillet'=>7,'aout'=>8,'septembre'=>9,'octobre'=>10,'novembre'=>11,'decembre'=>12,
               'jan'=>1,'fev'=>2,'avr'=>4,'juil'=>7,'sept'=>9,'oct'=>10,'nov'=>11,'dec'=>12];
    if (!preg_match('/(19|20)\d{2}/', $t, $ym)) return null;
    $year = (int)$ym[0];
    $month = 1;
    if (preg_match('/^(\d{4})-(\d{1,2})/', $t, $m)) $month = (int)$m[2];
    elseif (preg_match('/(\d{1,2})[\/\-\.](\d{4})/', $t, $m)) $month = (int)$m[1];
    elseif (preg_match('/\d{1,2}[\/\-\.](\d{1,2})[\/\-\.]\d{4}/', $t, $m)) $month = (int)$m[1];
    else {
        foreach ($months as $name => $num) if (preg_match('/\b' . $name . '\b/', $t)) { $month = $num; break; }
    }
    if ($month < 1 || $month > 12) $month = 1;
    return mktime(0, 0, 0, $month, 1, $year);
}

/** Années d'expérience cumulées (périodes fusionnées pour ne pas compter deux fois les chevauchements). */
function jobsYearsOfExperience(array $exps): float
{
    $intervals = [];
    $undated = 0;
    $now = time();
    foreach ($exps as $e) {
        if (!is_array($e)) continue;
        $d1 = jobsParseDate($e['date_debut'] ?? ($e['debut'] ?? ''));
        $enCours = !empty($e['en_cours']);
        $d2 = $enCours ? $now : jobsParseDate($e['date_fin'] ?? ($e['fin'] ?? ''));
        if ($d1 === null) { $undated++; continue; }
        if ($d2 === null) $d2 = $now;
        if ($d2 < $d1) { $t = $d1; $d1 = $d2; $d2 = $t; }
        $intervals[] = [$d1, $d2];
    }
    usort($intervals, fn($a, $b) => $a[0] <=> $b[0]);
    $merged = [];
    foreach ($intervals as $iv) {
        if ($merged && $iv[0] <= $merged[count($merged) - 1][1]) {
            if ($iv[1] > $merged[count($merged) - 1][1]) $merged[count($merged) - 1][1] = $iv[1];
        } else $merged[] = $iv;
    }
    $secs = 0;
    foreach ($merged as $iv) $secs += ($iv[1] - $iv[0]);
    $years = $secs / (365.25 * 86400);
    // Périodes sans date exploitable : on suppose environ 1 an chacune
    return round($years + $undated * 1.0, 1);
}

function jobsLabelOf($item): string
{
    if (is_string($item)) return trim($item);
    if (is_array($item)) {
        foreach (['nom', 'name', 'competence', 'langue', 'titre', 'label'] as $k) {
            if (!empty($item[$k]) && is_string($item[$k])) return trim($item[$k]);
        }
    }
    return '';
}

function jobsBuildProfile(PDO $pdo, int $userId): array
{
    $p = [
        'has_cv' => false, 'has_pf' => false, 'nb_cv' => 0, 'nb_pf' => 0,
        'titles' => [], 'poste_titles' => [], 'loc' => [],
        'skills' => [],          // canon => ['label'=>..,'source'=>declared|evidence]
        'langs' => [],           // canon => label
        'level' => null, 'years' => 0.0,
        'evidence' => '',        // texte de preuves (projets, expériences, services...)
        'meta' => [
            'resume_len' => 0, 'nb_exp' => 0, 'exp_sans_desc' => 0, 'nb_projets' => 0, 'nb_temoignages' => 0,
            'nb_certifs' => 0, 'nb_formations' => 0, 'nb_langues' => 0, 'nb_comp' => 0, 'titre_mots' => 99,
            'sans_loc' => false, 'titres_divergents' => false, 'cv_vide' => false,
        ],
    ];
    $titlesRaw = [];
    $evidence = '';
    $formationsText = '';
    $allExps = [];
    $pfYears = 0;

    // ---- CV ----
    try {
        $st = $pdo->prepare("SELECT id, titre_poste, localisation, profil_resume, objectif_professionnel,
                                    competences, langues, formations, experiences, projets, certifications
                             FROM cv WHERE user_id = ?");
        $st->execute([$userId]);
        $cvs = $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) { $cvs = []; }
    foreach ($cvs as $cv) {
        $p['nb_cv']++;
        $p['has_cv'] = true;
        if (trim((string)$cv['titre_poste']) !== '') $titlesRaw[] = trim($cv['titre_poste']);
        if (trim((string)$cv['localisation']) !== '') $p['loc'][] = jobsNorm($cv['localisation']);
        $resume = trim((string)$cv['profil_resume']) . ' ' . trim((string)$cv['objectif_professionnel']);
        $p['meta']['resume_len'] = max($p['meta']['resume_len'], mb_strlen(trim((string)$cv['profil_resume'])));
        $evidence .= ' ' . $resume;

        foreach (jobsJson($cv['competences']) as $c) {
            $lab = jobsLabelOf($c);
            if ($lab === '') continue;
            $canon = jobsCanonSkill($lab);
            if ($canon !== '') $p['skills'][$canon] = ['label' => $lab, 'source' => 'declared'];
        }
        foreach (jobsJson($cv['langues']) as $l) {
            $lab = jobsLabelOf($l);
            if ($lab !== '') $p['langs'][jobsCanonLang($lab)] = $lab;
        }
        $forms = jobsJson($cv['formations']);
        $p['meta']['nb_formations'] = max($p['meta']['nb_formations'], count($forms));
        $formationsText .= ' ' . jobsFlatten($forms);

        $exps = jobsJson($cv['experiences']);
        foreach ($exps as $e) {
            if (!is_array($e)) continue;
            $allExps[] = $e;
            if (!empty($e['poste'])) $p['poste_titles'][] = trim((string)$e['poste']);
            $evidence .= ' ' . jobsFlatten($e);
            $p['meta']['nb_exp']++;
            if (mb_strlen(trim((string)($e['description'] ?? ''))) < 40) $p['meta']['exp_sans_desc']++;
        }
        $projets = jobsJson($cv['projets']);
        $p['meta']['nb_projets'] += count($projets);
        $evidence .= ' ' . jobsFlatten($projets);
        $certs = jobsJson($cv['certifications']);
        $p['meta']['nb_certifs'] += count($certs);
        $evidence .= ' ' . jobsFlatten($certs);
    }

    // ---- Portfolios ----
    try {
        $st = $pdo->prepare("SELECT id, titre, localisation, bio, pourquoi_moi, competences, langues, formations,
                                    experiences, projets, services, formations_proposees, temoignages,
                                    nb_annees, nb_projets, nb_clients
                             FROM portfolios WHERE user_id = ?");
        $st->execute([$userId]);
        $pfs = $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) { $pfs = []; }
    foreach ($pfs as $pf) {
        $p['nb_pf']++;
        $p['has_pf'] = true;
        if (trim((string)$pf['titre']) !== '') $titlesRaw[] = trim($pf['titre']);
        if (trim((string)$pf['localisation']) !== '') $p['loc'][] = jobsNorm($pf['localisation']);
        $p['meta']['resume_len'] = max($p['meta']['resume_len'], mb_strlen(trim((string)$pf['bio'])));
        $evidence .= ' ' . trim((string)$pf['bio']) . ' ' . trim((string)$pf['pourquoi_moi']);

        foreach (jobsJson($pf['competences']) as $c) {
            $lab = jobsLabelOf($c);
            if ($lab === '') continue;
            $canon = jobsCanonSkill($lab);
            if ($canon !== '') $p['skills'][$canon] = ['label' => $lab, 'source' => 'declared'];
        }
        foreach (jobsJson($pf['langues']) as $l) {
            $lab = jobsLabelOf($l);
            if ($lab !== '') $p['langs'][jobsCanonLang($lab)] = $lab;
        }
        $forms = jobsJson($pf['formations']);
        $p['meta']['nb_formations'] = max($p['meta']['nb_formations'], count($forms));
        $formationsText .= ' ' . jobsFlatten($forms);

        foreach (jobsJson($pf['experiences']) as $e) {
            if (!is_array($e)) continue;
            $allExps[] = $e;
            if (!empty($e['poste'])) $p['poste_titles'][] = trim((string)$e['poste']);
            $evidence .= ' ' . jobsFlatten($e);
            $p['meta']['nb_exp']++;
            if (mb_strlen(trim((string)($e['description'] ?? ''))) < 40) $p['meta']['exp_sans_desc']++;
        }
        $projets = jobsJson($pf['projets']);
        $p['meta']['nb_projets'] += count($projets);
        $evidence .= ' ' . jobsFlatten($projets);
        $evidence .= ' ' . jobsFlatten(jobsJson($pf['services']));
        $evidence .= ' ' . jobsFlatten(jobsJson($pf['formations_proposees']));
        $tem = jobsJson($pf['temoignages']);
        $p['meta']['nb_temoignages'] += count($tem);
        $evidence .= ' ' . jobsFlatten($tem);
        $pfYears = max($pfYears, (int)$pf['nb_annees']);
        $p['meta']['nb_projets'] = max($p['meta']['nb_projets'], (int)$pf['nb_projets']);
    }

    // ---- Dérivés ----
    $titlesRaw = array_values(array_unique($titlesRaw));
    foreach ($titlesRaw as $t) $p['titles'][] = jobsNorm($t);
    $p['titles'] = array_values(array_filter(array_unique($p['titles'])));
    $p['poste_titles'] = array_values(array_unique(array_map('jobsNorm', array_slice($p['poste_titles'], 0, 8))));
    $p['loc'] = array_values(array_unique(array_filter($p['loc'])));
    $p['evidence'] = jobsNorm($evidence);
    $p['level'] = jobsLevelFromText($formationsText);
    $p['years'] = max(jobsYearsOfExperience($allExps), (float)$pfYears);

    // Compétences retrouvées dans les preuves (non déclarées)
    foreach (jobsExtractSkills($evidence . ' ' . implode(' ', $titlesRaw)) as $canon) {
        if (!isset($p['skills'][$canon])) $p['skills'][$canon] = ['label' => $canon, 'source' => 'evidence'];
    }

    $p['meta']['nb_langues'] = count($p['langs']);
    $p['meta']['nb_comp'] = count(array_filter($p['skills'], fn($s) => $s['source'] === 'declared'));
    $p['meta']['sans_loc'] = empty($p['loc']);
    if ($titlesRaw) $p['meta']['titre_mots'] = min(array_map(fn($t) => count(jobsTokens(jobsNorm($t))), $titlesRaw));
    if (count($p['titles']) >= 2) {
        $fams = array_map('jobsFamiliesOf', $p['titles']);
        $first = $fams[0];
        foreach ($fams as $f) {
            if ($first && $f && !array_intersect($first, $f)) { $p['meta']['titres_divergents'] = true; break; }
        }
    }
    $p['meta']['cv_vide'] = !$p['has_cv'] && !$p['has_pf'];
    return $p;
}

// ------------------------------------------------------------
// SCORE D'UNE OFFRE POUR UN PROFIL
// ------------------------------------------------------------
function jobsOfferSkills(array &$o): array
{
    if (isset($o['_skills'])) return $o['_skills'];
    $out = [];   // canon => label
    foreach (jobsJson($o['competences'] ?? '') as $lab) {
        $lab = jobsLabelOf($lab);
        if ($lab === '') continue;
        $c = jobsCanonSkill($lab);
        if ($c !== '') $out[$c] = $lab;
    }
    $declared = !empty($out);
    if (!$declared) {
        foreach (jobsExtractSkills(($o['titre'] ?? '') . ' ' . ($o['description'] ?? '')) as $c) $out[$c] = $c;
    }
    $o['_skills'] = $out;
    $o['_skills_declared'] = $declared;
    return $out;
}

function jobsSkillMatch(string $canon, array $profileSkills): float
{
    if (isset($profileSkills[$canon])) return $profileSkills[$canon]['source'] === 'declared' ? 1.0 : 0.7;
    // inclusion de mots (ex : « developpement web php » ⊃ « php »)
    foreach ($profileSkills as $pc => $info) {
        if (strlen($canon) >= 4 && strlen($pc) >= 4 && (jobsHasPhrase($pc, $canon) || jobsHasPhrase($canon, $pc))) {
            return $info['source'] === 'declared' ? 0.8 : 0.55;
        }
    }
    return 0.0;
}

function jobsScoreOffer(array $p, array &$o): array
{
    $W = JOBS_WEIGHTS;
    $crit = [];
    $raisons = [];
    $presentes = [];
    $manquantes = [];
    $elim = null;

    $titreNorm = jobsNorm($o['titre'] ?? '');

    // ---- Poste ----
    $offerFams = jobsFamiliesOf($titreNorm);
    $posteVal = 0.0; $posteTxt = '';
    $profTitleFams = [];
    foreach ($p['titles'] as $t) foreach (jobsFamiliesOf($t) as $f) $profTitleFams[$f] = true;
    $profPosteFams = [];
    foreach ($p['poste_titles'] as $t) foreach (jobsFamiliesOf($t) as $f) $profPosteFams[$f] = true;
    if ($offerFams && array_intersect($offerFams, array_keys($profTitleFams))) {
        $posteVal = 1.0; $posteTxt = 'Ton intitulé de poste correspond à cette offre';
    } elseif ($offerFams && array_intersect($offerFams, array_keys($profPosteFams))) {
        $posteVal = 0.85; $posteTxt = 'Tu as déjà occupé un poste de ce type';
    } else {
        $ot = jobsTokens($titreNorm);
        $best = 0.0;
        foreach (array_merge($p['titles'], $p['poste_titles']) as $t) $best = max($best, jobsDice($ot, jobsTokens($t)));
        $posteVal = min(0.8, $best);
        if ($posteVal >= 0.3) $posteTxt = 'Intitulé de poste proche du tien';
    }
    $hasTitles = !empty($p['titles']) || !empty($p['poste_titles']);
    $crit['poste'] = ['max' => $W['poste'], 'val' => $hasTitles ? $posteVal : 0.0, 'dispo' => $hasTitles, 'detail' => $posteTxt];
    if ($posteTxt !== '' && $posteVal >= 0.3) $raisons[] = $posteTxt;

    // ---- Compétences ----
    $oskills = jobsOfferSkills($o);
    $skillsAvail = !empty($oskills) && !empty($p['skills']);
    $sVal = 0.0;
    if (!empty($oskills)) {
        $sum = 0.0;
        foreach ($oskills as $canon => $label) {
            $m = jobsSkillMatch($canon, $p['skills']);
            $sum += $m;
            if ($m >= 0.55) $presentes[] = $label; else $manquantes[] = $label;
        }
        $sVal = $sum / count($oskills);
    }
    $crit['competences'] = ['max' => $W['competences'], 'val' => $sVal, 'dispo' => $skillsAvail || (!empty($oskills) && empty($p['skills'])),
                            'detail' => !empty($oskills) ? (count($presentes) . '/' . count($oskills) . ' compétences demandées') : ''];
    if ($presentes) $raisons[] = 'Compétences en commun : ' . implode(', ', array_slice($presentes, 0, 5));

    // ---- Preuves (portfolio / expériences / projets) ----
    $preuvesAvail = mb_strlen($p['evidence']) > 40;
    $keywords = [];
    if (!empty($oskills)) foreach ($oskills as $canon => $label) $keywords[] = $canon;
    else foreach (jobsTokens($titreNorm) as $tk) if (strlen($tk) >= 4) $keywords[] = $tk;
    $preuvesAvail = $preuvesAvail && !empty($keywords);
    $pv = 0.0;
    if ($preuvesAvail) {
        $hit = 0;
        foreach ($keywords as $k) if (jobsHasPhrase($p['evidence'], $k)) $hit++;
        $pv = $hit / count($keywords);
        if ($hit > 0 && $p['meta']['nb_projets'] > 0) $raisons[] = 'Tes projets/expériences citent des mots-clés de l\'offre';
    }
    $crit['preuves'] = ['max' => $W['preuves'], 'val' => $pv, 'dispo' => $preuvesAvail, 'detail' => ''];

    // ---- Lieu ----
    $lieuNorm = jobsNorm($o['lieu'] ?? '');
    $remote = !empty($o['teletravail']);
    $lVal = 0.0; $lAvail = true; $lTxt = '';
    if ($lieuNorm === '' && !$remote) {
        $lAvail = false;
    } elseif (empty($p['loc'])) {
        $lAvail = false;
    } else {
        $same = false;
        foreach ($p['loc'] as $pl) {
            if ($lieuNorm !== '' && (jobsHasPhrase($pl, $lieuNorm) || jobsHasPhrase($lieuNorm, $pl))) { $same = true; break; }
            foreach (jobsBeninCities() as $city) {
                if (jobsHasPhrase($pl, $city) && jobsHasPhrase($lieuNorm, $city)) { $same = true; break 2; }
            }
        }
        if ($same) { $lVal = 1.0; $lTxt = 'Même ville'; }
        elseif ($remote) { $lVal = 0.8; $lTxt = 'Télétravail possible'; }
        else {
            $pBenin = false; foreach ($p['loc'] as $pl) if (jobsHasPhrase($pl, 'benin')) $pBenin = true;
            if ($pBenin && (jobsHasPhrase($lieuNorm, 'benin') || jobsHasPhrase($lieuNorm, 'national') || jobsHasPhrase($lieuNorm, 'tout le pays'))) { $lVal = 0.6; $lTxt = 'Offre au niveau national'; }
            else $lVal = 0.0;
        }
    }
    $crit['lieu'] = ['max' => $W['lieu'], 'val' => $lVal, 'dispo' => $lAvail, 'detail' => $lTxt];
    if ($lTxt !== '') $raisons[] = $lTxt;

    // ---- Études ----
    $need = isset($o['niveau_etudes']) && $o['niveau_etudes'] !== null && $o['niveau_etudes'] !== '' ? (int)$o['niveau_etudes'] : null;
    $eVal = 0.0; $eAvail = ($need !== null && $p['level'] !== null);
    if ($eAvail) {
        $gap = $need - $p['level'];
        if ($gap <= 0) { $eVal = 1.0; if ($need > 0) $raisons[] = 'Niveau d\'études suffisant'; }
        elseif ($gap == 1) { $eVal = 0.5; $manquantes[] = 'Niveau d\'études : ' . JOBS_NIVEAUX[$need]; }
        else { $elim = 'Diplôme demandé trop élevé (' . JOBS_NIVEAUX[$need] . ')'; }
    } elseif ($need !== null && $need === 0) {
        $eAvail = true; $eVal = 1.0;
    }
    $crit['etudes'] = ['max' => $W['etudes'], 'val' => $eVal, 'dispo' => $eAvail, 'detail' => ''];

    // ---- Expérience ----
    $xmin = isset($o['experience_min']) && $o['experience_min'] !== null && $o['experience_min'] !== '' ? (int)$o['experience_min'] : null;
    $xAvail = $xmin !== null && ($p['meta']['nb_exp'] > 0 || $p['years'] > 0 || $xmin === 0);
    $xVal = 0.0;
    if ($xAvail) {
        $xVal = $xmin <= 0 ? 1.0 : min(1.0, $p['years'] / $xmin);
        if ($xmin > 0 && $p['years'] >= $xmin) $raisons[] = 'Expérience suffisante (' . $xmin . ' an' . ($xmin > 1 ? 's' : '') . ' demandé' . ($xmin > 1 ? 's' : '') . ')';
        elseif ($xmin > 0) $manquantes[] = 'Expérience : ' . $xmin . ' an' . ($xmin > 1 ? 's' : '') . ' demandé' . ($xmin > 1 ? 's' : '');
    }
    $crit['experience'] = ['max' => $W['experience'], 'val' => $xVal, 'dispo' => $xAvail, 'detail' => ''];

    // ---- Langues ----
    $olangs = [];
    foreach (jobsJson($o['langues'] ?? '') as $l) {
        $lab = jobsLabelOf($l);
        if ($lab !== '') $olangs[jobsCanonLang($lab)] = $lab;
    }
    $lgAvail = !empty($olangs) && !empty($p['langs']);
    $lgVal = 0.0;
    if ($lgAvail) {
        $hit = 0;
        foreach ($olangs as $c => $lab) {
            if (isset($p['langs'][$c])) $hit++; else $manquantes[] = 'Langue : ' . $lab;
        }
        $lgVal = $hit / count($olangs);
        if ($hit === 0) $elim = 'Langue exigée non renseignée sur ton profil (' . implode(', ', $olangs) . ')';
    }
    $crit['langues'] = ['max' => $W['langues'], 'val' => $lgVal, 'dispo' => $lgAvail, 'detail' => ''];

    // ---- Total (les critères sans information ne pénalisent pas) ----
    $got = 0.0; $avail = 0;
    foreach ($crit as $k => &$c) {
        $c['pts'] = round($c['max'] * $c['val'], 1);
        if ($c['dispo']) { $got += $c['pts']; $avail += $c['max']; }
    }
    unset($c);
    $score = $avail > 0 ? (int)round($got / $avail * 100) : 0;
    $confiance = $avail >= 70 ? 'élevée' : ($avail >= 45 ? 'moyenne' : 'faible');

    return [
        'eliminated' => $elim !== null, 'raison_elim' => $elim,
        'score' => $score, 'confiance' => $confiance,
        'criteres' => $crit,
        'raisons' => array_values(array_unique($raisons)),
        'presentes' => array_values(array_unique($presentes)),
        'manquantes' => array_values(array_unique($manquantes)),
    ];
}

// ------------------------------------------------------------
// LISTE D'OFFRES CLASSÉES POUR UN UTILISATEUR
// ------------------------------------------------------------
function jobsActiveOffers(PDO $pdo, int $limit = 500): array
{
    $st = $pdo->prepare("SELECT o.*, s.nom AS source_nom FROM job_offers o
                         LEFT JOIN job_sources s ON s.id = o.source_id
                         WHERE o.statut = 'actif' AND (o.date_limite IS NULL OR o.date_limite >= CURDATE())
                         ORDER BY COALESCE(o.date_publication, DATE(o.created_at)) DESC, o.id DESC
                         LIMIT " . (int)$limit);
    $st->execute();
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

function jobsRankForUser(PDO $pdo, int $userId, ?array $profile = null): array
{
    $profile = $profile ?? jobsBuildProfile($pdo, $userId);
    $offers = jobsActiveOffers($pdo);
    $actions = [];
    $st = $pdo->prepare("SELECT offer_id, statut, nb_clics FROM job_user_actions WHERE user_id = ?");
    $st->execute([$userId]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $a) $actions[(int)$a['offer_id']] = $a;

    $ranked = [];
    $hasProfile = $profile['has_cv'] || $profile['has_pf'];
    foreach ($offers as $o) {
        $o['action'] = $actions[(int)$o['id']]['statut'] ?? null;
        $o['nb_clics'] = (int)($actions[(int)$o['id']]['nb_clics'] ?? 0);
        if ($hasProfile) {
            $m = jobsScoreOffer($profile, $o);
            $o['match'] = $m;
            $o['score'] = $m['score'];
            $o['eliminated'] = $m['eliminated'];
        } else {
            $o['match'] = null; $o['score'] = null; $o['eliminated'] = false;
        }
        unset($o['_skills'], $o['_skills_declared']);
        $ranked[] = $o;
    }
    if ($hasProfile) {
        usort($ranked, function ($a, $b) {
            if ($a['eliminated'] !== $b['eliminated']) return $a['eliminated'] <=> $b['eliminated'];
            return ($b['score'] <=> $a['score']) ?: ((int)$b['id'] <=> (int)$a['id']);
        });
    }
    return ['profile' => $profile, 'offers' => $ranked, 'has_profile' => $hasProfile];
}

// ------------------------------------------------------------
// 4) CONSEILS D'AMÉLIORATION
// ------------------------------------------------------------
function jobsAdvice(PDO $pdo, array $profile, array $rankedOffers): array
{
    $adv = [];
    $m = $profile['meta'];

    if ($m['cv_vide']) {
        return [['type' => 'profil', 'titre' => 'Crée ton CV ou ton portfolio', 'texte' => 'Sans CV ni portfolio, on ne peut pas calculer de correspondance avec les offres. Crée-en un pour voir tes offres recommandées.', 'lien' => '/utilisateur/cv']];
    }

    // A) Écart de compétences par rapport aux offres proches
    $freq = []; $labels = []; $pool = [];
    foreach ($rankedOffers as $o) {
        if ($o['eliminated'] || $o['score'] === null || $o['score'] < 30 || $o['score'] >= 100) continue;
        $pool[] = $o;
        foreach ($o['match']['manquantes'] as $lab) {
            if (strncmp($lab, 'Niveau', 6) === 0 || strncmp($lab, 'Expérience', 10) === 0 || strncmp($lab, 'Langue', 6) === 0) continue;
            $c = jobsCanonSkill($lab);
            $freq[$c] = ($freq[$c] ?? 0) + 1;
            $labels[$c] = $lab;
        }
    }
    arsort($freq);
    $top = array_slice($freq, 0, 3, true);
    foreach ($top as $canon => $nb) {
        $gain = 0;
        $sim = $profile;
        $sim['skills'][$canon] = ['label' => $labels[$canon], 'source' => 'declared'];
        foreach ($pool as $o) {
            if ($o['score'] >= JOBS_GOOD_SCORE) continue;
            $oo = $o; unset($oo['_skills'], $oo['_skills_declared'], $oo['match']);
            $r = jobsScoreOffer($sim, $oo);
            if (!$r['eliminated'] && $r['score'] >= JOBS_GOOD_SCORE) $gain++;
        }
        $txt = $nb . ' offre' . ($nb > 1 ? 's' : '') . ' proche' . ($nb > 1 ? 's' : '') . ' de ton profil demande' . ($nb > 1 ? 'nt' : '') . ' « ' . $labels[$canon] . ' », absent de ton CV et de ton portfolio.';
        if ($gain > 0) $txt .= ' Si tu la maîtrises, ajoute-la : ' . $gain . ' offre' . ($gain > 1 ? 's' : '') . ' passerait' . ($gain > 1 ? 'ent' : '') . ' au-dessus de ' . JOBS_GOOD_SCORE . ' %.';
        else $txt .= ' Si tu la maîtrises, ajoute-la à ton profil.';
        $adv[] = ['type' => 'competence', 'titre' => 'Compétence à ajouter : ' . $labels[$canon], 'texte' => $txt, 'lien' => '/utilisateur/cv'];
    }

    // B) Qualité du dossier (règles simples)
    if ($m['resume_len'] < 150) {
        $adv[] = ['type' => 'profil', 'titre' => 'Résumé professionnel trop court', 'texte' => 'Ton résumé (ou ta bio) fait moins de 150 caractères. Décris en 3 à 4 phrases ton métier, ton expérience et ce que tu cherches : c\'est lu en premier par les recruteurs.', 'lien' => '/utilisateur/cv'];
    }
    if ($m['titre_mots'] < 2 && $m['titre_mots'] !== 99) {
        $adv[] = ['type' => 'profil', 'titre' => 'Titre de poste trop vague', 'texte' => 'Précise ton titre (par exemple « Développeur web PHP » plutôt que « Développeur »). Cela améliore directement la correspondance avec les intitulés des offres.', 'lien' => '/utilisateur/cv'];
    }
    if ($m['nb_exp'] > 0 && $m['exp_sans_desc'] > 0) {
        $adv[] = ['type' => 'profil', 'titre' => 'Expériences sans description', 'texte' => $m['exp_sans_desc'] . ' expérience' . ($m['exp_sans_desc'] > 1 ? 's n\'ont' : ' n\'a') . ' pas de description détaillée. Ajoute tes missions et des résultats chiffrés (nombre de clients, projets livrés, économies réalisées).', 'lien' => '/utilisateur/cv'];
    }
    if ($m['nb_exp'] === 0) {
        $adv[] = ['type' => 'profil', 'titre' => 'Aucune expérience renseignée', 'texte' => 'Ajoute tes expériences, stages ou projets personnels : ils pèsent dans le calcul de correspondance (expérience et preuves).', 'lien' => '/utilisateur/cv'];
    }
    if ($profile['has_pf'] && $m['nb_projets'] === 0) {
        $adv[] = ['type' => 'profil', 'titre' => 'Portfolio sans projets', 'texte' => 'Ton portfolio ne présente aucun projet. Ajoute au moins 2 réalisations : elles servent de preuve pour les compétences demandées.', 'lien' => '/utilisateur/portfolios'];
    }
    if ($profile['has_pf'] && $m['nb_temoignages'] === 0) {
        $adv[] = ['type' => 'profil', 'titre' => 'Aucun témoignage', 'texte' => 'Un ou deux témoignages de clients, collègues ou enseignants renforcent la crédibilité de ton portfolio.', 'lien' => '/utilisateur/portfolios'];
    }
    if (!$profile['has_pf'] && $profile['has_cv']) {
        $adv[] = ['type' => 'profil', 'titre' => 'Complète avec un portfolio', 'texte' => 'Un portfolio apporte des preuves concrètes (projets, clients) que le CV seul ne montre pas, et améliore la correspondance avec les offres.', 'lien' => '/utilisateur/portfolios'];
    }
    if (!$profile['has_cv'] && $profile['has_pf']) {
        $adv[] = ['type' => 'profil', 'titre' => 'Complète avec un CV', 'texte' => 'Un CV daté (expériences, diplômes) permet de calculer ton niveau d\'études et ton expérience, deux critères utilisés par les offres.', 'lien' => '/utilisateur/cv'];
    }
    if ($m['nb_formations'] === 0) {
        $adv[] = ['type' => 'profil', 'titre' => 'Aucune formation renseignée', 'texte' => 'Sans diplôme renseigné, les offres qui exigent un niveau d\'études ne peuvent pas être comparées à ton profil.', 'lien' => '/utilisateur/cv'];
    }
    if ($m['nb_langues'] === 0) {
        $adv[] = ['type' => 'profil', 'titre' => 'Aucune langue renseignée', 'texte' => 'Ajoute les langues que tu parles (français, anglais, langues locales) : certaines offres les exigent.', 'lien' => '/utilisateur/cv'];
    }
    if ($m['sans_loc']) {
        $adv[] = ['type' => 'profil', 'titre' => 'Localisation manquante', 'texte' => 'Indique ta ville : sans elle, on ne peut pas te proposer les offres proches de chez toi.', 'lien' => '/utilisateur/cv'];
    }
    if ($m['nb_certifs'] === 0 && $profile['has_cv']) {
        $adv[] = ['type' => 'profil', 'titre' => 'Pas de certification', 'texte' => 'Une certification (même en ligne) prouve une compétence précise et se compare facilement aux exigences d\'une offre.', 'lien' => '/utilisateur/cv'];
    }
    if (!empty($m['titres_divergents'])) {
        $adv[] = ['type' => 'profil', 'titre' => 'CV et portfolio visent des métiers différents', 'texte' => 'Les titres de tes CV et portfolios correspondent à des métiers différents. Les offres proposées seront mélangées : aligne-les sur le poste que tu vises le plus.', 'lien' => '/utilisateur/cv'];
    }
    return array_slice($adv, 0, 8);
}

// ------------------------------------------------------------
// 5) SAUVEGARDE / IMPORT
// ------------------------------------------------------------
function jobsEmpreinte(string $titre, ?string $employeur, ?string $lieu): string
{
    return sha1(jobsNorm($titre) . '|' . jobsNorm((string)$employeur) . '|' . jobsNorm((string)$lieu));
}

function jobsCsvToList(string $s): array
{
    $parts = preg_split('/[,;\n]+/', $s);
    $out = [];
    foreach ($parts as $x) {
        $x = trim($x);
        if ($x !== '' && mb_strlen($x) <= 80) $out[mb_strtolower($x)] = $x;
    }
    return array_values($out);
}

function jobsGuessContrat(string $text): ?string
{
    $t = jobsNorm($text);
    $map = ['stage' => 'Stage', 'stagiaire' => 'Stage', 'alternance' => 'Alternance', 'freelance' => 'Freelance', 'consultant' => 'Consultance', 'consultance' => 'Consultance', 'concours' => 'Concours', 'cdi' => 'CDI', 'cdd' => 'CDD'];
    foreach ($map as $k => $v) if (jobsHasPhrase($t, $k)) return $v;
    return null;
}

function jobsGuessLieu(string $text): ?string
{
    $t = jobsNorm($text);
    foreach (jobsBeninCities() as $c) if (jobsHasPhrase($t, $c)) return ucwords($c);
    return null;
}

/** Téléchargement d'une URL (flux ou page). Retourne ['body'=>?string,'final_url'=>string,'error'=>string]. */
function jobsHttpGet(string $url, int $timeout = 25): array
{
    if (!empty($GLOBALS['JOBS_HTTP_STUB']) && is_callable($GLOBALS['JOBS_HTTP_STUB'])) {
        return ($GLOBALS['JOBS_HTTP_STUB'])($url);
    }
    $out = ['body' => null, 'final_url' => $url, 'error' => ''];
    if (!preg_match('#^https?://#i', $url)) { $out['error'] = 'URL invalide.'; return $out; }
    require_once app_path('Support/Legacy/video_embed.php'); // fournit pf_safe_fetch (IP publiques uniquement, redirections revalidées)
    $accept = 'text/html,application/xhtml+xml,application/rss+xml,application/atom+xml,application/xml;q=0.9,*/*;q=0.8';
    $r = pf_safe_fetch($url, $timeout, 3000000, 'PortfolioHub-JobFeed/1.0', ['Accept: ' . $accept, 'Accept-Language: fr,en;q=0.8'], 4);
    if ($r['url'] !== '') $out['final_url'] = $r['url'];
    if ($r['body'] === '' || $r['body'] === null) { $out['error'] = 'Téléchargement impossible (adresse refusée ou site injoignable).'; }
    else $out['body'] = $r['body'];
    return $out;
}

function jobsLooksLikeFeed(string $body): bool
{
    $h = ltrim(substr($body, 0, 2000), "\xEF\xBB\xBF \t\r\n");
    // Une vraie page web (balise <html> ou doctype HTML) n'est jamais un flux, même si elle commence par <?xml
    if (preg_match('/<html[\s>]|<!doctype\s+html/i', $h)) return false;
    return (bool)preg_match('/<(rss|feed|rdf:RDF)[\s>]/i', $h);
}

function jobsToUtf8(string $html): string
{
    if (mb_check_encoding($html, 'UTF-8')) return $html;
    $cs = 'ISO-8859-1';
    if (preg_match('/charset\s*=\s*["\']?([A-Za-z0-9_\-]+)/i', substr($html, 0, 2000), $m)) $cs = $m[1];
    $c = @mb_convert_encoding($html, 'UTF-8', $cs);
    return $c !== false ? $c : mb_convert_encoding($html, 'UTF-8', 'ISO-8859-1');
}

/** Retire les déclarations de charset de la page : le texte est déjà en UTF-8, libxml ne doit pas le relire en Latin-1. */
function jobsStripCharsetMeta(string $html): string
{
    return preg_replace('#<meta\b[^>]*charset[^>]*>#i', '', $html);
}

/** Rend une adresse absolue à partir d'un lien trouvé dans une page. */
function jobsAbsUrl(string $href, string $base): string
{
    $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($href === '' || preg_match('/^(#|mailto:|tel:|javascript:|data:)/i', $href)) return '';
    if (preg_match('#^https?://#i', $href)) return $href;
    $p = parse_url($base);
    if (empty($p['host'])) return '';
    $scheme = $p['scheme'] ?? 'https';
    $origin = $scheme . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    if (strncmp($href, '//', 2) === 0) return $scheme . ':' . $href;
    if ($href[0] === '/') return $origin . $href;
    $path = $p['path'] ?? '/';
    $dir = substr($path, 0, (int)strrpos($path, '/') + 1);
    return $origin . ($dir === '' ? '/' : $dir) . $href;
}

/** Point d'entrée : flux RSS/Atom OU page web (lecture automatique). */
function jobsImportSource(PDO $pdo, array $src, int $maxItems = 80): array
{
    $res = ['ok' => false, 'trouvees' => 0, 'nouvelles' => 0, 'message' => ''];
    if (($src['type'] ?? '') !== 'rss') { $res['message'] = 'Cette source est un simple lien : rien à importer automatiquement.'; return $res; }
    $url = trim((string)$src['url']);
    $url = preg_replace('/#.*$/', '', $url);              // le fragment (#offres) ne sert à rien côté serveur
    if (!preg_match('#^https?://#i', $url)) { $res['message'] = 'URL invalide.'; return $res; }

    $r = jobsHttpGet($url);
    if ($r['body'] === null) {
        $res['message'] = 'Échec du téléchargement : ' . $r['error'];
        return jobsFinishImport($pdo, $src, $res, 'erreur');
    }
    $base = $r['final_url'] !== '' ? $r['final_url'] : $url;
    if (jobsLooksLikeFeed($r['body'])) {
        $fi = jobsItemsFromXml($r['body']);
        if ($fi) return jobsInsertItems($pdo, $src, $fi, $maxItems, 'flux RSS/Atom');
        // Flux illisible : on ne s'arrête pas là, on essaie de le lire comme une page web
    }
    return jobsImportFromHtml($pdo, $src, $r['body'], $base, $maxItems);
}

/** Flux RSS 2.0 / Atom / RSS 1.0 -> liste d'éléments, ou null si le contenu n'est pas du XML de flux. */
function jobsItemsFromXml(string $xmlStr): ?array
{
    $prev = libxml_use_internal_errors(true);
    $xml = simplexml_load_string($xmlStr, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    if ($xml === false) return null;
    $items = [];
    if (isset($xml->channel->item)) {
        foreach ($xml->channel->item as $it) {
            $items[] = ['titre' => (string)$it->title, 'lien' => (string)$it->link, 'desc' => (string)$it->description, 'date' => (string)$it->pubDate];
        }
    } elseif (isset($xml->entry)) {
        foreach ($xml->entry as $it) {
            $lien = '';
            foreach ($it->link as $l) { $a = $l->attributes(); if (!empty($a['href'])) { $lien = (string)$a['href']; break; } }
            $items[] = ['titre' => (string)$it->title, 'lien' => $lien, 'desc' => (string)($it->summary ?: $it->content), 'date' => (string)($it->updated ?: $it->published)];
        }
    } elseif (isset($xml->item)) {
        foreach ($xml->item as $it) {
            $items[] = ['titre' => (string)$it->title, 'lien' => (string)$it->link, 'desc' => (string)$it->description, 'date' => ''];
        }
    } else {
        return null;
    }
    return $items;
}

function jobsImportFromXml(PDO $pdo, array $src, string $xmlStr, int $maxItems = 80): array
{
    $items = jobsItemsFromXml($xmlStr);
    if ($items === null) {
        $res = ['ok' => false, 'trouvees' => 0, 'nouvelles' => 0, 'message' => 'Le contenu n\'est pas un flux RSS/Atom valide.'];
        return jobsFinishImport($pdo, $src, $res, 'erreur');
    }
    return jobsInsertItems($pdo, $src, $items, $maxItems, 'flux RSS/Atom');
}

/** Données structurées « JobPosting » (schema.org) présentes dans une page. */
function jobsItemsFromJsonLd(string $html, string $base): array
{
    $items = [];
    if (!preg_match_all('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $blocks)) return [];
    $walk = function ($node, int $depth) use (&$walk, &$items, $base) {
        if (!is_array($node) || $depth > 6) return;
        $type = $node['@type'] ?? null;
        $isJob = is_string($type) ? strcasecmp($type, 'JobPosting') === 0 : (is_array($type) && in_array('JobPosting', $type, true));
        if ($isJob && !empty($node['title'])) {
            $org = $node['hiringOrganization'] ?? null;
            $employeur = is_array($org) ? (string)($org['name'] ?? '') : (is_string($org) ? $org : '');
            $lieu = '';
            $loc = $node['jobLocation'] ?? null;
            if (is_array($loc)) {
                $loc0 = isset($loc['address']) || isset($loc['@type']) ? $loc : ($loc[0] ?? []);
                $addr = is_array($loc0) ? ($loc0['address'] ?? []) : [];
                if (is_array($addr)) {
                    $parts = array_filter([(string)($addr['addressLocality'] ?? ''), (string)($addr['addressRegion'] ?? '')]);
                    $lieu = implode(', ', $parts);
                    if ($lieu === '' && is_string($addr['addressCountry'] ?? null)) $lieu = $addr['addressCountry'];
                }
            }
            $emp = $node['employmentType'] ?? '';
            $emp = is_array($emp) ? (string)($emp[0] ?? '') : (string)$emp;
            $contrat = ['INTERN' => 'Stage', 'CONTRACTOR' => 'Freelance', 'TEMPORARY' => 'CDD'][strtoupper($emp)] ?? null;
            $url = '';
            if (!empty($node['url']) && is_string($node['url'])) $url = jobsAbsUrl($node['url'], $base);
            if ($url === '') $url = $base;
            $items[] = [
                'titre' => (string)$node['title'], 'lien' => $url,
                'desc' => (string)($node['description'] ?? ''), 'date' => (string)($node['datePosted'] ?? ''),
                'date_limite' => (string)($node['validThrough'] ?? ''), 'employeur' => $employeur, 'lieu' => $lieu,
                'contrat' => $contrat, 'teletravail' => (isset($node['jobLocationType']) && stripos((string)$node['jobLocationType'], 'TELECOMMUTE') !== false) ? 1 : 0,
            ];
        }
        foreach ($node as $v) if (is_array($v)) $walk($v, $depth + 1);
    };
    foreach ($blocks[1] as $raw) {
        $d = json_decode(html_entity_decode(trim($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
        if (is_array($d)) $walk($d, 0);
    }
    return $items;
}

/** Adresses de flux annoncées par la page (<link rel="alternate" ...>), puis /feed/ (WordPress). */
function jobsDiscoverFeeds(string $html, string $base): array
{
    $out = [];
    if (preg_match_all('#<link\b[^>]*>#i', $html, $tags)) {
        foreach ($tags[0] as $tag) {
            if (!preg_match('#rel=["\']?[^"\'>]*alternate#i', $tag)) continue;
            if (!preg_match('#type=["\']?application/(rss|atom)\+xml#i', $tag)) continue;
            if (preg_match('#href=["\']([^"\']+)["\']#i', $tag, $h)) {
                $u = jobsAbsUrl($h[1], $base);
                if ($u !== '') $out[$u] = true;
            }
        }
    }
    $p = parse_url($base);
    if (!empty($p['host'])) {
        $origin = ($p['scheme'] ?? 'https') . '://' . $p['host'];
        $path = rtrim($p['path'] ?? '', '/');
        if ($path !== '') $out[$origin . $path . '/feed/'] = true;
    }
    return array_slice(array_keys($out), 0, 4);
}

function jobsIsNavText(string $norm): bool
{
    static $stop = ['accueil', 'contact', 'contactez nous', 'connexion', 'se connecter', 'inscription', 'a propos', 'mentions legales', 'politique de confidentialite',
        'conditions generales', 'cookies', 'faq', 'voir plus', 'lire la suite', 'en savoir plus', 'read more', 'postuler', 'suivant', 'precedent', 'page suivante',
        'toutes les offres', 'voir toutes les offres', 'nous contacter', 'plan du site', 'newsletter', 'partager', 'imprimer', 'retour', 'haut de page', 'menu'];
    return in_array($norm, $stop, true);
}

function jobsLooksLikeJobText(string $norm): bool
{
    return (bool)preg_match('/\b(recrut|offre|emploi|poste|stage|stagiaire|consultan|cdi|cdd|candidature|appel a|avis de|vacance|manager|charge|assistant|directeur|responsable|technicien|ingenieur|developpeur|comptable|chef de|agent|coordinat|analyste|gestionnaire|chauffeur|infirmier|enseignant|formateur|juriste|secretaire|commercial|designer|graphiste)/', $norm);
}

/** Dernier recours : repère les liens d'offres dans une page de liste (titres d'articles, liens aux intitulés de poste). */
function jobsItemsFromLinks(string $html, string $base, bool $relaxed = false): array
{
    $prev = libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $ok = $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    if (!$ok) return [];
    $xp = new DOMXPath($dom);
    $baseHost = strtolower((string)parse_url($base, PHP_URL_HOST));
    $skipHosts = ['facebook.com', 'twitter.com', 'x.com', 'linkedin.com', 'instagram.com', 'youtube.com', 'whatsapp.com', 'wa.me', 't.me', 'pinterest.com', 'tiktok.com'];
    $heading = []; $keyword = [];

    foreach ($xp->query('//a[@href]') as $a) {
        $text = trim(preg_replace('/\s+/u', ' ', $a->textContent));
        $len = mb_strlen($text);
        if ($len < 12 || $len > 220) continue;
        $norm = jobsNorm($text);
        if ($norm === '' || jobsIsNavText($norm)) continue;
        $url = jobsAbsUrl($a->getAttribute('href'), $base);
        if ($url === '') continue;
        $host = strtolower((string)parse_url($url, PHP_URL_HOST));
        $skip = false;
        foreach ($skipHosts as $sh) if ($host === $sh || substr($host, -strlen($sh) - 1) === '.' . $sh) { $skip = true; break; }
        if ($skip) continue;
        if (rtrim(preg_replace('/#.*$/', '', $url), '/') === rtrim(preg_replace('/#.*$/', '', $base), '/')) continue;

        // Zones à ignorer : menus, pieds de page, barres latérales, en-têtes de site
        $inArticle = $xp->query('ancestor::article', $a)->length > 0;
        $inHeading = $xp->query('ancestor::h1|ancestor::h2|ancestor::h3|ancestor::h4', $a)->length > 0;
        $bad = false;
        for ($n = $a->parentNode; $n instanceof DOMElement; $n = $n->parentNode) {
            $tag = strtolower($n->tagName);
            // body/html décrivent la page entière (Drupal : « one-sidebar sidebar-second ») : ce n'est pas une zone de menu (13/12/2026)
            if ($tag === 'body' || $tag === 'html') break;
            $cls = strtolower($n->getAttribute('class') . ' ' . $n->getAttribute('id'));
            if (in_array($tag, ['nav', 'footer'], true) || (!$relaxed && $tag === 'aside')) { $bad = true; break; }
            if (!$relaxed && $tag === 'header' && !$inArticle) { $bad = true; break; }
            if (preg_match($relaxed ? '/(^|[\s_-])(breadcrumbs?|pagination|cookie|share)([\s_-]|$)/' : '/(^|[\s_-])(menu|navbar|nav|breadcrumbs?|pagination|cookie|social|share|sidebar|footer)([\s_-]|$)/', $cls)) { $bad = true; break; }
        }
        if ($bad) continue;

        // Contexte : texte voisin (article / élément de liste / bloc parent)
        $ctxNode = $a->parentNode;
        foreach ($xp->query('ancestor::article[1]|ancestor::li[1]', $a) as $c) { $ctxNode = $c; break; }
        $ctx = trim(preg_replace('/\s+/u', ' ', $ctxNode ? $ctxNode->textContent : ''));
        $item = ['titre' => $text, 'lien' => $url, 'desc' => $ctx !== $text ? mb_substr($ctx, 0, 600) : '', 'date' => '', 'sameHost' => ($host === $baseHost)];
        if ($inHeading || $inArticle) $heading[$url] = $item;
        elseif (jobsLooksLikeJobText($norm)) $keyword[$url] = $item;
    }
    if ($relaxed) $heading = [];
    $chosen = count($heading) >= 2 ? $heading : (count($heading) + count($keyword) > 0 ? ($keyword ?: $heading) : []);
    return array_slice(array_values($chosen), 0, 60);
}

/** Adresses de flux courantes à essayer pour un site (racine du site et dossier de la page). */
function jobsCommonFeedUrls(string $base): array
{
    $p = parse_url($base);
    if (empty($p['host'])) return [];
    $origin = ($p['scheme'] ?? 'https') . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    $path = rtrim((string)($p['path'] ?? ''), '/');
    $out = [];
    if ($path !== '') { $out[] = $origin . $path . '/feed'; $out[] = $origin . $path . '/rss'; }
    foreach (['/feed', '/feed/', '/rss', '/rss.xml', '/feed.xml', '/atom.xml', '/?feed=rss2'] as $x) $out[] = $origin . $x;
    return array_slice(array_values(array_unique($out)), 0, 8);
}

/** API REST de WordPress : derniers articles dont le titre ressemble à une offre. */
function jobsItemsFromWpApi(string $base): array
{
    $p = parse_url($base);
    if (empty($p['host'])) return [];
    $origin = ($p['scheme'] ?? 'https') . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    $r = jobsHttpGet($origin . '/wp-json/wp/v2/posts?per_page=40&_fields=title,link,date,excerpt');
    if ($r['body'] === null) return [];
    $d = json_decode(ltrim($r['body'], "\xEF\xBB\xBF \t\r\n"), true);
    if (!is_array($d) || !isset($d[0]) || !is_array($d[0])) return [];
    $items = [];
    foreach ($d as $post) {
        if (!is_array($post)) continue;
        $titre = trim(html_entity_decode(strip_tags((string)($post['title']['rendered'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $lien = (string)($post['link'] ?? '');
        if ($titre === '' || $lien === '' || !jobsLooksLikeJobText(jobsNorm($titre))) continue;
        $items[] = ['titre' => $titre, 'lien' => $lien, 'desc' => (string)($post['excerpt']['rendered'] ?? ''), 'date' => (string)($post['date'] ?? '')];
    }
    return $items;
}

/** Fusionne plusieurs listes d'offres trouvées (même lien = une seule offre). */
function jobsMergeItems(array $lists): array
{
    $out = [];
    foreach ($lists as $list) {
        foreach ($list as $it) {
            $lien = preg_replace('/#.*$/', '', trim((string)($it['lien'] ?? '')));
            if ($lien === '' || trim((string)($it['titre'] ?? '')) === '') continue;
            $key = strtolower(rtrim($lien, '/'));
            if (!isset($out[$key])) { $out[$key] = $it; continue; }
            foreach (['desc', 'date', 'date_limite', 'employeur', 'lieu', 'contrat'] as $k) {
                if (empty($out[$key][$k]) && !empty($it[$k])) $out[$key][$k] = $it[$k];
            }
        }
    }
    return array_values($out);
}

/** Pages suivantes d'une liste (rel="next", « Suivant », /page/2/…). */
function jobsNextPageUrls(string $html, string $base): array
{
    $out = [];
    if (preg_match_all('#<(?:a|link)\b[^>]*>#i', $html, $tags)) {
        foreach ($tags[0] as $tag) {
            $isNext = preg_match('#rel=["\']?[^"\'>]*\bnext\b#i', $tag)
                   || preg_match('#class=["\'][^"\']*\b(next|nextpostslink|next-page)\b#i', $tag);
            if ($isNext && preg_match('#href=["\']([^"\']+)["\']#i', $tag, $h)) {
                $u = jobsAbsUrl($h[1], $base);
                if ($u !== '') $out[preg_replace('/#.*$/', '', $u)] = true;
            }
        }
    }
    return array_keys($out);
}

/** Page web : on cumule données structurées, flux, liens de la liste (et pages suivantes), puis filets de secours. */
function jobsImportFromHtml(PDO $pdo, array $src, string $html, string $base, int $maxItems = 80): array
{
    $html = jobsStripCharsetMeta(jobsToUtf8($html));
    $lists = []; $methodes = [];

    $ld = jobsItemsFromJsonLd($html, $base);
    if ($ld) { $lists[] = $ld; $methodes[] = 'données structurées'; }

    foreach (jobsDiscoverFeeds($html, $base) as $feedUrl) {
        if (stripos($feedUrl, 'comments') !== false) continue;
        $f = jobsHttpGet($feedUrl);
        if ($f['body'] !== null && jobsLooksLikeFeed($f['body'])) {
            $fi = jobsItemsFromXml($f['body']);
            if ($fi) { $lists[] = $fi; $methodes[] = 'flux détecté'; }
        }
    }

    $links = jobsItemsFromLinks($html, $base);
    if (count($links) >= 3) {
        // C'est une vraie liste : on lit aussi les pages suivantes (3 maximum)
        $seen = [rtrim(preg_replace('/#.*$/', '', $base), '/') => true];
        $queue = jobsNextPageUrls($html, $base);
        $pages = 0;
        while ($queue && $pages < 3) {
            $nu = array_shift($queue);
            $k = rtrim($nu, '/');
            if (isset($seen[$k])) continue;
            $seen[$k] = true; $pages++;
            $pg = jobsHttpGet($nu);
            if ($pg['body'] === null) break;
            $h2 = jobsStripCharsetMeta(jobsToUtf8($pg['body']));
            $more = jobsItemsFromLinks($h2, $nu);
            if (!$more) break;
            $links = array_merge($links, $more);
            foreach (jobsNextPageUrls($h2, $nu) as $x) if (!isset($seen[rtrim($x, '/')])) $queue[] = $x;
        }
    }
    if ($links) { $lists[] = $links; $methodes[] = 'liens de la page'; }

    $items = jobsMergeItems($lists);

    // Peu de résultats : on tente les filets de secours (flux usuels, API WordPress, liens en mode souple)
    if (count($items) < 3) {
        foreach (jobsCommonFeedUrls($base) as $feedUrl) {
            $f = jobsHttpGet($feedUrl);
            if ($f['body'] !== null && jobsLooksLikeFeed($f['body'])) {
                $fi = jobsItemsFromXml($f['body']);
                if ($fi) { $lists[] = $fi; $methodes[] = 'flux du site'; break; }
            }
        }
        $wp = jobsItemsFromWpApi($base);
        if ($wp) { $lists[] = $wp; $methodes[] = 'API WordPress'; }
        $soft = jobsItemsFromLinks($html, $base, true);
        if ($soft) { $lists[] = $soft; $methodes[] = 'liens (mode souple)'; }
        $items = jobsMergeItems($lists);
    }

    if ($items) return jobsInsertItems($pdo, $src, $items, $maxItems, implode(' + ', array_unique($methodes)));

    $res = ['ok' => false, 'trouvees' => 0, 'nouvelles' => 0,
            'message' => 'Aucune offre détectée sur cette page (elle est peut-être chargée en JavaScript ou protégée). Essaie une autre page du site ou son flux RSS, ou ajoute les offres à la main.'];
    return jobsFinishImport($pdo, $src, $res, 'vide');
}

/** Enregistre les éléments trouvés (titre, lien, court résumé) — jamais le texte complet. */
function jobsInsertItems(PDO $pdo, array $src, array $items, int $maxItems, string $methode = ''): array
{
    $res = ['ok' => false, 'trouvees' => count($items), 'nouvelles' => 0, 'message' => ''];
    if (!$items) {
        $res['message'] = 'Aucune entrée trouvée.';
        return jobsFinishImport($pdo, $src, $res, 'vide');
    }
    $ins = $pdo->prepare("INSERT IGNORE INTO job_offers
        (source_id, titre, employeur, lieu, type_contrat, niveau_etudes, competences, description, lien_source, teletravail, date_publication, date_limite, statut, empreinte)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?, 'actif', ?)");
    $today = date('Y-m-d');
    $n = 0;
    $existsByLink = $pdo->prepare("SELECT id FROM job_offers WHERE lien_source = ? LIMIT 1");
    foreach (array_slice($items, 0, $maxItems) as $it) {
        $titre = trim(html_entity_decode(strip_tags((string)($it['titre'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $lien = trim((string)($it['lien'] ?? ''));
        if ($titre === '' || !preg_match('#^https?://#i', $lien)) continue;
        $titre = mb_substr($titre, 0, 255);
        $desc = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string)($it['desc'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $resume = mb_substr($desc, 0, 280);
        $full = $titre . ' ' . $desc;
        $emp = trim((string)($it['employeur'] ?? ''));
        if ($emp === '') $emp = (string)$src['nom'];
        $emp = mb_substr($emp, 0, 255);
        $lieu = trim((string)($it['lieu'] ?? '')) ?: jobsGuessLieu($full);
        $lieu = $lieu !== null && $lieu !== '' ? mb_substr($lieu, 0, 255) : null;
        $contrat = !empty($it['contrat']) ? $it['contrat'] : jobsGuessContrat($full);
        $skills = jobsExtractSkills($full);
        $niv = jobsLevelFromText($full);
        $ts = !empty($it['date']) ? strtotime((string)$it['date']) : false;
        $datePub = $ts ? date('Y-m-d', $ts) : $today;
        $tl = !empty($it['date_limite']) ? strtotime((string)$it['date_limite']) : false;
        $dateLim = $tl ? date('Y-m-d', $tl) : null;
        if ($dateLim !== null && $dateLim < $today) continue;      // offre déjà expirée : ignorée
        $existsByLink->execute([mb_substr($lien, 0, 600)]);
        if ($existsByLink->fetchColumn()) continue;                 // même lien déjà importé
        $ins->execute([
            (int)$src['id'], $titre, $emp, $lieu, $contrat, $niv,
            $skills ? json_encode(array_values($skills), JSON_UNESCAPED_UNICODE) : null,
            $resume !== '' ? $resume : null, mb_substr($lien, 0, 600),
            !empty($it['teletravail']) ? 1 : 0, $datePub, $dateLim,
            sha1(jobsNorm($titre) . '|' . jobsNorm($emp) . '|' . jobsNorm((string)$lieu) . '|' . strtolower(rtrim($lien, '/'))),
        ]);
        $n += $ins->rowCount() > 0 ? 1 : 0;
    }
    $res['ok'] = true;
    $res['nouvelles'] = $n;
    $res['message'] = $n . ' nouvelle(s) offre(s) sur ' . $res['trouvees'] . ' trouvée(s)' . ($methode !== '' ? ' (' . $methode . ')' : '') . '.';
    return jobsFinishImport($pdo, $src, $res, 'ok');
}

function jobsFinishImport(PDO $pdo, array $src, array $res, string $statut): array
{
    try {
        $pdo->prepare("UPDATE job_sources SET derniere_execution = NOW(), dernier_statut = ?, derniere_erreur = ?, nb_importees = nb_importees + ? WHERE id = ?")
            ->execute([$statut, $statut === 'ok' ? null : mb_substr($res['message'], 0, 500), (int)$res['nouvelles'], (int)$src['id']]);
        $pdo->prepare("INSERT INTO job_import_log (source_id, nb_trouvees, nb_nouvelles, statut, message) VALUES (?,?,?,?,?)")
            ->execute([(int)$src['id'], (int)$res['trouvees'], (int)$res['nouvelles'], $statut, mb_substr($res['message'], 0, 500)]);
    } catch (Exception $e) {}
    return $res;
}

/** Marque comme expirées les offres dont la date limite est passée. */
function jobsExpireOld(PDO $pdo): int
{
    $st = $pdo->prepare("UPDATE job_offers SET statut = 'expire' WHERE statut = 'actif' AND date_limite IS NOT NULL AND date_limite < CURDATE()");
    $st->execute();
    $n = $st->rowCount();
    // sans date limite : expirée après « duree_vie_offre_jours » jours (demande du 19/12/2026)
    $st = $pdo->prepare("UPDATE job_offers SET statut = 'expire' WHERE statut = 'actif' AND date_limite IS NULL AND COALESCE(date_publication, DATE(created_at)) < ?");
    $st->execute([\App\Services\Jobs\JobSearchEngine::limiteActualite()]);
    return $n + $st->rowCount();
}


// ------------------------------------------------------------
// 6) IMPORT AUTOMATIQUE (sans cron) + « version » pour l'actualisation en direct
// ------------------------------------------------------------
/** Lit les sources dont la fréquence est écoulée. Chaque source est réservée atomiquement : jamais lue deux fois en même temps. */
function jobsAutoImportDue(PDO $pdo, int $maxSources = 2, int $budgetSeconds = 25): array
{
    $t0 = time();
    $out = ['sources' => 0, 'nouvelles' => 0];
    try { jobsExpireOld($pdo); } catch (Exception $e) {}
    $due = $pdo->query("SELECT * FROM job_sources
                        WHERE actif = 1 AND type = 'rss'
                          AND (derniere_execution IS NULL OR derniere_execution <= DATE_SUB(NOW(), INTERVAL frequence_heures HOUR))
                        ORDER BY (derniere_execution IS NULL) DESC, derniere_execution ASC
                        LIMIT " . (int)$maxSources)->fetchAll(PDO::FETCH_ASSOC);
    foreach ($due as $src) {
        if (time() - $t0 > $budgetSeconds) break;
        $claim = $pdo->prepare("UPDATE job_sources SET derniere_execution = NOW()
                                WHERE id = ? AND (derniere_execution IS NULL OR derniere_execution <= DATE_SUB(NOW(), INTERVAL frequence_heures HOUR))");
        $claim->execute([(int)$src['id']]);
        if ($claim->rowCount() < 1) continue;       // une autre requête s'en occupe déjà
        @set_time_limit(60);
        $r = jobsImportSource($pdo, $src);
        $out['sources']++;
        $out['nouvelles'] += (int)$r['nouvelles'];
    }
    return $out;
}

/** Empreinte de l'état des offres/sources : change dès qu'une offre ou une source est ajoutée, modifiée ou supprimée. */
function jobsVersion(PDO $pdo, bool $admin = false): string
{
    if ($admin) {
        $a = $pdo->query("SELECT COUNT(*), COALESCE(MAX(id),0), COALESCE(MAX(updated_at),'0'), COALESCE(SUM(statut='actif'),0) FROM job_offers")->fetch(PDO::FETCH_NUM);
        $b = $pdo->query("SELECT COUNT(*), COALESCE(MAX(derniere_execution),'0'), COALESCE(SUM(actif),0), COALESCE(SUM(nb_importees),0) FROM job_sources")->fetch(PDO::FETCH_NUM);
        $c = $pdo->query("SELECT COALESCE(SUM(nb_clics),0), COUNT(*) FROM job_user_actions")->fetch(PDO::FETCH_NUM);
        return md5(json_encode([$a, $b, $c]));
    }
    $a = $pdo->query("SELECT COUNT(*), COALESCE(MAX(id),0), COALESCE(MAX(updated_at),'0') FROM job_offers WHERE statut = 'actif' AND (date_limite IS NULL OR date_limite >= CURDATE())")->fetch(PDO::FETCH_NUM);
    return md5(json_encode($a));
}
