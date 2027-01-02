<?php

namespace App\Services\Seo;

use App\Support\Letter\LetterTemplates;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Page « Modèles » (D-104) : CV, lettres et portfolios, rangés par gamme. Une gamme réunit des modèles construits de la même façon.
 * Un modèle retiré dans l'administration disparaît d'ici ; une gamme vide aussi. `geste` : mouvement des cartes (public/js/ph-modeles.js).
 */
final class Galerie
{
    /** Modèles montrés sur l'accueil et les guides : image de public/img/accueil/ => [type, modèle]. */
    public const ACCUEIL = [
        'lettre-1' => ['lettre', 'bandeau'], 'lettre-2' => ['lettre', 'circulaire'], 'lettre-3' => ['lettre', 'chrono'],
        'cv-1' => ['cv', 'cvclassique'], 'cv-2' => ['cv', 'cvmoderne'], 'cv-3' => ['cv', 'cvgreen'],
    ];

    /** @return list<array<string,mixed>> */
    public static function sections(): array
    {
        return Cache::remember('galerie.modeles.v4', 600, static fn () => self::lire());
    }

    /**
     * Adresse du vrai modèle, affiché dans les cartes par public/js/ph-vrai.js (D-105) : du texte, net à toutes les tailles.
     * L'image de public/img/galerie/ ne sert que d'attente. `v` change avec le fichier du modèle : le navigateur peut tout garder.
     */
    public static function vrai(string $type, string $modele): string
    {
        if ($type === 'portfolio') { return '/template/' . $modele . '/demo'; }
        $f = $type === 'cv' ? resource_path('views/cv/templates/' . $modele . '.php') : app_path('Support/Letter/LetterTemplates.php');

        return '/modeles/vrai/' . $type . '/' . $modele . '?v=' . max((int) @filemtime($f), (int) @filemtime(app_path('Services/Accueil/Ecrans.php')));   // l'exemple montré compte aussi
    }

