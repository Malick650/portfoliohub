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
    ];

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

        return $cle;
    }
}
