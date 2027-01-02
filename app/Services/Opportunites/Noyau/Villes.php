<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Noyau;

/**
 * Principales villes de chaque pays (19/12/2026, D-048) : relier une ville à son pays.
 *  - la recherche refuse « Togo + Cotonou » (Cotonou est au Bénin) et ne montre pas, au Togo, une offre « … – Cotonou » ;
 *  - le pipeline complète le lieu d'une offre à partir de son titre (« Comptable – Lomé ») et range l'offre dans le pays de sa ville ;
 *  - la page des offres propose les villes du pays choisi.
 * Liste courte et sûre (capitales et grandes villes) : une ville absente n'est jamais refusée, elle est simplement cherchée telle quelle.
 */
final class Villes
{
    public const LISTE = [
        'BJ' => ['Cotonou', 'Porto-Novo', 'Abomey-Calavi', 'Parakou', 'Djougou', 'Bohicon', 'Abomey', 'Natitingou', 'Lokossa', 'Ouidah', 'Kandi', 'Malanville', 'Savalou', 'Sèmè-Kpodji', 'Allada', 'Covè', 'Dassa-Zoumè', 'Nikki', 'Pobè', 'Aplahoué'],
        'TG' => ['Lomé', 'Kara', 'Sokodé', 'Kpalimé', 'Atakpamé', 'Dapaong', 'Tsévié', 'Aného', 'Bassar', 'Mango', 'Notsé', 'Kpagouda', 'Badou', 'Tabligbo', 'Vogan'],
        'CI' => ['Abidjan', 'Yamoussoukro', 'Bouaké', 'Daloa', 'San-Pédro', 'Korhogo', 'Man', 'Gagnoa', 'Divo', 'Abengourou', 'Grand-Bassam', 'Bingerville', 'Anyama', 'Soubré', 'Agboville', 'Dabou', 'Odienné', 'Bondoukou', 'Séguéla', 'Assinie'],
        'SN' => ['Dakar', 'Thiès', 'Touba', 'Saint-Louis', 'Kaolack', 'Ziguinchor', 'Mbour', 'Rufisque', 'Diourbel', 'Louga', 'Tambacounda', 'Kolda', 'Pikine', 'Guédiawaye', 'Diamniadio', 'Saly', 'Fatick', 'Matam', 'Kédougou', 'Sédhiou'],
        'BF' => ['Ouagadougou', 'Bobo-Dioulasso', 'Koudougou', 'Banfora', 'Ouahigouya', 'Kaya', 'Fada N\'Gourma', 'Tenkodogo', 'Dédougou', 'Dori', 'Gaoua', 'Ziniaré'],
        'ML' => ['Bamako', 'Sikasso', 'Ségou', 'Mopti', 'Kayes', 'Koutiala', 'Gao', 'Tombouctou', 'Kati', 'San', 'Kidal'],
        'NE' => ['Niamey', 'Zinder', 'Maradi', 'Agadez', 'Tahoua', 'Dosso', 'Diffa', 'Tillabéri', 'Arlit'],
        'GN' => ['Conakry', 'Nzérékoré', 'Kankan', 'Kindia', 'Labé', 'Boké', 'Mamou', 'Kissidougou', 'Siguiri', 'Faranah'],
        'CM' => ['Douala', 'Yaoundé', 'Bafoussam', 'Garoua', 'Bamenda', 'Maroua', 'Ngaoundéré', 'Bertoua', 'Kribi', 'Limbé', 'Buea', 'Ebolowa', 'Kumba', 'Edéa', 'Dschang'],
        'GA' => ['Libreville', 'Port-Gentil', 'Franceville', 'Oyem', 'Moanda', 'Lambaréné', 'Mouila', 'Akanda', 'Owendo'],
        'CG' => ['Brazzaville', 'Pointe-Noire', 'Dolisie', 'Nkayi', 'Owando', 'Ouesso', 'Impfondo'],
        'CD' => ['Kinshasa', 'Lubumbashi', 'Mbuji-Mayi', 'Kisangani', 'Goma', 'Bukavu', 'Kananga', 'Kolwezi', 'Likasi', 'Matadi', 'Mbandaka', 'Bunia', 'Uvira', 'Kikwit', 'Boma'],
        'TD' => ['N\'Djamena', 'Moundou', 'Abéché', 'Sarh', 'Kélo', 'Am Timan', 'Doba', 'Bongor'],
        'CF' => ['Bangui', 'Bimbo', 'Berbérati', 'Carnot', 'Bambari', 'Bouar', 'Bossangoa'],
        'MG' => ['Antananarivo', 'Toamasina', 'Antsirabe', 'Fianarantsoa', 'Mahajanga', 'Toliara', 'Antsiranana', 'Nosy Be', 'Morondava'],
        'RW' => ['Kigali', 'Butare', 'Gisenyi', 'Ruhengeri', 'Muhanga', 'Rubavu', 'Musanze', 'Huye'],
        'BI' => ['Bujumbura', 'Gitega', 'Ngozi', 'Muyinga', 'Rumonge'],
        'MA' => ['Casablanca', 'Rabat', 'Marrakech', 'Fès', 'Tanger', 'Agadir', 'Meknès', 'Oujda', 'Kénitra', 'Tétouan', 'Salé', 'El Jadida', 'Nador', 'Laâyoune', 'Mohammédia'],
        'TN' => ['Tunis', 'Sfax', 'Sousse', 'Kairouan', 'Bizerte', 'Gabès', 'Ariana', 'Monastir', 'Nabeul', 'Gafsa', 'La Marsa', 'Ben Arous'],
        'DZ' => ['Alger', 'Oran', 'Constantine', 'Annaba', 'Blida', 'Sétif', 'Batna', 'Tlemcen', 'Béjaïa', 'Tizi Ouzou', 'Ouargla', 'Biskra'],
        'MR' => ['Nouakchott', 'Nouadhibou', 'Rosso', 'Kiffa', 'Zouérate', 'Atar'],
        'DJ' => ['Djibouti', 'Ali Sabieh', 'Tadjourah', 'Obock', 'Dikhil'],
        'KM' => ['Moroni', 'Mutsamudu', 'Fomboni'],
        'MU' => ['Port-Louis', 'Curepipe', 'Quatre Bornes', 'Vacoas', 'Rose-Hill', 'Ebène'],
        'HT' => ['Port-au-Prince', 'Cap-Haïtien', 'Gonaïves', 'Les Cayes', 'Pétion-Ville', 'Jacmel', 'Saint-Marc'],
        'GH' => ['Accra', 'Kumasi', 'Tamale', 'Takoradi', 'Cape Coast', 'Tema', 'Sunyani', 'Ho', 'Koforidua'],
        'NG' => ['Lagos', 'Abuja', 'Kano', 'Ibadan', 'Port Harcourt', 'Benin City', 'Kaduna', 'Enugu', 'Jos', 'Ilorin', 'Abeokuta', 'Onitsha', 'Warri', 'Calabar', 'Uyo', 'Owerri'],
        'KE' => ['Nairobi', 'Mombasa', 'Kisumu', 'Nakuru', 'Eldoret', 'Thika', 'Malindi'],
        'ZA' => ['Johannesburg', 'Cape Town', 'Durban', 'Pretoria', 'Port Elizabeth', 'Bloemfontein', 'Sandton', 'Soweto'],
        'ET' => ['Addis Ababa', 'Addis-Abeba', 'Dire Dawa', 'Mekelle', 'Gondar', 'Bahir Dar', 'Hawassa'],
        'EG' => ['Le Caire', 'Cairo', 'Alexandrie', 'Alexandria', 'Gizeh', 'Giza', 'Louxor', 'Assouan'],
        'FR' => ['Paris', 'Marseille', 'Lyon', 'Toulouse', 'Nice', 'Nantes', 'Strasbourg', 'Montpellier', 'Bordeaux', 'Lille', 'Rennes', 'Reims', 'Toulon', 'Grenoble', 'Dijon', 'Angers', 'Nîmes', 'Clermont-Ferrand', 'Le Havre', 'Rouen'],
        'BE' => ['Bruxelles', 'Anvers', 'Gand', 'Charleroi', 'Liège', 'Bruges', 'Namur', 'Louvain', 'Mons'],
        'CH' => ['Zurich', 'Genève', 'Bâle', 'Lausanne', 'Berne', 'Lucerne', 'Lugano', 'Neuchâtel', 'Fribourg'],
        'CA' => ['Toronto', 'Montréal', 'Vancouver', 'Calgary', 'Ottawa', 'Edmonton', 'Québec', 'Winnipeg', 'Gatineau', 'Laval', 'Sherbrooke', 'Halifax'],
        'US' => ['New York', 'Los Angeles', 'Chicago', 'Houston', 'Phoenix', 'Philadelphia', 'San Antonio', 'San Diego', 'Dallas', 'San Francisco', 'Washington', 'Boston', 'Seattle', 'Miami', 'Atlanta'],
        'GB' => ['Londres', 'London', 'Manchester', 'Birmingham', 'Liverpool', 'Leeds', 'Glasgow', 'Édimbourg', 'Edinburgh', 'Bristol'],
        'DE' => ['Berlin', 'Hambourg', 'Munich', 'Cologne', 'Francfort', 'Stuttgart', 'Düsseldorf', 'Leipzig'],
        'AE' => ['Dubaï', 'Dubai', 'Abou Dabi', 'Abu Dhabi', 'Charjah', 'Sharjah', 'Ajman'],
        // reste du monde (D-086)
        'PT' => ['Lisboa', 'Porto', 'Braga', 'Coimbra', 'Faro', 'Setúbal'],
        'ES' => ['Madrid', 'Barcelona', 'Valencia', 'Sevilla', 'Zaragoza', 'Málaga', 'Bilbao', 'Alicante', 'Murcia'],
        'IT' => ['Roma', 'Milano', 'Napoli', 'Torino', 'Bologna', 'Firenze', 'Venezia', 'Genova', 'Palermo', 'Bari', 'Verona'],
        'NL' => ['Amsterdam', 'Rotterdam', 'Den Haag', 'Utrecht', 'Eindhoven', 'Groningen'],
        'IE' => ['Dublin', 'Cork', 'Galway', 'Limerick'],
        'LU' => ['Luxembourg', 'Esch-sur-Alzette'],
        'AT' => ['Wien', 'Graz', 'Linz', 'Salzburg', 'Innsbruck'],
        'PL' => ['Warszawa', 'Kraków', 'Wrocław', 'Poznań', 'Gdańsk', 'Łódź', 'Katowice', 'Szczecin'],
        'RO' => ['București', 'Cluj-Napoca', 'Timișoara', 'Iași', 'Constanța', 'Brașov'],
        'CZ' => ['Praha', 'Brno', 'Ostrava', 'Plzeň'],
        'SK' => ['Bratislava', 'Košice'],
        'HU' => ['Budapest', 'Debrecen', 'Szeged'],
        'GR' => ['Athens', 'Thessaloniki', 'Patras', 'Heraklion'],
        'BG' => ['Sofia', 'Plovdiv', 'Varna', 'Burgas'],
        'HR' => ['Zagreb', 'Split', 'Rijeka'],
        'RS' => ['Beograd', 'Novi Sad', 'Niš'],
        'UA' => ['Kyiv', 'Lviv', 'Odesa', 'Kharkiv', 'Dnipro'],
        'SE' => ['Stockholm', 'Göteborg', 'Malmö', 'Uppsala'],
        'NO' => ['Oslo', 'Bergen', 'Trondheim', 'Stavanger'],
        'DK' => ['København', 'Aarhus', 'Odense', 'Aalborg'],
        'FI' => ['Helsinki', 'Tampere', 'Turku', 'Espoo'],
        'EE' => ['Tallinn', 'Tartu'],
        'LV' => ['Riga'],
        'LT' => ['Vilnius', 'Kaunas'],
        'MT' => ['Valletta'],
        'CY' => ['Nicosia', 'Limassol'],
        'TR' => ['Istanbul', 'Ankara', 'İzmir', 'Bursa', 'Antalya', 'Adana', 'Gaziantep'],
        'RU' => ['Москва', 'Санкт-Петербург', 'Екатеринбург', 'Казань', 'Новосибирск'],
        'KZ' => ['Алматы', 'Астана'],
        'SA' => ['Riyadh', 'Jeddah', 'Dammam', 'Mecca', 'Medina', 'Khobar'],
        'QA' => ['Doha'],
        'KW' => ['Kuwait City'],
        'OM' => ['Muscat', 'Salalah'],
        'BH' => ['Manama'],
        'JO' => ['Amman', 'Irbid', 'Zarqa'],
        'LB' => ['Beirut'],
        'IQ' => ['Baghdad', 'Basra', 'Erbil'],
        'LY' => ['Tripoli', 'Benghazi'],
        'SD' => ['Khartoum'],
        'IL' => ['Tel Aviv', 'Haifa', 'Jerusalem'],
        'IN' => ['Mumbai', 'Delhi', 'Bangalore', 'Hyderabad', 'Chennai', 'Kolkata', 'Pune', 'Ahmedabad', 'Jaipur', 'Noida', 'Gurgaon', 'Nagpur'],
        'PK' => ['Karachi', 'Lahore', 'Islamabad', 'Rawalpindi', 'Faisalabad', 'Peshawar'],
        'BD' => ['Dhaka', 'Chittagong', 'Sylhet', 'Khulna'],
        'LK' => ['Colombo', 'Kandy'],
        'NP' => ['Kathmandu', 'Pokhara'],
        'PH' => ['Manila', 'Quezon City', 'Makati', 'Cebu', 'Davao', 'Taguig'],
        'ID' => ['Jakarta', 'Surabaya', 'Bandung', 'Medan', 'Semarang', 'Denpasar', 'Makassar'],
        'MY' => ['Kuala Lumpur', 'Penang', 'Johor Bahru', 'Petaling Jaya'],
        'SG' => ['Singapore'],
        'TH' => ['Bangkok', 'Chiang Mai', 'Phuket', 'Pattaya'],
        'VN' => ['Hanoi', 'Ho Chi Minh City', 'Da Nang', 'Hai Phong'],
        'KH' => ['Phnom Penh', 'Siem Reap'],
        'MM' => ['Yangon', 'Mandalay'],
        'JP' => ['Tokyo', 'Osaka', 'Kyoto', 'Yokohama', 'Nagoya', 'Fukuoka', 'Sapporo'],
        'KR' => ['Seoul', 'Busan', 'Incheon'],
        'CN' => ['Beijing', 'Shanghai', 'Shenzhen', 'Guangzhou', 'Chengdu'],
        'TW' => ['Taipei', 'Kaohsiung', 'Taichung'],
        'AU' => ['Sydney', 'Melbourne', 'Brisbane', 'Perth', 'Adelaide', 'Canberra'],
        'NZ' => ['Auckland', 'Wellington', 'Christchurch'],
        'BR' => ['São Paulo', 'Rio de Janeiro', 'Brasília', 'Salvador', 'Belo Horizonte', 'Curitiba', 'Fortaleza', 'Recife', 'Porto Alegre', 'Manaus'],
        'MX' => ['Ciudad de México', 'Guadalajara', 'Monterrey', 'Puebla', 'Tijuana', 'Querétaro', 'Cancún', 'Mérida'],
        'CO' => ['Bogotá', 'Medellín', 'Cali', 'Barranquilla', 'Cartagena', 'Bucaramanga'],
        'AR' => ['Buenos Aires', 'Rosario', 'Mendoza', 'La Plata'],
        'CL' => ['Santiago de Chile', 'Valparaíso', 'Antofagasta'],
        'PE' => ['Lima', 'Arequipa', 'Trujillo', 'Cusco'],
        'EC' => ['Quito', 'Guayaquil', 'Cuenca'],
        'VE' => ['Caracas', 'Maracaibo'],
        'BO' => ['La Paz', 'Santa Cruz de la Sierra', 'Cochabamba'],
        'PY' => ['Asunción'],
        'UY' => ['Montevideo'],
        'CR' => ['San José'],
        'PA' => ['Ciudad de Panamá'],
        'GT' => ['Ciudad de Guatemala'],
        'DO' => ['Santo Domingo', 'Punta Cana'],
        'JM' => ['Kingston', 'Montego Bay'],
        'UG' => ['Kampala', 'Entebbe', 'Gulu', 'Mbarara', 'Jinja'],
        'TZ' => ['Dar es Salaam', 'Arusha', 'Dodoma', 'Mwanza', 'Zanzibar'],
        'ZM' => ['Lusaka', 'Ndola', 'Kitwe', 'Livingstone'],
        'ZW' => ['Harare', 'Bulawayo'],
        'MW' => ['Lilongwe', 'Blantyre'],
        'MZ' => ['Maputo', 'Beira', 'Nampula'],
        'AO' => ['Luanda', 'Benguela', 'Lubango', 'Huambo'],
        'NA' => ['Windhoek', 'Walvis Bay'],
        'BW' => ['Gaborone', 'Francistown'],
        'SL' => ['Freetown', 'Bo Town'],
        'LR' => ['Monrovia'],
        'GM' => ['Banjul', 'Serekunda'],
        'GW' => ['Bissau'],
        'CV' => ['Praia', 'Mindelo'],
        'SO' => ['Mogadishu', 'Hargeisa'],
        'SS' => ['Juba'],
        'ER' => ['Asmara'],
        'SC' => ['Victoria Mahé'],
        'GQ' => ['Malabo'],
        'ST' => ['São Tomé'],
        'LS' => ['Maseru'],
        'SZ' => ['Mbabane', 'Manzini'],
    ];

