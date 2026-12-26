<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Noyau;

use App\Services\Opportunites\Classement\Intitules;

/**
 * Métiers dans la langue des annonces du pays cherché (D-086) : « comptable » en Allemagne → « Buchhalter », au Nigeria → « accountant ».
 * Tableau écrit à la main (gratuit, immédiat) ; pour un métier absent, l'IA complète une fois par métier et par pays (job_synonyms).
 * Clé = code de l'intitulé (Intitules::BASE).
 */
final class Traduction
{
    public const LANGUES = ['en', 'de', 'es', 'pt', 'it', 'nl'];

    /** Seconde série (métiers les plus cherchés) : code => [ar, tr, pl, ro, ru, id] ; un métier absent est cherché en anglais. */
    public const LANGUES_2 = ['ar', 'tr', 'pl', 'ro', 'ru', 'id'];

    private const METIERS_2 = [
        'comptable' => ['محاسب', 'muhasebeci', 'księgowy', 'contabil', 'бухгалтер', 'akuntan'],
        'caissier' => ['كاشير', 'kasiyer', 'kasjer', 'casier', 'кассир', 'kasir'],
        'assistant_administratif' => ['مساعد إداري', 'idari asistan', 'asystent administracyjny', 'asistent administrativ', 'административный помощник', 'staf administrasi'],
        'secretaire' => ['سكرتيرة', 'sekreter', 'sekretarka', 'secretară', 'секретарь', 'sekretaris'],
        'rh' => ['موارد بشرية', 'insan kaynakları', 'specjalista hr', 'resurse umane', 'специалист по персоналу', 'staf hrd'],
        'juriste' => ['محامي', 'avukat', 'prawnik', 'jurist', 'юрист', 'staf legal'],
        'logisticien' => ['لوجستيات', 'lojistik uzmanı', 'logistyk', 'logistician', 'логист', 'staf logistik'],
        'commercial' => ['مندوب مبيعات', 'satış temsilcisi', 'przedstawiciel handlowy', 'reprezentant vânzări', 'менеджер по продажам', 'sales'],
        'vendeur' => ['بائع', 'satış danışmanı', 'sprzedawca', 'vânzător', 'продавец', 'pramuniaga'],
        'marketing' => ['تسويق', 'pazarlama uzmanı', 'specjalista ds. marketingu', 'specialist marketing', 'маркетолог', 'staf marketing'],
        'graphiste' => ['مصمم جرافيك', 'grafik tasarımcı', 'grafik', 'designer grafic', 'графический дизайнер', 'desainer grafis'],
        'developpeur_web' => ['مطور ويب', 'web geliştirici', 'web developer', 'programator web', 'веб разработчик', 'web developer'],
        'developpeur' => ['مبرمج', 'yazılım geliştirici', 'programista', 'programator', 'программист', 'programmer'],
        'data' => ['محلل بيانات', 'veri analisti', 'analityk danych', 'analist date', 'аналитик данных', 'data analyst'],
        'chef_projet' => ['مدير مشروع', 'proje yöneticisi', 'kierownik projektu', 'manager de proiect', 'руководитель проекта', 'project manager'],
        'infirmier' => ['ممرض', 'hemşire', 'pielęgniarka', 'asistent medical', 'медсестра', 'perawat'],
        'medecin' => ['طبيب', 'doktor', 'lekarz', 'medic', 'врач', 'dokter'],
        'pharmacien' => ['صيدلي', 'eczacı', 'farmaceuta', 'farmacist', 'фармацевт', 'apoteker'],
        'enseignant' => ['معلم', 'öğretmen', 'nauczyciel', 'profesor', 'учитель', 'guru'],
        'macon' => ['بناء', 'duvarcı', 'murarz', 'zidar', 'каменщик', 'tukang bangunan'],
        'menuisier' => ['نجار', 'marangoz', 'stolarz', 'tâmplar', 'столяр', 'tukang kayu'],
        'plombier' => ['سباك', 'tesisatçı', 'hydraulik', 'instalator', 'сантехник', 'tukang pipa'],
        'electricien' => ['كهربائي', 'elektrikçi', 'elektryk', 'electrician', 'электрик', 'teknisi listrik'],
        'soudeur' => ['لحام', 'kaynakçı', 'spawacz', 'sudor', 'сварщик', 'welder'],
        'mecanicien' => ['ميكانيكي', 'tamirci', 'mechanik', 'mecanic', 'механик', 'mekanik'],
        'ingenieur_genie_civil' => ['مهندس مدني', 'inşaat mühendisi', 'inżynier budownictwa', 'inginer constructor', 'инженер строитель', 'insinyur sipil'],
        'operateur_production' => ['عامل إنتاج', 'üretim operatörü', 'operator produkcji', 'operator producție', 'оператор производства', 'operator produksi'],
        'cuisinier' => ['طباخ', 'aşçı', 'kucharz', 'bucătar', 'повар', 'koki'],
        'serveur' => ['نادل', 'garson', 'kelner', 'ospătar', 'официант', 'pelayan restoran'],
        'chauffeur' => ['سائق', 'şoför', 'kierowca', 'șofer', 'водитель', 'sopir'],
        'livreur' => ['مندوب توصيل', 'kurye', 'kurier', 'curier', 'курьер', 'kurir'],
        'gardien' => ['حارس أمن', 'güvenlik görevlisi', 'pracownik ochrony', 'agent de securitate', 'охранник', 'satpam'],
        'agent_entretien' => ['عامل نظافة', 'temizlik görevlisi', 'sprzątaczka', 'femeie de serviciu', 'уборщик', 'cleaning service'],
        'couturier' => ['خياط', 'terzi', 'krawiec', 'croitor', 'швея', 'penjahit'],
        'coiffeur' => ['حلاق', 'kuaför', 'fryzjer', 'frizer', 'парикмахер', 'penata rambut'],
    ];

