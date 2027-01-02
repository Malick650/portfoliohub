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
        $data = \App\Support\LienSur::nettoyer($data);   // aucun lien « javascript: » en base (D-067)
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
                // D-036 : la limite de modifications n'est plus contrôlée ici (enregistrement automatique) mais au téléchargement (prepareDownload).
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

        // D-036 (lot B) : l'enregistrement est automatique et n'est plus bloqué par l'abonnement. Modèle réservé à une formule supérieure,
        // nombre de CV, paiement et limite de modifications sont contrôlés au TÉLÉCHARGEMENT (prepareDownload). Essayer un modèle ne coûte
        // donc plus rien et n'annule plus aucun paiement : la page publique continue d'afficher le modèle payé (modele_paye_id).
        $tplPrice = (float) DB::table('abonnements')->where('id', $template->abonnement_id)->value('prix');
        $templateAllowed = $tplPrice <= $plan->price;

        $count = $isCreation ? Cv::where('user_id', $ownerId)->count() : 0;
        $horsFormule = \App\Services\Billing\Brouillons::horsFormule($owner, 'cv', $cvId);   // D-074 : brouillon privé
        if ($isCreation && \App\Services\Billing\Brouillons::plein($owner, 'cv')) {
            return ['success' => false, 'limit_reached' => true, 'message' => 'Vous avez déjà ' . $count . ' CV, brouillons compris. Passez à une formule supérieure pour en créer d’autres.'];
        }
        $firstFree = $isCreation && $count === 0 && ! $horsFormule && ! (int) $owner->cv_gratuit_utilise && Setting::value('premier_cv_gratuit') === '1' && $templateAllowed;

        if ($isCreation) {
            $estPublie = ($plan->price > 0 || $firstFree) && $templateAllowed && ! $horsFormule ? 1 : 0;
        } else {
            $estPublie = $plan->price > 0 && ! $horsFormule && $templateAllowed ? 1 : (int) $current->est_publie;
        }

        // Modèle couvert par la publication. CV publiés avant le lot B (NULL) : leur modèle d'alors était payé / autorisé.
        $modelePaye = null;
        if (! $isCreation) {
            $modelePaye = $current->modele_paye_id !== null ? (int) $current->modele_paye_id : ((int) $current->est_publie === 1 ? (int) $current->template_id : null);
        }
        if ($estPublie === 1 && $templateAllowed && ! $horsFormule && ($isCreation || $plan->price > 0)) {
            $modelePaye = $templateId;   // formule payante (ou premier CV offert) : le modèle choisi est couvert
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
            'modele_paye_id' => $modelePaye,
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
            $clean['offres'] = self::offresAdaptees($current?->section_config, $data['offre_adaptee'] ?? 0);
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
                // D-036 : plus d'annulation de paiement au changement de modèle ni de modification comptée à l'enregistrement
                // (tout est évalué au téléchargement). Rien n'est écrit si rien n'a changé (Eloquent ne met à jour que les champs modifiés).
                $current->update($attributes);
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

    /** Offres auxquelles ce CV a été adapté (D-180), gardées à côté des rubriques ; les 30 dernières. @return list<int> */
    public static function offresAdaptees(mixed $config, mixed $nouvelle = 0): array
    {
        $c = is_string($config) ? json_decode($config, true) : $config;
        $l = array_map('intval', array_filter((array) (is_array($c) ? ($c['offres'] ?? []) : []), 'is_numeric'));
        if (is_numeric($nouvelle) && (int) $nouvelle > 0) {
            $l[] = (int) $nouvelle;
        }

        return array_slice(array_values(array_unique(array_filter($l, fn ($i) => $i > 0))), -30);
    }

    /**
     * Téléchargement d'un CV (D-036, lot B) : tous les contrôles d'abonnement, dans l'ordre, puis l'adresse d'impression.
     *  1. droits : propriétaire ou collaborateur ;
     *  2. nombre de CV de la formule du propriétaire (seuls ses N premiers CV se téléchargent sans formule supérieure) ;
     *  3. modèle réservé à une formule supérieure ;
     *  4. publication : formule payante = incluse ; sinon le modèle actuel doit être celui payé (modele_paye_id) ;
     *  5. limite de modifications, seulement si l'administrateur a coché ce blocage (D-150) : un téléchargement compte une modification seulement si le CV a changé depuis le précédent
     *     (le premier téléchargement et le re-téléchargement de la même version sont gratuits).
     * Échec : ['success' => false, 'reason' => forbidden|cv_limit|template|payment|limit, 'message', 'action_url', 'action_label'].
     */
    public function prepareDownload(User $actor, int $cvId): array
    {
        $cv = Cv::find($cvId);
        if (! $cv) {
            return ['success' => false, 'reason' => 'forbidden', 'message' => 'CV introuvable.'];
        }
        $isOwner = (int) $cv->user_id === $actor->id;
        $collab = $isOwner ? null : Collaborateur::where(['item_type' => 'cv', 'item_id' => $cvId, 'user_id' => $actor->id])->first();
        if (! $isOwner && ! $collab) {
            return ['success' => false, 'reason' => 'forbidden', 'message' => "Vous n'avez pas accès à ce CV."];
        }
        $owner = $isOwner ? $actor : User::find($cv->user_id);
        if (! $owner) {
            return ['success' => false, 'reason' => 'forbidden', 'message' => 'CV introuvable.'];
        }
        $plan = $this->plans->forUser($owner);
        $upgrade = ['action_url' => '/utilisateur/abonnement', 'action_label' => 'Voir les formules'];

        if (\App\Services\Billing\Brouillons::horsFormule($owner, 'cv', (int) $cv->id)) {
            $nb = (int) \App\Services\Billing\Brouillons::compris($owner, 'cv');

            return ['success' => false, 'reason' => 'cv_limit', 'message' => ($nb === 0 ? 'Votre formule ne comprend pas le téléchargement des CV.' : "Votre formule permet de télécharger {$nb} CV.")
                . ' Passez à une formule supérieure pour télécharger celui-ci.'] + $upgrade;
        }

        $tpl = CvTemplate::find($cv->template_id);
        $tplPlan = $tpl ? DB::table('abonnements')->where('id', $tpl->abonnement_id)->first(['nom', 'prix']) : null;
        if ($tplPlan && (float) $tplPlan->prix > $plan->price) {
            return ['success' => false, 'reason' => 'template',
                'message' => 'Le modèle « ' . ($tpl->nom ?? '') . ' » fait partie de la formule ' . ($tplPlan->nom ?: 'Premium') . '. Choisissez un autre modèle ou changez de formule.'] + $upgrade;
        }

        if ($plan->price > 0) {
            $publish = ['est_publie' => 1, 'modele_paye_id' => $cv->template_id];
        } else {
            $paidTpl = $cv->modele_paye_id !== null ? (int) $cv->modele_paye_id : ((int) $cv->est_publie === 1 ? (int) $cv->template_id : null);
            if ((int) $cv->est_publie !== 1 || $paidTpl !== (int) $cv->template_id) {
                $changed = (int) $cv->est_publie === 1;
                return ['success' => false, 'reason' => 'payment',
                    'message' => $changed
                        ? 'Vous avez changé de modèle : le téléchargement dans ce nouveau modèle se débloque par un paiement unique.'
                        : 'Le téléchargement de ce CV se débloque par un paiement unique, ou avec un abonnement qui le comprend.',
                    'action_url' => '/utilisateur/payer_cv/' . rawurlencode((string) $cv->slug), 'action_label' => 'Débloquer le téléchargement'];
            }
            $publish = ['modele_paye_id' => $paidTpl];
        }

        $limit = $plan->cvModificationLimit;
        $changedSinceLast = $cv->telecharge_le !== null && $cv->updated_at !== null && strtotime((string) $cv->updated_at) > strtotime((string) $cv->telecharge_le);
        $remaining = null;
        if ($limit > 0 && $changedSinceLast) {
            $done = $collab ? (int) $collab->nb_modifications : (int) $cv->nb_modifications;
            if ($done >= $limit) {
                return ['success' => false, 'reason' => 'limit',
                    'message' => "Votre formule permet de télécharger {$limit} version(s) modifiée(s) de ce CV, et vous les avez utilisées. Votre CV reste enregistré : choisissez un autre abonnement pour télécharger cette nouvelle version.",
                    'action_url' => '/utilisateur/payer_cv/' . rawurlencode((string) $cv->slug), 'action_label' => 'Débloquer le téléchargement'];
            }
            // Compteurs mis à jour sans toucher à updated_at (sinon le CV paraîtrait « modifié » à nouveau).
            if ($collab) {
                DB::table('collaborateurs')->where('id', $collab->id)->increment('nb_modifications');
            } else {
                DB::table('cv')->where('id', $cv->id)->increment('nb_modifications');
            }
            $remaining = max(0, $limit - $done - 1);
        }

        DB::table('cv')->where('id', $cv->id)->update($publish + ['telecharge_le' => now()]);
        if ($limit > 0) {
            VersionPayee::garder($cv);   // blocage activé : c'est cette version que la page publique montre (D-150)
        }

        return ['success' => true, 'url' => '/cv/' . rawurlencode((string) $cv->slug) . '?print=1', 'counted' => $remaining !== null, 'remaining' => $remaining];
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
        if (\App\Services\Billing\Brouillons::plein($actor, 'cv')) {
            return ['success' => false, 'limit_reached' => true,
                'message' => 'Vous avez trop de CV pour votre formule, brouillons compris. Passez à une formule supérieure pour en créer d’autres.'];
        }

        $slug = $this->uniqueSlug((string) $source->slug);
        $attributes = Arr::except($source->getAttributes(), ['id', 'created_at', 'updated_at', 'photo_path', 'nb_modifications', 'desactive_admin', 'version_payee']);
        $attributes['slug'] = $slug;
        $attributes['est_publie'] = $plan->price > 0 && ! \App\Services\Billing\Brouillons::horsFormule($actor, 'cv') ? 1 : 0;
        $attributes['doc_name'] = self::cleanDocName(($source->doc_name ?: trim($source->prenom . ' ' . $source->nom)) . ' (copie)');
        $attributes['photo_path'] = $this->media->copyOwned($source->photo_path, $actor->id, "cv/{$actor->id}", 'photo_cv_' . $slug, MediaStore::knownPaths($source));

        $copy = new Cv($attributes);
        $copy->user_id = $actor->id;
        $copy->save();

        return ['success' => true, 'cv_id' => $copy->id, 'slug' => $slug];
    }

    /**
     * « Supprimer » : mêmes règles que la page Statistiques (ancienne, action delete_cv) :
     *   formule PAYANTE (prix > 0), propriétaire du CV, et plus aucun collaborateur actif (sinon on casserait leur accès sans prévenir).
     * Les collaborateurs « fantômes » (compte supprimé) sont d'abord nettoyés. Les fichiers (photo) restent : public/uploads n'est jamais vidé.
     */
    public function delete(User $actor, int $cvId): array
    {
        if ($this->plans->forUser($actor)->price <= 0 && ! \App\Services\Billing\Brouillons::horsFormule($actor, 'cv', $cvId)) {
            return ['success' => false, 'message' => 'La suppression d’un CV est réservée aux formules payantes.'];
        }
        $cv = Cv::whereKey($cvId)->where('user_id', $actor->id)->first();
        if (! $cv) {
            return ['success' => false, 'message' => 'CV introuvable.'];
        }
        Collaborateur::where(['item_type' => 'cv', 'item_id' => $cv->id])->whereNotIn('user_id', User::query()->select('id'))->delete();
        if (Collaborateur::where(['item_type' => 'cv', 'item_id' => $cv->id])->exists()) {
            return ['success' => false, 'shared' => true,
                'message' => 'Ce CV est encore partagé : retirez d’abord l’accès des personnes avec qui vous l’avez partagé (Partager), puis supprimez-le.'];
        }
        $cv->delete();

        return ['success' => true];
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
