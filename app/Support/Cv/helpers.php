<?php

/**
 * Fonctions globales utilisées par les modèles de CV (resources/views/cv/templates/*.php).
 * Elles ne font que déléguer aux classes App\Support\Cv\* : la logique n'est jamais ici.
 * Chargé par app/Support/Legacy/cv_custom.php (autoload Composer « files »).
 */

use App\Support\Cv\CvLabels;
use App\Support\Cv\CvRender;
use App\Support\Cv\CvRichText;

if (! function_exists('cvSec')) {
    /** Enveloppe le HTML d'une section (repère de l'aperçu en direct) — voir CvRender::section(). */
    function cvSec(string $key, string $html): string
    {
        return CvRender::section($key, $html);
    }
}

if (! function_exists('cvLigne')) {
    /**
     * Adresse (e-mail, lien) dans une colonne étroite : sur UNE ligne, les lettres réduites juste ce qu'il faut (D-095).
     * Coupée en deux (« gmail.c / om »), elle n'est plus lue par les logiciels de tri des CV. Les modèles envoient une valeur déjà protégée ; elle l'est de nouveau ici, sans doublon.
     */
    function cvLigne(string $v): string
    {
        $v = htmlspecialchars($v, ENT_QUOTES, 'UTF-8', false);
        $texte = html_entity_decode($v, ENT_QUOTES);
        $n = mb_strlen($texte);
        // largeur estimée lettre par lettre (« i » étroit, « m » large) : l'adresse reste aussi grande que la colonne le permet (D-137)
        $large = $n * .63 - preg_match_all('/[iljI.,:;\'|!]/', $texte) * .33 - preg_match_all('~[tfr/()-]~', $texte) * .21
            + preg_match_all('/[mwMW@]/', $texte) * .35 + preg_match_all('/[A-HJ-LN-VX-Z]/', $texte) * .11;

        return $n > 60 ? $v : '<span class="cv-1l"><span style="font-size:clamp(.6em,calc(100cqw/' . number_format(max(1, $large), 1, '.', '') . '),1em)">' . $v . '</span></span>';
    }
}

if (! function_exists('cvMark')) {
    /** Attribut de repère d'un élément fixe (en-tête…) — voir CvRender::mark(). */
    function cvMark(string $key): string
    {
        return CvRender::mark($key);
    }
}

if (! function_exists('cvHead')) {
    /** À placer juste avant </head> : design + texte enrichi + liaison éditeur — voir CvRender::head(). */
    function cvHead($cv, ?string $templateKey = null): string
    {
        return CvRender::head($cv, $templateKey);
    }
}

if (! function_exists('cvPhoto')) {
    /** URL de la photo du CV, ou null — voir CvRender::photoUrl(). */
    function cvPhoto($cv): ?string
    {
        return CvRender::photoUrl($cv);
    }
}

if (! function_exists('cvRich')) {
    /** Texte (brut ou enrichi) prêt à être affiché dans un modèle — voir CvRichText::render(). */
    function cvRich($text): string
    {
        return CvRichText::render(is_string($text) ? $text : (string) ($text ?? ''));
    }
}

if (! function_exists('cvBegin')) {
    /**
     * À appeler tout en haut d'un modèle : mémorise langue et format de date du CV — voir CvRender::begin().
     * Reçoit le CV par référence pour y ajouter le type d'expérience (« Stage »…) au poste, une seule fois pour tous les modèles.
     */
    function cvBegin(&$cv): void
    {
        $caller = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0]['file'] ?? '';
        \App\Support\Cv\CvSections::setTemplate((string) $caller);
        CvRender::begin($cv); // langue d'abord : le libellé du type est traduit
        if (is_array($cv) && isset($cv['experiences'])) {
            $cv['experiences'] = CvRender::typedExperiences($cv['experiences']);
        } elseif (is_object($cv) && isset($cv->experiences)) {
            $cv->experiences = CvRender::typedExperiences($cv->experiences);
        }
        CvRender::begin($cv); // à nouveau : les sections partagées lisent ainsi les postes complétés
    }
}

if (! function_exists('cvExtra')) {
    /** HTML d'une section AJOUTÉE (Stages, Signature…) ou '' pour une clé inconnue — voir CvSectionRender::extra(). */
    function cvExtra($key): string
    {
        return is_string($key) ? \App\Support\Cv\CvSectionRender::extra($key) : '';
    }
}

if (! function_exists('cvLang')) {
    /** Code de la langue du CV en cours de rendu (« fr » par défaut). */
    function cvLang(): string
    {
        return CvRender::language();
    }
}

if (! function_exists('cvT')) {
    /** Traduit un libellé FIXE français du modèle dans la langue du CV (inchangé en français) — voir CvLabels::translate(). */
    function cvT(string $fr): string
    {
        return CvLabels::translate($fr, CvRender::language());
    }
}

if (! function_exists('cvDate')) {
    /** Date de période saisie librement (« Jan 2022 ») dans le format choisi ; inchangée sinon — voir CvLabels::periodDate(). */
    function cvDate($text): string
    {
        return CvLabels::periodDate((string) $text, CvRender::language(), CvRender::dateFormat());
    }
}

if (! function_exists('cvBirthDate')) {
    /** Date de naissance : « 08/07/1994 » comme avant, ou « 8 juil. 1994 » si ce format est choisi — voir CvLabels::birthDate(). */
    function cvBirthDate($value): string
    {
        return CvLabels::birthDate($value ? (string) $value : null, CvRender::language(), CvRender::dateFormat());
    }
}
