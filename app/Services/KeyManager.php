<?php

namespace App\Services;

use App\Support\LegacyBridge;
use App\Support\SecretVault;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gestion des clés d'API stockées en base (moyens_paiements : Moneroo live / sandbox).
 *
 *  - status()        : état de chaque clé (jamais la valeur complète : seulement les 4 derniers caractères) ;
 *  - migrateLegacy() : ré-écrit les valeurs « enc:v1: » (ancien site, ancien APP_SECRET) au format Laravel « lv1: »,
 *                      après quoi LEGACY_APP_SECRET n'est plus nécessaire pour les paiements ;
 *  - applyEnvKeys()  : insère / met à jour les clés MONEROO_* du fichier .env dans moyens_paiements.
 */
class KeyManager
{
    /** @return array<int,array<string,mixed>> */
    public function paymentRows(): array
    {
        if (! Schema::hasTable('moyens_paiements')) {
            return [];
        }

        $rows = [];
        foreach (DB::table('moyens_paiements')->orderBy('id')->get() as $r) {
            $rows[] = [
                'id' => $r->id, 'nom' => $r->nom, 'mode' => $r->mode, 'active' => (int) $r->active,
                'live' => $this->describe($r->cle_live), 'sandbox' => $this->describe($r->cle_sandbox),
            ];
        }

        return $rows;
    }

    /** « vide », « ancien format (relisible) », « ancien format (ILLISIBLE : LEGACY_APP_SECRET manquant/faux) », « ok …1234 ». */
    public function describe(?string $stored): string
    {
        if ($stored === null || $stored === '') {
            return 'vide';
        }
        $legacy = str_starts_with($stored, 'enc:v1:');
        $plain = SecretVault::decrypt($stored);
        if ($plain === null || $plain === '') {
            return $legacy ? 'ILLISIBLE (ancien APP_SECRET manquant ou faux)' : 'ILLISIBLE (APP_KEY a changé ?)';
        }

        return ($legacy ? 'ancien format, relisible' : 'ok') . ' …' . substr($plain, -4);
    }

    /** Présence (oui/non) des autres clés de connexion, lues dans .env ou dans l'ancien secrets.local.php. */
    public function externalKeys(): array
    {
        $has = fn ($v) => is_string($v) && $v !== '' ? 'renseigné' : 'MANQUANT';

        return [
            'APP_KEY (Laravel)' => $has(config('app.key')),
            'LEGACY_APP_SECRET (ancien APP_SECRET)' => $has(config('portfoliohub.legacy_app_secret')),
            'Ancien secrets.local.php retrouvé' => LegacyBridge::secretsFile() ? 'oui (' . LegacyBridge::secretsFile() . ')' : 'non',
            'GOOGLE_CLIENT_ID' => $has(config('portfoliohub.oauth.google.client_id')),
            'GOOGLE_CLIENT_SECRET' => $has(config('portfoliohub.oauth.google.client_secret')),
            'FACEBOOK_APP_ID' => $has(config('portfoliohub.oauth.facebook.client_id')),
            'FACEBOOK_APP_SECRET' => $has(config('portfoliohub.oauth.facebook.client_secret')),
            'MAIL_PASSWORD (SMTP)' => $has(config('mail.mailers.smtp.password')),
            'OPENROUTER_API_KEY' => $has(config('portfoliohub.openrouter.key')),
            'MONEROO_WEBHOOK_SECRET' => $has(config('portfoliohub.moneroo.webhook_secret')),
            'MONEROO_LIVE_KEY (.env)' => $has(config('portfoliohub.moneroo.live_key')),
            'MONEROO_SANDBOX_KEY (.env)' => $has(config('portfoliohub.moneroo.sandbox_key')),
        ];
    }

    /**
     * Convertit les valeurs « enc:v1: » en « lv1: ». Ne touche jamais une valeur qu'on ne sait pas relire.
     *
     * @return array{converted:int,unreadable:int}
     */
    public function migrateLegacy(): array
    {
        $out = ['converted' => 0, 'unreadable' => 0];
        if (! Schema::hasTable('moyens_paiements')) {
            return $out;
        }

        foreach (DB::table('moyens_paiements')->get() as $r) {
            $update = [];
            foreach (['cle_live', 'cle_sandbox'] as $col) {
                $val = $r->$col;
                if (! is_string($val) || ! str_starts_with($val, 'enc:v1:')) {
                    continue;
                }
                $plain = SecretVault::decrypt($val);
                if ($plain === null || $plain === '') {
                    $out['unreadable']++;

                    continue;
                }
                $update[$col] = SecretVault::encrypt($plain);
                $out['converted']++;
            }
            if ($update) {
                DB::table('moyens_paiements')->where('id', $r->id)->update($update);
            }
        }

        return $out;
    }

    /**
     * Écrit les clés MONEROO_* du .env dans moyens_paiements (chiffrées).
     *  - aucune ligne en base : une ligne « MONEROO » est créée et activée ;
     *  - ligne existante      : une clé n'est remplacée que si elle est vide/illisible, ou si $overwrite est vrai.
     *
     * @return array{action:string,live:bool,sandbox:bool}
     */
    public function applyEnvKeys(bool $overwrite = false): array
    {
        $live = (string) config('portfoliohub.moneroo.live_key');
        $sandbox = (string) config('portfoliohub.moneroo.sandbox_key');
        $res = ['action' => 'rien à faire', 'live' => false, 'sandbox' => false];

        if (($live === '' && $sandbox === '') || ! Schema::hasTable('moyens_paiements')) {
            return $res;
        }

        $mode = config('portfoliohub.moneroo.mode') === 'Sandbox' ? 'Sandbox' : 'Live';
        $row = DB::table('moyens_paiements')->whereRaw('UPPER(nom) = ?', ['MONEROO'])->orderBy('id')->first()
            ?? DB::table('moyens_paiements')->orderBy('id')->get()->first(fn ($m) => \App\Services\Payment\Passerelles::duMoyen($m) === 'moneroo');

        if (! $row) {
            DB::table('moyens_paiements')->insert([
                'nom' => 'MONEROO', 'mode' => $mode,
                'cle_live' => SecretVault::encrypt($live), 'cle_sandbox' => SecretVault::encrypt($sandbox), 'active' => 1,
            ]);

            return ['action' => 'ligne MONEROO créée et activée', 'live' => $live !== '', 'sandbox' => $sandbox !== ''];
        }

        $update = [];
        foreach (['cle_live' => $live, 'cle_sandbox' => $sandbox] as $col => $new) {
            if ($new === '') {
                continue;
            }
            $current = SecretVault::decrypt($row->$col);
            if ($overwrite || $current === null || $current === '') {
                $update[$col] = SecretVault::encrypt($new);
                $res[$col === 'cle_live' ? 'live' : 'sandbox'] = true;
            }
        }
        if ($update) {
            DB::table('moyens_paiements')->where('id', $row->id)->update($update);
            $res['action'] = 'ligne #' . $row->id . ' mise à jour';
        }

        return $res;
    }
}
