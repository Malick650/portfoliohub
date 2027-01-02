<?php

namespace App\Services\Portfolio;

use App\Models\Collaborateur;
use App\Models\PaiementPortfolio;
use App\Models\Portfolio;
use App\Models\Setting;
use App\Models\Template;
use App\Models\User;
use App\Services\Billing\PlanService;
use App\Services\MediaStore;
use Illuminate\Support\Facades\DB;

/**
 * Création / modification d'un portfolio — règles identiques à l'ancien site :
 * quota par abonnement, modèle réservé à un plan, nombre de modifications autorisées,
 * publication automatique (plan payant / premier portfolio gratuit), droits de collaborateur.
 */
class PortfolioService
{
    private const MEDIA_LISTS = ['competences', 'langues', 'pourquoi_moi', 'services', 'faq'];

    public function __construct(private PlanService $plans, private MediaStore $media)
    {
    }

    /** Enregistrement automatique : modification déjà comptée pendant cette session d'édition (1 h d'inactivité). */
    private function alreadyCounted(array $data, int $portfolioId): bool
    {
        return ! empty($data['auto']) && (int) session("pf_edit_$portfolioId", 0) > time() - 3600;
    }

    /** @return array<string,mixed> réponse JSON (success / message / flags) */
    public function save(User $actor, array $data): array
    {
        $data = \App\Support\LienSur::nettoyer($data);   // aucun lien « javascript: » en base (D-067)
        $slug = strtolower(trim((string) ($data['slug'] ?? '')));
        $templateId = (int) ($data['template_id'] ?? 0);
        $portfolioId = (int) ($data['portfolio_id'] ?? 0);

        // ── Qui agit : propriétaire ou collaborateur « edit » ?
        $ownerId = $actor->id;
        $collab = null;
        if ($portfolioId > 0) {
            $existingOwner = Portfolio::whereKey($portfolioId)->value('user_id');
            if ($existingOwner !== null && (int) $existingOwner !== $actor->id) {
                $collab = Collaborateur::where(['item_type' => 'portfolio', 'item_id' => $portfolioId, 'user_id' => $actor->id])->first();
                if (! $collab || $collab->access_level !== 'edit') {
                    return ['success' => false, 'message' => "Vous n'avez pas la permission de modifier ce portfolio."];
                }
                $collabLimit = $this->plans->forUser($actor)->portfolioModificationLimit;
                if ($collabLimit > 0 && ! $this->alreadyCounted($data, $portfolioId) && (int) $collab->nb_modifications >= $collabLimit) {
                    return ['success' => false, 'limit_reached' => true,
                        'message' => "Vous avez atteint la limite de {$collabLimit} modification(s) autorisée(s) par votre abonnement pour les éléments partagés avec vous."];
                }
                $ownerId = (int) $existingOwner;
            } elseif ($existingOwner === null) {
                $portfolioId = 0; // identifiant inconnu : traité comme une création
            }
        }

        // ── Validations
        if (! preg_match('/^[a-z0-9\-]{2,100}$/', $slug)) {
            return ['success' => false, 'message' => 'Slug invalide (lettres minuscules, chiffres et tirets uniquement)'];
        }
        if (trim((string) ($data['prenom'] ?? '')) === '' || trim((string) ($data['nom'] ?? '')) === '') {
            return ['success' => false, 'message' => 'Prénom et Nom sont obligatoires'];
        }
        if ($templateId <= 0) {
            return ['success' => false, 'message' => 'Veuillez choisir un modèle de portfolio'];
        }
        $template = Template::find($templateId);
        if (! $template) {
            return ['success' => false, 'message' => 'Modèle introuvable'];
        }

        $owner = $ownerId === $actor->id ? $actor : User::findOrFail($ownerId);
        $plan = $this->plans->forUser($owner);

        if (! $collab && $plan->portfolioModificationLimit > 0 && $portfolioId > 0 && ! $this->alreadyCounted($data, $portfolioId)) {
            $done = (int) Portfolio::where(['id' => $portfolioId, 'user_id' => $ownerId])->value('nb_modifications');
            if ($done >= $plan->portfolioModificationLimit) {
                return ['success' => false, 'limit_reached' => true,
                    'message' => "Vous avez atteint la limite de {$plan->portfolioModificationLimit} modification(s) autorisée(s) pour votre abonnement. Passez à un autre plan."];
            }
        }

        $tplPrice = (float) DB::table('abonnements')->where('id', $template->abonnement_id)->value('prix');
        if ($tplPrice > $plan->price) {
            return ['success' => false, 'template_mismatch' => true, 'template_name' => $template->nom,
                'required_plan' => DB::table('abonnements')->where('id', $template->abonnement_id)->value('nom') ?? 'Premium',
                'message' => 'Ce modèle nécessite un abonnement supérieur.'];
        }

        // ── Slug : unique ; si c'est un portfolio de ce propriétaire, on met à jour celui-là
        $existing = Portfolio::where('slug', $slug)->first();
        if ($existing) {
            if ((int) $existing->user_id === $ownerId) {
                $portfolioId = $existing->id;
            } elseif ((int) $existing->id !== $portfolioId) {
                return ['success' => false, 'message' => 'Cette adresse est déjà utilisée. Choisissez-en une autre.'];
            }
        }

        $isCreation = $portfolioId === 0;
        $count = $isCreation ? Portfolio::where('user_id', $ownerId)->count() : 0;

        // D-074 : au-delà de la formule, le portfolio s'enregistre en brouillon privé ; seul un trop grand nombre de brouillons est refusé.
        $horsFormule = \App\Services\Billing\Brouillons::horsFormule($owner, 'portfolio', $portfolioId);
        if ($isCreation && \App\Services\Billing\Brouillons::plein($owner, 'portfolio')) {
            return ['success' => false, 'quota_exceeded' => true,
                'message' => 'Vous avez déjà ' . $count . ' portfolios, brouillons compris. Passez à une formule supérieure pour en créer d’autres.'];
        }

        $current = $isCreation ? null : Portfolio::where(['id' => $portfolioId, 'user_id' => $ownerId])->first();
        if (! $isCreation && ! $current) {
            return ['success' => false, 'message' => 'Portfolio introuvable.'];
        }
        $templateChanged = $current && (int) $current->template_id !== $templateId;
        $wasPublished = $current && (int) $current->est_publie === 1;

        $firstFree = $isCreation && $count === 0 && ! $horsFormule
            && ! (int) $owner->portfolio_gratuit_utilise
            && Setting::value('premier_portfolio_gratuit') === '1';

        if ($horsFormule) {
            $estPublie = $isCreation || $templateChanged ? 0 : (int) $current->est_publie;   // jamais publié par l'enregistrement
        } elseif ($plan->price > 0) {
            $estPublie = 1;
        } elseif ($firstFree) {
            $estPublie = 1;
        } elseif ($isCreation || $templateChanged) {
            $estPublie = 0;
        } else {
            $estPublie = (int) $current->est_publie;
        }

        // ── Médias (validés par contenu, rangés dans le dossier du propriétaire)
        $base = "portfolios/$ownerId";
        $known = MediaStore::knownPaths($current);   // fichiers déjà enregistrés dans ce portfolio (dont ceux de l'ancien site)
        $lists = $this->processLists($data, $ownerId, $slug, $known);

        $photo = null;
        $photoData = $data['photo_data'] ?? null;
        if (is_string($photoData) && str_starts_with($photoData, 'data:image')) {
            $photo = $this->media->saveDataUri($photoData, $ownerId, $base, 'photo_' . $slug);
            if ($photo && $current?->photo_path) {
                $this->media->deleteOwned($current->photo_path, $ownerId);
            }
        } elseif (is_string($photoData)) {
            $photo = MediaStore::keepExisting($photoData, $ownerId, $known);
        }

        $attributes = [
            'template_id' => $templateId, 'slug' => $slug,
            'prenom' => mb_substr(trim($data['prenom']), 0, 100), 'nom' => mb_substr(trim($data['nom']), 0, 30),
            'titre' => mb_substr(trim((string) ($data['titre'] ?? '')), 0, 200),
            'localisation' => mb_substr(trim((string) ($data['localisation'] ?? '')), 0, 150),
            'bio' => trim((string) ($data['bio'] ?? '')),
            'nb_projets' => min(65535, max(0, (int) ($data['nb_projets'] ?? 0))),
            'nb_clients' => min(65535, max(0, (int) ($data['nb_clients'] ?? 0))),
            'nb_annees' => min(65535, max(0, (int) ($data['nb_annees'] ?? 0))),
            'stat_custom' => mb_substr(trim((string) ($data['stat_custom'] ?? '')), 0, 100),
            'email' => mb_substr(trim((string) ($data['email'] ?? '')), 0, 191),
            'whatsapp' => mb_substr(trim((string) ($data['whatsapp'] ?? '')), 0, 30),
            'telephone' => mb_substr(trim((string) ($data['telephone'] ?? '')), 0, 30),
            'facebook' => $this->url($data['facebook'] ?? ''), 'instagram' => $this->url($data['instagram'] ?? ''),
            'linkedin' => $this->url($data['linkedin'] ?? ''),
            'est_publie' => $estPublie,
        ] + $lists;
        if ($photo) {
            $attributes['photo_path'] = $photo;
        } elseif (! empty($data['remove_photo']) && $current?->photo_path) {
            $this->media->deleteOwned($current->photo_path, $ownerId);
            $attributes['photo_path'] = null;
        }
        if (array_key_exists('section_titles', $data)) {
            $clean = pfSanitizeSectionTitles($data['section_titles']);
            $attributes['section_titles'] = $clean ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null;
        }
        if (array_key_exists('section_order', $data)) {
            $clean = pfSanitizeSectionOrder($data['section_order']);
            $attributes['section_order'] = $clean ? json_encode($clean) : null;
        }

        if (array_key_exists('textes_riches', $data) && \Illuminate\Support\Facades\Schema::hasColumn('portfolios', 'textes_riches')) {
            $riches = pfRichesNettoyer($data['textes_riches']);
            $attributes['textes_riches'] = $riches ? json_encode($riches, JSON_UNESCAPED_UNICODE) : null;
        }

        if (array_key_exists('design_config', $data) && \Illuminate\Support\Facades\Schema::hasColumn('portfolios', 'design_config')) {
            $attributes['design_config'] = \App\Support\Portfolio\PortfolioDesign::encode($data['design_config']);
        }

        $counted = ! $isCreation && $this->alreadyCounted($data, $portfolioId);

        return DB::transaction(function () use ($counted, $isCreation, $attributes, $ownerId, $portfolioId, $current, $wasPublished, $templateChanged, $collab, $plan, $firstFree, $owner, $templateId, $slug, $estPublie, $horsFormule) {
            $remaining = null;

            if ($isCreation) {
                $portfolio = new Portfolio($attributes);
                $portfolio->user_id = $ownerId;
                $portfolio->save();
                $portfolioId = $portfolio->id;
                if ($firstFree) {
                    $owner->forceFill(['portfolio_gratuit_utilise' => 1])->save();
                }
            } else {
                $current->update($attributes);
                if ($templateChanged && $wasPublished) {
                    PaiementPortfolio::where(['portfolio_id' => $portfolioId, 'statut' => 'success'])->update(['statut' => 'invalidated'] + (\Illuminate\Support\Facades\Schema::hasColumn('paiement', 'sceau') ? ['sceau' => null] : []));
                }
                if ($counted) {
                    // même session d'édition (enregistrement automatique)
                } elseif ($collab) {
                    if ($plan->portfolioModificationLimit > 0) {
                        $collab->increment('nb_modifications');
                        $remaining = max(0, $plan->portfolioModificationLimit - (int) $collab->fresh()->nb_modifications);
                    }
                } elseif ($plan->portfolioModificationLimit > 0) {
                    $current->increment('nb_modifications');
                    $remaining = max(0, $plan->portfolioModificationLimit - (int) $current->fresh()->nb_modifications);
                }
                if (! $counted || $templateChanged) {
                    Template::whereKey($templateId)->increment('nb_utilisations');
                }
            }

            session(["pf_edit_$portfolioId" => time()]);

            return [
                'success' => true, 'slug' => $slug, 'portfolio_id' => $portfolioId,
                'plan_paid' => (bool) $estPublie, 'brouillon' => $horsFormule && ! $estPublie, 'template_changed' => $templateChanged,
                'nb_modifs_restantes' => $remaining,
            ];
        });
    }

