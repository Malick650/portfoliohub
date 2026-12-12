<?php

namespace App\Support;

/**
 * Pont avec l'ancien site (PortfolioHub v45).
 *
 * Les vraies clés (APP_SECRET, accès base de données, clés Google / Facebook / SMTP / OpenRouter) ne sont volontairement jamais
 * livrées dans les archives : l'ancien site les garde dans `config/secrets.local.php`, sur le serveur.
 * Ce pont retrouve automatiquement ce fichier (même compte d'hébergement) et fournit ces valeurs à Laravel
 * tant qu'elles ne sont pas déjà définies dans `.env` (le `.env` reste prioritaire, rien n'est copié ni affiché).
 *
 * Emplacements testés, dans l'ordre : LEGACY_SECRETS_FILE, LEGACY_SITE_PATH/config/secrets.local.php, puis les dossiers voisins
 * habituels (dossier du projet, parent, ~/www, ~/saas, ~/portfoliohub…).
 */
final class LegacyBridge
{
    private static ?array $secrets = null;
    private static ?string $file = null;

    /** Chemin du fichier secrets.local.php de l'ancien site, ou null. */
    public static function secretsFile(): ?string
    {
        if (self::$secrets !== null) {
            return self::$file;
        }
        self::load();

        return self::$file;
    }

    /** Valeur d'un secret de l'ancien site (ex. APP_SECRET, MAIL_PASSWORD). */
    public static function get(string $key): ?string
    {
        self::load();
        $v = self::$secrets[$key] ?? null;

        return is_string($v) && $v !== '' && ! str_starts_with($v, 'CHANGE_ME') ? $v : null;
    }

    /** Champ de connexion base de données (host, port, name, user, pass) de l'ancien site (production). */
    public static function db(string $field): ?string
    {
        self::load();
        $prodFirst = ((string) env('APP_ENV', 'production')) !== 'local';
        foreach ($prodFirst ? ['DB_PROD', 'DB_LOCAL'] : ['DB_LOCAL', 'DB_PROD'] as $block) {
            $v = self::$secrets[$block][$field] ?? null;
            if (is_string($v) && $v !== '') {
                return $v;
            }
        }

        return null;
    }

    /** Dossiers candidats où l'ancien site peut se trouver (sert aussi à retrouver ses fichiers « uploads »). */
    public static function legacyRoots(): array
    {
        $base = dirname(__DIR__, 2);          // racine du projet Laravel
        $home = rtrim((string) (getenv('HOME') ?: ($_SERVER['HOME'] ?? '')), '/');
        $roots = [];
        foreach ([env('LEGACY_SITE_PATH'), $base, dirname($base), dirname($base, 2)] as $p) {
            if (is_string($p) && $p !== '') {
                $roots[] = rtrim($p, '/');
            }
        }
        if ($home !== '') {
            foreach (['www', 'saas', 'portfoliohub', 'portfoliohub_v45', 'public_html', 'site', 'app', ''] as $d) {
                $roots[] = $d === '' ? $home : $home . '/' . $d;
            }
        }
        // Sous-dossiers directs du dossier parent (ex. ~/portfoliohub_v45 à côté de ~/portfoliohub-laravel)
        foreach ((array) @glob(dirname($base) . '/*', GLOB_ONLYDIR) as $d) {
            $roots[] = $d;
        }

        return array_values(array_unique(array_filter($roots, fn ($r) => realpath($r) !== false && realpath($r) !== realpath($base . '/public'))));
    }

    private static function load(): void
    {
        if (self::$secrets !== null) {
            return;
        }
        self::$secrets = [];

        $candidates = [];
        if ($f = env('LEGACY_SECRETS_FILE')) {
            $candidates[] = $f;
        }
        foreach (self::legacyRoots() as $root) {
            $candidates[] = $root . '/config/secrets.local.php';
        }

        foreach ($candidates as $file) {
            if (! is_string($file) || ! is_file($file) || ! is_readable($file)) {
                continue;
            }
            $data = (static function (string $__f) {
                try {
                    return include $__f;
                } catch (\Throwable) {
                    return null;
                }
            })($file);
            if (is_array($data) && ! empty($data)) {
                self::$secrets = $data;
                self::$file = $file;

                return;
            }
        }
    }
}
