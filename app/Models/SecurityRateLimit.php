<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityRateLimit extends Model
{
    protected $table = 'security_rate_limit';

    /** Aucun champ n'est « guarded » par défaut : les contrôleurs n'écrivent que des données validées. */
    protected $guarded = ['id'];

    public $timestamps = false;

    protected function casts(): array
    {
        return [

        ];
    }
}
