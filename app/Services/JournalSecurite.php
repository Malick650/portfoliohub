<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Trace des activités suspectes et des actions sensibles (D-067). Une panne du journal ne bloque jamais le site.
 * Jamais de mot de passe, de code, de jeton ni de paramètre d'adresse dans le journal.
 */
final class JournalSecurite
{
    public const INFO = 1;
    public const SUSPECT = 2;
    public const GRAVE = 3;
    private const JOURS = 90;

    /** Adresses que seul un robot ou un curieux demande : fichiers de configuration, sauvegardes, outils d'autres logiciels. */
    private const PIEGES = '#(^|/)(\.(env|git|svn|htpasswd|aws|ssh)|wp-(admin|login|content|includes|config)|xmlrpc|phpmyadmin|pma|adminer|phpinfo|vendor|storage|composer\.(json|lock)|artisan|cgi-bin|_ignition|telescope|actuator)|\.(sql|bak|env|ini|log|sh|zip|tar|gz)$|\.php$|\.\./|etc/passwd#i';

    public static function noter(string $type, int $gravite = self::SUSPECT, string $detail = '', ?int $userId = null): void
    {
        try {
            /** @var Request $r */
            $r = request();
            $ip = (string) $r->ip();
            $chemin = mb_substr('/' . ltrim($r->path(), '/'), 0, 255);
            $userId ??= $r->user()?->id;
            $cle = 'jsec:' . sha1($type . '|' . $ip . '|' . $userId . '|' . $chemin . '|' . $detail);
            // Même événement dans la minute : une seule ligne, avec un compteur (une attaque ne remplit pas la base).
            if ($id = Cache::get($cle)) {
                DB::table('journal_securite')->where('id', $id)->update(['nb' => DB::raw('nb + 1'), 'updated_at' => now()]);

                return;
            }
            // Plafond par adresse : 60 lignes par minute.
            $quota = 'jsec:ip:' . sha1($ip) . ':' . intdiv(time(), 60);
            Cache::add($quota, 0, 120);
            if (Cache::increment($quota) > 60) {
                return;
            }
            $id = DB::table('journal_securite')->insertGetId([
                'type' => $type, 'gravite' => $gravite, 'user_id' => $userId, 'ip' => $ip, 'methode' => $r->method(), 'chemin' => $chemin,
                'navigateur' => mb_substr((string) $r->userAgent(), 0, 255), 'detail' => mb_substr($detail, 0, 500) ?: null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            Cache::put($cle, $id, 60);
            if (Cache::add('jsec:menage', 1, 86400)) {
                DB::table('journal_securite')->where('created_at', '<', now()->subDays(self::JOURS))->delete();
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[journal sécurité] ' . $e->getMessage());
        }
    }

    /** Page introuvable : notée seulement si l'adresse demandée ressemble à une recherche de faille. */
    public static function introuvable(Request $r): void
    {
        if (preg_match(self::PIEGES, rawurldecode($r->path()))) {
            self::noter('fichier_interdit');
        }
    }
}
