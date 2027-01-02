<?php

namespace App\Services\Portfolio;

use App\Models\CvTemplate;
use App\Models\User;
use App\Services\MediaStore;
use App\Support\Cv\CvContent;
use App\Support\Cv\CvDesign;
use App\Support\Cv\CvRender;

/**
 * Aperçu EN DIRECT d'un CV : rend le vrai modèle choisi avec les données de l'éditeur, SANS rien enregistrer.
 *
 * Contrat : ce qui est affiché est exactement ce qu'afficherait la page publique après « Enregistrer »,
 * car les données passent par les mêmes règles (App\Support\Cv\CvContent) et le même fichier de modèle.
 * Seule différence : le mode « studio » ajoute des repères (data-cv-section) pour le clic dans l'aperçu.
 *
 * La photo n'est jamais renvoyée au serveur à chaque frappe (trop lourde) : l'éditeur indique son état
 * (photo_mode = none | keep | new). Pour une photo pas encore enregistrée, le HTML contient le jeton
 * CvRender::PHOTO_PLACEHOLDER, remplacé côté navigateur par l'image locale.
 */
final class CvPreviewService
{
    /**
     * @param  array<string,mixed>  $payload  même charge utile que l'enregistrement (+ photo_mode / photo_path)
     * @return array{success:true,html:string,template:string}|array{success:false,message:string}
     */
    public function render(User $user, array $payload): array
    {
        $template = CvTemplate::where(['id' => (int) ($payload['template_id'] ?? 0), 'is_active' => 1])->first();
        if (! $template) {
            return ['success' => false, 'message' => 'Modèle de CV introuvable'];
        }
        $view = TemplateResolver::cvView($template->file_path, $template->slug);
        if (! $view) {
            return ['success' => false, 'message' => "Le fichier du modèle « {$template->nom} » est introuvable"];
        }

        $row = $this->buildRow($user, \App\Support\LienSur::nettoyer($payload), (int) $template->id);

        CvRender::setStudio(true);
        try {
            $html = view($view, ['cv' => $row])->render();
        } finally {
            CvRender::setStudio(false); // ne jamais laisser le mode studio actif pour la suite de la requête
        }

        // D-149 : l'aperçu d'un CV non débloqué dans ce modèle porte le filigrane, comme la page privée et la page publique.
        if (! \App\Services\Billing\Deblocage::cv($user, (int) ($payload['cv_id'] ?? 0), (int) $template->id)) {
            $html = \App\Support\Filigrane::poser($html);
        }

        return ['success' => true, 'html' => $html, 'template' => pathinfo((string) $view, PATHINFO_FILENAME)];
    }

    /**
     * Ligne « comme en base » à donner au modèle.
     *
     * @param  array<string,mixed>  $payload
     * @return array<string,mixed>
     */
    public function buildRow(User $user, array $payload, int $templateId): array
    {
        // Les photos de projets ne sont affichées par aucun modèle de CV : inutile (et lourd) de les traiter ici.
        if (isset($payload['projets']) && is_array($payload['projets'])) {
            foreach ($payload['projets'] as $i => $p) {
                if (is_array($p)) {
                    unset($payload['projets'][$i]['photos']);
                }
            }
        }

        $row = CvContent::attributes($payload);
        $row['id'] = 0;
        $row['user_id'] = $user->id;
        $row['template_id'] = $templateId;
        $row['slug'] = 'apercu';
        $row['est_publie'] = 1;
        $row['photo_path'] = $this->photoPath($user, $payload);

        $sections = cvSanitizeSectionConfig($payload['section_config'] ?? null);
        $row['section_config'] = array_filter($sections) ? json_encode(array_filter($sections), JSON_UNESCAPED_UNICODE) : null;
        $row['design_config'] = CvDesign::encode(is_array($payload['design'] ?? null) ? $payload['design'] : []);

        return $row;
    }

    private function photoPath(User $user, array $payload): ?string
    {
        return match ($payload['photo_mode'] ?? 'none') {
            'new' => CvRender::PHOTO_PLACEHOLDER,
            'keep' => MediaStore::belongsToUser((string) ($payload['photo_path'] ?? ''), $user->id),
            default => null,
        };
    }
}
