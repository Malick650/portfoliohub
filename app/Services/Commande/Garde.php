<?php

declare(strict_types=1);

namespace App\Services\Commande;

use App\Models\Setting;
use App\Services\Courriel;
use App\Services\PushService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Le site surveille seul (D-096) : toutes les cinq minutes, les alertes graves du centre de commandement sont envoyées aux administrateurs
 * principaux (e-mail et appareil), même quand personne ne regarde l'écran, et une adresse qui attaque sans relâche est bloquée une heure.
 */
final class Garde
{
    /** Actions hostiles en 15 minutes avant un blocage automatique. */
    public const SEUIL = 60;

    /** @return array{alertes:int,bloquees:int} */
    public static function passer(): array
    {
        rescue(static fn () => Relais::siBesoin());
        $bloquees = rescue(static fn () => self::bloquer(), []);
        $neuves = array_values(array_filter(Securite::alertes(), static fn (array $a): bool => $a['niveau'] === 'grave' && Cache::add('garde:' . sha1($a['titre']), 1, 6 * 3600)));
        foreach ($bloquees as $ip) {
            $neuves[] = ['titre' => 'Adresse ' . $ip . ' bloquée une heure', 'texte' => 'Elle attaquait le site sans arrêt. Vous pouvez la débloquer dans le centre de commandement.'];
        }
        if ($neuves === []) {
            return ['alertes' => 0, 'bloquees' => 0];
        }
        Setting::put('alerte_securite', (string) json_encode(['id' => time(), 'texte' => mb_strimwidth($neuves[0]['titre'], 0, 110, '…') . (count($neuves) > 1 ? ' (+' . (count($neuves) - 1) . ')' : '')], JSON_UNESCAPED_UNICODE));
        foreach (self::responsables() as $u) {
            rescue(static fn () => PushService::pour((int) $u->id));
            rescue(static fn () => Courriel::envoyer((string) $u->email, (string) $u->fullname, 'Alerte : ' . $neuves[0]['titre'], [
                'titre' => count($neuves) > 1 ? count($neuves) . ' alertes sur votre site' : $neuves[0]['titre'],
                'cites' => array_map(static fn (array $a): array => [$a['titre'], $a['texte']], array_slice($neuves, 0, 6)),
                'bouton' => ['Ouvrir le centre de commandement', Courriel::site('admin/commande')],
                'pourquoi' => 'Vous recevez cet e-mail parce que vous administrez le site. La même alerte n’est pas renvoyée avant six heures.']));
        }

        return ['alertes' => count($neuves), 'bloquees' => count($bloquees)];
    }

    /** @return array{id:int,texte:string} dernière alerte, pour la notification */
    public static function derniere(): array
    {
        $a = json_decode((string) Setting::value('alerte_securite', ''), true);

        return ['id' => (int) ($a['id'] ?? 0), 'texte' => (string) ($a['texte'] ?? '')];
    }

    /** Administrateurs sans restriction. */
    public static function responsables(): \Illuminate\Support\Collection
    {
        return DB::table('users')->where('role', 0)->where('is_active', 1)->where('is_blocked', 0)->whereNotIn('id', DB::table('admin_permissions')->select('admin_id'))->get(['id', 'email', 'fullname']);
    }

    /**
     * Seulement une adresse d'où AUCUN compte ne s'est servi du site depuis 30 jours : un opérateur mobile partage une adresse entre beaucoup de clients.
     *
     * @return list<string>
     */
    private static function bloquer(): array
    {
        $deja = array_column(AdressesBloquees::liste(), 'ip');
        $f = [];
        foreach (DB::table('journal_securite')->where('gravite', '>=', 2)->whereNotIn('type', ['trop_de_requetes', 'jeton_invalide'])->where('updated_at', '>=', now()->subMinutes(15))->whereNotNull('ip')
            ->selectRaw('ip, SUM(nb) AS n')->groupBy('ip')->havingRaw('SUM(nb) >= ' . self::SEUIL)->limit(10)->get() as $x) {
            $ip = (string) $x->ip;
            if (in_array($ip, $deja, true) || DB::table('visites_site')->where('ip', $ip)->whereNotNull('user_id')->where('vu_le', '>=', now()->subDays(30))->exists()) {
                continue;
            }
            if (AdressesBloquees::bloquer($ip, 1, 0, '', $x->n . ' attaques en 15 minutes (automatique)')['success']) {
                $f[] = $ip;
            }
        }

        return $f;
    }
}
