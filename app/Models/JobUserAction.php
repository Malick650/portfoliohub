<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobUserAction extends Model
{
    protected $table = 'job_user_actions';

    /** Aucun champ n'est « guarded » par défaut : les contrôleurs n'écrivent que des données validées. */
    protected $guarded = ['id'];

    public $timestamps = false;

    protected function casts(): array
    {
        return [

        ];
    }
}
