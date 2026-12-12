<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MoyenPaiement extends Model
{
    protected $table = 'moyens_paiements';

    /** Aucun champ n'est « guarded » par défaut : les contrôleurs n'écrivent que des données validées. */
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [

        ];
    }
}
