<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Classement;

use App\Services\Opportunites\Noyau\Texte;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Référentiel des intitulés de métier (spécification § 10 ter, correction du 19/12/2026).
 *
 *  - Un intitulé canonique regroupe ses variantes (« Développeur web » couvre « dev web », « web developer »…), rangé dans une famille.
 *  - Le référentiel de base (BASE) couvre les métiers de bureau, manuels, de proximité, agricoles, numériques, de l'économie verte
 *    et les missions courtes ; il est inséré au premier usage, sans jamais écraser ce que l'administrateur a changé.
 *  - Une offre valide reçoit intitule_id ; un titre inconnu est observé (intitules_observes) et, quand il réunit 5 offres,
 *    3 employeurs et 2 sources distincts, il devient un intitulé « candidat » utilisable (le référentiel s'agrandit seul).
 * Aucun appel externe.
 */
final class Intitules
{
    /** code => [famille, libellé, variantes]. Les variantes sont comparées après normalisation (minuscules, sans accents). */
    public const BASE = [
        // bureau, gestion, finance
        'comptable' => ['finance', 'Comptable', ['comptable', 'aide comptable', 'assistant comptable', 'chef comptable', 'accountant', 'accounting', 'comptabilite']],
        'auditeur' => ['finance', 'Auditeur', ['auditeur', 'audit', 'auditor', 'controleur interne']],
        'controleur_gestion' => ['finance', 'Contrôleur de gestion', ['controleur de gestion', 'controle de gestion', 'financial controller']],
        'analyste_financier' => ['finance', 'Analyste financier', ['analyste financier', 'financial analyst', 'charge des finances', 'responsable financier', 'directeur financier']],
        'caissier' => ['commerce', 'Caissier', ['caissier', 'caissiere', 'cashier', 'agent de caisse']],
        'charge_credit' => ['finance', 'Chargé de crédit', ['charge de credit', 'agent de credit', 'loan officer', 'credit officer', 'microfinance']],
        'conseiller_clientele' => ['commerce', 'Conseiller clientèle', ['conseiller clientele', 'charge de clientele', 'customer advisor', 'relation client']],
        'assistant_administratif' => ['administration', 'Assistant administratif', ['assistant administratif', 'assistante administrative', 'administrative assistant', 'agent administratif', 'assistant de direction', 'office assistant']],
        'secretaire' => ['administration', 'Secrétaire', ['secretaire', 'secretary', 'receptionniste', 'receptionist', 'hotesse d accueil']],
        'rh' => ['ressources_humaines', 'Chargé des ressources humaines', ['ressources humaines', 'charge rh', 'responsable rh', 'gestionnaire rh', 'human resources', 'hr officer', 'recruteur', 'talent acquisition']],
        'juriste' => ['juridique', 'Juriste', ['juriste', 'legal officer', 'conseiller juridique', 'avocat', 'lawyer', 'notaire', 'clerc']],
        'logisticien' => ['logistique', 'Logisticien', ['logisticien', 'logistique', 'logistics', 'supply chain', 'gestionnaire de stock', 'magasinier', 'storekeeper', 'approvisionnement', 'procurement']],
        'acheteur' => ['logistique', 'Acheteur', ['acheteur', 'buyer', 'charge des achats', 'purchasing']],
        // commerce, communication
        'commercial' => ['commerce', 'Commercial', ['commercial', 'commerciale', 'agent commercial', 'sales', 'sales representative', 'business developer', 'delegue commercial', 'vendeur terrain', 'televendeur', 'teleconseiller']],
        'vendeur' => ['commerce', 'Vendeur en boutique', ['vendeur', 'vendeuse', 'vente en boutique', 'shop assistant', 'conseiller de vente', 'merchandiser']],
        'commerce_ambulant' => ['commerce', 'Commerce ambulant', ['commerce ambulant', 'vendeur ambulant', 'street vendor']],
        'marketing' => ['communication', 'Chargé de marketing', ['marketing', 'charge de marketing', 'marketing officer', 'chef de produit', 'brand manager']],
        'marketing_numerique' => ['numerique', 'Marketing numérique', ['marketing digital', 'marketing numerique', 'digital marketing', 'seo', 'growth', 'traffic manager']],
        'community_manager' => ['numerique', 'Community manager', ['community manager', 'gestionnaire de communaute', 'social media manager', 'animateur reseaux sociaux']],
        'createur_contenu' => ['numerique', 'Créateur de contenu', ['createur de contenu', 'content creator', 'redacteur web', 'copywriter', 'videaste', 'motion designer']],
        'communication' => ['communication', 'Chargé de communication', ['charge de communication', 'communication officer', 'responsable communication', 'attache de presse', 'journaliste', 'journalist']],
        'graphiste' => ['art_medias', 'Graphiste', ['graphiste', 'graphic designer', 'infographiste', 'designer graphique']],
        'photographe' => ['art_medias', 'Photographe', ['photographe', 'photographer', 'cameraman', 'monteur video']],
        // numérique
        'developpeur_web' => ['numerique', 'Développeur web', ['developpeur web', 'dev web', 'web developer', 'developpeur front end', 'developpeur frontend', 'developpeur back end', 'developpeur full stack', 'fullstack developer', 'developpeur php', 'developpeur javascript']],
        'developpeur_mobile' => ['numerique', 'Développeur mobile', ['developpeur mobile', 'mobile developer', 'developpeur android', 'developpeur ios', 'developpeur flutter']],
        'developpeur' => ['numerique', 'Développeur logiciel', ['developpeur', 'software developer', 'software engineer', 'programmeur', 'ingenieur logiciel']],
        'data' => ['numerique', 'Analyste de données', ['data analyst', 'analyste de donnees', 'data scientist', 'data engineer', 'business intelligence', 'statisticien']],
        'cybersecurite' => ['numerique', 'Spécialiste cybersécurité', ['cybersecurite', 'cybersecurity', 'securite informatique', 'analyste soc', 'pentester']],
        'ui_ux' => ['numerique', 'Designer UI/UX', ['ui ux', 'ux designer', 'ui designer', 'product designer', 'design d interface']],
        'reseaux_informatique' => ['numerique', 'Technicien réseaux et systèmes', ['administrateur systeme', 'administrateur reseau', 'technicien reseau', 'network engineer', 'system administrator', 'technicien informatique', 'informaticien', 'it support', 'helpdesk']],
        'support_distance' => ['numerique', 'Support client à distance', ['support client', 'customer support', 'customer service', 'service client', 'call center', 'centre d appel']],
        'assistant_virtuel' => ['numerique', 'Assistant virtuel', ['assistant virtuel', 'assistante virtuelle', 'virtual assistant']],
        'ia_automatisation' => ['numerique', 'IA et automatisation', ['intelligence artificielle', 'machine learning', 'ai engineer', 'automatisation', 'prompt engineer']],
        'chef_projet' => ['administration', 'Chef de projet', ['chef de projet', 'project manager', 'coordinateur de projet', 'project coordinator', 'charge de projet']],
        // santé, éducation, social
        'infirmier' => ['sante', 'Infirmier', ['infirmier', 'infirmiere', 'nurse', 'aide soignant', 'aide soignante']],
        'sage_femme' => ['sante', 'Sage-femme', ['sage femme', 'midwife', 'maieuticien']],
        'medecin' => ['sante', 'Médecin', ['medecin', 'doctor', 'physician', 'medecin generaliste', 'chirurgien']],
        'pharmacien' => ['sante', 'Pharmacien', ['pharmacien', 'pharmacist', 'assistant en pharmacie', 'vendeur en pharmacie', 'auxiliaire en pharmacie']],
        'laborantin' => ['sante', 'Technicien de laboratoire', ['laborantin', 'technicien de laboratoire', 'lab technician', 'biologiste']],
        'enseignant' => ['enseignement', 'Enseignant', ['enseignant', 'professeur', 'teacher', 'instituteur', 'institutrice', 'educateur', 'formateur', 'trainer', 'repetiteur', 'tuteur']],
        'travailleur_social' => ['ong_developpement', 'Travailleur social', ['travailleur social', 'assistant social', 'social worker', 'animateur communautaire', 'agent communautaire']],
        'ong' => ['ong_developpement', 'Chargé de programme (ONG)', ['charge de programme', 'program officer', 'humanitaire', 'suivi evaluation', 'monitoring evaluation', 'm e officer', 'chef de mission']],
        // BTP, manuels et techniques
        'macon' => ['btp', 'Maçon', ['macon', 'maconnerie', 'mason', 'bricklayer', 'carreleur', 'coffreur', 'ferrailleur']],
        'menuisier' => ['btp', 'Menuisier', ['menuisier', 'menuiserie', 'carpenter', 'ebeniste', 'charpentier']],
        'plombier' => ['btp', 'Plombier', ['plombier', 'plomberie', 'plumber']],
        'electricien' => ['btp', 'Électricien bâtiment', ['electricien', 'electricite batiment', 'electrician', 'electrotechnicien']],
        'soudeur' => ['industrie', 'Soudeur', ['soudeur', 'soudure', 'welder', 'chaudronnier']],
        'mecanicien' => ['industrie', 'Mécanicien auto et moto', ['mecanicien', 'mecanique auto', 'mecanique moto', 'mechanic', 'garagiste', 'tolier']],
        'frigoriste' => ['industrie', 'Frigoriste et climatisation', ['frigoriste', 'froid et climatisation', 'climatisation', 'hvac technician']],
        'couturier' => ['artisanat', 'Couturier', ['couturier', 'couturiere', 'couture', 'tailleur', 'tailor', 'styliste', 'modeliste']],
        'coiffeur' => ['artisanat', 'Coiffeur et esthétique', ['coiffeur', 'coiffeuse', 'hairdresser', 'estheticienne', 'esthetique', 'maquilleuse', 'barbier']],
        'ingenieur_genie_civil' => ['btp', 'Ingénieur génie civil', ['ingenieur genie civil', 'ingenieur civil', 'genie civil', 'civil engineer', 'conducteur de travaux', 'chef de chantier', 'topographe', 'dessinateur projeteur']],
        'technicien_maintenance' => ['industrie', 'Technicien de maintenance', ['technicien de maintenance', 'maintenance technician', 'agent de maintenance', 'electromecanicien']],
        'operateur_production' => ['industrie', 'Opérateur de production', ['operateur de production', 'production operator', 'ouvrier', 'manutentionnaire', 'agent de production']],
        // proximité, hôtellerie, transport, sécurité
        'cuisinier' => ['hotellerie', 'Cuisinier', ['cuisinier', 'cuisiniere', 'cook', 'chef de cuisine', 'commis de cuisine', 'patissier', 'boulanger']],
        'serveur' => ['hotellerie', 'Serveur', ['serveur', 'serveuse', 'waiter', 'barman', 'restauration']],
        'receptionniste_hotel' => ['hotellerie', 'Réceptionniste d’hôtel', ['receptionniste hotel', 'agent de reception', 'front desk', 'gouvernante', 'femme de chambre', 'housekeeping']],
        'chauffeur' => ['transport', 'Chauffeur', ['chauffeur', 'driver', 'conducteur', 'chauffeur poids lourd', 'chauffeur vtc']],
        'livreur' => ['transport', 'Livreur', ['livreur', 'livreur moto', 'coursier', 'delivery', 'rider', 'zemidjan']],
        'gardien' => ['securite', 'Agent de sécurité', ['gardien', 'vigile', 'agent de securite', 'security guard', 'gardiennage', 'agent de surveillance']],
        'agent_entretien' => ['services', 'Agent d’entretien', ['agent d entretien', 'technicien de surface', 'menagere', 'cleaner', 'nettoyage', 'femme de menage']],
        'aide_domicile' => ['services', 'Service à domicile', ['aide a domicile', 'nounou', 'baby sitter', 'garde d enfants', 'aide menagere', 'domestique', 'caregiver']],
        // agriculture, économie verte
        'agronome' => ['agriculture', 'Agronome', ['agronome', 'ingenieur agronome', 'agronomist', 'technicien agricole', 'conseiller agricole', 'agricultural officer']],
        'ouvrier_agricole' => ['agriculture', 'Ouvrier agricole', ['ouvrier agricole', 'production agricole', 'maraicher', 'farm worker', 'planteur']],
        'eleveur' => ['agriculture', 'Éleveur', ['eleveur', 'elevage', 'aviculteur', 'pisciculteur', 'veterinaire', 'livestock']],
        'agroalimentaire' => ['agriculture', 'Transformation agroalimentaire', ['agroalimentaire', 'transformation agricole', 'food processing', 'qualite agroalimentaire']],
        'agroecologie' => ['agriculture', 'Agroécologie', ['agroecologie', 'agriculture biologique', 'permaculture']],
        'solaire' => ['economie_verte', 'Installateur solaire', ['installateur solaire', 'panneaux solaires', 'energie solaire', 'technicien solaire', 'solar technician', 'photovoltaique', 'energies renouvelables', 'renewable energy']],
        'eau_assainissement' => ['economie_verte', 'Eau et assainissement', ['eau et assainissement', 'wash', 'hydraulicien', 'assainissement', 'water engineer']],
        'dechets' => ['economie_verte', 'Gestion des déchets et recyclage', ['gestion des dechets', 'recyclage', 'waste management', 'collecte des dechets']],
        'efficacite_energetique' => ['economie_verte', 'Efficacité énergétique', ['efficacite energetique', 'energy efficiency', 'auditeur energetique']],
        'environnement' => ['economie_verte', 'Chargé d’environnement', ['environnement', 'environmental officer', 'hse', 'qhse', 'hygiene securite environnement']],
        // missions courtes, indépendants
        'freelance' => ['missions', 'Freelance', ['freelance', 'free lance', 'independant', 'auto entrepreneur']],
        'consultant' => ['missions', 'Consultant', ['consultant', 'consultante', 'consultance', 'consultancy', 'expert']],
        'mission_ponctuelle' => ['missions', 'Mission ponctuelle', ['mission ponctuelle', 'travail a la tache', 'job ponctuel', 'gig', 'enqueteur', 'enumerateur', 'agent recenseur']],
        'benevolat' => ['missions', 'Bénévolat rémunéré', ['benevole', 'benevolat', 'volontaire', 'volunteer', 'volontariat']],
        'stagiaire' => ['stage', 'Stage', ['stage', 'stagiaire', 'internship', 'intern', 'stage academique', 'stage professionnel']],
    ];

    public const MIN_OFFRES = 5;

    public const MIN_EMPLOYEURS = 3;

    public const MIN_SOURCES = 2;

    public static function pret(): bool
    {
        static $ok = false;   // seul « vrai » est gardé : la table peut être créée pendant l'exécution

        return $ok = $ok || (Schema::hasTable('intitules') && Schema::hasTable('intitules_observes'));
    }

    /** Insère le référentiel de base s'il manque (jamais d'écrasement : un intitulé déjà présent est laissé tel quel). */
    public static function semer(): void
    {
        if (! self::pret() || DB::table('intitules')->where('origine', 'base')->count() >= count(self::BASE)) {
            return;
        }
        $lignes = [];
        foreach (self::BASE as $code => [$famille, $libelle, $variantes]) {
            $lignes[] = ['code' => $code, 'famille' => $famille, 'libelle' => $libelle, 'origine' => 'base', 'statut' => 'actif',
                'variantes' => json_encode(array_values(array_unique(array_map([Texte::class, 'normaliser'], [$libelle, ...$variantes]))), JSON_UNESCAPED_UNICODE)];
        }
        DB::table('intitules')->insertOrIgnore($lignes);
        Cache::forget('opp:intitules2');
    }

    /** Index des variantes : forme normalisée => [id, nb de mots], les plus longues d'abord (« developpeur web » avant « developpeur »). */
    private static function index(): array
    {
        return Cache::remember('opp:intitules2', 600, function () {
            self::semer();
            $idx = [];
            $etrangers = [];
            foreach (DB::table('intitules')->where('statut', '!=', 'rejete')->get(['id', 'code', 'variantes']) as $i) {
                foreach ((array) json_decode((string) $i->variantes, true) as $v) {
                    if (is_string($v) && $v !== '' && ! isset($idx[$v])) {
                        $idx[$v] = [(int) $i->id, (string) $i->code];
                    }
                }
                // le même métier dans les autres langues (« Buchhalter », « contable »…), D-086
                foreach (\App\Services\Opportunites\Noyau\Traduction::termes((string) $i->code) as $v) {
                    $etrangers[Texte::normaliser($v)] ??= [(int) $i->id, (string) $i->code];
                }
            }
            $idx += $etrangers;
            uksort($idx, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

            return $idx;
        });
    }

    public static function oublierCache(): void
    {
        Cache::forget('opp:intitules2');
    }

    /** Intitulé d'un titre (variante trouvée en mots entiers dans le titre normalisé), ou null. */
    public static function trouver(string $titre): ?int
    {
        return self::reperer($titre)['id'] ?? null;
    }

    /** Intitulé repéré dans un texte, avec la variante lue. @return array{id:int,code:string,variante:string}|null */
    public static function reperer(string $titre): ?array
    {
        if (! self::pret()) {
            return null;
        }
        $t = ' ' . Texte::normaliser($titre) . ' ';
        foreach (self::index() as $v => $i) {
            if (str_contains($t, ' ' . $v . ' ')) {
                return ['id' => $i[0], 'code' => $i[1], 'variante' => (string) $v];
            }
        }

        return null;
    }

    /** Famille de métiers d'une recherche (« comptable » → finance), ou '' : elle oriente les sites et les formules (D-085). */
    public static function famille(string $metier): string
    {
        $id = trim($metier) !== '' ? self::trouver($metier) : null;

        return $id ? (string) (DB::table('intitules')->where('id', $id)->value('famille') ?? '') : '';
    }

    /** Clé d'un titre inconnu : mots utiles triés, sans genre (h/f), lieu entre parenthèses, niveau ni mots vides. */
    public static function cle(string $titre): string
    {
        $t = (string) preg_replace(['/\(.*?\)/u', '/\b[hf]\s*\/\s*[hf]\b/iu', '/\s[-–—|]\s.*$/u'], ' ', $titre);
        $mots = array_filter(explode(' ', Texte::normaliser($t)), fn ($m) => mb_strlen($m) >= 3 && ! in_array($m, Texte::MOTS_VIDES, true)
            && ! in_array($m, ['senior', 'junior', 'confirme', 'debutant', 'urgent', 'recrute', 'recrutement', 'offre', 'emploi', 'poste', 'avis', 'cdi', 'cdd', 'stage'], true)
            && ! preg_match('/^\d+$/', $m));
        $mots = array_values(array_unique($mots));
        sort($mots);

        return mb_substr(implode(' ', array_slice($mots, 0, 6)), 0, 120);
    }

    /**
     * Range l'intitulé d'une offre valide qui vient d'être enregistrée : intitule_id si connu, sinon observation du titre.
     * Renvoie l'id de l'intitulé, ou null.
     */
    public static function classerOffre(int $offreId, string $titre, string $pays, string $employeur = '', string $source = ''): ?int
    {
        if (! self::pret() || ! Schema::hasColumn('job_offers', 'intitule_id')) {
            return null;
        }
        $id = self::trouver($titre);
        if ($id !== null) {
            DB::table('job_offers')->where('id', $offreId)->update(['intitule_id' => $id]);
            DB::table('intitules')->where('id', $id)->update(['offres_total' => DB::raw('offres_total + 1')]);

            return $id;
        }
        self::observer($titre, $pays, $employeur, $source);

        return null;
    }

    /** Rattrapage : offres actives encore sans intitulé (enregistrées avant le référentiel), par lots. Renvoie le nombre de rattachées. */
    public static function rattraper(int $lot = 500): int
    {
        if (! self::pret() || ! Schema::hasColumn('job_offers', 'intitule_id')) {
            return 0;
        }
        $n = 0;
        $deja = Cache::get('opp:intitules:rattrapage', 0);
        $offres = DB::table('job_offers')->where('statut', 'actif')->whereNull('intitule_id')->where('id', '>', (int) $deja)->orderBy('id')->limit($lot)->get(['id', 'titre']);
        foreach ($offres as $o) {
            if (($id = self::trouver((string) $o->titre)) !== null) {
                DB::table('job_offers')->where('id', $o->id)->update(['intitule_id' => $id]);
                $n++;
            }
        }
        // les titres sans intitulé ne sont pas relus à chaque passage : on reprend après le dernier id vu (remis à zéro chaque jour)
        Cache::put('opp:intitules:rattrapage', $offres->count() < $lot ? 0 : (int) $offres->last()->id, 86400);

        return $n;
    }

    public static function observer(string $titre, string $pays, string $employeur = '', string $source = ''): void
    {
        $cle = self::cle($titre);
        if ($cle === '' || ! preg_match('/^[A-Z]{2}$/', $pays)) {
            return;
        }
        $court = fn (string $s) => $s === '' ? null : substr(sha1(Texte::normaliser($s)), 0, 10);
        $o = DB::table('intitules_observes')->where(['cle' => $cle, 'pays' => $pays])->first();
        if (! $o) {
            DB::table('intitules_observes')->insertOrIgnore(['cle' => $cle, 'pays' => $pays, 'exemple' => mb_substr(trim($titre), 0, 160), 'offres' => 1,
                'employeurs' => json_encode(array_values(array_filter([$court($employeur)]))), 'sources' => json_encode(array_values(array_filter([$court($source)]))),
                'premiere_vue_le' => now(), 'derniere_vue_le' => now()]);

            return;
        }
        $ajouter = function (?string $json, ?string $v) {
            $l = (array) json_decode((string) $json, true);
            if ($v !== null && ! in_array($v, $l, true) && count($l) < 20) {
                $l[] = $v;
            }

            return json_encode(array_values($l));
        };
        DB::table('intitules_observes')->where('id', $o->id)->update(['offres' => (int) $o->offres + 1, 'derniere_vue_le' => now(),
            'employeurs' => $ajouter($o->employeurs, $court($employeur)), 'sources' => $ajouter($o->sources, $court($source))]);
    }

    /**
     * Étape « apprendre » : les titres observés assez souvent (5 offres, 3 employeurs, 2 sources, tous pays réunis) deviennent
     * des intitulés candidats, utilisables aussitôt pour le classement et la recherche. Renvoie le nombre de nouveaux intitulés.
     */
    public static function apprendre(): int
    {
        if (! self::pret()) {
            return 0;
        }
        $n = 0;
        $groupes = DB::table('intitules_observes')->where('statut', 'observe')->get()->groupBy('cle');
        foreach ($groupes as $cle => $obs) {
            $offres = (int) $obs->sum('offres');
            $emp = $src = [];
            foreach ($obs as $o) {
                $emp = array_merge($emp, (array) json_decode((string) $o->employeurs, true));
                $src = array_merge($src, (array) json_decode((string) $o->sources, true));
            }
            if ($offres < self::MIN_OFFRES || count(array_unique($emp)) < self::MIN_EMPLOYEURS || count(array_unique($src)) < self::MIN_SOURCES) {
                continue;
            }
            $exemple = (string) $obs->sortByDesc('offres')->first()->exemple;
            $libelle = mb_strtoupper(mb_substr($exemple, 0, 1)) . mb_substr($exemple, 1);
            $code = 'appris_' . substr(sha1((string) $cle), 0, 12);
            DB::table('intitules')->insertOrIgnore(['code' => $code, 'famille' => 'autres', 'libelle' => mb_substr($libelle, 0, 120),
                'variantes' => json_encode([(string) $cle, Texte::normaliser($exemple)], JSON_UNESCAPED_UNICODE), 'origine' => 'appris', 'statut' => 'candidat',
                'offres_total' => $offres, 'premiere_vue_le' => $obs->min('premiere_vue_le')]);
            $id = (int) DB::table('intitules')->where('code', $code)->value('id');
            DB::table('intitules_observes')->where('cle', $cle)->update(['statut' => 'candidat', 'intitule_id' => $id]);
            $n++;
        }
        if ($n > 0) {
            self::oublierCache();
        }

        return $n;
    }

    /** Décision de l'administrateur sur un nouveau métier : valider, rejeter, ou fusionner (il devient une variante d'un intitulé existant). */
    public static function decider(int $id, string $decision, string $cible = ''): bool
    {
        $i = DB::table('intitules')->where('id', $id)->first();
        if (! $i) {
            return false;
        }
        if ($decision === 'fusionner') {
            $c = DB::table('intitules')->where('code', $cible)->where('id', '!=', $id)->first();
            if (! $c) {
                return false;
            }
            $var = array_values(array_unique(array_merge((array) json_decode((string) $c->variantes, true), (array) json_decode((string) $i->variantes, true))));
            DB::table('intitules')->where('id', $c->id)->update(['variantes' => json_encode($var, JSON_UNESCAPED_UNICODE), 'offres_total' => (int) $c->offres_total + (int) $i->offres_total]);
            if (Schema::hasColumn('job_offers', 'intitule_id')) {
                DB::table('job_offers')->where('intitule_id', $id)->update(['intitule_id' => $c->id]);
            }
            DB::table('intitules_observes')->where('intitule_id', $id)->update(['intitule_id' => $c->id]);
            DB::table('intitules')->where('id', $id)->update(['statut' => 'rejete', 'variantes' => json_encode([])]);
        } else {
            DB::table('intitules')->where('id', $id)->update(['statut' => $decision === 'valider' ? 'actif' : 'rejete', 'origine' => $decision === 'valider' ? 'admin' : $i->origine]);
        }
        self::oublierCache();

        return true;
    }

    public static function libelle(int $id): ?string
    {
        return self::pret() ? (DB::table('intitules')->where('id', $id)->value('libelle') ?: null) : null;
    }
}
