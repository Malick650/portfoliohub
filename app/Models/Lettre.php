<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lettre de motivation (table `lettres`). `content` et `design` sont des chaînes JSON : voir App\Support\Letter\LetterContent. */
class Lettre extends Model
{
    protected $table = 'lettres';

    /** Les contrôleurs n'écrivent que des données déjà normalisées par LetterContent. */
    protected $guarded = ['id'];
}
