<?php

declare(strict_types=1);

namespace App\Services\Commande;

use App\Http\Middleware\AdresseCloudflare;
use App\Services\Courriel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * D'où vient vraiment un visiteur (D-096). Selon l'hébergeur, l'adresse réelle est dans X-Forwarded-For (ajoutée par son relais) ou déjà dans
 * REMOTE_ADDR ; dans ce second cas, croire X-Forwarded-For laisserait un pirate changer d'adresse à chaque essai et échapper aux limites.
 * Le site s'envoie donc une demande avec une fausse adresse, regarde ce qui lui arrive, et se règle seul.
 */
final class Relais
{
    private const FAUSSE = '192.0.2.1';   // adresse réservée aux exemples : jamais un vrai visiteur

    public static function drapeau(): string
    {
        return storage_path('framework/adresse-directe' . (app()->runningUnitTests() ? '-test' : ''));
    }

    /** Faut-il ignorer X-Forwarded-For ? Vrai si le relais l'a laissé tel quel, ou si REMOTE_ADDR est déjà la vraie adresse. */
    public static function ignorer(string $recu, string $remote): bool
    {
        if (AdresseCloudflare::estCloudflare($remote)) {
            return true;   // Cloudflare arrive directement : c'est lui qui a complété X-Forwarded-For, pas l'hébergeur (D-111)
        }
        $dernier = AdresseCloudflare::derniere($recu);

        return $dernier === '' || $dernier === self::FAUSSE || $dernier === $remote;
    }

    /** Réponse à notre propre demande seulement (jeton à usage unique). @return array{recu:string,remote:string}|null */
    public static function repondre(Request $r): ?array
    {
        $j = (string) $r->query('j', '');

        return $j !== '' && Cache::pull('relais:' . hash('sha256', $j)) ? ($r->attributes->get('relais') ?? ['recu' => (string) $r->headers->get('X-Forwarded-For', ''), 'remote' => (string) $r->server('REMOTE_ADDR', '')]) : null;
    }

    /** @return ?bool null = essai impossible, réglage laissé tel quel */
    public static function essayer(): ?bool
    {
        $j = bin2hex(random_bytes(20));
        Cache::put('relais:' . hash('sha256', $j), 1, 60);
        $r = rescue(fn () => Http::connectTimeout(5)->timeout(10)->withHeaders(['X-Forwarded-For' => self::FAUSSE])->get(Courriel::site('api/relais') . '?j=' . $j)->json(), null, false);
        if (! is_array($r) || ! is_string($r['recu'] ?? null) || ! filter_var($r['remote'] ?? '', FILTER_VALIDATE_IP)) {
            return null;
        }
        $ignorer = self::ignorer($r['recu'], $r['remote']);
        $f = self::drapeau();
        if ($ignorer) {
            @file_put_contents($f, date('c'));
        } elseif (is_file($f)) {
            @unlink($f);
        }

        return $ignorer;
    }

    /** Une fois par jour, après la réponse, quand un administrateur ouvre le site : marche même sans tâche planifiée. */
    public static function siBesoin(): void
    {
        if (! app()->runningUnitTests() && Cache::add('relais:jour', 1, 86400)) {
            app()->terminating(static fn () => self::essayer());
        }
    }
}
