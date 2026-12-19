<?php

namespace App\Support\Cv;

/**
 * Accès unique à la configuration du CV Studio (config/cv_studio.php et config/cv_studio_templates.php).
 *
 * Aucune autre classe ne lit config('cv_studio…') directement : si la structure de la configuration change,
 * seul ce fichier est à adapter.
 */
final class CvStudioConfig
{
    /** @return array<string,array{label:string,stack:string,google:?string}> */
    public static function fonts(): array
    {
        return (array) config('cv_studio.fonts', []);
    }

    /** @return array<string,float> */
    public static function fontSizes(): array
    {
        return (array) config('cv_studio.font_sizes', ['m' => 1.0]);
    }

    /** @return array<string,array<string,float>> rôle ('paragraph'|'section'|'margins') => niveau => coefficient */
    public static function spacing(): array
    {
        return (array) config('cv_studio.spacing', []);
    }

    /** @return array{min:float,max:float,step:float} */
    /** Bornes des tailles de l'en-tête : name | title | contact => {min, max, step}. */
    public static function headerSizes(): array
    {
        return (array) config('cv_studio.header_sizes', []);
    }

    public static function lineHeight(): array
    {
        return (array) config('cv_studio.line_height', ['min' => 0.8, 'max' => 1.4, 'step' => 0.05]);
    }

    /** @return array<string,string> */
    public static function pageSizes(): array
    {
        return (array) config('cv_studio.page_sizes', ['A4' => 'A4']);
    }

    /** @return list<string> */
    public static function palettes(): array
    {
        return array_values(array_filter(array_map([CvColor::class, 'normalize'], (array) config('cv_studio.palettes', []))));
    }

    /** @return array<string,array{label:string,w:int,h:int,svg:string}> */
    public static function backgrounds(): array
    {
        return (array) config('cv_studio.backgrounds', []);
    }

    /** @return array<string,string> code => nom de la langue */
    public static function languages(): array
    {
        return (array) config('cv_studio.languages', ['fr' => 'Français']);
    }

    public static function defaultLanguage(): string
    {
        return (string) config('cv_studio.default_language', 'fr');
    }

    /**
     * Métadonnées d'un modèle (clé = nom de fichier sans .php, ex. « cvclassique »), ou null s'il n'est pas branché.
     *
     * @return null|array{label?:string,defaults:array<string,string>,sheet:string,pattern:string,swap:?string}
     */
    public static function template(?string $key): ?array
    {
        if (! $key) {
            return null;
        }
        $all = (array) config('cv_studio_templates', []);

        return isset($all[$key]) && is_array($all[$key]) ? $all[$key] : null;
    }

    /** @return array<string,array> */
    public static function templates(): array
    {
        return (array) config('cv_studio_templates', []);
    }
}
