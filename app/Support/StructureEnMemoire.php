<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * « Cette table / cette colonne existe-t-elle ? » (D-083) : la question était posée à la base jusqu'à vingt fois par page.
 * Une réponse « oui » est gardée (rien n'est jamais retiré de la structure) ; une réponse « non » est toujours redemandée,
 * donc une migration appliquée est vue tout de suite. Toute modification de structure vide la mémoire.
 */
trait StructureEnMemoire
{
    private const CLE = 'ph-structure';

    private static ?array $connu = null;

    public function hasTable($table)
    {
        return $this->retenir('t:' . $table, fn () => parent::hasTable($table));
    }

    public function hasColumn($table, $column)
    {
        return $this->retenir('c:' . $table . '.' . strtolower($column), fn () => parent::hasColumn($table, $column));
    }

    public function hasColumns($table, array $columns)
    {
        foreach ($columns as $c) {
            if (! $this->hasColumn($table, $c)) {
                return false;
            }
        }

        return true;
    }

    /** Liste des colonnes : gardée 10 minutes, vidée après chaque migration. */
    public function getColumnListing($table)
    {
        if (self::suspendue()) {
            return parent::getColumnListing($table);
        }
        $q = self::CLE . ':l:' . $this->connection->getDatabaseName() . '.' . $table;
        try {
            $l = Cache::get($q);
        } catch (\Throwable) {
            return parent::getColumnListing($table);
        }
        if (is_array($l) && ($l[0] ?? null) === Cache::get(self::CLE . ':n', 0)) {
            return $l[1];
        }
        $cols = parent::getColumnListing($table);
        if ($cols) {
            Cache::put($q, [Cache::get(self::CLE . ':n', 0), $cols], 600);
        }

        return $cols;
    }

    protected function build(\Illuminate\Database\Schema\Blueprint $blueprint)
    {
        parent::build($blueprint);
        self::oublier();
    }

    public static function oublier(): void
    {
        self::$connu = null;
        try {
            Cache::forget(self::CLE);
            Cache::forever(self::CLE . ':n', bin2hex(random_bytes(6)));   // périme aussi les listes de colonnes
        } catch (\Throwable) {
            // mémoire indisponible : rien à vider
        }
    }

    /** Pendant les migrations, la base est toujours interrogée : une réponse gardée ferait sauter l'ajout d'une colonne. */
    private static function suspendue(): bool
    {
        return app()->bound('ph.structure.directe');
    }

    private function retenir(string $q, callable $demander): bool
    {
        if (self::suspendue()) {
            return (bool) $demander();
        }
        $q = $this->connection->getDatabaseName() . '|' . $q;
        try {
            self::$connu ??= (array) Cache::get(self::CLE, []);
        } catch (\Throwable) {
            self::$connu = [];
        }
        if (isset(self::$connu[$q])) {
            return true;
        }
        if (! $demander()) {
            return false;
        }
        self::$connu[$q] = 1;
        try {
            Cache::put(self::CLE, self::$connu + (array) Cache::get(self::CLE, []), 86400);
        } catch (\Throwable) {
            // non gardée : redemandée à la prochaine page
        }

        return true;
    }
}
