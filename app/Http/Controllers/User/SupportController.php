<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\Concerns\BuildsShell;
use App\Mail\SupportMail;
use App\Models\SupportMessage;
use App\Models\User;
use App\Support\Chat\SupportAttachments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SupportController extends Controller
{
    use BuildsShell;

    public function index(Request $request)
    {
        $user = $request->user();
        $shell = $this->shell($user);

        $admin = DB::table('users as u')->join('admin_permissions as ap', 'ap.admin_id', '=', 'u.id')->where('ap.permission', 'support')->first(['u.fullname', 'u.email', 'u.avatar_url'])
            ?? DB::table('users as u')->join('admin_permissions as ap', 'ap.admin_id', '=', 'u.id')->first(['u.fullname', 'u.email', 'u.avatar_url'])
            ?? DB::table('users')->where('role', User::ROLE_ADMIN)->first(['fullname', 'email', 'avatar_url']);
        $adminName = $admin->fullname ?? 'Support';

        DB::table('support_messages')->where(['user_id' => $user->id, 'sender' => 'admin', 'is_read' => 0])->update(['is_read' => 1]);
        $messages = DB::table('support_messages')->where('user_id', $user->id)->orderBy('created_at')->orderBy('id')->get(['id', 'sender', 'message', 'created_at', 'attachments'])
            ->map(fn ($r) => $this->present($r))->all();

        return response()->view('user.support', $shell + [
            'user_initials' => $shell['initials'], 'messages' => $messages,
            'supportAdminName' => $adminName, 'supportAdminEmail' => \App\Support\Ui\Plateforme::email() ?? '', 'supportAdminAvatar' => $admin->avatar_url ?? '',
            'supportAdminInitials' => mb_strtoupper(mb_substr($adminName, 0, 2)), 'nb_support_unread' => 0,
            'premium_plan_id' => DB::table('abonnements')->orderByDesc('prix')->value('id'),
            'attachmentRules' => SupportAttachments::clientRules(),
        ]);
    }

    public function messages(Request $request)
    {
        $uid = $request->user()->id;
        $after = (int) $request->query('after', 0);
        \Illuminate\Support\defer(fn () => $this->notifyUserOfReplies($uid));   // courriel éventuel après la réponse : l'actualisation reste rapide

        $rows = SupportMessage::where('user_id', $uid)->where('id', '>', $after)->orderBy('created_at')->orderBy('id')->limit(50)->get(['id', 'sender', 'message', 'created_at', 'attachments']);
        if ($rows->isNotEmpty()) {
            SupportMessage::where(['user_id' => $uid, 'sender' => 'admin', 'is_read' => 0])->update(['is_read' => 1]);
        }

        return response()->json(['success' => true, 'maintenant' => round(microtime(true), 3), 'messages' => $rows->map(fn ($r) => $this->present($r))->all()])->header('Cache-Control', 'no-store');
    }

    /** Sert une pièce jointe d'un message de CETTE conversation (jamais celle d'un autre utilisateur : 404). */
    public function file(Request $request, int $id, int $index)
    {
        $row = SupportMessage::where('id', $id)->where('user_id', $request->user()->id)->first();
        abort_if(! $row, 404);

        return SupportAttachments::response($row, $index);
    }

    /** Forme d'un message envoyée au navigateur (page et interrogation en direct). */
    private function present(object $r): array
    {
        $created = (string) $r->created_at;

        return [
            'id' => (int) $r->id, 'sender' => $r->sender, 'message' => (string) $r->message, 'created_at' => $created,
            'time_ago' => self::timeAgo($created),
            'attachments' => SupportAttachments::forClient($r->attachments ?? null, fn (int $i) => url('/utilisateur/support/fichier/' . (int) $r->id . '/' . $i)),
        ];
    }

    public function send(Request $request)
    {
        $user = $request->user();
        $message = trim((string) $request->input('message', ''));
        $files = array_values(array_filter((array) $request->file('files', [])));

        // Requête plus lourde que post_max_size : PHP vide alors tout le formulaire (aucun texte, aucun fichier).
        if (! $request->has('message') && ! $files && (int) $request->server('CONTENT_LENGTH') > 0) {
            return response()->json(['success' => false, 'error' => 'Les fichiers sont trop volumineux pour être envoyés (10 Mo au maximum par fichier).']);
        }
        if ($message === '' && ! $files) {
            return response()->json(['success' => false, 'error' => 'Le message ne peut pas être vide.']);
        }
        if (mb_strlen($message) > 2000) {
            return response()->json(['success' => false, 'error' => 'Le message est trop long (max 2000 caractères).']);
        }
        if ($files && ($error = SupportAttachments::validate($files))) {
            return response()->json(['success' => false, 'error' => $error]);
        }
        if (SupportMessage::where(['user_id' => $user->id, 'sender' => 'user'])->where('created_at', '>=', now()->subMinute())->count() >= 5) {
            return response()->json(['success' => false, 'error' => 'Trop de messages. Veuillez patienter une minute.']);
        }

        $stored = [];
        if ($files) {
            try {
                $stored = SupportAttachments::store($user->id, $files);
            } catch (Throwable $e) {
                Log::warning('[support] ' . $e->getMessage());

                return response()->json(['success' => false, 'error' => 'Les fichiers n\'ont pas pu être enregistrés. Réessayez dans un instant.']);
            }
        }
        $json = $stored ? json_encode($stored, JSON_UNESCAPED_UNICODE) : null;

        $row = SupportMessage::create(['user_id' => $user->id, 'sender' => 'user', 'message' => $message, 'attachments' => $json, 'is_read' => 0, 'email_sent' => 0, 'created_at' => now()]);
        // Courriel aux administrateurs APRÈS la réponse (defer, D-054) : l'envoi SMTP prenait plusieurs secondes et le message
        // restait « en cours d'envoi » chez la personne jusqu'à la fin du courriel.
        $texte = SupportAttachments::emailText($message, $json);
        \Illuminate\Support\defer(fn () => $this->notifyAdmins($user, $texte));

        return response()->json(['success' => true, 'message' => [
            'id' => $row->id, 'sender' => 'user', 'message' => $message, 'created_at' => gmdate('Y-m-d H:i:s'), 'time_ago' => "À l'instant",
            'attachments' => SupportAttachments::forClient($json, fn (int $i) => url('/utilisateur/support/fichier/' . (int) $row->id . '/' . $i)),
        ]]);
    }

    /** Courriel à l'utilisateur quand l'équipe a répondu et qu'il n'a pas lu la réponse après 22 s (comportement d'origine). */
    private function notifyUserOfReplies(int $userId): void
    {
        try {
            $user = User::find($userId);
            $lastUserAt = SupportMessage::where(['user_id' => $userId, 'sender' => 'user'])->max('created_at');
            $q = SupportMessage::where(['user_id' => $userId, 'sender' => 'admin', 'is_read' => 0, 'email_sent' => 0])->where('created_at', '<=', now()->subSeconds(22));
            if ($lastUserAt) {
                $q->where('created_at', '>', $lastUserAt);
            }
            $pending = $q->orderBy('created_at')->limit(5)->get();
            if (! $user || $pending->isEmpty() || ! $user->email) {
                return;
            }
            SupportMessage::whereIn('id', $pending->pluck('id'))->update(['email_sent' => 1]);
            Mail::to($user->email)->send(new SupportMail('to_user', (string) $user->fullname,
                $pending->map(fn ($m) => ['time' => \App\Support\Heure::date('d/m/Y à H:i', (string) $m->created_at), 'text' => SupportAttachments::emailText($m->message, $m->attachments ?? null)])->all(), url('/utilisateur/support')));
        } catch (Throwable $e) {
            Log::notice('[support] ' . $e->getMessage());
        }
    }

    private function notifyAdmins(User $user, string $message): void
    {
        try {
            $emails = DB::table('users as u')->join('admin_permissions as ap', 'ap.admin_id', '=', 'u.id')->where('ap.permission', 'support')->pluck('u.email')->all();
            if (! $emails) {
                $emails = User::where('role', User::ROLE_ADMIN)->whereIn('id', \App\Support\Admin\Droits::supers())->pluck('email')->all();
            }
            foreach (array_unique(array_filter($emails)) as $email) {
                Mail::to($email)->send(new SupportMail('to_admin', 'Support', [['time' => \App\Support\Heure::date('d/m/Y à H:i'), 'text' => $message]], url('/admin/support?user_id=' . $user->id), (string) $user->fullname));
            }
        } catch (Throwable $e) {
            Log::notice('[support] ' . $e->getMessage());
        }
    }

    private static function timeAgo(string $date): string
    {
        $diff = time() - strtotime($date);

        return match (true) {
            $diff < 60 => "À l'instant",
            $diff < 3600 => 'Il y a ' . floor($diff / 60) . ' min',
            $diff < 86400 => 'Il y a ' . floor($diff / 3600) . 'h',
            $diff < 172800 => 'Hier',
            default => \App\Support\Heure::date('d/m/Y', strtotime($date)),
        };
    }
}
