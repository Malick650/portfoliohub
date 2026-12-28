<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Accueil\Demonstrations;
use Illuminate\Support\Facades\Cache;

/**
 * Pages « Offres d'emploi » par pays (D-116) : les vraies annonces du moment, puis des conseils écrits pour ce pays.
 * Une page n'est proposée aux moteurs que si elle a au moins MINIMUM offres : jamais de page vide dans Google.
 */
final class PaysEmploi
{
    public const MINIMUM = 5;

    /** clé d'adresse => [code, « au Bénin », villes, adjectif du CV, conseil propre au pays, où chercher aussi] */
    private const PAYS = [
        'benin' => ['BJ', 'au Bénin', 'Cotonou, Porto-Novo, Parakou et Abomey-Calavi', 'Une photo est courante sur le CV. Beaucoup de recrutements passent par WhatsApp et Facebook : gardez un PDF léger et un message court prêts à envoyer. Pour le port, les banques et les organisations internationales, joignez une lettre adressée au responsable.', 'l’ANPE et le portail du gouvernement (gouv.bj)'],
        'cote-d-ivoire' => ['CI', 'en Côte d’Ivoire', 'Abidjan, Bouaké, Yamoussoukro et San-Pédro', 'Indiquez votre commune à Abidjan : le temps de trajet compte pour l’employeur. Pour un concours administratif, préférez un CV sobre en noir et blanc et suivez exactement la liste des pièces demandées.', 'l’Agence Emploi Jeunes'],
        'senegal' => ['SN', 'au Sénégal', 'Dakar, Thiès, Saint-Louis et Diamniadio', 'La photo est habituelle. Les centres d’appel, l’hôtellerie et les services recrutent toute l’année : précisez vos langues, le wolof et l’anglais compris, et vos horaires possibles.', 'l’ANPEJ'],
        'togo' => ['TG', 'au Togo', 'Lomé, Kara, Sokodé et Kpalimé', 'Le port, le transport et le commerce font travailler beaucoup de monde à Lomé. Mettez vos permis et vos expériences de logistique en haut du CV.', 'l’ANPE Togo'],
        'cameroun' => ['CM', 'au Cameroun', 'Douala, Yaoundé, Garoua et Bafoussam', 'Le pays travaille en français et en anglais : écrivez votre niveau dans les deux langues, et préparez un CV en anglais pour le Nord-Ouest et le Sud-Ouest ou pour une entreprise internationale.', 'le Fonds national de l’emploi (FNE)'],
        'burkina-faso' => ['BF', 'au Burkina Faso', 'Ouagadougou, Bobo-Dioulasso et Koudougou', 'Les ONG publient beaucoup d’annonces avec une date limite stricte et des formulaires précis. Répondez point par point aux critères et gardez vos attestations de travail à portée de main.', 'l’ANPE Burkina'],
        'mali' => ['ML', 'au Mali', 'Bamako, Sikasso, Kayes et Ségou', 'Les mines, l’agriculture et les organisations humanitaires demandent des profils de terrain : précisez les régions connues, les langues nationales parlées et vos permis.', 'l’ANPE Mali'],
        'niger' => ['NE', 'au Niger', 'Niamey, Zinder, Maradi et Agadez', 'Les projets de développement recrutent souvent pour des contrats courts. Donnez le nom du projet, le bailleur et la durée de chaque mission.', 'l’ANPE Niger'],
        'guinee' => ['GN', 'en Guinée', 'Conakry, Boké, Kindia et Kankan', 'La bauxite et la construction créent des emplois techniques à Boké et à Conakry. Indiquez vos habilitations de sécurité et les engins que vous savez conduire.', 'l’AGUIPE'],
        'gabon' => ['GA', 'au Gabon', 'Libreville, Port-Gentil et Franceville', 'Le pétrole, le bois et les services recherchent des techniciens certifiés. Citez le nom exact de vos certificats et leur date de fin.', 'le Pôle national de promotion de l’emploi'],
        'congo' => ['CG', 'au Congo-Brazzaville', 'Brazzaville, Pointe-Noire et Dolisie', 'À Pointe-Noire, les emplois tournent autour du port et du pétrole. Mettez en avant la sécurité, la maintenance et l’anglais technique.', 'l’ACPE'],
        'rd-congo' => ['CD', 'en RD Congo', 'Kinshasa, Lubumbashi, Goma et Kolwezi', 'Les mines recrutent au Katanga, les organisations humanitaires à l’Est. Précisez les provinces où vous acceptez de travailler et les langues parlées : lingala, swahili, tshiluba, kikongo.', 'l’ONEM'],
        'madagascar' => ['MG', 'à Madagascar', 'Antananarivo, Toamasina et Antsirabe', 'Les centres de services en français recrutent beaucoup à Antananarivo. Un court test d’écriture est fréquent : relisez l’orthographe de votre CV et de votre message.', 'les pages officielles du ministère du Travail'],
        'maroc' => ['MA', 'au Maroc', 'Casablanca, Rabat, Tanger et Marrakech', 'Le CV se fait en français, parfois en anglais. Industrie automobile à Tanger, services et banque à Casablanca : adaptez le titre du CV au secteur de la ville.', 'l’ANAPEC'],
        'tunisie' => ['TN', 'en Tunisie', 'Tunis, Sfax, Sousse et Monastir', 'L’informatique, le textile et les centres de services recrutent en français et en anglais. Un lien vers vos projets aide beaucoup les profils techniques.', 'l’ANETI'],
        'algerie' => ['DZ', 'en Algérie', 'Alger, Oran, Constantine et Hassi Messaoud', 'Indiquez votre situation vis-à-vis des démarches demandées par l’annonce et votre mobilité vers le Sud pour les emplois de l’énergie.', 'l’ANEM'],
        'france' => ['FR', 'en France', 'Paris, Lyon, Marseille, Toulouse et Lille', 'Une page suffit avant dix ans d’expérience. La photo est facultative, l’âge et la situation de famille aussi. Si vous postulez depuis l’étranger, dites clairement votre situation : titre de séjour, date d’arrivée.', 'France Travail'],
        'belgique' => ['BE', 'en Belgique', 'Bruxelles, Liège, Charleroi et Namur', 'Le néerlandais ouvre beaucoup de portes à Bruxelles : écrivez votre niveau, même débutant. Les agences d’intérim recrutent vite pour l’industrie et la logistique.', 'Actiris à Bruxelles et le Forem en Wallonie'],
        'suisse' => ['CH', 'en Suisse', 'Genève, Lausanne, Neuchâtel et Fribourg', 'Le dossier est complet : CV, lettre, certificats de travail et diplômes dans un seul PDF. Donnez les dates au mois près et votre type de permis si vous en avez un.', 'travail.swiss et les offices régionaux de placement'],
        'luxembourg' => ['LU', 'au Luxembourg', 'Luxembourg, Esch-sur-Alzette et Differdange', 'Le français, l’allemand et l’anglais se mélangent au travail. Mettez les langues en haut du CV, avec le niveau de A1 à C2.', 'l’ADEM'],
        'canada' => ['CA', 'au Canada', 'Montréal, Québec, Ottawa et Moncton', 'Pas de photo, pas d’âge, pas de situation de famille. Commencez par un résumé de compétences et chiffrez vos résultats. Méfiez-vous de toute personne qui vend une offre d’emploi ou un visa.', 'le Guichet-Emplois du gouvernement du Canada'],
        'haiti' => ['HT', 'en Haïti', 'Port-au-Prince, Cap-Haïtien et Les Cayes', 'Les organisations internationales publient la plupart des annonces en ligne. Précisez le français, le créole et l’anglais, et vos expériences de terrain.', 'les sites des organisations internationales'],
    ];

