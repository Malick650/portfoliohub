<?php

namespace App\Services\Letter;

use App\Models\Collaborateur;
use App\Models\Cv;
use App\Models\JobOffer;
use App\Models\Lettre;
use App\Models\User;
use App\Services\MediaStore;
use App\Support\Letter\LetterContent;
use App\Support\Letter\LetterTemplates;
use Illuminate\Support\Facades\DB;

/**
 * Lettres de motivation : droits d'accès, création (vierge, depuis un CV ou depuis une offre d'emploi), enregistrement,
 * renommage, duplication et suppression. Toute donnée écrite passe par LetterContent::normalize / LetterTemplates::design.
 *
 * Droits (access) : 'owner' (propriétaire) · 'edit' (collaborateur en modification) · 'view' (collaborateur en lecture seule) · null (aucun).
 * Les lettres se partagent comme les CV : table `collaborateurs`, item_type = 'lettre' (voir CollaboratorController).
 *
 * Toutes les méthodes renvoient un tableau { success, … } avec un message prêt à afficher en cas d'échec : jamais d'exception vers le contrôleur.
 */
class LetterService
{
    /** Nombre maximal de lettres par compte : protège la base, aucune règle commerciale. */
    public const MAX_PER_USER = 50;

    public const SOURCES = ['blank', 'cv', 'offre'];

    /* ─────────────────────────────── droits ─────────────────────────────── */

    /** @return array{lettre:Lettre,access:string}|null */
    public function access(User $user, int $id): ?array
    {
        $lettre = $id > 0 ? Lettre::find($id) : null;
        if (! $lettre) {
            return null;
        }
        if ((int) $lettre->user_id === (int) $user->id) {
            return ['lettre' => $lettre, 'access' => 'owner'];
        }
        $collab = Collaborateur::where(['item_type' => 'lettre', 'item_id' => $id, 'user_id' => $user->id])->first();

        return $collab ? ['lettre' => $lettre, 'access' => $collab->access_level === 'edit' ? 'edit' : 'view'] : null;
    }

    public function canEdit(?array $acc): bool
    {
        return $acc !== null && in_array($acc['access'], ['owner', 'edit'], true);
    }

    /** Filigrane tant que le PROPRIÉTAIRE de la lettre n'a pas de formule payante en cours (D-069) ; un collaborateur voit la même chose que lui. */
    public function filigrane(int $ownerId): bool
    {
        return \App\Services\Billing\PlanDroits::pour(User::find($ownerId))['gratuit'];
    }

    /** D-074 : lettre au-delà de la formule de son propriétaire = brouillon privé, sans téléchargement. */
    public function horsFormule(Lettre $l): bool
    {
        $u = User::find($l->user_id);

        return $u !== null && \App\Services\Billing\Brouillons::horsFormule($u, 'lettre', (int) $l->id);
    }

    /* ─────────────────────────────── lecture ─────────────────────────────── */

    /**
     * Lettres du compte, de la plus récente à la plus ancienne.
     *
     * @return list<array<string,mixed>>
     */
    public function listOwn(User $user): array
    {
        return Lettre::where('user_id', $user->id)->orderByDesc('updated_at')->orderByDesc('id')->get()
            ->map(fn (Lettre $l) => $this->summary($l))->all();
    }

    /** @return list<array<string,mixed>> */
    public function listShared(User $user): array
    {
        $rows = DB::table('collaborateurs as col')->join('lettres as l', 'l.id', '=', 'col.item_id')->join('users as u', 'u.id', '=', 'col.owner_id')
            ->where(['col.item_type' => 'lettre', 'col.user_id' => $user->id])->orderByDesc('col.created_at')
            ->get(['l.*', 'col.access_level', 'u.fullname as owner_fullname']);
        $out = [];
        foreach ($rows as $r) {
            $s = $this->summary(new Lettre((array) $r));
            $s['id'] = (int) $r->id;
            $s['access'] = $r->access_level === 'edit' ? 'edit' : 'view';
            $s['owner_fullname'] = (string) $r->owner_fullname;
            $out[] = $s;
        }

        return $out;
    }

