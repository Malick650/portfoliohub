<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminPermission extends Model
{
    protected $table = 'admin_permissions';

    /** Aucun champ n'est « guarded » par défaut : les contrôleurs n'écrivent que des données validées. */
    protected $guarded = ['id'];

    public $timestamps = false;

    protected function casts(): array
    {
        return [

        ];
    }
}