    /** Mêmes villes, écrites autrement dans les annonces : la recherche accepte toutes les écritures (D-086). La première est celle du pays. */
    private const ALIAS = [
        ['Barcelona', 'Barcelone'], ['London', 'Londres'], ['Edinburgh', 'Édimbourg'], ['München', 'Munich'], ['Köln', 'Cologne'], ['Hamburg', 'Hambourg'],
        ['Frankfurt', 'Francfort'], ['Brussels', 'Bruxelles', 'Brussel'], ['Antwerpen', 'Anvers'], ['Gent', 'Gand'], ['Brugge', 'Bruges'], ['Leuven', 'Louvain'],
        ['Genève', 'Geneva', 'Genf'], ['Basel', 'Bâle'], ['Bern', 'Berne'], ['Zürich', 'Zurich'], ['Luzern', 'Lucerne'], ['Dubai', 'Dubaï'], ['Abu Dhabi', 'Abou Dabi'],
        ['Sharjah', 'Charjah'], ['Cairo', 'Le Caire', 'Caire', 'القاهرة'], ['Alexandria', 'Alexandrie', 'الإسكندرية'], ['Giza', 'Gizeh'], ['Addis Ababa', 'Addis-Abeba', 'Addis Abeba'],
        ['Lisboa', 'Lisbonne', 'Lisbon'], ['Roma', 'Rome'], ['Milano', 'Milan'], ['Napoli', 'Naples'], ['Torino', 'Turin'], ['Firenze', 'Florence'], ['Venezia', 'Venise'],
        ['Madrid'], ['Abomey-Calavi', 'Calavi'], ['Sevilla', 'Séville'], ['Valencia', 'Valence'], ['Wien', 'Vienne', 'Vienna'], ['Warszawa', 'Varsovie', 'Warsaw'], ['Praha', 'Prague'],
        ['København', 'Copenhague', 'Copenhagen'], ['Москва', 'Moscou', 'Moscow'], ['Beijing', 'Pékin'], ['Singapore', 'Singapour'], ['Riyadh', 'Riyad', 'الرياض'], ['Jeddah', 'Djeddah', 'جدة'],
        ['São Paulo', 'Sao Paulo'], ['Ciudad de México', 'Mexico'], ['Tangier', 'Tanger'], ['Marrakech', 'Marrakesh'], ['Den Haag', 'La Haye', 'The Hague'],
        ['Johannesburg', 'Joburg'], ['Cape Town', 'Le Cap'], ['Athens', 'Athènes'], ['Delhi', 'New Delhi'], ['Mumbai', 'Bombay'],
        // D-095 : 13 offres sur 18 cachées en cherchant « Bangalore », écrites « Bengaluru »
        ['Bengaluru', 'Bangalore'], ['Kolkata', 'Calcutta'], ['Chennai', 'Madras'], ['Gurugram', 'Gurgaon'], ['Dhaka', 'Dacca'], ['Chittagong', 'Chattogram'], ['Yangon', 'Rangoon'],
        ['Hanoi', 'Hà Nội', 'Ha Noi', 'Hanoï'], ['Ho Chi Minh City', 'Hồ Chí Minh', 'Ho Chi Minh', 'Saigon', 'HCMC'], ['Da Nang', 'Đà Nẵng', 'Danang'], ['Bangkok', 'กรุงเทพ'],
        ['Seoul', '서울', 'Séoul'], ['Busan', '부산'], ['Incheon', '인천'], ['Tokyo', '東京'], ['Osaka', '大阪'], ['Kyoto', '京都'], ['Yokohama', '横浜'], ['Nagoya', '名古屋'], ['Fukuoka', '福岡'],
        ['Shanghai', '上海'], ['Shenzhen', '深圳'], ['Guangzhou', '广州', 'Canton'], ['Taipei', '台北', '臺北'], ['Casablanca', 'الدار البيضاء'], ['Rabat', 'الرباط'], ['Fès', 'Fez', 'فاس'],
        ['Alger', 'Algiers', 'الجزائر العاصمة'], ['Oran', 'وهران'], ['Tunis', 'تونس العاصمة'], ['Doha', 'الدوحة'], ['Kuwait City', 'مدينة الكويت'], ['Muscat', 'Mascate', 'مسقط'], ['Manama', 'المنامة'],
        ['Amman', 'عمان الأردن'], ['Beirut', 'Beyrouth', 'بيروت'], ['Baghdad', 'Bagdad', 'بغداد'], ['Dammam', 'الدمام'], ['Mecca', 'La Mecque', 'Makkah', 'مكة'], ['Medina', 'Médine', 'المدينة المنورة'],
        ['Istanbul', 'İstanbul'], ['Kyiv', 'Kiev', 'Київ'], ['Beograd', 'Belgrade'], ['București', 'Bucarest', 'Bucharest'], ['Kraków', 'Cracovie', 'Krakow'], ['Göteborg', 'Gothenburg'], ['Санкт-Петербург', 'Saint-Pétersbourg', 'Saint Petersburg'],
        ['Nicosia', 'Nicosie'], ['Tripoli', 'طرابلس'], ['Khartoum', 'الخرطوم'], ['Dar es Salaam', 'Dar es-Salaam'], ['Mogadishu', 'Mogadiscio'], ['Bogotá', 'Bogota'], ['Manila', 'Manille'], ['Jakarta', 'Djakarta'],
    ];