    /** code => [en, de, es, pt, it, nl] */
    private const METIERS = [
        'comptable' => ['accountant', 'Buchhalter', 'contable', 'contabilista', 'contabile', 'boekhouder'],
        'auditeur' => ['auditor', 'Wirtschaftsprüfer', 'auditor', 'auditor', 'revisore', 'auditor'],
        'controleur_gestion' => ['financial controller', 'Controller', 'controller financiero', 'controller financeiro', 'controller', 'controller'],
        'analyste_financier' => ['financial analyst', 'Finanzanalyst', 'analista financiero', 'analista financeiro', 'analista finanziario', 'financieel analist'],
        'caissier' => ['cashier', 'Kassierer', 'cajero', 'operador de caixa', 'cassiere', 'kassamedewerker'],
        'charge_credit' => ['loan officer', 'Kreditberater', 'analista de crédito', 'analista de crédito', 'addetto crediti', 'kredietadviseur'],
        'conseiller_clientele' => ['customer advisor', 'Kundenberater', 'asesor comercial', 'consultor de clientes', 'consulente clienti', 'klantadviseur'],
        'assistant_administratif' => ['administrative assistant', 'Verwaltungsassistent', 'asistente administrativo', 'assistente administrativo', 'assistente amministrativo', 'administratief medewerker'],
        'secretaire' => ['secretary', 'Sekretär', 'secretaria', 'secretária', 'segretaria', 'secretaresse'],
        'rh' => ['human resources', 'Personalreferent', 'recursos humanos', 'recursos humanos', 'risorse umane', 'hr medewerker'],
        'juriste' => ['legal officer', 'Jurist', 'abogado', 'jurista', 'giurista', 'jurist'],
        'logisticien' => ['logistics officer', 'Logistiker', 'logística', 'logística', 'addetto logistica', 'logistiek medewerker'],
        'acheteur' => ['buyer', 'Einkäufer', 'comprador', 'comprador', 'buyer', 'inkoper'],
        'commercial' => ['sales representative', 'Vertriebsmitarbeiter', 'comercial', 'comercial', 'agente commerciale', 'verkoper buitendienst'],
        'vendeur' => ['shop assistant', 'Verkäufer', 'vendedor', 'vendedor', 'commesso', 'winkelmedewerker'],
        'marketing' => ['marketing officer', 'Marketing Manager', 'marketing', 'marketing', 'marketing', 'marketing medewerker'],
        'marketing_numerique' => ['digital marketing', 'Online Marketing Manager', 'marketing digital', 'marketing digital', 'digital marketing', 'online marketeer'],
        'community_manager' => ['community manager', 'Social Media Manager', 'community manager', 'gestor de redes sociais', 'social media manager', 'social media manager'],
        'createur_contenu' => ['content creator', 'Content Creator', 'creador de contenido', 'criador de conteúdo', 'content creator', 'content creator'],
        'communication' => ['communication officer', 'Kommunikationsmanager', 'comunicación', 'comunicação', 'addetto comunicazione', 'communicatiemedewerker'],
        'graphiste' => ['graphic designer', 'Grafikdesigner', 'diseñador gráfico', 'designer gráfico', 'grafico', 'grafisch ontwerper'],
        'photographe' => ['photographer', 'Fotograf', 'fotógrafo', 'fotógrafo', 'fotografo', 'fotograaf'],
        'developpeur_web' => ['web developer', 'Webentwickler', 'desarrollador web', 'desenvolvedor web', 'sviluppatore web', 'webontwikkelaar'],
        'developpeur_mobile' => ['mobile developer', 'App Entwickler', 'desarrollador móvil', 'desenvolvedor mobile', 'sviluppatore mobile', 'app ontwikkelaar'],
        'developpeur' => ['software developer', 'Softwareentwickler', 'desarrollador de software', 'desenvolvedor de software', 'sviluppatore software', 'softwareontwikkelaar'],
        'data' => ['data analyst', 'Data Analyst', 'analista de datos', 'analista de dados', 'data analyst', 'data analist'],
        'cybersecurite' => ['cybersecurity', 'IT Security', 'ciberseguridad', 'cibersegurança', 'cybersecurity', 'cybersecurity'],
        'ui_ux' => ['ux designer', 'UX Designer', 'diseñador ux', 'designer ux', 'ux designer', 'ux designer'],
        'reseaux_informatique' => ['network engineer', 'Systemadministrator', 'administrador de sistemas', 'técnico de informática', 'sistemista', 'systeembeheerder'],
        'support_distance' => ['customer support', 'Kundenservice', 'atención al cliente', 'atendimento ao cliente', 'assistenza clienti', 'klantenservice'],
        'assistant_virtuel' => ['virtual assistant', 'Virtuelle Assistenz', 'asistente virtual', 'assistente virtual', 'assistente virtuale', 'virtual assistant'],
        'ia_automatisation' => ['ai engineer', 'KI Entwickler', 'ingeniero de inteligencia artificial', 'engenheiro de ia', 'ai engineer', 'ai engineer'],
        'chef_projet' => ['project manager', 'Projektmanager', 'jefe de proyecto', 'gestor de projetos', 'project manager', 'projectmanager'],
        'infirmier' => ['nurse', 'Pflegefachkraft', 'enfermero', 'enfermeiro', 'infermiere', 'verpleegkundige'],
        'sage_femme' => ['midwife', 'Hebamme', 'matrona', 'enfermeira obstetra', 'ostetrica', 'verloskundige'],
        'medecin' => ['doctor', 'Arzt', 'médico', 'médico', 'medico', 'arts'],
        'pharmacien' => ['pharmacist', 'Apotheker', 'farmacéutico', 'farmacêutico', 'farmacista', 'apotheker'],
        'laborantin' => ['laboratory technician', 'Laborant', 'técnico de laboratorio', 'técnico de laboratório', 'tecnico di laboratorio', 'laborant'],
        'enseignant' => ['teacher', 'Lehrer', 'profesor', 'professor', 'insegnante', 'leraar'],
        'travailleur_social' => ['social worker', 'Sozialarbeiter', 'trabajador social', 'assistente social', 'assistente sociale', 'maatschappelijk werker'],
        'ong' => ['program officer', 'Programmreferent', 'oficial de programa', 'oficial de programa', 'program officer', 'programmamedewerker'],
        'macon' => ['mason', 'Maurer', 'albañil', 'pedreiro', 'muratore', 'metselaar'],
        'menuisier' => ['carpenter', 'Tischler', 'carpintero', 'carpinteiro', 'falegname', 'timmerman'],
        'plombier' => ['plumber', 'Anlagenmechaniker', 'fontanero', 'canalizador', 'idraulico', 'loodgieter'],
        'electricien' => ['electrician', 'Elektriker', 'electricista', 'eletricista', 'elettricista', 'elektricien'],
        'soudeur' => ['welder', 'Schweißer', 'soldador', 'soldador', 'saldatore', 'lasser'],
        'mecanicien' => ['mechanic', 'Kfz-Mechatroniker', 'mecánico', 'mecânico', 'meccanico', 'monteur'],
        'frigoriste' => ['hvac technician', 'Kältetechniker', 'técnico en refrigeración', 'técnico de refrigeração', 'frigorista', 'koeltechnicus'],
        'couturier' => ['tailor', 'Schneider', 'costurero', 'costureira', 'sarto', 'kleermaker'],
        'coiffeur' => ['hairdresser', 'Friseur', 'peluquero', 'cabeleireiro', 'parrucchiere', 'kapper'],
        'ingenieur_genie_civil' => ['civil engineer', 'Bauingenieur', 'ingeniero civil', 'engenheiro civil', 'ingegnere civile', 'civiel ingenieur'],
        'technicien_maintenance' => ['maintenance technician', 'Instandhaltungstechniker', 'técnico de mantenimiento', 'técnico de manutenção', 'manutentore', 'onderhoudsmonteur'],
        'operateur_production' => ['production operator', 'Produktionsmitarbeiter', 'operario de producción', 'operador de produção', 'operaio di produzione', 'productiemedewerker'],
        'cuisinier' => ['cook', 'Koch', 'cocinero', 'cozinheiro', 'cuoco', 'kok'],
        'serveur' => ['waiter', 'Servicekraft', 'camarero', 'empregado de mesa', 'cameriere', 'ober'],
        'receptionniste_hotel' => ['hotel receptionist', 'Hotelrezeptionist', 'recepcionista de hotel', 'recepcionista de hotel', 'receptionist hotel', 'hotelreceptionist'],
        'chauffeur' => ['driver', 'Fahrer', 'conductor', 'motorista', 'autista', 'chauffeur'],
        'livreur' => ['delivery driver', 'Zusteller', 'repartidor', 'entregador', 'fattorino', 'bezorger'],
        'gardien' => ['security guard', 'Sicherheitsmitarbeiter', 'vigilante de seguridad', 'segurança', 'guardia giurata', 'beveiliger'],
        'agent_entretien' => ['cleaner', 'Reinigungskraft', 'limpiador', 'auxiliar de limpeza', 'addetto pulizie', 'schoonmaker'],
        'aide_domicile' => ['caregiver', 'Haushaltshilfe', 'cuidador', 'cuidador', 'badante', 'thuishulp'],
        'agronome' => ['agronomist', 'Agraringenieur', 'ingeniero agrónomo', 'agrónomo', 'agronomo', 'agronoom'],
        'ouvrier_agricole' => ['farm worker', 'Erntehelfer', 'trabajador agrícola', 'trabalhador agrícola', 'operaio agricolo', 'medewerker landbouw'],
        'solaire' => ['solar technician', 'Solarteur', 'instalador solar', 'instalador solar', 'installatore fotovoltaico', 'zonnepanelen monteur'],
        'environnement' => ['environmental officer', 'Umweltmanager', 'técnico medioambiental', 'técnico ambiental', 'tecnico ambientale', 'milieuadviseur'],
        'consultant' => ['consultant', 'Berater', 'consultor', 'consultor', 'consulente', 'consultant'],
    ];

