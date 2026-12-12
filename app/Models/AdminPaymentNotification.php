<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminPaymentNotification extends Model
{
    protected $table = 'admin_payment_notifications';

    /** Aucun champ n'est « guarded » par défaut : les contrôleurs n'écrivent que des données validées. */
    protected $guarded = ['id'];

    public $timestamps = false;

    protected function casts(): array
    {
        return [

        ];
    }
}
