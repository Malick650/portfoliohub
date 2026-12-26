<?php

namespace App\Services\Portfolio;

use App\Models\Portfolio;

/**
 * Rend un portfolio avec l'un des modèles hérités (vues PHP), en reconstituant exactement les
 * variables attendues par ces modèles ($portfolio, $data, $mode, $base_path, $uploads_url…).
 */
class PortfolioRenderer
{
    private const JSON_FIELDS = ['competences', 'langues', 'pourquoi_moi', 'formations', 'experiences', 'projets', 'services', 'formations_proposees'];

    public function render(Portfolio $model, array $joined, bool $isOwner, bool $isPublic): string
    {
        $portfolio = array_merge($model->getAttributes(), $joined);

        foreach (array_merge(self::JSON_FIELDS, ['temoignages', 'faq']) as $field) {
            if (isset($portfolio[$field]) && is_string($portfolio[$field])) {
                $portfolio[$field] = json_decode($portfolio[$field], true) ?: [];
            }
        }

        $portfolio = \App\Support\LienSur::nettoyer($portfolio);   // données enregistrées avant D-067

        $data = [
            'prenom' => $portfolio['prenom'] ?? '', 'nom' => $portfolio['nom'] ?? '',
            'titre' => $portfolio['titre'] ?? '', 'bio' => $portfolio['bio'] ?? '',
            'email' => $portfolio['email'] ?? '', 'telephone' => $portfolio['telephone'] ?? '',
            'whatsapp' => $portfolio['whatsapp'] ?? '', 'localisation' => $portfolio['localisation'] ?? '',
            'photo' => $portfolio['photo_path'] ?? '',
            'nb_projets' => $portfolio['nb_projets'] ?? 0, 'nb_clients' => $portfolio['nb_clients'] ?? 0,
            'nb_annees' => $portfolio['nb_annees'] ?? 0, 'stat_custom' => $portfolio['stat_custom'] ?? '',
            'facebook' => $portfolio['facebook'] ?? '', 'instagram' => $portfolio['instagram'] ?? '',
            'linkedin' => $portfolio['linkedin'] ?? '',
            'expertises' => $portfolio['competences'] ?? [], 'competences' => $portfolio['competences'] ?? [],
            'langues' => $portfolio['langues'] ?? [], 'formations' => $portfolio['formations'] ?? [],
            'experiences' => $portfolio['experiences'] ?? [], 'projets' => $portfolio['projets'] ?? [],
            'services' => $portfolio['services'] ?? [], 'pourquoi_moi' => $portfolio['pourquoi_moi'] ?? [],
            'formations_proposees' => $portfolio['formations_proposees'] ?? [],
            'reseaux' => array_values(array_filter([
                ! empty($portfolio['facebook']) ? ['reseau' => 'facebook', 'url' => $portfolio['facebook']] : null,
                ! empty($portfolio['instagram']) ? ['reseau' => 'instagram', 'url' => $portfolio['instagram']] : null,
                ! empty($portfolio['linkedin']) ? ['reseau' => 'linkedin', 'url' => $portfolio['linkedin']] : null,
            ])),
        ];

        $custom = pfPrepareCustom($portfolio, $data);

        $view = TemplateResolver::portfolioView($portfolio['template_file'] ?? null, $portfolio['template_nom'] ?? null);

        $html = view($view, [
            'portfolio' => $portfolio,
            'data' => $data,
            'mode' => 'public',
            'isOwner' => $isOwner,
            'isPaidBanner' => $isOwner && ! $isPublic,
            'base_path' => '',
            'uploads_url' => '/uploads/',
            'user_name' => $portfolio['user_name'] ?? '',
            'user_email' => $portfolio['user_email'] ?? '',
            'user_avatar' => $portfolio['user_avatar'] ?? '',
        ])->render();

        $custom['modele'] = substr($view, strrpos($view, '.') + 1);

        return pfApplyCustomization($html, $custom);
    }

    /** Insère une bannière juste après <body> (aperçu privé, portfolio désactivé…). */
    public function injectBanner(string $html, string $bannerHtml): string
    {
        return preg_replace('/(<body[^>]*>)/i', '$1' . str_replace(['\\', '$'], ['\\\\', '\\$'], $bannerHtml), $html, 1) ?? $html;
    }
}
