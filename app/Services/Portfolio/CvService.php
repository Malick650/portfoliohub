<?php

namespace App\Services\Portfolio;

use App\Models\Collaborateur;
use App\Models\Cv;
use App\Models\CvTemplate;
use App\Models\PaiementCv;
use App\Models\Setting;
use App\Models\User;
use App\Services\Billing\PlanService;
use App\Services\MediaStore;
use App\Support\Cv\CvContent;
use App\Support\Cv\CvDesign;
use App\Support\Cv\CvSlug;
use Illuminate\Support\Arr;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Création / modification d'un CV — mêmes règles que l'ancien site (quota, modifications, publication, collaborateurs). */
class CvService
{
    public function __construct(private PlanService $plans, private MediaStore $media)
    {
    }

    public function save(User $actor, array $data): array
    {
        $templateId = (int) ($data['template_id'] ?? 0);
        $cvId = (int) ($data['cv_id'] ?? 0);

        $ownerId = $actor->id;
        $collab = null;
        if ($cvId > 0) {
            $existingOwner = Cv::whereKey($cvId)->value('user_id');
            if ($existingOwner !== null && (int) $existingOwner !== $actor->id) {
                $collab = Collaborateur::where(['item_type' => 'cv', 'item_id' => $cvId, 'user_id' => $actor->id])->first();
                if (! $collab || $collab->access_level !== 'edit') {
                    return ['success' => false, 'message' => "Vous n'avez pas la permission de modifier ce CV."];
                }
                $lim = $this->plans->forUser($actor)->modificationLimit;
                if ($lim > 0 && (int) $collab->nb_modifications >= $lim) {
                    return ['success' => false, 'limit_reached' => true,
                        'message' => "Vous avez atteint la limite de {$lim} modification(s) autorisée(s) par votre abonnement pour les éléments partagés avec vous."];
                }
                $ownerId = (int) $existingOwner;
            } elseif ($existingOwner === null) {
                $cvId = 0;
            }
        }

        if (trim((string) ($data['prenom'] ?? '')) === '' || trim((string) ($data['nom'] ?? '')) === '') {
            return ['success' => false, 'message' => 'Prénom et Nom sont obligatoires'];
        }
        if ($templateId <= 0) {
            return ['success' => false, 'message' => 'Veuillez choisir un modèle de CV'];
        }
        // v49 : seuls le nom et le prénom sont obligatoires ; tout le reste est facultatif.
        // L'e-mail, s'il est renseigné, doit être valide.
        if (trim((string) ($data['email'] ?? '')) !== '' && ! filter_var(trim($data['email']), FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Adresse email invalide'];
        }

        $template = CvTemplate::where(['id' => $templateId, 'is_active' => 1])->first();
        if (! $template) {
            return ['success' => false, 'message' => 'Modèle de CV introuvable'];
        }

        $owner = $ownerId === $actor->id ? $actor : User::findOrFail($ownerId);
        $plan = $this->plans->forUser($owner);

        if (! $collab && $plan->modificationLimit > 0 && $cvId > 0) {
            $done = (int) Cv::where(['id' => $cvId, 'user_id' => $ownerId])->value('nb_modifications');
            if ($done >= $plan->modificationLimit) {
                return ['success' => false, 'limit_reached' => true,
                    'message' => "Vous avez atteint la limite de {$plan->modificationLimit} modification(s) autorisée(s) pour votre abonnement. Passez à un autre plan."];
            }
        }

        $isCreation = $cvId === 0;
        $current = $isCreation ? null : Cv::where(['id' => $cvId, 'user_id' => $ownerId])->first();
        if (! $isCreation && ! $current) {
            return ['success' => false, 'message' => 'CV introuvable.'];
        }
        $templateChanged = $current && (int) $current->template_id !== $templateId;

        // Lien public : choisi par le serveur (voir CvSlug). Modification = lien inchangé ; création = « prénom-nom » libre.
        // Un éventuel « slug » envoyé par un ancien client est ignoré.
        $slugBase = CvSlug::base((string) ($data['prenom'] ?? ''), (string) ($data['nom'] ?? ''));
        $slug = $isCreation ? $this->newSlug($slugBase) : (string) $current->slug;

        // Un modèle réservé à un abonnement supérieur ne peut être choisi qu'avec ce plan (contrôle côté serveur).
        if ($isCreation || $templateChanged) {
            $tplPrice = (float) DB::table('abonnements')->where('id', $template->abonnement_id)->value('prix');
            if ($tplPrice > $plan->price) {
                return ['success' => false, 'template_mismatch' => true, 'template_name' => $template->nom,
                    'required_plan' => DB::table('abonnements')->where('id', $template->abonnement_id)->value('nom') ?? 'Premium',
                    'message' => 'Ce modèle nécessite un abonnement supérieur.'];
            }
        }

        $count = $isCreation ? Cv::where('user_id', $ownerId)->count() : 0;
        if ($isCreation && $plan->cvMax > 0 && $count >= $plan->cvMax) {
            return ['success' => false, 'message' => "Vous avez atteint la limite de {$plan->cvMax} CV pour votre abonnement. Améliorez votre plan pour en créer davantage."];
        }

        $firstFree = $isCreation && $count === 0 && ! (int) $owner->cv_gratuit_utilise && Setting::value('premier_cv_gratuit') === '1';

        if ($plan->price > 0 || $firstFree) {
            $estPublie = 1;
        } elseif ($isCreation || $templateChanged) {
            $estPublie = 0;
        } else {
            $estPublie = (int) $current->est_publie;
        }

        // Photo : nouvelle image (data URI) ou chemin existant appartenant au propriétaire (dossier de l'utilisateur,
        // ou déjà enregistré dans ce CV : les fichiers de l'ancien site n'ont pas de dossier par utilisateur).
        $known = MediaStore::knownPaths($current);
        $photo = null;
        $pd = $data['photo_data'] ?? null;
        if (is_string($pd) && str_starts_with($pd, 'data:image')) {
            $photo = $this->media->saveDataUri($pd, $ownerId, "cv/$ownerId", 'photo_cv_' . $slug);
            if ($photo && $current?->photo_path) {
                $this->media->deleteOwned($current->photo_path, $ownerId);
            }
        } elseif (is_string($pd) && $pd !== '') {
            $photo = MediaStore::keepExisting($pd, $ownerId, $known);
        }
        // Retrait voulu de la photo : uniquement sur demande explicite (« remove_photo »). Laravel convertit '' en null,
        // donc un champ vide ne peut pas servir de signal (et ne doit surtout pas effacer la photo).
        $removePhoto = ! $photo && ! empty($data['remove_photo']);
        if ($removePhoto && $current?->photo_path) {
            $this->media->deleteOwned($current->photo_path, $ownerId);
        }

        $projets = cvCleanItems($data['projets'] ?? [], ['nom']);
        foreach ($projets as &$p) {
            $saved = [];
            foreach (($p['photos'] ?? []) as $i => $ph) {
                if (! is_string($ph) || $ph === '') {
                    continue;
                }
                $v = str_starts_with($ph, 'data:image')
                    ? $this->media->saveDataUri($ph, $ownerId, "cv/$ownerId/projets/" . preg_replace('/[^a-z0-9\-]/', '', $slug), 'photo_' . $i)
                    : MediaStore::keepExisting($ph, $ownerId, $known);
                if ($v) {
                    $saved[] = $v;
                }
            }
            $p['photos'] = $saved;
        }
        unset($p);

        // Contenu (champs texte, listes, texte enrichi) : règles communes à l'enregistrement et à l'aperçu en direct.
        $attributes = [
            'template_id' => $templateId, 'slug' => $slug,
            'portfolio_id' => ! empty($data['portfolio_id']) ? (int) $data['portfolio_id'] : null,
            'est_publie' => $estPublie,
        ] + CvContent::attributes($data, $projets);
        // Photo : mise à jour si nouvelle image ; retirée seulement avec remove_photo.
        // null / vide / chemin non reconnu = « inchangé » (sinon une photo était effacée à l'enregistrement).
        if ($photo) {
            $attributes['photo_path'] = $photo;
        } elseif ($removePhoto) {
            $attributes['photo_path'] = null;
        }
        // v49 : personnalisation des sections du CV (titres + ordre), nettoyée côté serveur ; seuls les écarts du modèle sont stockés.
        if (array_key_exists('section_config', $data)) {
            $clean = cvSanitizeSectionConfig($data['section_config']);
            $attributes['section_config'] = array_filter($clean) ? json_encode(array_filter($clean), JSON_UNESCAPED_UNICODE) : null;
        }

        // v54 « CV Studio » : réglages de design (seuls les écarts du modèle sont stockés, NULL = comme avant)
        // et nom du document. Absents de la charge utile = inchangés.
        if (array_key_exists('design', $data)) {
            $attributes['design_config'] = CvDesign::encode(is_array($data['design']) ? $data['design'] : []);
        }
        if (array_key_exists('doc_name', $data)) {
            $attributes['doc_name'] = self::cleanDocName($data['doc_name']);
        }

        $write = function () use (&$attributes, $isCreation, $ownerId, $cvId, $current, $templateChanged, $collab, $plan, $firstFree, $owner, &$slug, $estPublie, $photo) {
            $remaining = null;
            if ($isCreation) {
                $cv = new Cv($attributes);
                $cv->user_id = $ownerId;
                $cv->save();
                $cvId = $cv->id;
                if ($firstFree) {
                    $owner->forceFill(['cv_gratuit_utilise' => 1])->save();
                }
            } else {
                $wasPublished = (int) $current->est_publie === 1;
                $current->update($attributes);
                if ($templateChanged && $wasPublished) {
                    PaiementCv::where(['cv_id' => $cvId, 'statut' => 'success'])->update(['statut' => 'invalidated']);
                }
                if ($collab) {
                    if ($plan->modificationLimit > 0) {
                        $collab->increment('nb_modifications');
                        $remaining = max(0, $plan->modificationLimit - (int) $collab->fresh()->nb_modifications);
                    }
                } elseif ($plan->modificationLimit > 0) {
                    $current->increment('nb_modifications');
                    $remaining = max(0, $plan->modificationLimit - (int) $current->fresh()->nb_modifications);
                }
            }

            return ['success' => true, 'slug' => $slug, 'cv_id' => $cvId, 'plan_paid' => (bool) $estPublie,
                'template_changed' => $templateChanged, 'nb_modifs_restantes' => $remaining, 'photo_path' => $photo];
        };

        // Modification : une seule tentative. Création : si deux créations simultanées choisissent le même lien,
        // l'index unique de la base refuse la seconde ; on la rejoue (au plus 3 fois) avec un lien à suffixe aléatoire.
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction($write);
            } catch (UniqueConstraintViolationException $e) {
                if (! $isCreation || $attempt >= 3) {
                    throw $e;
                }
                $slug = CvSlug::randomized($slugBase);
                $attributes['slug'] = $slug;
            }
        }
    }

    /** Premier lien « prénom-nom », « prénom-nom-2 »… qui n'est pas encore pris (une seule requête). */
    private function newSlug(string $base): string
    {
        $taken = Cv::where('slug', 'like', $base . '%')->pluck('slug');

        return CvSlug::next($base, $taken);
    }

    /** Nom de document : texte brut, 120 caractères maximum ; null = pas de nom (le CV s'appelle alors « Prénom Nom »). */
    public static function cleanDocName(mixed $name): ?string
    {
        $name = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $name)) ?? '');

        return $name === '' ? null : mb_substr($name, 0, 120);
    }

    /** « Renommer » : change uniquement le nom du document (propriétaire ou collaborateur en modification). */
    public function rename(User $actor, int $cvId, string $name): array
    {
        $cv = Cv::find($cvId);
        if (! $cv || ! $this->canEdit($actor, $cv)) {
            return ['success' => false, 'message' => "Vous n'avez pas la permission de renommer ce CV."];
        }
        $cv->doc_name = self::cleanDocName($name);
        $cv->save();

        return ['success' => true, 'doc_name' => $cv->doc_name];
    }

    /**
     * « Dupliquer » : copie complète d'un CV du propriétaire (contenu, design, photo) sous un nouveau lien.
     * Mêmes quotas que la création ; la copie n'est pas publiée tant que l'abonnement ne le permet pas.
     */
    public function duplicate(User $actor, int $cvId): array
    {
        $source = Cv::whereKey($cvId)->where('user_id', $actor->id)->first();
        if (! $source) {
            return ['success' => false, 'message' => 'CV introuvable.'];
        }
        $plan = $this->plans->forUser($actor);
        if ($plan->cvMax > 0 && Cv::where('user_id', $actor->id)->count() >= $plan->cvMax) {
            return ['success' => false, 'limit_reached' => true,
                'message' => "Vous avez atteint la limite de {$plan->cvMax} CV pour votre abonnement. Améliorez votre plan pour en créer davantage."];
        }

        $slug = $this->uniqueSlug((string) $source->slug);
        $attributes = Arr::except($source->getAttributes(), ['id', 'created_at', 'updated_at', 'photo_path', 'nb_modifications', 'desactive_admin']);
        $attributes['slug'] = $slug;
        $attributes['est_publie'] = $plan->price > 0 ? 1 : 0;
        $attributes['doc_name'] = self::cleanDocName(($source->doc_name ?: trim($source->prenom . ' ' . $source->nom)) . ' (copie)');
        $attributes['photo_path'] = $this->media->copyOwned($source->photo_path, $actor->id, "cv/{$actor->id}", 'photo_cv_' . $slug, MediaStore::knownPaths($source));

        $copy = new Cv($attributes);
        $copy->user_id = $actor->id;
        $copy->save();

        return ['success' => true, 'cv_id' => $copy->id, 'slug' => $slug];
    }

    /** « mon-cv » → « mon-cv-copie », « mon-cv-copie-2 »… jusqu'à trouver un lien libre. */
    private function uniqueSlug(string $base): string
    {
        $base = preg_replace('/-copie(?:-\d+)?$/', '', $base) ?: $base;
        $candidate = mb_substr($base, 0, 90) . '-copie';
        for ($n = 2; Cv::where('slug', $candidate)->exists(); $n++) {
            $candidate = mb_substr($base, 0, 88) . '-copie-' . $n;
        }

        return $candidate;
    }

    /** Le propriétaire, ou un collaborateur disposant du droit « edit ». */
    private function canEdit(User $actor, Cv $cv): bool
    {
        if ((int) $cv->user_id === $actor->id) {
            return true;
        }
        $collab = Collaborateur::where(['item_type' => 'cv', 'item_id' => $cv->id, 'user_id' => $actor->id])->first();

        return $collab && $collab->access_level === 'edit';
    }
}
