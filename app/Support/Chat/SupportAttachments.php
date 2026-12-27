<?php

namespace App\Support\Chat;

use App\Models\SupportMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pièces jointes de la conversation « Support » (utilisateur ⇄ équipe).
 *
 * RÈGLES DE SÉCURITÉ (à ne pas affaiblir)
 *  1. Les fichiers sont stockés HORS du dossier public (disque « local » : storage/app/private/support/<utilisateur>/).
 *     Ils ne sont lus que par {@see self::response()}, derrière une route authentifiée (le propriétaire de la conversation
 *     ou un administrateur ayant la permission « support »).
 *  2. Le nom écrit sur le disque est aléatoire (jamais le nom envoyé) : pas de traversée de dossier, pas de collision.
 *  3. Le type est vérifié sur le CONTENU (finfo), pas sur ce que déclare le navigateur ; seules les extensions de la liste blanche passent.
 *  4. Seules des images raster (jpg, png, gif, webp) sont affichées dans le navigateur ; tout le reste est téléchargé
 *     (Content-Disposition: attachment, type générique) et X-Content-Type-Options: nosniff est toujours envoyé. Pas de SVG, de HTML ni de script.
 *
 * Format stocké dans support_messages.attachments (JSON) : [{"n":nom,"s":octets,"t":mime,"k":fichier,"i":0|1}]
 */
final class SupportAttachments
{
    public const MAX_FILES = 5;

    /** 10 Mo par fichier (le serveur doit aussi autoriser ≥ 10 Mo : upload_max_filesize / post_max_size dans php.ini). */
    public const MAX_BYTES = 10 * 1024 * 1024;

    public const DISK = 'local';

    public const DIR = 'support';

