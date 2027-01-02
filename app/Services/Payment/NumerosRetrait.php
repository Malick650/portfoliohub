<?php

namespace App\Services\Payment;

use App\Support\Paiement\ReseauxRetrait;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * D-095 — Numéros de retrait enregistrés par un administrateur. Le numéro, le réseau et le propriétaire sont scellés ensemble (chiffrés avec
 * la clé du site) : une ligne modifiée ou recopiée à la main dans la base ne se lit plus et n'est jamais proposée.
 */
final class NumerosRetrait
{
    public const MAX = 10;

    /** @return array<int, array{id:int,methode:string,reseau:string,pays:string,masque:string,numero:string,nom:string}> */
    public static function liste(int $admin): array
    {
        if (! Schema::hasTable('retrait_numeros')) {
            return [];
        }
        $r = [];
        foreach (DB::table('retrait_numeros')->where('admin_id', $admin)->orderByDesc('utilise_le')->orderByDesc('id')->limit(self::MAX)->get() as $l) {
            $n = self::ouvrir($l, $admin);
            $res = $n ? ReseauxRetrait::trouver($n['methode']) : null;
            if ($res !== null) {
                $r[] = ['id' => (int) $l->id, 'methode' => $n['methode'], 'reseau' => $res['nom'], 'pays' => $res['pays'], 'masque' => ReseauxRetrait::masque($n['msisdn']), 'numero' => ReseauxRetrait::lisible($n['msisdn']), 'nom' => $n['nom']];
            }
        }

        return $r;
    }

    /** @return array{methode:string,msisdn:string,nom:string}|null */
    public static function lire(int $admin, int $id): ?array
    {
        $l = Schema::hasTable('retrait_numeros') ? DB::table('retrait_numeros')->where('id', $id)->where('admin_id', $admin)->first() : null;

        return $l ? self::ouvrir($l, $admin) : null;
    }

    public static function connu(int $admin, string $methode, string $msisdn): ?int
    {
        if (! Schema::hasTable('retrait_numeros')) {
            return null;
        }
        $l = DB::table('retrait_numeros')->where('admin_id', $admin)->where('empreinte', self::empreinte($admin, $methode, $msisdn))->first();

        return $l && self::ouvrir($l, $admin) !== null ? (int) $l->id : null;
    }

    public static function enregistrer(int $admin, string $methode, string $msisdn, string $nom): bool
    {
        if (! Schema::hasTable('retrait_numeros') || self::connu($admin, $methode, $msisdn) !== null
            || DB::table('retrait_numeros')->where('admin_id', $admin)->count() >= self::MAX) {
            return false;
        }
        $n = ['admin' => $admin, 'methode' => $methode, 'msisdn' => $msisdn, 'nom' => mb_substr(trim($nom), 0, 60)];
        DB::table('retrait_numeros')->updateOrInsert(['admin_id' => $admin, 'empreinte' => self::empreinte($admin, $methode, $msisdn)],
            ['scelle' => Crypt::encryptString(json_encode($n, JSON_UNESCAPED_UNICODE)), 'utilise_le' => now(), 'created_at' => now()]);

        return true;
    }

    public static function servi(int $admin, int $id): void
    {
        DB::table('retrait_numeros')->where('id', $id)->where('admin_id', $admin)->update(['utilise_le' => now()]);
    }

    public static function supprimer(int $admin, int $id): bool
    {
        return Schema::hasTable('retrait_numeros') && DB::table('retrait_numeros')->where('id', $id)->where('admin_id', $admin)->delete() > 0;
    }

    private static function ouvrir(object $l, int $admin): ?array
    {
        try {
            $n = json_decode(Crypt::decryptString((string) $l->scelle), true);
        } catch (Throwable) {
            return null;
        }

        return is_array($n) && (int) ($n['admin'] ?? 0) === $admin && ReseauxRetrait::numero((string) ($n['methode'] ?? ''), (string) ($n['msisdn'] ?? '')) !== null
            ? ['methode' => $n['methode'], 'msisdn' => $n['msisdn'], 'nom' => (string) ($n['nom'] ?? '')] : null;
    }

    private static function empreinte(int $admin, string $methode, string $msisdn): string
    {
        return hash_hmac('sha256', "$admin|$methode|$msisdn", (string) config('app.key'));
    }
}
