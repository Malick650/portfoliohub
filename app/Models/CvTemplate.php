<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CvTemplate extends Model
{
    protected $table = 'cv_templates';

    /** Aucun champ n'est « guarded » par défaut : les contrôleurs n'écrivent que des données validées. */
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [

        ];
    }
}
