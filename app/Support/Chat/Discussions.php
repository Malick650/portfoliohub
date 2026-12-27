<?php

namespace App\Support\Chat;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Liste des discussions du support pour l'administration : page et mise à jour en direct utilisent la même (D-095). */
final class Discussions
{
    /** @return list<array{id:int,fullname:string,email:string,avatar_url:string,initials:string,unread:int,last_msg:string,last_msg_at:string}> */
    public static function liste(int $max = 300): array
    {
        // une seule lecture groupée : le coût ne dépend plus du nombre d'utilisateurs
        $groupes = DB::table('support_messages')->groupBy('user_id')->orderByDesc('dernier')->limit($max)
            ->selectRaw("user_id, MAX(id) dernier, SUM(CASE WHEN sender = 'user' AND is_read = 0 THEN 1 ELSE 0 END) non_lus")->get()->keyBy('user_id');
        if ($groupes->isEmpty()) {
            return [];
        }
        $cols = ['id', 'user_id', 'message', 'created_at'];
        if (Schema::hasColumn('support_messages', 'attachments')) {
            $cols[] = 'attachments';
        }
        $derniers = DB::table('support_messages')->whereIn('id', $groupes->pluck('dernier'))->get($cols)->keyBy('user_id');
        $gens = DB::table('users')->whereIn('id', $groupes->keys())->get(['id', 'fullname', 'email', 'avatar_url'])->keyBy('id');
        $out = [];
        foreach ($groupes as $uid => $g) {
            $u = $gens[$uid] ?? null;
            $m = $derniers[$uid] ?? null;
            if (! $u || ! $m) {
                continue;
            }
            $nom = (string) ($u->fullname ?: $u->email);
            $out[] = [
                'id' => (int) $uid, 'fullname' => $nom, 'email' => (string) $u->email, 'avatar_url' => (string) $u->avatar_url,
                'initials' => mb_strtoupper(mb_substr($nom, 0, 1)), 'unread' => (int) $g->non_lus,
                'last_msg' => mb_substr(SupportAttachments::preview((string) $m->message, $m->attachments ?? null), 0, 60), 'last_msg_at' => (string) $m->created_at,
            ];
        }

        return $out;
    }
}
