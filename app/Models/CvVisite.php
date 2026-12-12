<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CvVisite extends Model
{
    protected $table = 'cv_visites';

    /** Aucun champ n'est « guarded » par défaut : les contrôleurs n'écrivent que des données validées. */
    protected $guarded = ['id'];

    public $timestamps = false;

    protected function casts(): array
    {
        return [

        ];
    }
}
