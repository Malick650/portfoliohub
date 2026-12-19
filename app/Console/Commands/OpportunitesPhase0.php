<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Opportunites\Budget\Budget;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Orchestration\Chasse;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Test manuel « Phase 0 » (spécification § 15.1) : 10 métiers × 3 pays, une chasse chacun, puis un rapport par chercheur
 * et par pays (appels payants, offres valides, rendement). Il sert à régler le budget et à voir quels canaux rapportent.
 * Lancé à la main par l'administrateur seulement (jamais planifié). Sans --confirmer, n'affiche que ce qui serait fait
 * et le nombre maximal d'appels payants : rien n'est dépensé.
 */
final class OpportunitesPhase0 extends Command
{
    protected $signature = 'opportunites:phase0
        {--pays=BJ,CI,SN : pays (codes ISO, séparés par des virgules)}
        {--metiers=comptable,commercial,chauffeur,infirmier,developpeur,assistant de direction,electricien,enseignant,logisticien,agent de securite : métiers}
        {--confirmer : lance vraiment les chasses (appels payants)}';

    protected $description = "Détecteur d'opportunités : test Phase 0 (10 métiers × 3 pays) et rapport par chercheur";

    public function handle(): int
    {
        $pays = array_values(array_filter(array_map(fn ($p) => strtoupper(trim($p)), explode(',', (string) $this->option('pays'))), fn ($p) => strlen($p) === 2));
        $metiers = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('metiers')))));
        $max = count($pays) * count($metiers) * Budget::ouvrirChasse(1);
        $this->line(count($metiers) . ' métiers × ' . count($pays) . ' pays (' . implode(', ', $pays) . ') = ' . (count($metiers) * count($pays)) . ' chasses.');
        $this->line("Appels payants au plus : $max (plafond global du jour : " . Reglages::entier('serp_global_jour') . ').');
        if (! $this->option('confirmer')) {
            $this->warn('Rien n\'est lancé. Ajoutez --confirmer pour lancer les chasses (appels payants).');

            return self::SUCCESS;
        }
        $ids = [];
        foreach ($pays as $p) {
            foreach ($metiers as $m) {
                $r = Chasse::declencher(new Contexte($p, 'emploi', $m));
                $ids[] = $r['id'];
            }
        }
        $this->line('Chasses en file : ' . count(array_unique($ids)) . '. Traitement…');
        for ($i = 0; $i < 30 && DB::table('chasses')->whereIn('id', $ids)->whereIn('statut', ['attente', 'en_cours'])->exists(); $i++) {
            Artisan::call('queue:work', ['connection' => Chasse::CONNEXION, '--queue' => Chasse::FILE, '--stop-when-empty' => true, '--max-time' => 120, '--tries' => 1]);
        }
        $lignes = DB::table('chasse_offres')->join('chasses', 'chasses.id', '=', 'chasse_offres.chasse_id')->whereIn('chasses.id', $ids)
            ->selectRaw('chasses.pays, chasse_offres.chercheur, COUNT(*) as offres, SUM(CASE WHEN chasse_offres.nouvelle THEN 1 ELSE 0 END) as nouvelles')
            ->groupBy('chasses.pays', 'chasse_offres.chercheur')->orderBy('chasses.pays')->get();
        $appels = DB::table('chasses')->whereIn('id', $ids)->selectRaw('pays, SUM(appels_serp) as appels, SUM(offres_nouvelles) as nouvelles')->groupBy('pays')->get()->keyBy('pays');
        $this->table(['Pays', 'Chercheur', 'Offres valides', 'Nouvelles'], $lignes->map(fn ($l) => [$l->pays, $l->chercheur, $l->offres, $l->nouvelles])->all());
        $this->table(['Pays', 'Appels payants', 'Offres nouvelles', 'Offres par appel'], $appels->map(fn ($a) => [
            $a->pays, $a->appels, $a->nouvelles, $a->appels > 0 ? round($a->nouvelles / $a->appels, 2) : '—',
        ])->values()->all());

        return self::SUCCESS;
    }
}
