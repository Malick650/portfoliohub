<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Pipeline;

use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\Texte;

/**
 * Score d'arnaque 0-100 (§ 10 étape 5) : rejet à 60 ou plus, « à vérifier » entre 40 et 59.
 * Mots et points dans config/opportunites.php (clé arnaque), modifiables en administration.
 */
final class AntiArnaque
{
    /** @return array{score:int, signaux:list<string>} */
    public static function evaluer(string $titre, string $texte, ?string $employeur, ?string $whatsapp): array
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
}