    /** Toutes les écritures d'une ville tapée, celle du pays en tête. @return list<string> */
    public static function ecritures(string $ville): array
    {
        $k = Texte::normaliser($ville);
        foreach (self::ALIAS as $g) {
            foreach ($g as $v) {
                if (Texte::normaliser($v) === $k) {
                    return $g;
                }
            }
        }

        return [trim($ville)];
    }

    /** @var array<string,string>|null  ville normalisée => code pays */
    private static ?array $index = null;

    /** Pays d'une ville connue (null si inconnue ou ambiguë). */
    public static function pays(string $ville): ?string
    {
        $k = Texte::normaliser(str_replace(['-', '\'', '’'], ' ', $ville));

        return $k === '' ? null : (self::index()[$k] ?? null);
    }

    /** Villes du pays (pour la saisie). @return list<string> */
    public static function duPays(string $code): array
    {
        return self::LISTE[strtoupper($code)] ?? [];
    }

    /**
     * Ville connue citée dans un texte (titre, lieu) : [ville, pays] ; la plus longue gagne (« Porto-Novo » avant « Porto »).
     *
     * @return array{0:string,1:string}|null
     */
    public static function detecter(string $texte): ?array
    {
        $t = ' ' . Texte::normaliser(str_replace(['-', '\'', '’', '/', ',', '(', ')', '–', '—', '|'], ' ', $texte)) . ' ';
        if (trim($t) === '') {
            return null;
        }
        $meilleur = null;
        foreach (self::index() as $v => $code) {
            if (mb_strlen($v) >= 3 && str_contains($t, ' ' . $v . ' ') && ($meilleur === null || mb_strlen($v) > mb_strlen($meilleur[2]))) {
                $meilleur = [self::libelle($v, $code), $code, $v];
            }
        }

        return $meilleur === null ? null : [$meilleur[0], $meilleur[1]];
    }