    /** Ligne de liste : ce qu'affichent les cartes (nom, destinataire, poste, modèle, date). @return array<string,mixed> */
    public function summary(Lettre $l): array
    {
        $c = $this->content($l);
        $name = LetterContent::line($l->doc_name, 120);
        $company = $c['recipient']['entreprise'] ?: $c['ctx']['entreprise'];
        $poste = $c['ctx']['poste'];
        if ($name === '') {
            $name = $company !== '' ? 'Lettre — ' . $company : ($poste !== '' ? 'Lettre — ' . $poste : 'Lettre sans nom');
        }

        return [
            'id' => (int) $l->id,
            'doc_name' => $name,
            'has_name' => LetterContent::line($l->doc_name, 120) !== '',
            'template' => LetterTemplates::key($l->template),
            'accent' => LetterTemplates::design($this->design($l), (string) $l->template)['accent'],
            'page' => LetterTemplates::design($this->design($l), (string) $l->template)['page'],
            'langue' => LetterContent::lang($l->langue),
            'poste' => $poste,
            'entreprise' => $company,
            'sender' => LetterContent::fullName($c['sender']),
            'excerpt' => mb_substr(preg_replace('/\s+/u', ' ', LetterContent::plain($c['body'])) ?? '', 0, 160),
            'access' => 'owner',
            'updated_at' => (string) $l->updated_at,
            'created_at' => (string) $l->created_at,
        ];
    }

    /** Contenu normalisé d'une lettre (jamais d'erreur : un JSON abîmé donne une lettre vide). @return array<string,mixed> */
    public function content(Lettre $l): array
    {
        $d = json_decode((string) $l->content, true);

        return LetterContent::normalize(is_array($d) ? $d : [], LetterContent::lang($l->langue));
    }

    /** @return array<string,mixed> */
    public function design(Lettre $l): array
    {
        $d = json_decode((string) $l->design, true);

        return is_array($d) ? $d : [];
    }

    /** CV de l'utilisateur (propres + partagés) proposés comme source. @return list<array<string,mixed>> */
    public function cvChoices(User $user): array
    {
        $own = DB::table('cv')->where('user_id', $user->id)->orderByDesc('updated_at')->limit(50)
            ->get(['id', 'doc_name', 'prenom', 'nom', 'titre_poste', 'photo_path', 'updated_at'])->all();
        $out = [];
        foreach ($own as $r) {
            $out[] = [
                'id' => (int) $r->id, 'label' => $this->cvLabel($r), 'poste' => (string) $r->titre_poste,
                'photo' => LetterContent::photoPath($r->photo_path ?? ''), 'updated_at' => (string) $r->updated_at,
            ];
        }

        return $out;
    }

    private function cvLabel(object $r): string
    {
        $d = trim((string) ($r->doc_name ?? ''));
        $n = trim(trim((string) $r->prenom) . ' ' . trim((string) $r->nom));
        $label = $d !== '' ? $d : ($n !== '' ? $n : 'CV sans nom');
        $t = trim((string) ($r->titre_poste ?? ''));

        return mb_substr($label . ($t !== '' && $d === '' ? ' — ' . $t : ''), 0, 120);
    }

    /** Offres d'emploi actives correspondant à `$q` (titre ou employeur). @return list<array<string,mixed>> */
    public function searchOffers(string $q, int $limit = 12): array
    {
        $q = LetterContent::line($q, 80);
        $query = JobOffer::where('statut', 'actif');
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $query->where(fn ($w) => $w->where('titre', 'like', $like)->orWhere('employeur', 'like', $like));
        }
        $out = [];
        foreach ($query->orderByDesc('date_publication')->orderByDesc('id')->limit(max(1, min(30, $limit)))->get(['id', 'titre', 'employeur', 'lieu']) as $o) {
            $out[] = ['id' => (int) $o->id, 'titre' => LetterContent::line($o->titre, 160), 'employeur' => LetterContent::line($o->employeur, 140), 'lieu' => LetterContent::line($o->lieu, 100)];
        }