    /** @return list<string> */
    public static function cles(): array
    {
        return array_keys(self::PAYS);
    }

    /** Villes citées pour chaque pays, dans la table ci-dessus. @return array<string,list<string>> */
    public static function villes(): array
    {
        $r = [];
        foreach (self::PAYS as $p) {
            $r[$p[0]] = array_map('trim', preg_split('/, | et /u', $p[2]) ?: []);
        }

        return $r;
    }

    /** Clé d'adresse d'un pays, ou '' s'il n'a pas de page. */
    public static function cle(string $code): string
    {
        foreach (self::PAYS as $c => $p) {
            if ($p[0] === $code) {
                return $c;
            }
        }

        return '';
    }

    /** « au Bénin » */
    public static function ou(string $code): string
    {
        foreach (self::PAYS as $p) {
            if ($p[0] === $code) {
                return $p[1];
            }
        }

        return '';
    }

    /** @return array<string,mixed>|null page au même format que les guides */
    public static function guide(string $cle): ?array
    {
        $p = self::PAYS[$cle] ?? null;
        if ($p === null) {
            return null;
        }
        [$code, $ou, $villes, $conseil, $officiel] = $p;

        return [
            'groupe' => 'pays', 'code' => $code, 'menu' => 'Emploi ' . $ou, 'titre' => 'Offres d’emploi ' . $ou, 'seo' => 'Offres d’emploi ' . $ou . ' : recrutement',
            'desc' => 'Offres d’emploi et de stage ' . $ou . ' : ' . $villes . '. Annonces récentes, conseils pour le CV et repères contre les fausses offres.',
            'intro' => 'Les annonces récentes à ' . $villes . ', réunies en une seule recherche. Aucun recruteur sérieux ne vous fera payer.',
            'reponse' => 'Pour trouver un emploi ' . $ou . ', cherchez chaque semaine les annonces récentes par métier et par ville, adaptez le haut de votre CV à chacune et inscrivez-vous aussi auprès des services officiels : ' . $officiel . '.',
            'action' => ['Voir les offres', '/utilisateur/offres-emploi'], 'offresPays' => $code,
            'blocs' => [
                ['Le CV à envoyer ' . $ou, 'texte', $conseil],
                ['Chercher efficacement', 'etapes', ['Choisissez un métier et une ville : ' . $villes . '.', 'Gardez les annonces de moins de trente jours.', 'Reprenez les mots de l’annonce dans votre CV.', 'Notez chaque candidature et relancez une fois après dix jours.']],
                ['Repérer une fausse offre', 'liste', ['Des frais de dossier, de visa, de formation ou de tenue.', 'Un paiement demandé par Mobile Money, transfert ou carte cadeau.', 'Un salaire très élevé sans entretien.', 'Une adresse e-mail sans rapport avec l’entreprise.']],
            ],
            'faq' => [
                ['Où trouver des offres d’emploi ' . $ou . ' ?', 'Sur cette page pour les annonces réunies par le site, sur les pages des entreprises et auprès ' . strtr('de ' . $officiel, ['de le ' => 'du ', 'de les ' => 'des ', 'et le ' => 'et du ', 'et les ' => 'et des ']) . '.'],
                ['Faut-il un compte pour chercher ?', 'Non, la recherche s’ouvre sans inscription. Un compte sert à garder les annonces et votre CV.'],
                ['Peut-on postuler avec le même CV partout ?', 'Gardez une base, mais changez le titre, l’accroche et l’ordre des compétences selon l’annonce.'],
            ],
        ];
    }

    /** Nombre d'offres ouvertes par pays. @return array<string,int> */
    public static function comptes(): array
    {
        return (array) rescue(fn () => Cache::remember('seo.offres.comptes', 3600, fn () => Demonstrations::actives()->whereNotNull('pays')
            ->selectRaw('pays, COUNT(*) AS n')->groupBy('pays')->pluck('n', 'pays')->map(fn ($n) => (int) $n)->all()), [], false);
    }

    public static function annoncee(string $cle): bool
    {
        return isset(self::PAYS[$cle]) && (self::comptes()[self::PAYS[$cle][0]] ?? 0) >= self::MINIMUM;
    }

    /** @return array{total:int,offres:list<array<string,mixed>>} */
    public static function offres(string $code): array
    {
        return (array) rescue(fn () => Cache::remember('seo.offres.v3.' . $code, 1800, fn () => ['total' => OffresVivantes::pays($code)['total'] ?? self::comptes()[$code] ?? 0,
            'offres' => array_slice(array_values(array_filter(Demonstrations::recentes($code, 45), fn ($o) => OffresVivantes::presentable($code, (string) $o['titre'], (string) $o['employeur'], (string) $o['lieu']))), 0, 15)]), ['total' => 0, 'offres' => []], false);
    }
}
