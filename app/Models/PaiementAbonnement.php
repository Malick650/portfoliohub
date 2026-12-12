<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaiementAbonnement extends Model
{
    protected $table = 'paiements';

    /** Aucun champ n'est « guarded » par défaut : les contrôleurs n'écrivent que des données validées. */
    protected $guarded = ['id'];

    /** Les colonnes JSON restent des chaînes (format historique) : le code les encode/décode explicitement. */
}