    /** Listes JSON du portfolio (séparateurs normalisés, médias envoyés en base64 enregistrés sur disque). */
    /** @param  array<int,string>  $known  chemins déjà enregistrés dans ce portfolio (voir MediaStore::knownPaths) */
    private function processLists(array $data, int $ownerId, string $slug, array $known = []): array
    {
        $base = "portfolios/$ownerId";
        $store = fn (?string $v, string $type, string $prefix) => $this->mediaValue($v, $ownerId, MediaStore::dir($ownerId, $type, $slug), $prefix, $known);
        $norm = fn (string $k) => pfNormalizeSeparators($data[$k] ?? []);

        $projets = $norm('projets');
        foreach ($projets as &$p) {
            if (pfIsSeparator($p)) {
                continue;
            }
            $photos = [];
            foreach (($p['photos'] ?? []) as $i => $ph) {
                if ($v = $store(is_string($ph) ? $ph : null, 'projets', 'photo_' . $i)) {
                    $photos[] = $v;
                }
            }
            $p['photos'] = $photos;
            $p['video_path'] = MediaStore::keepExisting($p['video_path'] ?? '', $ownerId, $known) ?? '';
        }
        unset($p);

        $formations = $norm('formations');
        foreach ($formations as $i => &$f) {
            if (pfIsSeparator($f)) {
                continue;
            }
            $img = $f['diplome_data'] ?? null;
            unset($f['diplome_data']);
            if ($img && ($v = $store($img, 'formations', 'diplome_' . $i))) {
                $f['diplome_image'] = $v;
            } elseif (isset($f['diplome_image'])) {
                $f['diplome_image'] = MediaStore::keepExisting($f['diplome_image'], $ownerId, $known) ?? '';
            }
        }
        unset($f);

        $experiences = $norm('experiences');
        foreach ($experiences as $i => &$e) {
            if (pfIsSeparator($e)) {
                continue;
            }
            $img = $e['attestation_data'] ?? null;
            unset($e['attestation_data']);
            if ($img && ($v = $store($img, 'experiences', 'attest_' . $i))) {
                $e['attestation_image'] = $v;
            } elseif (isset($e['attestation_image'])) {
                $e['attestation_image'] = MediaStore::keepExisting($e['attestation_image'], $ownerId, $known) ?? '';
            }
        }
        unset($e);

        $fps = $norm('formations_proposees');
        foreach ($fps as $i => &$fp) {
            if (pfIsSeparator($fp)) {
                continue;
            }
            $img = $fp['image_data'] ?? null;
            unset($fp['image_data']);
            if ($img && ($v = $store($img, 'formations_proposees', 'fp_img_' . $i))) {
                $fp['image_path'] = $v;
            } elseif (isset($fp['image_path'])) {
                $fp['image_path'] = MediaStore::keepExisting($fp['image_path'], $ownerId, $known) ?? '';
            }
        }
        unset($fp);

        $temoignages = $norm('temoignages');
        foreach ($temoignages as &$t) {
            if (pfIsSeparator($t)) {
                continue;
            }
            $t['photo'] = $store($t['photo'] ?? null, 'temoignages', 'temo_photo') ?? '';
            $t['video_path'] = MediaStore::keepExisting($t['video_path'] ?? '', $ownerId, $known) ?? '';
        }
        unset($t);

        $enc = fn ($v) => json_encode($v, JSON_UNESCAPED_UNICODE);

        return [
            'competences' => $enc($norm('competences')), 'langues' => $enc($norm('langues')),
            'pourquoi_moi' => $enc($norm('pourquoi_moi')), 'services' => $enc($norm('services')),
            'formations' => $enc($formations), 'experiences' => $enc($experiences), 'projets' => $enc($projets),
            'formations_proposees' => $enc($fps), 'temoignages' => $enc($temoignages), 'faq' => $enc($norm('faq')),
        ];
    }

