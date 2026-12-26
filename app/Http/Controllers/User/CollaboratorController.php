<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Collaborateur;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Partage d'un CV / portfolio / lettre de motivation avec d'autres comptes (lecture ou modification). Seul le propriétaire peut gérer. */
class CollaboratorController extends Controller
{
    private const TABLES = ['cv' => 'cv', 'portfolio' => 'portfolios', 'lettre' => 'lettres'];

    public function add(Request $request)
    {
        $type = (string) $request->input('item_type');
        $itemId = (int) $request->input('item_id');
        $access = $request->input('access_level') === 'edit' ? 'edit' : 'view';
        $raw = $request->input('emails', []);
        if (! is_array($raw)) {
            $raw = preg_split('/[,;\s]+/', (string) $raw, -1, PREG_SPLIT_NO_EMPTY);
        }

        if (! isset(self::TABLES[$type]) || $itemId <= 0) {
            return response()->json(['success' => false, 'message' => 'Paramètres invalides.'], 422);
        }
        $emails = array_values(array_unique(array_filter(array_map(fn ($e) => strtolower(trim((string) $e)), array_slice($raw, 0, 20)))));
        if (! $emails) {
            return response()->json(['success' => false, 'message' => 'Veuillez indiquer au moins une adresse email.'], 422);
        }
        $owner = $request->user();
        if (! $this->owns($owner->id, $type, $itemId)) {
            return response()->json(['success' => false, 'message' => "Vous n'êtes pas propriétaire de cet élément."], 403);
        }

        if (\App\Services\Billing\Brouillons::horsFormule($owner, $type, $itemId)) {
            return response()->json(['success' => false, 'message' => 'Ce document est un brouillon privé : choisissez une formule pour le partager.'], 403);
        }

        $added = [];
        $errors = [];
        foreach ($emails as $email) {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = ['email' => $email, 'message' => 'Adresse email invalide.'];
                continue;
            }
            $u = User::where('email', $email)->where('is_active', 1)->first();
            if (! $u) {
                $errors[] = ['email' => $email, 'message' => 'Aucun compte trouvé avec cette adresse email.'];
                continue;
            }
            if ($u->id === $owner->id) {
                $errors[] = ['email' => $email, 'message' => 'Vous ne pouvez pas vous ajouter vous-même.'];
                continue;
            }
            $row = Collaborateur::firstOrNew(['item_type' => $type, 'item_id' => $itemId, 'user_id' => $u->id]);
            $row->owner_id = $owner->id;
            $row->access_level = $access;
            $row->save();
            $added[] = ['email' => $u->email, 'fullname' => $u->fullname, 'avatar_url' => $u->avatar_url, 'access_level' => $access];
        }

        return response()->json(['success' => true, 'added' => $added, 'errors' => $errors]);
    }

    public function list(Request $request)
    {
        $type = (string) $request->query('item_type');
        $itemId = (int) $request->query('item_id');
        if (! isset(self::TABLES[$type]) || $itemId <= 0) {
            return response()->json(['success' => false, 'message' => 'Paramètres invalides.'], 422);
        }
        if (! $this->owns($request->user()->id, $type, $itemId)) {
            return response()->json(['success' => false, 'message' => "Vous n'êtes pas propriétaire de cet élément."], 403);
        }

        // Nettoyage : collaborateurs dont le compte n'existe plus.
        DB::table('collaborateurs as c')->leftJoin('users as u', 'u.id', '=', 'c.user_id')
            ->where(['c.item_type' => $type, 'c.item_id' => $itemId])->whereNull('u.id')->delete();

        $rows = DB::table('collaborateurs as c')->join('users as u', 'u.id', '=', 'c.user_id')
            ->where(['c.item_type' => $type, 'c.item_id' => $itemId])->orderByDesc('c.created_at')
            ->get(['c.id', 'c.user_id', 'c.access_level', 'c.created_at', 'c.nb_modifications', 'u.fullname', 'u.email', 'u.avatar_url']);

        return response()->json(['success' => true, 'collaborateurs' => $rows]);
    }

    public function remove(Request $request)
    {
        $id = (int) $request->input('id');
        $row = $id > 0 ? Collaborateur::where(['id' => $id, 'owner_id' => $request->user()->id])->first() : null;
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Collaborateur introuvable.'], $id > 0 ? 404 : 422);
        }
        $row->delete();

        return response()->json(['success' => true, 'message' => 'Personne retirée avec succès.']);
    }

    public function update(Request $request)
    {
        $id = (int) $request->input('id');
        $access = in_array($request->input('access_level'), ['edit', 'view'], true) ? $request->input('access_level') : '';
        if ($id <= 0 || $access === '') {
            return response()->json(['success' => false, 'message' => 'Paramètres invalides.'], 422);
        }
        $row = Collaborateur::where(['id' => $id, 'owner_id' => $request->user()->id])->first();
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Collaborateur introuvable.'], 404);
        }
        if ($row->access_level === $access) {
            return response()->json(['success' => true, 'message' => 'Aucun changement.', 'collaborateur' => ['id' => $id, 'access_level' => $access]]);
        }
        $row->update(['access_level' => $access]);

        return response()->json(['success' => true, 'message' => 'Permission mise à jour avec succès.', 'collaborateur' => ['id' => $id, 'access_level' => $access]]);
    }

    private function owns(int $userId, string $type, int $itemId): bool
    {
        return DB::table(self::TABLES[$type])->where(['id' => $itemId, 'user_id' => $userId])->exists();
    }
}