    /**
     * Toutes les villes citées dans un texte normalisé, dans l'ordre du texte : [nom, pays, écriture trouvée]. « Porto Novo » passe avant « Porto ».
     *
     * @return list<array{0:string,1:string,2:string}>
     */
    public static function toutes(string $texte): array
    {
        $t = ' ' . Texte::normaliser($texte) . ' ';
        $out = [];
        $cles = array_filter(array_keys(self::index()), fn ($v) => mb_strlen((string) $v) >= 3 && str_contains($t, ' ' . $v . ' '));
        usort($cles, fn ($a, $b) => mb_strlen((string) $b) <=> mb_strlen((string) $a));
        foreach ($cles as $v) {
            $pos = strpos($t, ' ' . $v . ' ');
            if ($pos !== false) {
                $out[$pos] = [self::libelle((string) $v, self::index()[$v]), self::index()[$v], (string) $v];
                $t = substr_replace($t, str_repeat('#', strlen((string) $v)), $pos + 1, strlen((string) $v));
            }
        }
        ksort($out);

        return array_values($out);
    }

    /** @return array<string,string> */
    private static function index(): array
    {
        if (self::$index === null) {
            $idx = [];
            $doublons = [];
            foreach (self::LISTE as $code => $villes) {
                foreach ($villes as $v) {
                    $k = Texte::normaliser(str_replace(['-', '\'', '’'], ' ', $v));
                    if (isset($idx[$k]) && $idx[$k] !== $code) {
                        $doublons[$k] = true;   // même nom dans deux pays (ex. « San ») : jamais tranché
                    }
                    $idx[$k] = $code;
                }
            }
            // autres écritures : « Londres », « الرياض », « Varsovie » (D-086)
            foreach (self::ALIAS as $g) {
                $code = null;
                foreach ($g as $v) {
                    $code ??= $idx[Texte::normaliser(str_replace(['-', '\'', '’'], ' ', $v))] ?? null;
                }
                foreach ($code === null ? [] : $g as $v) {
                    $idx[Texte::normaliser(str_replace(['-', '\'', '’'], ' ', $v))] ??= $code;
                }
            }
            // « Djibouti » (ville et pays), noms trop courants : retirés de la détection automatique
            foreach (array_merge(array_keys($doublons), ['man', 'san', 'ho']) as $k) {
                unset($idx[$k]);
            }
            self::$index = $idx;
        }

        return self::$index;
    }

    private static function libelle(string $cle, string $code): string
    {
        foreach (self::LISTE[$code] as $v) {
            if (Texte::normaliser(str_replace(['-', '\'', '’'], ' ', $v)) === $cle) {
                return $v;
            }
        }

        foreach (self::ALIAS as $g) {   // autre écriture : nom de la ville dans la liste de son pays
            if (in_array($cle, array_map(fn ($v) => Texte::normaliser(str_replace(['-', '\'', '’'], ' ', $v)), $g), true)) {
                foreach (self::LISTE[$code] as $v) {
                    if (in_array(Texte::normaliser($v), array_map([Texte::class, 'normaliser'], $g), true)) {
                        return $v;
                    }
                }
            }
        }

        return $cle;
    }
}