    /** Extensions acceptées. */
    public const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public const DOC_EXT = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'txt', 'csv'];

    /** Types MIME (détectés) acceptés pour les images. */
    private const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    /** Types MIME (détectés) refusés quelle que soit l'extension : pages web, scripts, exécutables. */
    private const FORBIDDEN_MIMES = [
        'text/html', 'application/xhtml+xml', 'image/svg+xml', 'text/xml', 'application/xml', 'application/javascript', 'text/javascript',
        'application/x-httpd-php', 'text/x-php', 'application/x-php', 'application/x-sh', 'text/x-shellscript',
        'application/x-dosexec', 'application/x-msdownload', 'application/x-executable', 'application/x-mach-binary', 'application/vnd.microsoft.portable-executable',
    ];

    /** Valeur de l'attribut « accept » du sélecteur de fichiers. */
    public static function acceptAttribute(): string
    {
        return implode(',', array_map(fn ($e) => '.' . $e, [...self::IMAGE_EXT, ...self::DOC_EXT]));
    }

    /** Règles transmises au navigateur (window.PH_SUPPORT.files) : il refuse tout de suite ce que le serveur refuserait. */
    public static function clientRules(): array
    {
        return [
            'max' => self::MAX_FILES,
            'maxBytes' => self::MAX_BYTES,
            'accept' => self::acceptAttribute(),
            'imageExt' => self::IMAGE_EXT,
            'docExt' => self::DOC_EXT,
        ];
    }

    /** Nom d'affichage sûr : sans dossier, sans caractère de contrôle, 120 caractères au plus (l'extension est conservée). */
    public static function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F<>:"|?*\/\\\\]+/u', '', $name) ?? '';
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        if ($name === '' || $name === '.' || $name === '..') {
            return 'fichier';
        }
        if (mb_strlen($name) > 120) {
            $ext = pathinfo($name, PATHINFO_EXTENSION);
            $stem = mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 110 - mb_strlen($ext));
            $name = $stem . ($ext !== '' ? '.' . $ext : '');
        }

        return $name;
    }

    /**
     * Vérifie une liste de fichiers envoyés. Renvoie un message d'erreur (français, prêt à afficher) ou null si tout est bon.
     *
     * @param  array<int, mixed>  $files
     */
    public static function validate(array $files): ?string
    {
        if (count($files) > self::MAX_FILES) {
            return 'Vous pouvez joindre ' . self::MAX_FILES . ' fichiers au maximum par message.';
        }
        foreach ($files as $f) {
            if (! $f instanceof UploadedFile) {
                return 'Fichier invalide.';
            }
            $name = self::cleanName((string) $f->getClientOriginalName());
            if (! $f->isValid()) {
                return match ($f->getError()) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => '« ' . $name . ' » dépasse la taille autorisée par le serveur (10 Mo au maximum).',
                    UPLOAD_ERR_PARTIAL => '« ' . $name . ' » n\'a pas été envoyé en entier. Réessayez.',
                    default => '« ' . $name . ' » n\'a pas pu être envoyé. Réessayez.',
                };
            }
            if ($f->getSize() > self::MAX_BYTES) {
                return '« ' . $name . ' » est trop lourd (10 Mo au maximum par fichier).';
            }
            if ($f->getSize() <= 0) {
                return '« ' . $name . ' » est vide.';
            }
            $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
            if (! in_array($ext, [...self::IMAGE_EXT, ...self::DOC_EXT], true)) {
                return '« ' . $name . ' » : ce type de fichier n\'est pas accepté. Formats : images, PDF, Word, Excel, PowerPoint, texte.';
            }
            $mime = self::detectMime($f);
            if (in_array($mime, self::FORBIDDEN_MIMES, true)) {
                return '« ' . $name . ' » : ce type de fichier n\'est pas accepté.';
            }
            if (in_array($ext, self::IMAGE_EXT, true) && (! in_array($mime, self::IMAGE_MIMES, true) || ! \App\Support\ImageSure::fichier((string) $f->getRealPath()))) {
                return '« ' . $name . ' » n\'est pas une image valide.';
            }
            if ($ext === 'pdf' && $mime !== 'application/pdf') {
                return '« ' . $name . ' » n\'est pas un PDF valide.';
            }
        }

        return null;
    }

    /**
     * Enregistre les fichiers (déjà validés) et renvoie la liste à écrire dans la colonne `attachments`.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, array{n:string,s:int,t:string,k:string,i:int}>
     */
    public static function store(int $userId, array $files): array
    {
        $out = [];
        foreach ($files as $f) {
            $name = self::cleanName((string) $f->getClientOriginalName());
            $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
            $mime = self::detectMime($f);
            $key = Str::random(40) . '.' . $ext;
            $ok = Storage::disk(self::DISK)->putFileAs(self::DIR . '/' . $userId, $f, $key);
            if ($ok === false) {
                self::forget($userId, $out);
                throw new RuntimeException('Impossible d\'enregistrer le fichier.');
            }
            $out[] = ['n' => $name, 's' => (int) $f->getSize(), 't' => $mime, 'k' => $key, 'i' => in_array($ext, self::IMAGE_EXT, true) ? 1 : 0];
        }

        return $out;
    }

    /** Supprime du disque des fichiers déjà enregistrés (message finalement refusé). */
    public static function forget(int $userId, array $attachments): void
    {
        foreach ($attachments as $a) {
            if (! empty($a['k']) && preg_match('/^[A-Za-z0-9]{40}\.[a-z0-9]{2,5}$/', (string) $a['k'])) {
                Storage::disk(self::DISK)->delete(self::DIR . '/' . $userId . '/' . $a['k']);
            }
        }
    }

    /** @return array<int, array{n:string,s:int,t:string,k:string,i:int}> */
    public static function decode(?string $json): array
    {
        if ($json === null || $json === '') {
            return [];
        }
        $data = json_decode($json, true);

        return is_array($data) ? array_values(array_filter($data, fn ($a) => is_array($a) && ! empty($a['k']) && ! empty($a['n']))) : [];
    }

    /**
     * Forme envoyée au navigateur (aucune donnée interne : ni chemin disque ni nom stocké).
     *
     * @param  callable(int): string  $url  index de la pièce jointe → adresse authentifiée
     * @return array<int, array{name:string,size:int,mime:string,image:bool,url:string}>
     */
    public static function forClient(?string $json, callable $url): array
    {
        $out = [];
        foreach (self::decode($json) as $i => $a) {
            $out[] = ['name' => (string) $a['n'], 'size' => (int) ($a['s'] ?? 0), 'mime' => (string) ($a['t'] ?? ''), 'image' => ! empty($a['i']), 'url' => $url($i)];
        }

        return $out;
    }

    /** Texte court pour les aperçus (liste de conversations, courriels) : le message, sinon « Fichier : nom ». */
    public static function preview(?string $message, ?string $json): string
    {
        $message = trim((string) $message);
        if ($message !== '') {
            return $message;
        }
        $atts = self::decode($json);
        if (! $atts) {
            return '';
        }
        if (count($atts) === 1) {
            return ($atts[0]['i'] ?? 0 ? 'Photo : ' : 'Fichier : ') . $atts[0]['n'];
        }

        return count($atts) . ' fichiers joints';
    }

    /** Message + liste des fichiers, pour les courriels de notification. */
    public static function emailText(?string $message, ?string $json): string
    {
        $text = trim((string) $message);
        $atts = self::decode($json);
        if ($atts) {
            $names = implode(', ', array_map(fn ($a) => $a['n'], $atts));
            $text .= ($text !== '' ? "\n" : '') . (count($atts) > 1 ? count($atts) . ' fichiers joints' : 'Fichier joint') . ' : ' . $names . ' (à consulter dans la conversation)';
        }

        return $text;
    }

    /** Réponse HTTP qui sert la pièce jointe n° $index d'un message (le contrôle d'accès est fait par l'appelant). */
    public static function response(SupportMessage $row, int $index): Response
    {
        $att = self::decode($row->attachments ?? null)[$index] ?? null;
        $path = $att ? self::DIR . '/' . (int) $row->user_id . '/' . $att['k'] : null;
        if (! $att || ! preg_match('/^[A-Za-z0-9]{40}\.[a-z0-9]{2,5}$/', (string) $att['k']) || ! Storage::disk(self::DISK)->exists($path)) {
            abort(404);
        }

        $inline = ! empty($att['i']) && in_array($att['t'] ?? '', self::IMAGE_MIMES, true);
        /** @var BinaryFileResponse $res */
        $res = response()->file(Storage::disk(self::DISK)->path($path), [
            'Content-Type' => $inline ? $att['t'] : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ]);
        $res->setContentDisposition($inline ? 'inline' : 'attachment', (string) $att['n'], self::asciiFallback((string) $att['n']));

        return $res;
    }

    private static function detectMime(UploadedFile $f): string
    {
        $path = $f->getRealPath();
        $mime = $path ? (string) @mime_content_type($path) : '';

        return $mime !== '' ? strtolower($mime) : 'application/octet-stream';
    }

    private static function asciiFallback(string $name): string
    {
        $ascii = preg_replace('/[^A-Za-z0-9._ -]+/', '_', Str::ascii($name)) ?? 'fichier';

        return str_replace('%', '_', $ascii) ?: 'fichier';
    }
}
