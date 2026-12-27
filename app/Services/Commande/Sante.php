<?php

declare(strict_types=1);

namespace App\Services\Commande;

use App\Services\ApiKeyStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** État des rouages du site (D-095) : base, tâches, services extérieurs, place libre, erreurs du jour. */
final class Sante
{
    /** @return list<array{nom:string,etat:string,texte:string,lien:?string}> etat : bon, attention, grave */
    public static function etat(): array
    {
        return Cache::remember('commande:sante', 15, static function () {
            $l = [];
            $essai = static function (string $nom, ?string $lien, callable $f) use (&$l) {
                try {
                    [$etat, $texte] = $f();
                } catch (\Throwable) {
                    [$etat, $texte] = ['attention', 'Lecture impossible'];
                }
                $l[] = ['nom' => $nom, 'etat' => $etat, 'texte' => $texte, 'lien' => $lien];
            };
            $essai('Base de données', null, function () {
                $t = microtime(true);
                DB::select('select 1');
                $ms = (int) round((microtime(true) - $t) * 1000);

                return [$ms > 300 ? 'attention' : 'bon', 'Répond en ' . max(1, $ms) . ' ms'];
            });
            $essai('Tâche planifiée', null, function () {
                $vu = (int) Cache::get('ph:cron:vu', 0);

                return $vu === 0 ? ['grave', 'Jamais passée : alertes et recherches de nuit arrêtées'] : [time() - $vu > 600 ? 'grave' : 'bon', 'Dernier passage ' . Outils::ilya(date('Y-m-d H:i:s', $vu))];
            });
            $essai('Travaux en attente', null, function () {
                $n = (int) DB::table('jobs')->count();
                $vieux = (int) DB::table('jobs')->min('available_at');
                $echecs = (int) DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count();

                return [$n > 0 && $vieux > 0 && time() - $vieux > 1800 ? 'attention' : ($echecs > 0 ? 'attention' : 'bon'), ($n === 0 ? 'Aucun' : $n . ' en attente') . ($echecs > 0 ? ', ' . $echecs . ' en échec depuis 24 h' : '')];
            });
            $essai('Recherche d’offres (SerpApi)', '/admin/api#serpapi', function () {
                $c = array_filter(ApiKeyStore::list('serpapi'), fn ($k) => $k['active']);
                if ($c === []) {
                    return ['attention', 'Aucune clé active'];
                }
                $ok = array_filter($c, fn ($k) => $k['state'] !== 'limit');
                $reste = array_sum(array_map(fn ($k) => (int) ($k['service']['reste'] ?? $k['left'] ?? 0), $c));
                $retour = array_filter(array_map(fn ($k) => $k['service']['renouvellement'] ?? null, $c));

                return $ok === [] ? ['grave', 'Épuisée' . ($retour ? ', reprise le ' . \App\Support\Heure::date('d/m/Y', (int) strtotime(min($retour))) : '')] : [$reste <= 20 ? 'attention' : 'bon', Outils::nombre($reste) . ' recherches restantes'];
            });
            $essai('Intelligence artificielle', '/admin/api#openrouter', function () {
                if (ApiKeyStore::clesIa() === []) {
                    return ['attention', 'Aucune clé'];
                }

                return \App\Services\Ai\LimiteIa::epuisee() ? ['attention', 'Limite gratuite du jour atteinte'] : ['bon', \App\Services\Ai\LimiteIa::gratuit() ? 'Mode gratuit' : 'Mode optimisé'];
            });
            $essai('Place sur le serveur', null, function () {
                $libre = (float) @disk_free_space(storage_path());
                $total = (float) @disk_total_space(storage_path());

                return $total <= 0 ? ['bon', 'Non communiquée par l’hébergeur'] : [$libre / $total < 0.05 ? 'attention' : 'bon', str_replace('.', ',', (string) round($libre / 1073741824, 1)) . ' Go libres'];
            });
            $essai('Erreurs du jour', '#performances', function () {
                $n = 0;
                foreach ([storage_path('logs/laravel-' . date('Y-m-d') . '.log'), storage_path('logs/laravel.log')] as $f) {
                    if (! is_file($f)) {
                        continue;
                    }
                    $h = fopen($f, 'r');
                    fseek($h, max(0, filesize($f) - 1048576));   // le dernier Mo suffit
                    $n += preg_match_all('/^\[' . date('Y-m-d') . '[^\]]*\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY)/m', (string) stream_get_contents($h));
                    fclose($h);
                }

                return [$n >= 20 ? 'attention' : 'bon', $n === 0 ? 'Aucune' : $n . ' notée' . ($n > 1 ? 's' : '') . ' dans le journal'];
            });

            return $l;
        });
    }

    /** Seuls les rouages arrêtés deviennent des alertes. */
    public static function alertes(): array
    {
        $a = [];
        foreach (self::etat() as $r) {
            if ($r['etat'] !== 'grave') {
                continue;
            }
            $a[] = ['niveau' => 'attention', 'titre' => $r['nom'] . ' : ' . mb_strtolower(mb_substr($r['texte'], 0, 1)) . mb_substr($r['texte'], 1), 'texte' => $r['nom'] === 'Tâche planifiée'
                ? 'Chez l’hébergeur, ajoutez cette tâche toutes les minutes : php ' . base_path('artisan') . ' schedule:run' : 'La recherche continue dans la base du site, sans résultat nouveau de Google.',
                'action' => $r['lien'] ? ['type' => 'aller', 'label' => 'Ouvrir la page API', 'valeur' => $r['lien']] : ['type' => 'voir', 'label' => 'Voir l’état du site', 'valeur' => 'etat']];
        }

        return $a;
    }
}
