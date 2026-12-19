<?php

declare(strict_types=1);

namespace App\Services\Opportunites\WhatsApp;

use App\Services\SiteConfig;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * WhatsApp de l'administrateur (§ 12.3, R9) : réglages secrets, expéditeurs autorisés, état de la liaison, réception des messages.
 * Le numéro ne sert qu'à RECEVOIR les offres que l'administrateur y transfère : aucun envoi, aucune réponse, aucun groupe lu.
 * Deux passerelles qui suivent le même chemin (ligne whatsapp_messages puis TacheMessageWhatsApp) :
 *  - « qr » : petit pont Node séparé (routes /interne/whatsapp/*, signées HMAC, 127.0.0.1 seulement) ;
 *  - « cloud » : API officielle WhatsApp Cloud (webhook /webhooks/whatsapp, signature X-Hub-Signature-256).
 * Les secrets sont chiffrés dans site_config (SecretVault) et jamais réaffichés ; les numéros d'expéditeur ne sont stockés que hachés.
 */
final class WhatsApp
{
    public const SECRETS = ['pont_secret', 'cloud_jeton_verification', 'cloud_secret_app', 'cloud_jeton_acces'];

    public static function pret(): bool
    {
        return Schema::hasTable('whatsapp_messages') && Schema::hasTable('whatsapp_expediteurs') && Schema::hasTable('whatsapp_etat');
    }

    public static function secret(string $nom): string
    {
        if (! in_array($nom, self::SECRETS, true) || ! SiteConfig::ready()) {
            return '';
        }
        return (string) SiteConfig::get('opportunites.whatsapp_' . $nom, '');   // site_config chiffre déjà ses valeurs (SecretVault)
    }

    public static function definirSecret(string $nom, string $valeur): bool
    {
        if (! in_array($nom, self::SECRETS, true) || ! SiteConfig::ready()) {
            return false;
        }

        return SiteConfig::set('opportunites.whatsapp_' . $nom, $valeur);
    }

    public static function secretDefini(string $nom): bool
    {
        return self::secret($nom) !== '';
    }

    // ── expéditeurs autorisés ──

    public static function chiffres(string $numero): string
    {
        $c = preg_replace('/\D/', '', $numero) ?? '';

        return str_starts_with($c, '00') ? substr($c, 2) : $c;
    }

    public static function hacher(string $numero): string
    {
        return hash_hmac('sha256', self::chiffres($numero), (string) config('app.key'));
    }

    public static function masquer(string $numero): string
    {
        $c = self::chiffres($numero);

        return strlen($c) < 6 ? '··' : '+' . substr($c, 0, 3) . ' ·· ·· ·· ' . substr($c, -2);
    }

    public static function ajouterExpediteur(string $numero, string $libelle = ''): ?int
    {
        $c = self::chiffres($numero);
        if (strlen($c) < 8 || strlen($c) > 15 || ! self::pret()) {
            return null;
        }
        DB::table('whatsapp_expediteurs')->insertOrIgnore(['numero_hash' => self::hacher($c), 'numero_masque' => self::masquer($c),
            'libelle' => mb_substr(strip_tags(trim($libelle)), 0, 80) ?: null, 'actif' => true, 'created_at' => now()]);

        return (int) DB::table('whatsapp_expediteurs')->where('numero_hash', self::hacher($c))->value('id');
    }

    public static function autorise(string $numero): bool
    {
        return self::pret() && DB::table('whatsapp_expediteurs')->where(['numero_hash' => self::hacher($numero), 'actif' => true])->exists();
    }

    // ── état de la liaison ──

    public static function etat(): object
    {
        $e = self::pret() ? DB::table('whatsapp_etat')->orderBy('id')->first() : null;
        if (! $e && self::pret()) {
            DB::table('whatsapp_etat')->insert(['passerelle' => 'qr', 'etat' => 'deconnecte']);
            $e = DB::table('whatsapp_etat')->orderBy('id')->first();
        }
        $e ??= (object) ['id' => 0, 'passerelle' => 'qr', 'etat' => 'deconnecte', 'numero_masque' => null, 'qr_courant' => null, 'qr_expire_le' => null,
            'lie_le' => null, 'dernier_battement' => null, 'dernier_message_le' => null, 'erreur' => null];
        // sans battement du pont depuis 5 minutes : erreur (alerte rouge au tableau de bord)
        if ($e->passerelle === 'qr' && in_array($e->etat, ['connecte', 'reconnexion'], true) && $e->dernier_battement
            && strtotime((string) $e->dernier_battement) < time() - 300) {
            $e->etat = 'erreur';
            $e->erreur = 'Le pont WhatsApp ne répond plus depuis 5 minutes.';
        }

        return $e;
    }

    /** Commande en attente pour le pont (« deconnecter »), lue et effacée à son prochain battement. */
    public static function commandePont(?string $nouvelle = null): ?string
    {
        if (! SiteConfig::ready()) {
            return null;
        }
        if ($nouvelle !== null) {
            SiteConfig::set('opportunites.whatsapp_commande', $nouvelle);

            return $nouvelle;
        }
        $c = (string) (SiteConfig::get('opportunites.whatsapp_commande') ?? '');
        if ($c !== '') {
            SiteConfig::set('opportunites.whatsapp_commande', '');
        }

        return $c !== '' ? $c : null;
    }

    /** Mise à jour envoyée par le pont : qr, connecte, reconnexion, bloque, erreur, deconnecte, battement. */
    public static function majEtat(array $d): void
    {
        $e = self::etat();
        if (! $e->id) {
            return;
        }
        $etat = (string) ($d['etat'] ?? '');
        $maj = ['dernier_battement' => now()];
        if (in_array($etat, ['deconnecte', 'qr', 'connecte', 'reconnexion', 'bloque', 'erreur'], true)) {
            $maj['etat'] = $etat;
            $maj['erreur'] = $etat === 'erreur' || $etat === 'bloque' ? mb_substr(strip_tags((string) ($d['erreur'] ?? '')), 0, 255) : null;
        }
        if ($etat === 'qr') {
            // le pont envoie le code QR déjà dessiné (image PNG en base64) : rien d'autre n'est accepté ni affiché
            $qr = (string) ($d['qr_image'] ?? '');
            $maj['qr_courant'] = strlen($qr) <= 40000 && preg_match('#^data:image/png;base64,[A-Za-z0-9+/]+={0,2}$#', $qr) ? $qr : null;
            $maj['qr_expire_le'] = now()->addSeconds(max(5, min(120, (int) ($d['expire_dans'] ?? 20))));
        } elseif ($etat !== '') {
            $maj['qr_courant'] = null;   // le QR est effacé dès qu'il ne sert plus
            $maj['qr_expire_le'] = null;
        }
        if ($etat === 'connecte') {
            $maj['numero_masque'] = self::masquer((string) ($d['numero'] ?? ''));
            $maj['lie_le'] = now();
        }
        DB::table('whatsapp_etat')->where('id', $e->id)->update($maj);
    }

    // ── réception ──

    /**
     * Un message reçu (pont ou passerelle Cloud) : une ligne whatsapp_messages (wa_id unique : traité une seule fois),
     * ignorée sans réponse si l'expéditeur n'est pas autorisé, sinon mise en file pour lecture.
     *
     * @return array{id:?int, statut:string}
     */
    public static function recevoir(array $m): array
    {
        $waId = mb_substr(trim((string) ($m['wa_id'] ?? '')), 0, 128);
        if ($waId === '' || ! self::pret()) {
            return ['id' => null, 'statut' => 'invalide'];
        }
        if ($id = DB::table('whatsapp_messages')->where('wa_id', $waId)->value('id')) {
            return ['id' => (int) $id, 'statut' => 'deja_recu'];
        }
        $de = (string) ($m['de'] ?? '');
        $type = in_array($m['type'] ?? '', ['texte', 'image', 'document'], true) ? (string) $m['type'] : 'texte';
        $texte = trim((string) ($m['texte'] ?? '') . "\n" . (string) ($m['legende'] ?? ''));
        $autorise = self::autorise($de);
        $id = (int) DB::table('whatsapp_messages')->insertOrIgnore(['wa_id' => $waId, 'expediteur_hash' => $de !== '' ? self::hacher($de) : null, 'type' => $type,
            'texte' => mb_substr($texte, 0, 60000), 'media_chemin' => null, 'media_mime' => mb_substr((string) ($m['mime'] ?? ''), 0, 60) ?: null,
            'statut' => $autorise ? 'recu' : 'ignore', 'motif' => $autorise ? null : 'expediteur_non_autorise', 'recu_le' => now()]);
        $id = (int) DB::table('whatsapp_messages')->where('wa_id', $waId)->value('id');
        if (! $autorise) {
            return ['id' => $id, 'statut' => 'ignore'];
        }
        if ($type !== 'texte') {
            // le fichier n'est gardé que pour un expéditeur autorisé : stockage privé (storage/app), jamais dans public/
            $binaire = isset($m['media_base64']) && is_string($m['media_base64']) ? base64_decode($m['media_base64'], true) : false;
            $chemin = is_string($binaire) ? Medias::enregistrer($binaire, (string) ($m['mime'] ?? ''))
                : (! empty($m['media_id']) ? Medias::depuisCloud((string) $m['media_id']) : null);
            if ($chemin !== null) {
                DB::table('whatsapp_messages')->where('id', $id)->update(['media_chemin' => $chemin, 'media_mime' => Medias::mime($chemin)]);
            }
        }
        DB::table('whatsapp_etat')->update(['dernier_message_le' => now()]);
        try {
            \App\Jobs\Opportunites\TacheMessageWhatsApp::dispatch($id)->onConnection(\App\Services\Opportunites\Orchestration\Chasse::CONNEXION)
                ->onQueue(\App\Services\Opportunites\Orchestration\Chasse::FILE);
        } catch (\Throwable) {
        }

        return ['id' => $id, 'statut' => 'recu'];
    }

    /** Signature HMAC-SHA256 du corps (pont : X-Pont-Signature ; Cloud : X-Hub-Signature-256 « sha256=… »). */
    public static function signatureValide(string $corps, string $signature, string $secret): bool
    {
        if ($secret === '' || $signature === '') {
            return false;
        }
        $signature = str_starts_with($signature, 'sha256=') ? substr($signature, 7) : $signature;

        return hash_equals(hash_hmac('sha256', $corps, $secret), strtolower($signature));
    }

    /**
     * Messages d'un webhook WhatsApp Cloud (entry[].changes[].value.messages[]) → format commun. Messages privés seulement.
     *
     * @return list<array<string,string>>
     */
    public static function depuisCloud(array $p): array
    {
        $out = [];
        foreach ((array) ($p['entry'] ?? []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $ch) {
                foreach ((array) ($ch['value']['messages'] ?? []) as $msg) {
                    $type = (string) ($msg['type'] ?? '');
                    $out[] = ['wa_id' => 'cloud:' . (string) ($msg['id'] ?? ''), 'de' => (string) ($msg['from'] ?? ''),
                        'type' => $type === 'image' ? 'image' : ($type === 'document' ? 'document' : 'texte'),
                        'texte' => (string) ($msg['text']['body'] ?? ''), 'legende' => (string) ($msg['image']['caption'] ?? $msg['document']['caption'] ?? ''),
                        'mime' => (string) ($msg['image']['mime_type'] ?? $msg['document']['mime_type'] ?? ''),
                        'media_id' => (string) ($msg['image']['id'] ?? $msg['document']['id'] ?? '')];
                }
            }
        }

        return array_values(array_filter($out, fn ($m) => $m['wa_id'] !== 'cloud:'));
    }
}