        return $out;
    }

    /* ─────────────────────────────── création ─────────────────────────────── */

    /**
     * @param  array{source?:string,cv_id?:int,offre_id?:int,lang?:string,template?:string}  $opts
     * @return array{success:true,id:int}|array{success:false,message:string,limit_reached?:bool}
     */
    public function create(User $user, array $opts): array
    {
        if (\App\Services\Billing\Brouillons::plein($user, 'lettre')) {
            return ['success' => false, 'limit_reached' => true, 'message' => 'Vous avez trop de lettres pour votre formule, brouillons compris. Passez à une formule supérieure pour en créer d’autres.'];
        }
        if (Lettre::where('user_id', $user->id)->count() >= self::MAX_PER_USER) {
            return ['success' => false, 'limit_reached' => true, 'message' => 'Vous avez atteint la limite de ' . self::MAX_PER_USER . ' lettres. Supprimez-en une pour en créer une nouvelle.'];
        }
        $source = in_array($opts['source'] ?? '', self::SOURCES, true) ? $opts['source'] : 'blank';
        $lang = LetterContent::lang($opts['lang'] ?? 'fr');
        $c = LetterContent::defaults($lang);
        [$c['sender']['prenom'], $c['sender']['nom']] = $this->splitName(LetterContent::line($user->fullname, 160));
        $c['sender']['email'] = \App\Support\Visiteur::emailPublic($user->email);
        $c['sender']['telephone'] = (string) ($user->phone ?? '');
        $name = null;
        $linkedCv = null;   // CV rattaché (vérifié : il appartient à l'utilisateur)

        if ($source === 'cv') {
            $cv = Cv::where(['id' => (int) ($opts['cv_id'] ?? 0), 'user_id' => $user->id])->first();
            if (! $cv) {
                return ['success' => false, 'message' => 'CV introuvable : choisissez un de vos CV.'];
            }
            $linkedCv = $cv->id;
            $this->fillFromCv($c, $cv, $lang);
            $name = $cv->titre_poste ? 'Lettre — ' . LetterContent::line($cv->titre_poste, 100) : null;
        } elseif ($source === 'offre') {
            $offer = JobOffer::where(['id' => (int) ($opts['offre_id'] ?? 0), 'statut' => 'actif'])->first();
            if (! $offer) {
                return ['success' => false, 'message' => "Offre introuvable : elle n'est peut-être plus publiée."];
            }
            $this->fillFromOffer($c, $offer, $lang);
            $name = 'Lettre — ' . LetterContent::line($offer->employeur ?: $offer->titre, 100);
            // Un CV peut être joint en plus de l'offre : l'expéditeur vient alors du CV.
            if (! empty($opts['cv_id']) && ($cv = Cv::where(['id' => (int) $opts['cv_id'], 'user_id' => $user->id])->first())) {
                $linkedCv = $cv->id;
                $poste = $c['ctx']['poste'];
                $this->fillFromCv($c, $cv, $lang);
                $c['ctx']['poste'] = $poste;
                $c['objet'] = LetterContent::texts($lang)['apply'] . $poste;
            }
        }

        if ($linkedCv !== null && trim((string) $c['body']) === '') {   // CV choisi : la lettre arrive déjà écrite, à relire (D-133)
            $c['body'] = app(LetterAiService::class)->composer($c, $lang, $cv)[0] ?? '';
        }
        $c['signature']['text'] = LetterContent::fullName($c['sender']);
        $c['lieu'] = $c['sender']['ville'];
        $template = LetterTemplates::key($opts['template'] ?? '');
        if (empty($opts['template']) || ! in_array($template, LetterTemplates::accessibles($user), true)) {
            $template = LetterTemplates::defaut($user);   // modèle désactivé ou d'une formule supérieure
        }
        $lettre = Lettre::create([
            'user_id' => $user->id,
            'cv_id' => $linkedCv,
            'doc_name' => $name !== null ? LetterContent::line($name, 120) : null,
            'template' => $template,
            'langue' => $lang,
            'content' => json_encode(LetterContent::normalize($c, $lang), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'design' => json_encode(LetterTemplates::design([], $template)),
        ]);

        return ['success' => true, 'id' => (int) $lettre->id];
    }

    /**
     * Coordonnées et poste d'un CV de l'utilisateur, pour préremplir une lettre (création ou bouton « Reprendre depuis ce CV » de l'éditeur).
     * `null` si le CV n'existe pas ou n'est pas à lui : on ne lit jamais le CV d'un autre. Champs vides = « rien à reprendre ».
     *
     * @return array{prenom:string,nom:string,email:string,telephone:string,adresse:string,cp:string,ville:string,photo:string,poste:string,objet:string,pj:string}|null
     */
    public function cvProfile(User $user, int $cvId, string $lang = 'fr'): ?array
    {
        $cv = $cvId > 0 ? Cv::where(['id' => $cvId, 'user_id' => $user->id])->first() : null;

        if (! $cv) {
            return null;
        }
        $lang = LetterContent::lang($lang);

        return $this->profileOf($cv, $lang) + ['textes' => app(LetterAiService::class)->composer(LetterContent::defaults($lang), $lang, $cv)];
    }

    /** « Prénom Nom » → [prénom, nom] (dernier mot = nom ; un seul mot = nom). @return array{0:string,1:string} */
    private function splitName(string $full): array
    {
        $full = trim($full);
        $i = strrpos($full, ' ');

        return $i === false ? ['', $full] : [trim(substr($full, 0, $i)), trim(substr($full, $i + 1))];
    }

    /** @return array{prenom:string,nom:string,email:string,telephone:string,adresse:string,cp:string,ville:string,photo:string,poste:string,objet:string,pj:string} */
    private function profileOf(Cv $cv, string $lang): array
    {
        $poste = LetterContent::line($cv->titre_poste, 160);
        $email = \App\Support\Visiteur::emailPublic(LetterContent::line($cv->email, 160));
        $t = LetterContent::texts($lang);

        return [
            'prenom' => LetterContent::line($cv->prenom, 80),
            'nom' => LetterContent::line($cv->nom, 80),
            'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '',
            'telephone' => trim((string) preg_replace('/[^0-9+()\-.\s]/', '', LetterContent::line($cv->telephone, 40))),
            'adresse' => LetterContent::line($cv->adresse ?? '', 160),
            'cp' => '',
            'ville' => LetterContent::line($cv->localisation, 100),
            'photo' => LetterContent::photoPath($cv->photo_path ?? ''),
            'poste' => $poste,
            'objet' => $poste !== '' ? $t['apply'] . $poste : '',
            'pj' => $t['cv'],
        ];
    }

    private function fillFromCv(array &$c, Cv $cv, string $lang): void
    {
        $p = $this->profileOf($cv, $lang);
        foreach (['prenom', 'nom', 'email', 'telephone', 'adresse', 'photo'] as $k) {
            if ($p[$k] !== '') {
                $c['sender'][$k] = $p[$k];
            }
        }
        $c['sender']['ville'] = $p['ville'];
        $c['sender']['poste'] = $p['poste'];
        $c['ctx']['poste'] = $p['poste'];
        if ($p['objet'] !== '') {
            $c['objet'] = $p['objet'];
        }
        $c['pj'] = $p['pj'];
    }

    private function fillFromOffer(array &$c, JobOffer $o, string $lang): void
    {
        $c['recipient']['entreprise'] = LetterContent::line($o->employeur, 140);
        $c['recipient']['ville'] = LetterContent::line($o->lieu, 100);
        $c['ctx']['poste'] = LetterContent::line($o->titre, 160);
        $c['ctx']['entreprise'] = $c['recipient']['entreprise'];
        $c['ctx']['annonce'] = LetterContent::paragraphs($o->description, LetterContent::MAX_ANNONCE);
        $c['objet'] = LetterContent::texts($lang)['apply'] . $c['ctx']['poste'];
    }

    /* ─────────────────────────────── écriture ─────────────────────────────── */

    /**
     * Enregistre contenu, modèle, couleur/police et langue. Le nom du document n'est pas touché (voir rename).
     *
     * @param  array<string,mixed>  $data  { content, template, design, langue }
     * @return array{success:true,updated_at:string}|array{success:false,message:string}
     */
    public function save(User $user, int $id, array $data): array
    {
        $acc = $this->access($user, $id);
        if (! $this->canEdit($acc)) {
            return ['success' => false, 'message' => $acc ? 'Cette lettre est en lecture seule pour vous.' : 'Lettre introuvable.'];
        }
        $l = $acc['lettre'];
        $lang = LetterContent::lang($data['langue'] ?? $l->langue);
        $template = LetterTemplates::key($data['template'] ?? $l->template);
        if ($template !== LetterTemplates::key($l->template) && ! in_array($template, LetterTemplates::accessibles(User::find($l->user_id) ?? $user), true)) {
            $template = LetterTemplates::key($l->template);   // la formule du propriétaire décide ; la lettre garde son modèle
        }
        $content = LetterContent::normalize($data['content'] ?? [], $lang);
        $oldPhoto = (string) ($this->content($l)['sender']['photo'] ?? '');
        $content['sender']['photo'] = $this->allowedPhoto($user, (string) $content['sender']['photo'], $oldPhoto);
        $l->fill([
            'langue' => $lang,
            'template' => $template,
            'content' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'design' => json_encode(LetterTemplates::design($data['design'] ?? [], $template)),
        ]);
        if (array_key_exists('cv_id', $data)) {
            $cvId = (int) $data['cv_id'];
            // On ne rattache que ses propres CV : le champ ne sert qu'à préremplir, jamais à lire le CV d'un autre.
            $l->cv_id = $cvId > 0 && Cv::where(['id' => $cvId, 'user_id' => $user->id])->exists() ? $cvId : null;
        }
        $l->save();
        if ($oldPhoto !== '' && $oldPhoto !== $content['sender']['photo']) {
            $this->dropPhotoIfUnused($user, $oldPhoto, (int) $l->id);   // photo remplacée ou retirée : le fichier téléversé n'est pas gardé pour rien
        }

        return ['success' => true, 'updated_at' => (string) $l->updated_at];
    }

    /**
     * Une lettre ne peut montrer que SES photos : celle qu'elle avait déjà, un fichier rangé dans le dossier de l'utilisateur
     * (téléversement de l'éditeur ou photo d'un de ses CV) ou la photo enregistrée d'un de ses CV / portfolios.
     * Le chemin d'une photo appartenant à quelqu'un d'autre est refusé (chaîne vide).
     */
    private function allowedPhoto(User $user, string $photo, string $current): string
    {
        if ($photo === '') {
            return '';
        }
        $n = MediaStore::normalize($photo);
        if ($n === null) {
            return '';
        }
        if ($current !== '' && MediaStore::normalize($current) === $n) {
            return $photo;
        }

        return MediaStore::belongsToUser($n, (int) $user->id) !== null ? $photo : '';
    }

    /** Photo téléversée par l'éditeur (uploads/cv/{id}/photo_lettre_….ext), à l'exclusion de la photo d'un CV (photo_cv_…) ou d'un portfolio. */
    private function isLetterUpload(string $path, int $userId): bool
    {
        $n = MediaStore::normalize($path);

        return $n !== null && preg_match('#^uploads/cv/' . $userId . '/photo_lettre_[A-Za-z0-9]{24}\.(?:jpg|png|webp|gif)$#', $n) === 1;
    }

    /** Une autre lettre (copie, partage) montre-t-elle encore ce fichier ? (le « _ » du nom compte comme joker dans LIKE : au pire on garde un fichier de trop, jamais l'inverse) */
    private function photoUsedElsewhere(string $path, int $exceptLetterId): bool
    {
        $n = (string) MediaStore::normalize($path);

        return $n !== '' && Lettre::where('id', '!=', $exceptLetterId)->where('content', 'like', '%' . $n . '%')->exists();
    }

    /** Efface le fichier d'une photo téléversée qui n'est plus utilisée par aucune lettre (jamais la photo d'un CV, jamais celle d'un autre). */
    private function dropPhotoIfUnused(User $user, string $path, int $exceptLetterId): void
    {
        try {
            if ($this->isLetterUpload($path, (int) $user->id) && ! $this->photoUsedElsewhere($path, $exceptLetterId)) {
                app(MediaStore::class)->deleteOwned($path, (int) $user->id);
            }
        } catch (\Throwable) {
            // le ménage est facultatif : un échec ne doit jamais empêcher d'enregistrer ou de supprimer une lettre
        }
    }

    /**
     * Ménage à chaque téléversement : les photos téléversées il y a plus d'un jour et utilisées par aucune lettre (envoi suivi d'un abandon
     * avant l'enregistrement) sont effacées. Seul le dossier de l'utilisateur est parcouru, seuls les fichiers « photo_lettre_… » sont concernés.
     */
    public function pruneUploadedPhotos(User $user): int
    {
        $n = 0;

        try {
            $disk = \Illuminate\Support\Facades\Storage::disk('uploads');
            foreach ($disk->files('cv/' . (int) $user->id) as $f) {
                if (! preg_match('#/photo_lettre_[A-Za-z0-9]{24}\.(?:jpg|png|webp|gif)$#', $f) || $disk->lastModified($f) > time() - 86400) {
                    continue;
                }
                if (! $this->photoUsedElsewhere('uploads/' . $f, 0)) {
                    $disk->delete($f);
                    $n++;
                }
            }
        } catch (\Throwable) {
            // facultatif
        }

        return $n;
    }

    public function rename(User $user, int $id, string $name): array
    {
        $acc = $this->access($user, $id);
        if (! $this->canEdit($acc)) {
            return ['success' => false, 'message' => "Vous n'avez pas la permission de renommer cette lettre."];
        }
        $clean = LetterContent::line($name, 120);
        $acc['lettre']->doc_name = $clean === '' ? null : $clean;
        $acc['lettre']->save();
        $s = $this->summary($acc['lettre']);

        return ['success' => true, 'doc_name' => $s['doc_name'], 'has_name' => $s['has_name']];
    }

    public function duplicate(User $user, int $id): array
    {
        $src = Lettre::where(['id' => $id, 'user_id' => $user->id])->first();
        if (! $src) {
            return ['success' => false, 'message' => 'Lettre introuvable.'];
        }
        if (\App\Services\Billing\Brouillons::plein($user, 'lettre')) {
            return ['success' => false, 'limit_reached' => true, 'message' => 'Vous avez trop de lettres pour votre formule, brouillons compris. Passez à une formule supérieure pour en créer d’autres.'];
        }
        if (Lettre::where('user_id', $user->id)->count() >= self::MAX_PER_USER) {
            return ['success' => false, 'limit_reached' => true, 'message' => 'Vous avez atteint la limite de ' . self::MAX_PER_USER . ' lettres.'];
        }
        $name = LetterContent::line($this->summary($src)['doc_name'] . ' (copie)', 120);
        $copy = $src->replicate(['created_at', 'updated_at']);
        $copy->doc_name = $name;
        $copy->save();

        return ['success' => true, 'id' => (int) $copy->id];
    }

    /** Suppression par le propriétaire uniquement ; les partages de cette lettre disparaissent avec elle. */
    public function delete(User $user, int $id): array
    {
        $l = Lettre::where(['id' => $id, 'user_id' => $user->id])->first();
        if (! $l) {
            return ['success' => false, 'message' => 'Lettre introuvable.'];
        }
        $photo = (string) ($this->content($l)['sender']['photo'] ?? '');
        DB::transaction(function () use ($l) {
            Collaborateur::where(['item_type' => 'lettre', 'item_id' => $l->id])->delete();
            $l->delete();
        });
        if ($photo !== '') {
            $this->dropPhotoIfUnused($user, $photo, (int) $id);
        }

        return ['success' => true];
    }
}
