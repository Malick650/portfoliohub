<?php

declare(strict_types=1);

namespace App\Services\Commande;

use Illuminate\Support\Facades\DB;

/**
 * Adresses bloquées par l'administrateur (D-095). La liste est copiée dans un petit fichier, lu avant tout le reste :
 * sans blocage en cours, le fichier n'existe pas et les visiteurs n'attendent rien.
 */
final class AdressesBloquees
{
    public const DUREES = [1 => '1 heure', 24 => '24 heures', 168 => '7 jours'];

    private static function fichier(): string
    {
        return storage_path('framework/adresses-bloquees' . (app()->runningUnitTests() ? '-test' : '') . '.json');
    }

    public static function estBloquee(string $ip): bool
    {
        $f = self::fichier();
        if ($ip === '' || ! is_file($f)) {
            return false;
        }
        $l = json_decode((string) @file_get_contents($f), true);

        return is_array($l) && (int) ($l[$ip] ?? 0) > time();
    }

    /** @return array{success:bool,message:string} */
    public static function bloquer(string $ip, int $heures, int $adminId, string $monIp, string $motif = ''): array
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return ['success' => false, 'message' => 'Adresse non valide.'];
        }
        if ($ip === $monIp) {
            return ['success' => false, 'message' => 'C’est votre propre adresse : la bloquer vous fermerait le site.'];
        }
        $heures = isset(self::DUREES[$heures]) ? $heures : 24;
        DB::table('adresses_bloquees')->updateOrInsert(['ip' => $ip], ['motif' => mb_substr($motif, 0, 190) ?: null, 'admin_id' => $adminId,
            'jusqu_au' => now()->addHours($heures), 'created_at' => now()]);
        self::ecrire();
        \App\Services\JournalSecurite::noter('adresse_bloquee', 1, $ip . ' pendant ' . self::DUREES[$heures], $adminId);

        return ['success' => true, 'message' => 'Adresse ' . $ip . ' bloquée pendant ' . self::DUREES[$heures] . '.'];
    }

    /** @return array{success:bool,message:string} */
    public static function debloquer(string $ip, int $adminId): array
    {
        $n = DB::table('adresses_bloquees')->where('ip', $ip)->delete();
        self::ecrire();
        if ($n > 0) {
            \App\Services\JournalSecurite::noter('adresse_debloquee', 1, $ip, $adminId);
        }

        return ['success' => $n > 0, 'message' => $n > 0 ? 'Adresse ' . $ip . ' débloquée.' : 'Cette adresse n’est pas bloquée.'];
    }

    /** @return list<array{ip:string,motif:?string,jusqu_au:string}> */
    public static function liste(): array
    {
        return DB::table('adresses_bloquees')->where('jusqu_au', '>', now())->orderByDesc('id')->limit(100)->get(['ip', 'motif', 'jusqu_au'])
            ->map(fn ($l) => ['ip' => (string) $l->ip, 'motif' => $l->motif, 'jusqu_au' => \App\Support\Heure::date('d/m/Y à H:i', (int) strtotime((string) $l->jusqu_au))])->all();
    }

    private static function ecrire(): void
    {
        DB::table('adresses_bloquees')->where('jusqu_au', '<=', now())->delete();
        $l = [];
        foreach (DB::table('adresses_bloquees')->get(['ip', 'jusqu_au']) as $x) {
            $l[(string) $x->ip] = (int) strtotime((string) $x->jusqu_au);
        }
        if ($l === []) {
            @unlink(self::fichier());

            return;
        }
        file_put_contents(self::fichier(), json_encode($l), LOCK_EX);
    }
}
