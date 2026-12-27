<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stockage sécurisé des médias utilisateur (public/uploads/…).
 *  - le type est déterminé par le CONTENU du fichier (jamais par le nom ou le type annoncé par le client) ;
 *  - images décodées/validées (getimagesize), tailles plafonnées, noms aléatoires ;
 *  - chemins existants renvoyés par le navigateur validés (aucun « .. », seulement le dossier de l'utilisateur).
 */
class MediaStore
{
    private const IMAGE_EXT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/avif' => 'avif'];
    private const VIDEO_EXT = ['video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/webm' => 'webm', 'video/x-msvideo' => 'avi'];
    public const MAX_IMAGE = 10 * 1024 * 1024;
    public const MAX_VIDEO = 50 * 1024 * 1024;

    public static function dir(int $userId, string $type, string $slug): string
    {
        $type = preg_replace('/[^a-z_]/', '', strtolower($type)) ?: 'misc';
        $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($slug)) ?: 'tmp';

        return "portfolios/$userId/$type/$slug";
    }

    /** Extensions de fichiers acceptées dans un chemin « uploads/… » déjà enregistré (images, vidéos, justificatifs). */
    private const KEEP_EXT = 'jpe?g|png|gif|webp|avif|svg|mp4|mov|webm|avi|pdf';

    /**
     * Forme canonique d'un chemin de média : « uploads/dossier/fichier.ext », ou null si ce n'en est pas un.
     *
     * Les navigateurs renvoient le même fichier sous plusieurs formes selon la page : « uploads/x.jpg », « /uploads/x.jpg »,
     * « /mon-site/uploads/x.jpg » (installation dans un sous-dossier), « https://site/uploads/x.jpg?t=123 », « uploads/mon%20fichier.jpg ».
     * Toutes sont ramenées à la même chaîne (celle qu'on enregistre en base) ; sans cela, une photo déjà enregistrée était
     * jugée « inconnue » à l'enregistrement suivant et disparaissait.
     */
    public static function normalize(mixed $path): ?string
    {
        if (! is_string($path) || ($path = trim($path)) === '' || str_starts_with($path, 'data:') || strlen($path) > 600) {
            return null;
        }
        if (preg_match('#^[a-z][a-z0-9+.\-]*://#i', $path) || str_starts_with($path, '//')) {
            $path = (string) parse_url(str_starts_with($path, '//') ? 'https:' . $path : $path, PHP_URL_PATH);
        }
        $path = rawurldecode(preg_replace('/[?#].*$/s', '', $path) ?? '');
        $path = str_replace('\\', '/', $path);
        if ($path === '' || str_contains($path, "\0") || preg_match('/[\x00-\x1f]/', $path) || str_contains($path, '..')) {
            return null;
        }
        if (! preg_match('#(?:^|/)(uploads/[^/][^\x00-\x1f]*\.(?:' . self::KEEP_EXT . '))$#i', $path, $m)) {
            return null;
        }

        return preg_replace('#/{2,}#', '/', $m[1]);
    }

    /** Chemin « uploads/… » rangé dans le dossier de $userId (nouvelle organisation : uploads/{portfolios|cv}/{id}/…) ? */
    public static function isOwnedPath(?string $path, int $userId): bool
    {
        $n = self::normalize($path);

        return $n !== null && preg_match('#^uploads/(portfolios|cv)/' . $userId . '/[A-Za-z0-9_\-./]+$#', $n) === 1;
    }

    /**
     * Valide un chemin existant renvoyé par le navigateur : renvoie sa forme canonique s'il est légitime, sinon null.
     *
     * Légitime = rangé dans le dossier de l'utilisateur, OU déjà enregistré dans l'élément en cours de modification
     * ($known, voir knownPaths) : c'est le cas de tous les fichiers de l'ancien site, rangés sans dossier par utilisateur.
     * Un chemin quelconque envoyé par un client malveillant reste refusé.
     *
     * @param  array<int,string>  $known
     */
    public static function keepExisting(?string $path, int $userId, array $known = []): ?string
    {
        $n = self::normalize($path);
        if ($n === null) {
            return null;
        }

        return self::isOwnedPath($n, $userId) || in_array($n, $known, true) ? $n : null;
    }

    /**
     * Tous les chemins de médias déjà enregistrés dans un élément (CV, portfolio…) : photo + listes JSON (projets, diplômes, etc.).
     *
     * @return array<int,string> chemins canoniques
     */
    public static function knownPaths(mixed $record): array
    {
        if ($record === null) {
            return [];
        }
        $attrs = $record instanceof \Illuminate\Database\Eloquent\Model ? $record->getAttributes() : (array) $record;
        $found = [];
        $walk = function (mixed $v, int $depth = 0) use (&$walk, &$found): void {
            if ($depth > 6) {
                return;
            }
            if (is_array($v)) {
                foreach ($v as $x) {
                    $walk($x, $depth + 1);
                }

                return;
            }
            if (! is_string($v) || $v === '') {
                return;
            }
            $t = ltrim($v);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($v, true);
                if (is_array($d)) {
                    $walk($d, $depth + 1);
                }

                return;
            }
            if (($n = self::normalize($v)) !== null) {
                $found[$n] = true;
            }
        };
        foreach ($attrs as $v) {
            $walk($v);
        }

        return array_keys($found);
    }

    /** Aperçu en direct (rien n'est écrit) : le chemin est-il celui d'un CV ou d'un portfolio de cet utilisateur ? */
    public static function belongsToUser(?string $path, int $userId): ?string
    {
        $n = self::normalize($path);
        if ($n === null) {
            return null;
        }
        if (self::isOwnedPath($n, $userId)) {
            return $n;
        }
        foreach (['cvs', 'portfolios'] as $table) {
            try {
                if (\Illuminate\Support\Facades\DB::table($table)->where('user_id', $userId)->whereIn('photo_path', [$n, '/' . $n])->exists()) {
                    return $n;
                }
            } catch (\Throwable) {
                // table absente : on essaie la suivante
            }
        }

        return null;
    }

    public function saveDataUri(?string $dataUri, int $userId, string $relDir, string $prefix): ?string
    {
        if (! is_string($dataUri) || ! preg_match('#^data:image/(jpe?g|png|webp|gif);base64,(.+)$#s', $dataUri, $m)) {
            return null;
        }
        if (strlen($m[2]) > (int) (self::MAX_IMAGE * 1.4)) {
            return null;
        }
        $bytes = base64_decode($m[2], true);
        if ($bytes === false || strlen($bytes) > self::MAX_IMAGE) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        $ext = $info ? (self::IMAGE_EXT[$info['mime']] ?? null) : null;
        if (! $ext || ! \App\Support\ImageSure::octets($bytes)) {
            return null;
        }

        return $this->put($relDir, $prefix, $ext, $bytes);
    }

    /** @return array{path:string,type:string}|array{error:string} */
    public function saveUpload(UploadedFile $file, string $relDir, string $prefix): array
    {
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $isVideo = isset(self::VIDEO_EXT[$mime]);
        $isImage = isset(self::IMAGE_EXT[$mime]) && @getimagesize($file->getRealPath()) !== false;

        if (! $isImage && ! $isVideo) {
            JournalSecurite::noter('fichier_refuse', JournalSecurite::SUSPECT, 'type de fichier refusé');

            return ['error' => 'Type de fichier non supporté'];
        }
        if ($file->getSize() > ($isVideo ? self::MAX_VIDEO : self::MAX_IMAGE)) {
            return ['error' => 'Fichier trop volumineux (max ' . ($isVideo ? '50' : '10') . ' MB)'];
        }

        $ext = $isVideo ? self::VIDEO_EXT[$mime] : self::IMAGE_EXT[$mime];
        $octets = (string) file_get_contents($file->getRealPath());
        if ($isImage && ! \App\Support\ImageSure::octets($octets)) {
            return ['error' => 'Cette image ne peut pas être acceptée. Essayez-en une autre.'];
        }
        $path = $this->put($relDir, $prefix, $ext, $octets);

        return ['path' => $path, 'type' => $isVideo ? 'video' : 'image'];
    }

    /**
     * Copie un fichier appartenant à $userId vers un nouveau nom aléatoire (duplication d'un CV : la copie ne
     * partage pas le fichier de l'original, qui pourrait être supprimé ou remplacé séparément).
     */
    public function copyOwned(?string $path, int $userId, string $relDir, string $prefix, array $known = []): ?string
    {
        $path = self::keepExisting($path, $userId, $known);
        if ($path === null) {
            return null;
        }
        $disk = Storage::disk('uploads');
        $source = substr($path, strlen('uploads/'));
        if (! $disk->exists($source)) {
            return null;
        }
        $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION)) ?: 'jpg';

        return $this->put($relDir, $prefix, $ext, (string) $disk->get($source));
    }

    /** Supprime un fichier SEULEMENT s'il est dans le dossier de l'utilisateur (les fichiers de l'ancien site ne sont jamais effacés). */
    public function deleteOwned(?string $path, int $userId): void
    {
        $n = self::normalize($path);
        if ($n !== null && self::isOwnedPath($n, $userId)) {
            Storage::disk('uploads')->delete(substr($n, strlen('uploads/')));
            ImageLegere::supprimer(substr($n, strlen('uploads/')));
        }
    }

    private function put(string $relDir, string $prefix, string $ext, string $bytes): string
    {
        $prefix = preg_replace('/[^a-z0-9_]/', '', strtolower($prefix)) ?: 'file';
        $name = $prefix . '_' . Str::random(24) . '.' . $ext;
        Storage::disk('uploads')->put($relDir . '/' . $name, $bytes);
        app()->terminating(fn () => ImageLegere::chemin($relDir . '/' . $name));   // version légère prête avant le premier visiteur

        return 'uploads/' . $relDir . '/' . $name;
    }
}