    /** Tous les intitulés traduits d'un code (reconnaissance des titres étrangers et recherche dans la base). @return list<string> */
    public static function termes(string $code): array
    {
        return array_values(array_unique(array_merge(self::METIERS[$code] ?? [], self::METIERS_2[$code] ?? [])));
    }

    /** @return array<string,list<string>> */
    public static function tous(): array
    {
        return self::METIERS;
    }

    /** Métier dans cette langue, ou null si le tableau ne le connaît pas. Les précisions tapées sont gardées (« comptable senior » → « accountant senior »). */
    public static function metier(string $metier, string $langue): ?string
    {
        $r = trim($metier) !== '' ? Intitules::reperer($metier) : null;
        if ($r === null) {
            return null;
        }
        $i = array_search($langue, self::LANGUES, true);
        $i2 = array_search($langue, self::LANGUES_2, true);
        if ($langue === 'fr') {
            // un métier tapé en anglais pour un pays francophone est cherché en français ; tapé en français, il reste tel quel
            $etranger = in_array($r['variante'], array_map([Texte::class, 'normaliser'], self::termes($r['code'])), true);
            $libelle = (string) (Intitules::BASE[$r['code']][1] ?? '');
            $terme = $etranger && $libelle !== '' && ! str_contains(Texte::normaliser($libelle), $r['variante']) ? $libelle : null;
        } else {
            $terme = $i2 !== false ? (self::METIERS_2[$r['code']][$i2] ?? self::METIERS[$r['code']][0] ?? null) : ($i === false ? null : (self::METIERS[$r['code']][$i] ?? null));
        }
        if ($terme === null) {
            return null;
        }

        return trim((string) preg_replace('/\s+/', ' ', str_replace(' ' . $r['variante'] . ' ', ' ' . $terme . ' ', ' ' . Texte::normaliser($metier) . ' ')));
    }
}
