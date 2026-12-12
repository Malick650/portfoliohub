<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use App\Support\Chat\SupportAttachments;

/**
 * Pièce jointe d'une conversation Support, côté administration.
 * L'accès est réservé aux administrateurs ayant la permission « support » (middleware can.admin:support de la route).
 */
class SupportFileController extends Controller
{
    public function show(int $id, int $index)
    {
        $row = SupportMessage::find($id);
        abort_if(! $row, 404);

        return SupportAttachments::response($row, $index);
    }
}
