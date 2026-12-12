<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $table = 'settings';
    protected $fillable = ['setting_key', 'setting_value'];

    /** Lecture d'un réglage (cache 60 s, invalidé à chaque écriture). */
    public static function value(string $key, ?string $default = null): ?string
    {
        $all = Cache::remember('ph.settings', 60, fn () => static::query()->pluck('setting_value', 'setting_key')->all());

        return $all[$key] ?? $default;
    }

    /**
     * Nom public de la plateforme. Source de vérité : réglage `app_name` (panneau admin › Paramètres).
     * À défaut (base absente ou vide, première installation) : config('portfoliohub.name').
     * À utiliser PARTOUT où le nom s'affiche (pages, e-mails, titres) : jamais de nom écrit en dur.
     */
    public static function platformName(): string
    {
        $fallback = (string) config('portfoliohub.name', 'PortfolioHub');
        try {
            $name = trim((string) static::value('app_name', $fallback));
        } catch (\Throwable) {
            $name = '';   // base indisponible : l'auto-réparation la recrée à la requête suivante
        }

        return $name !== '' ? $name : $fallback;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['setting_key' => $key], ['setting_value' => $value]);
        Cache::forget('ph.settings');
    }
}
