<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortfolioNotification extends Model
{
    protected $table = 'portfolio_notifications';

    /** Aucun champ n'est « guarded » par défaut : les contrôleurs n'écrivent que des données validées. */
    protected $guarded = ['id'];

    public $timestamps = false;

    /** Les colonnes JSON restent des chaînes (format historique) : le code les encode/décode explicitement. */
}
