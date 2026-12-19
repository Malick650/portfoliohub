<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Pipeline;

use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\Texte;
use Illuminate\Support\Facades\DB;

/**
 * Score d'arnaque 0-100 (§ 10 étape 5) : rejet à 60 ou plus, « à vérifier » entre 40 et 59.
 * Mots et points dans config/opportunites.php (clé arnaque), modifiables en administration.
 */
final class AntiArnaque
{
    /** @return array{score:int, signaux:list<string>} */
    public static function evaluer(string $titre, string $texte, ?string $employeur, ?string $whatsapp, ?int $fiabiliteSource = null, bool $employeurAilleurs = false): array
    {
        $cfg = (array) Reglages::get('arnaque', []);
        $brut = $titre . ' ' . $texte;
        $n = ' ' . Texte::normaliser($brut) . ' ';
        $score = 0;
        $signaux = [];
        foreach (['argent', 'pyramide'] as $type) {
            foreach ((array) ($cfg[$type]['mots'] ?? []) as $mot) {
                if (str_contains($n, ' ' . Texte::normaliser((string) $mot) . ' ') || str_contains($n, Texte::normaliser((string) $mot) . ' ')) {
                    $score += (int) ($cfg[$type]['points'] ?? 0);
                    $signaux[] = $type;
                    break;
                }
            }
        }
        $motif = (string) ($cfg['mobile_money']['motif'] ?? '');
        if ($motif !== '' && ! in_array('argent', $signaux, true) && @preg_match($motif, mb_strtolower($brut))) {
            $score += (int) ($cfg['mobile_money']['points'] ?? 0);
            $signaux[] = 'mobile_money';
        }
        // somme demandée : « 10 000 FCFA » à côté d'un mot de paiement
        if (! in_array('argent', $signaux, true) && preg_match('/(payer|verser|frais|paiement|deposit)\D{0,40}\d[\d\s.]{2,}\s*(fcfa|f cfa|xof|cfa|euros?|€|\$|naira)/iu', $brut)) {
            $score += (int) ($cfg['argent']['points'] ?? 50);
            $signaux[] = 'argent';
        }
        // argent demandé ET montant chiffré (« frais de dossier 10 000 FCFA ») : rejet certain (test d'acceptation 13)
        if (in_array('argent', $signaux, true) && preg_match('/\d[\d\s.]{2,}\s*(fcfa|f cfa|xof|cfa|euros?|€|\$|naira|ghs|kes)/iu', $brut)) {
            $score += 20;
            $signaux[] = 'montant';
        }
        // salaire très au-dessus de l'usage local, sans aucune qualification demandée
        if (self::salaireSuspect($brut, $n, (array) ($cfg['salaire'] ?? []))) {
            $score += (int) ($cfg['salaire']['points'] ?? 20);
            $signaux[] = 'salaire';
        }
        if ($fiabiliteSource !== null && $fiabiliteSource < 20) {
            $score += (int) ($cfg['source_faible']['points'] ?? 15);
            $signaux[] = 'source_faible';
        }
        if ($employeurAilleurs) {
            $score -= (int) ($cfg['employeur_confirme']['points'] ?? 20);
            $signaux[] = 'employeur_confirme';
        }
        if (Texte::partMajuscules($brut) > 0.6) {
            $score += (int) ($cfg['majuscules']['points'] ?? 10);
            $signaux[] = 'majuscules';
        }
        if (preg_match_all('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $brut) > 12) {
            $score += 10;
            $signaux[] = 'emojis';
        }
        if (($employeur === null || $employeur === '') && $whatsapp !== null && str_starts_with($whatsapp, '+') && ! preg_match('/^\+2(29|25|21|37|28|26|41)/', $whatsapp)) {
            $score += 15;
            $signaux[] = 'whatsapp_seul';
        }

        return ['score' => max(0, min(100, $score)), 'signaux' => array_values(array_unique($signaux))];
    }

    /**
     * Montant par mois au-dessus du seuil de la monnaie (config arnaque.salaire.seuils_mois) et aucun mot de qualification
     * (diplôme, expérience, licence…) : promesse de salaire trop belle. « 15 000 FCFA par jour » compte pour 26 jours.
     */
    public static function salaireSuspect(string $brut, string $normalise, array $cfg): bool
    {
        $seuils = (array) ($cfg['seuils_mois'] ?? []);
        $motif = '/(\d{1,3}(?:[\s.,]\d{3})+|\d{3,9})\s*(f\s?cfa|xof|xaf|cfa|euros?|eur|€|\$|usd|naira|ngn|ghs|cedis|kes|mad|dh|dzd|tnd)(?:\s*(?:par|\/|per|a|by)\s*(jour|day|semaine|week|mois|month))?/iu';
        if ($seuils === [] || ! preg_match_all($motif, $brut, $m, PREG_SET_ORDER)) {
            return false;
        }
        foreach ((array) ($cfg['qualifications'] ?? []) as $q) {
            if (str_contains($normalise, ' ' . Texte::normaliser((string) $q))) {
                return false;
            }
        }
        foreach ($m as $x) {
            $montant = (float) preg_replace('/[^\d]/', '', $x[1]);
            $monnaie = mb_strtolower(str_replace(' ', '', $x[2]));
            $monnaie = match (true) {
                in_array($monnaie, ['fcfa', 'xof', 'xaf', 'cfa'], true) => 'fcfa',
                in_array($monnaie, ['euro', 'euros', 'eur', '€'], true) => 'eur',
                in_array($monnaie, ['$', 'usd'], true) => 'usd',
                in_array($monnaie, ['naira', 'ngn'], true) => 'ngn',
                in_array($monnaie, ['ghs', 'cedis'], true) => 'ghs',
                in_array($monnaie, ['mad', 'dh'], true) => 'mad',
                default => $monnaie,
            };
            $mois = $montant * match (mb_strtolower((string) ($x[3] ?? ''))) {
                'jour', 'day' => 26,
                'semaine', 'week' => 4.3,
                default => 1,
            };
            if (isset($seuils[$monnaie]) && $mois >= (float) $seuils[$monnaie]) {
                return true;
            }
        }

        return false;
    }

    /** L'employeur est nommé et retrouvé sur un autre canal dans ce pays (90 derniers jours) : signe d'une vraie offre. */
    public static function employeurAilleurs(string $employeur, string $pays, string $canal): bool
    {
        $e = trim($employeur);
        if (mb_strlen($e) < 3) {
            return false;
        }
        try {
            return DB::table('job_offers')->where('pays', $pays)->where('employeur', $e)->where('canal', '!=', $canal)
                ->where('created_at', '>=', now()->subDays(90))->whereIn('statut', ['actif', 'expire', 'expiree'])->exists();
        } catch (\Throwable) {
            return false;
        }
    }
}