    private function mediaValue(?string $v, int $ownerId, string $relDir, string $prefix, array $known = []): ?string
    {
        if (! $v) {
            return null;
        }

        return str_starts_with($v, 'data:image')
            ? $this->media->saveDataUri($v, $ownerId, $relDir, $prefix)
            : MediaStore::keepExisting($v, $ownerId, $known);
    }

    /** Lien de réseau social : http(s) uniquement (bloque javascript:, data:…). */
    private function url(mixed $v): string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return '';
        }
        if (! preg_match('#^https?://#i', $v)) {
            $v = 'https://' . ltrim($v, '/');
        }

        return filter_var($v, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $v) ? mb_substr($v, 0, 255) : '';
    }
    /** « Renommer » (menu ⋮ de « Mes portfolios », D-051) : nom affiché dans la liste seulement ; vide = « Prénom Nom ». */
    public function rename(User $actor, int $portfolioId, string $name): array
    {
        $pf = Portfolio::find($portfolioId);
        if (! $pf || ! $this->canEditPf($actor, $pf)) {
            return ['success' => false, 'message' => "Vous n'avez pas la permission de renommer ce portfolio."];
        }
        $pf->doc_name = CvService::cleanDocName($name);
        $pf->save();

        return ['success' => true, 'doc_name' => $pf->doc_name];
    }

    /**
     * « Supprimer » (menu ⋮ de « Mes portfolios », D-051) : mêmes règles que la page Statistiques d'avant :
     * formule payante, portfolio à soi, plus partagé avec personne ; visites, mentions « j'aime » et notifications partent avec lui.
     */
    public function delete(User $actor, int $portfolioId): array
    {
        if ($this->plans->forUser($actor)->price <= 0 && ! \App\Services\Billing\Brouillons::horsFormule($actor, 'portfolio', $portfolioId)) {
            return ['success' => false, 'message' => 'La suppression d’un portfolio est réservée aux formules payantes.'];
        }
        $pf = Portfolio::whereKey($portfolioId)->where('user_id', $actor->id)->first();
        if (! $pf) {
            return ['success' => false, 'message' => 'Portfolio introuvable.'];
        }
        Collaborateur::where(['item_type' => 'portfolio', 'item_id' => $pf->id])->whereNotIn('user_id', User::query()->select('id'))->delete();
        if (Collaborateur::where(['item_type' => 'portfolio', 'item_id' => $pf->id])->exists()) {
            return ['success' => false, 'shared' => true,
                'message' => 'Ce portfolio est encore partagé : retirez d’abord l’accès des personnes avec qui vous l’avez partagé (Partager), puis supprimez-le.'];
        }
        DB::transaction(function () use ($pf) {
            foreach (['portfolio_visites', 'portfolio_likes', 'portfolio_notifications'] as $t) {
                if (\Illuminate\Support\Facades\Schema::hasTable($t)) {
                    DB::table($t)->where('portfolio_id', $pf->id)->delete();
                }
            }
            $pf->delete();
        });

        return ['success' => true];
    }

    private function canEditPf(User $actor, Portfolio $pf): bool
    {
        if ((int) $pf->user_id === $actor->id) {
            return true;
        }
        $collab = Collaborateur::where(['item_type' => 'portfolio', 'item_id' => $pf->id, 'user_id' => $actor->id])->first();

        return $collab && $collab->access_level === 'edit';
    }
}
