<?php

declare(strict_types=1);

namespace App\Services\Commande;

use App\Services\Ai\AiTextService;

/**
 * Ce que disent les chiffres (D-095) : phrases calculées sur place, toujours exactes et immédiates ; l'IA ajoute, à la demande,
 * une interprétation et des conseils. Elle ne reçoit que des totaux : aucun nom, e-mail, adresse IP ni page visitée.
 */
final class Lecture
{
    /** @return list<array{ton:string,texte:string}> ton : bon, attention, info */
    public static function phrases(array $c): array
    {
        $p = [];
        $n = Outils::nombre(...);
        $v = $c['ventes'];
        $dev = $v['devise'];
        $m = static fn (float|int $x) => Outils::nombre($x, (int) ($v['decimales'] ?? 0));
        $ca = $c['courbes']['ventes'];
        $dire = static function (string $ton, string $texte) use (&$p) {
            $p[] = ['ton' => $ton, 'texte' => $texte];
        };
        $sens = static fn (?int $e) => $e === null ? '' : ($e > 0 ? ', soit ' . $e . ' % de plus que la période d’avant' : ($e < 0 ? ', soit ' . abs($e) . ' % de moins que la période d’avant' : ', comme la période d’avant'));
        if ($v['nb'] > 0) {
            $dire(($ca['evolution'] ?? 0) < 0 ? 'attention' : 'bon', $m($v['ca']) . ' ' . $dev . ' reçus en ' . $v['nb'] . ' paiement' . ($v['nb'] > 1 ? 's' : '') . $sens($ca['evolution']) . '.');
            $max = max($ca['valeurs']);
            if ($max > 0 && count(array_filter($ca['valeurs'])) > 1) {
                $dire('info', 'Meilleur moment : ' . $c['libelles'][array_search($max, $ca['valeurs'], true)] . ', avec ' . $m($max) . ' ' . $dev . '.');
            }
        } else {
            $dire('attention', 'Aucun paiement reçu sur cette période' . ($ca['total_avant'] > 0 ? ', contre ' . $m($ca['total_avant']) . ' ' . $dev . ' avant' : '') . '.');
        }
        if (($v['non_convertis'] ?? 0) > 0) {
            $dire('attention', $v['non_convertis'] . ' paiement' . ($v['non_convertis'] > 1 ? 's' : '') . ' dans une monnaie impossible à convertir : à part, jamais compté' . ($v['non_convertis'] > 1 ? 's' : '') . ' dans ces totaux.');
        }
        if ($v['essais'] >= 3 && $v['reussite'] !== null && $v['reussite'] < 60) {
            $dire('attention', ($v['essais'] - $v['nb']) . ' paiements sur ' . $v['essais'] . ' n’aboutissent pas. Regardez les moyens de paiement utilisés : c’est souvent le premier argent perdu.');
        }
        if ($v['par_plan'] !== [] && $v['ca'] > 0) {
            $dire('info', 'La formule qui rapporte le plus est ' . $v['par_plan'][0]['nom'] . ' (' . $m($v['par_plan'][0]['montant']) . ' ' . $dev . ', ' . (int) round($v['par_plan'][0]['montant'] * 100 / $v['ca']) . ' % du total).');
        }
        $vis = $c['courbes']['visiteurs'];
        $ins = $c['courbes']['inscriptions'];
        if ($vis['total'] > 0) {
            $dire(($vis['evolution'] ?? 0) < -10 ? 'attention' : 'info', $n($vis['total']) . ' visiteur' . ($vis['total'] > 1 ? 's' : '') . $sens($vis['evolution']) . ($c['trafic']['sources'] !== [] ? ' ; première origine : ' . mb_strtolower(mb_substr($c['trafic']['sources'][0]['nom'], 0, 1)) . mb_substr($c['trafic']['sources'][0]['nom'], 1) : '') . '.');
        }
        if ($ins['total'] > 0 || $ins['total_avant'] > 0) {
            $dire(($ins['evolution'] ?? 0) < 0 ? 'attention' : 'bon', $n($ins['total']) . ' inscription' . ($ins['total'] > 1 ? 's' : '') . $sens($ins['evolution']) . '.');
        }
        if ($vis['total'] >= 20 && $ins['total'] <= $vis['total']) {
            $t = round($ins['total'] * 100 / $vis['total'], 1);
            $dire($t < 2 ? 'attention' : 'info', 'Sur 100 visiteurs, ' . str_replace('.', ',', (string) $t) . ' créent un compte.');
        }
        if ($c['abonnes']['bientot'] > 0) {
            $dire('attention', $c['abonnes']['bientot'] . ' abonnement' . ($c['abonnes']['bientot'] > 1 ? 's se terminent' : ' se termine') . ' dans les 7 jours : un message de relance est utile maintenant.');
        }
        if (($c['courbes']['attaques']['evolution'] ?? 0) > 50 && $c['courbes']['attaques']['total'] >= 20) {
            $dire('attention', 'Les tentatives suspectes augmentent (' . $n($c['courbes']['attaques']['total']) . ' sur la période). Elles sont refusées ; surveillez la partie Sécurité.');
        }

        return $p;
    }

    /** @return array{success:bool,texte?:string,message?:string} */
    public static function parIa(array $c): array
    {
        $r = static fn ($k) => ['total' => $c['courbes'][$k]['total'], 'periode_avant' => $c['courbes'][$k]['total_avant']];
        $d = ['periode' => $c['periode']['nom'], 'devise' => $c['ventes']['devise'], 'chiffre_affaires' => $r('ventes') + ['paiements_reussis' => $c['ventes']['nb'], 'tentatives' => $c['ventes']['essais'], 'panier_moyen' => $c['ventes']['panier'], 'par_type' => $c['ventes']['par_type'], 'par_formule' => $c['ventes']['par_plan'], 'par_moyen' => $c['ventes']['par_moyen']],
            'abonnes' => $c['abonnes'], 'visiteurs' => $r('visiteurs'), 'pages_par_visite' => $c['trafic']['par_visite'], 'pays' => $c['trafic']['pays'], 'appareils' => $c['trafic']['appareils'], 'origines' => $c['trafic']['sources'],
            'inscriptions' => $r('inscriptions'), 'documents_crees' => $c['contenus'] + ['periode_avant' => $c['courbes']['documents']['total_avant']], 'tentatives_suspectes' => $r('attaques'), 'courbe_chiffre_affaires' => array_combine($c['libelles'], $c['courbes']['ventes']['valeurs'])];
        $s = 'Tu es l’analyste d’une plateforme de CV, lettres, portfolios et offres d’emploi vendue par abonnement, surtout en Afrique francophone. Tu écris à son propriétaire, en français simple, sans jargon, sans gras, sans tableau. '
            . 'Utilise UNIQUEMENT les chiffres donnés ; n’invente rien, ne devine aucune cause comme certaine (écris « peut venir de »). Si les données sont trop peu nombreuses pour conclure, dis-le. '
            . 'Réponds avec exactement ces quatre titres, chacun seul sur sa ligne : « En bref », « Ce qui va bien », « Ce qui inquiète », « À faire en premier ». Sous chaque titre, une à trois phrases courtes. Sous « À faire en premier », trois actions concrètes numérotées, la plus rentable d’abord.';
        $rep = app(AiTextService::class)->complete($s, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 900, 0.3, 'analyse');

        return $rep['success'] ? ['success' => true, 'texte' => trim(preg_replace('/\*\*|^#+\s*/m', '', $rep['text']) ?? $rep['text'])] : ['success' => false, 'message' => $rep['error']];
    }
}