    /** Feuille d'exemple seule (CV ou lettre), sans aucun script : légère, et rien ne bouge. Vide si le modèle n'existe pas ou est retiré. */
    public static function feuille(string $type, string $modele): string
    {
        // Nom vérifié avant toute mise en cache : une adresse inventée ne remplit pas le cache.
        if (! ($type === 'lettre' ? isset(LetterTemplates::TEMPLATES[$modele]) : preg_match('/^[a-z0-9]+$/', $modele) && is_file(resource_path('views/cv/templates/' . $modele . '.php')))) { return ''; }
        return (string) Cache::remember('galerie.feuille.v3.' . self::vrai($type, $modele), 3600, static function () use ($type, $modele): string {
            $html = $type === 'cv' ? (string) \App\Services\Accueil\Ecrans::apercuCv($modele) : \App\Services\Accueil\Ecrans::lettreExemple($modele);
            if ($html === '') { return ''; }
            $html = (string) preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);
            $style = '<style>html,body{margin:0!important;padding:0!important;background:#fff!important;overflow:hidden!important}</style>';

            return str_contains($html, '</head>') ? str_replace('</head>', $style . '</head>', $html) : $style . $html;
        });
    }

    private static function lire(): array
    {
        $cv = rescue(fn () => DB::table('cv_templates')->where('is_active', 1)->pluck('nom', 'slug')->all(), [], false);
        $pf = rescue(fn () => DB::table('templates')->where('is_active', 1)->get(['nom', 'file_path'])->mapWithKeys(fn ($t) => [basename((string) $t->file_path, '.php') => ucfirst((string) $t->nom)])->all(), [], false);
        $lettres = array_map(fn ($t) => (string) $t['name'], LetterTemplates::TEMPLATES);

        $s = [
            [
                'cle' => 'cv', 'titre' => 'Modèles de CV', 'texte' => 'Regardez la démonstration : on importe l’ancien CV, les rubriques se remplissent, puis on choisit un modèle. Classique, moderne, sur une ou deux colonnes : chaque modèle de CV convient à une candidature, un stage ou un premier emploi. Changez-en à tout moment, votre texte suit. Vous réglez les couleurs et la police, puis vous téléchargez votre CV en PDF.',
                'points' => ['Import depuis un PDF, un document Word ou une photo', 'Couleur, police et marges réglables', 'PDF lisible par les recruteurs et leurs logiciels'],
                'action' => ['Créer mon CV', '/utilisateur/cv'], 'guide' => ['Quel modèle de CV choisir ?', '/modeles-de-cv'],
                'gammes' => [
                    ['Colonne de couleur', 'Vos coordonnées et vos compétences restent visibles à gauche pendant que le recruteur lit votre parcours.', 'roue', ['cvmoderne', 'cvnavy', 'cvorange', 'cvteal']],
                    ['Grand en-tête', 'Le nom et le métier visé prennent toute la largeur. On sait qui vous êtes au premier regard.', 'cascade', ['cvclassique', 'cvtwocol', 'cvrouge']],
                    ['Clair et sobre', 'Beaucoup de blanc, peu de couleur. Pour l’administration, la banque et les métiers réglementés.', 'livre', ['cvgreen', 'cvgray']],
                ],
            ],
            [
                'cle' => 'lettre', 'titre' => 'Modèles de lettre de motivation', 'texte' => 'La démonstration part d’une offre d’emploi : l’entreprise, l’objet et le texte de la lettre se préparent avec votre CV. Vous relisez, vous corrigez, vous signez. Sobre, moderne ou avec un bandeau de couleur : choisissez le modèle de lettre de motivation qui va avec votre CV et changez-en quand vous voulez. Votre texte reste, seule la présentation change.',
                'points' => ['Texte préparé à partir de votre CV et de l’offre', 'Signature dessinée ou écrite', 'Assortie à votre CV'],
                'action' => ['Écrire ma lettre', '/utilisateur/lettres'], 'guide' => ['Lire un exemple de lettre', '/lettre-de-motivation'],
                'gammes' => [
                    ['Tradition', 'La mise en page attendue d’un courrier, avec un filet ou des caractères à empattements.', 'eventail', ['classique', 'elegant', 'luxe', 'minimal', 'metro']],
                    ['Bandeau de couleur', 'Votre nom en tête, dans une bande de couleur. La lettre se retrouve vite dans une pile.', 'pont', ['bandeau', 'professionnel', 'chrono', 'horizontal']],
                    ['Colonne sur le côté', 'Vos coordonnées à part, le texte au large. À envoyer avec un CV à colonne.', 'tambour', ['circulaire', 'moderne', 'vertical', 'informel']],
                ],
            ],
            [
                'cle' => 'portfolio', 'titre' => 'Modèles de portfolio', 'texte' => 'Vous remplissez un formulaire, votre site se construit à côté. Photo, projets, compétences, contacts : chaque modèle de portfolio met votre travail en valeur, sur téléphone comme sur ordinateur. Publiez-le en un clic : il a sa propre adresse, à mettre sur votre CV ou à envoyer par WhatsApp à un client ou à un recruteur. Vous suivez ensuite vos visites.',
                'points' => ['Aucune ligne de code', 'Adapté au téléphone et à l’ordinateur', 'Nombre de visites et pays des visiteurs'],
                'action' => ['Créer mon portfolio', '/utilisateur/portfolios'], 'guide' => ['Que mettre dans un portfolio ?', '/creer-un-portfolio'],
                'gammes' => [
                    ['Lumineux', 'Fond clair et texte net, pour montrer des projets sans distraire.', 'balancier', ['clair', 'marron', 'nova', 'side']],
                    ['Nuit', 'Fond sombre et couleurs vives. Pour la photo, la vidéo, la musique et le design.', 'orbite', ['lima', 'mack', 'doree']],
                    ['Décor animé', 'Un paysage ou des particules bougent derrière votre nom.', 'horizon', ['ras', 'solo']],
                ],
            ],
        ];
        $noms = ['cv' => $cv, 'lettre' => $lettres, 'portfolio' => $pf];
        foreach ($s as &$x) {
            $c = $x['cle'];
            foreach ($x['gammes'] as $i => [$titre, $texte, $geste, $modeles]) {
                $l = [];
                foreach ($modeles as $m) {
                    $img = '/img/galerie/' . $c . '-' . ($c === 'cv' ? substr($m, 2) : $m) . '.webp';
                    if (! isset($noms[$c][$m]) || ! is_file(public_path($img))) {
                        continue;
                    }
                    $l[] = ['cle' => $m, 'nom' => (string) $noms[$c][$m], 'img' => $img, 'vrai' => self::vrai($c, $m), 'lien' => match ($c) {
                        'cv' => '/modeles/cv/apercu/' . $m, 'portfolio' => '/template/' . $m . '/demo', default => '/utilisateur/lettres',
                    }];
                }
                $x['gammes'][$i] = ['titre' => $titre, 'texte' => $texte, 'geste' => $geste, 'modeles' => $l];
            }
            $x['gammes'] = array_values(array_filter($x['gammes'], fn ($g) => $g['modeles'] !== []));
            $x['total'] = array_sum(array_map(fn ($g) => count($g['modeles']), $x['gammes']));
        }

        return $s;
    }
}
