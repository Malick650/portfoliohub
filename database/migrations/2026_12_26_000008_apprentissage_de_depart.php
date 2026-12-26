<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ce que le moteur d'offres a appris pendant les essais (D-088) : sites, statistiques des chercheurs et des formules, intitulés observés,
 * synonymes et offres encore ouvertes. Le fichier database/depart/apprentissage.json.gz est livré dans le zip, jamais publié sur GitHub.
 * Ajout seulement : une ligne déjà connue du site n'est pas modifiée, sauf une source jamais utilisée, qui reçoit ses résultats d'essai.
 */
return new class extends Migration
{
    public function up(): void
    {
        $f = database_path('depart/apprentissage.json.gz');
        if (DB::getDriverName() === 'sqlite' || ! is_file($f) || ! ($d = json_decode((string) gzdecode((string) file_get_contents($f)), true))) {
            return;
        }
        DB::transaction(function () use ($d) {
            foreach (['sources' => ['canal', 'identifiant', 'pays', 'service'], 'sources_observees' => null, 'stats_chercheurs' => null, 'intitules_observes' => null, 'job_synonyms' => null] as $table => $cle) {
                $lignes = $this->lignes($table, $d[$table] ?? []);
                if ($cle !== null) {   // source inscrite au départ mais jamais utilisée ici : ses résultats d'essai la complètent
                    foreach ($lignes as $l) {
                        if ((int) ($l['requetes'] ?? 0) > 0 || (int) ($l['offres_valides'] ?? 0) > 0) {
                            DB::table($table)->where(array_intersect_key($l, array_flip($cle)))->where('requetes', 0)->where('offres_valides', 0)
                                ->update(array_diff_key($l, array_flip([...$cle, 'created_at', 'config_lecture'])));
                        }
                    }
                }
                foreach (array_chunk($lignes, 100) as $lot) {
                    DB::table($table)->insertOrIgnore($lot);
                }
            }

            // formules : rattachées par leur nom, les numéros changent d'une base à l'autre
            if (Schema::hasTable('formules_stats') && Schema::hasTable('formules')) {
                $ids = [];
                foreach (DB::table('formules')->get(['id', 'chercheur', 'service', 'pays', 'code']) as $r) {
                    $ids[$r->chercheur . '|' . $r->service . '|' . $r->pays . '|' . $r->code] = $r->id;
                }
                $lignes = [];
                foreach ($d['formules_stats'] ?? [] as $l) {
                    if (isset($ids[$l['_formule'] ?? ''])) {
                        $lignes[] = ['formule_id' => $ids[$l['_formule']]] + $l;
                    }
                }
                foreach (array_chunk($this->lignes('formules_stats', $lignes), 100) as $lot) {
                    DB::table('formules_stats')->insertOrIgnore($lot);
                }
            }

            // offres encore ouvertes le jour de la mise en ligne
            $codes = Schema::hasTable('intitules') ? DB::table('intitules')->pluck('id', 'code')->all() : [];
            $offres = [];
            foreach ($d['job_offers'] ?? [] as $l) {
                if (! empty($l['date_limite']) && $l['date_limite'] < date('Y-m-d')) {
                    continue;
                }
                $offres[] = ['intitule_id' => $codes[$l['_intitule'] ?? ''] ?? null, 'ulid' => strtolower((string) \Illuminate\Support\Str::ulid())] + $l;
            }
            foreach (array_chunk($this->lignes('job_offers', $offres), 50) as $lot) {
                DB::table('job_offers')->insertOrIgnore($lot);
            }
        });
    }

    /** Seulement les colonnes qui existent dans cette base. */
    private function lignes(string $table, array $lignes): array
    {
        if (! Schema::hasTable($table) || $lignes === []) {
            return [];
        }
        $cols = array_flip(Schema::getColumnListing($table));

        return array_map(fn ($l) => array_intersect_key($l, $cols), $lignes);
    }

    public function down(): void
    {
        // données apprises : rien n'est effacé
    }
};
