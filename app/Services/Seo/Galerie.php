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
    /** @return list<array<string,mixed>> */
    public static function sections(): array
    {
        return Cache::remember('galerie.modeles.v1', 600, static fn () => self::lire());
    }

    private static function lire(): array
    {
        $cv = rescue(fn () => DB::table('cv_templates')->where('is_active', 1)->pluck('nom', 'slug')->all(), [], false);
        $pf = rescue(fn () => DB::table('templates')->where('is_active', 1)->get(['nom', 'file_path'])->mapWithKeys(fn ($t) => [basename((string) $t->file_path, '.php') => ucfirst((string) $t->nom)])->all(), [], false);
        $lettres = array_map(fn ($t) => (string) $t['name'], LetterTemplates::TEMPLATES);

        $s = [
            [
                'cle' => 'cv', 'titre' => 'Modèles de CV', 'texte' => 'Regardez : on importe l’ancien CV, les rubriques se remplissent, puis on choisit un modèle. Vous pouvez en changer à tout moment, votre texte suit.',
                'points' => ['Import depuis un PDF, un document Word ou une photo', 'Couleur, police et marges réglables', 'PDF lisible par les recruteurs et leurs logiciels'],
                'action' => ['Créer mon CV', '/utilisateur/cv'], 'guide' => ['Quel modèle de CV choisir ?', '/modeles-de-cv'],
                'gammes' => [
                    ['Colonne de couleur', 'Vos coordonnées et vos compétences restent visibles à gauche pendant que le recruteur lit votre parcours.', 'roue', ['cvmoderne', 'cvnavy', 'cvorange', 'cvteal']],
                    ['Grand en-tête', 'Le nom et le métier visé prennent toute la largeur. On sait qui vous êtes au premier regard.', 'cascade', ['cvclassique', 'cvtwocol', 'cvrouge']],
                    ['Clair et sobre', 'Beaucoup de blanc, peu de couleur. Pour l’administration, la banque et les métiers réglementés.', 'livre', ['cvgreen', 'cvgray']],
                ],
            ],
            [
                'cle' => 'lettre', 'titre' => 'Modèles de lettre de motivation', 'texte' => 'La démonstration part d’une offre : l’entreprise, l’objet et le texte se préparent avec votre CV. Vous relisez, vous corrigez, vous envoyez.',
                'points' => ['Texte préparé à partir de votre CV et de l’offre', 'Signature dessinée ou écrite', 'Assortie à votre CV'],
                'action' => ['Écrire ma lettre', '/utilisateur/lettres'], 'guide' => ['Lire un exemple de lettre', '/lettre-de-motivation'],
                'gammes' => [
                    ['Tradition', 'La mise en page attendue d’un courrier, avec un filet ou des caractères à empattements.', 'eventail', ['classique', 'elegant', 'luxe', 'minimal', 'metro']],
                    ['Bandeau de couleur', 'Votre nom en tête, dans une bande de couleur. La lettre se retrouve vite dans une pile.', 'pont', ['bandeau', 'professionnel', 'chrono', 'horizontal']],
                    ['Colonne sur le côté', 'Vos coordonnées à part, le texte au large. À envoyer avec un CV à colonne.', 'tambour', ['circulaire', 'moderne', 'vertical', 'informel']],
                ],
            ],
            [
                'cle' => 'portfolio', 'titre' => 'Modèles de portfolio', 'texte' => 'Vous remplissez un formulaire, le site se construit à côté. Publiez-le : il a son adresse, à mettre sur votre CV ou à envoyer par WhatsApp.',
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
                    $l[] = ['nom' => (string) $noms[$c][$m], 'img' => $img, 'lien' => match ($c) {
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
