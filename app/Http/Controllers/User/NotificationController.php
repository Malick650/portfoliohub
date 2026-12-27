<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\Concerns\BuildsShell;
use App\Support\Paiement\PaiementNotifs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    use BuildsShell;

    public function index(Request $request)
    {
        $user = $request->user();
        $uid = $user->id;
        $shell = $this->shell($user);

        // Rétention de 30 jours (comportement d'origine) appliquée aux données de l'utilisateur uniquement.
        DB::table('portfolio_notifications')->where('user_id', $uid)->where('created_at', '<', now()->subDays(30))->delete();
        DB::table('portfolio_visites as v')->join('portfolios as p', 'p.id', '=', 'v.portfolio_id')->where('p.user_id', $uid)
            ->whereRaw('COALESCE(v.visited_at, v.visite_date) < ?', [now()->subDays(30)])->delete();
        DB::table('cv_visites as v')->join('cv as c', 'c.id', '=', 'v.cv_id')->where('c.user_id', $uid)
            ->where('v.visited_at', '<', now()->subDays(30))->delete();

        $unreadIds = DB::table('portfolio_notifications')->where(['user_id' => $uid, 'is_read' => 0])->pluck('id')->map(fn ($i) => (int) $i)->all();
        DB::table('portfolio_notifications')->where(['user_id' => $uid, 'is_read' => 0])->update(['is_read' => 1]);

        $notifications = DB::table('portfolio_notifications as n')->leftJoin('portfolios as p', 'p.id', '=', 'n.portfolio_id')->leftJoin('users as u', 'u.id', '=', 'n.from_user_id')
            ->where('n.user_id', $uid)->whereIn('n.type', ['like', 'visit', 'cv_visit'])->orderByDesc('n.created_at')->limit(120)
            ->get(['n.id', 'n.type', 'n.portfolio_id', 'n.from_user_id', 'n.is_read', 'n.created_at', 'n.meta', 'p.slug', 'p.prenom as pf_prenom', 'p.nom as pf_nom', 'p.photo_path as pf_photo', 'u.fullname as from_name', 'u.avatar_url as from_avatar'])
            ->map(fn ($r) => (array) $r)->all();

        $visits = DB::table('portfolio_visites as v')->join('portfolios as p', 'p.id', '=', 'v.portfolio_id')->where('p.user_id', $uid)
            ->orderByRaw('COALESCE(v.visited_at, v.visite_date) DESC')->limit(50)
            ->get(['v.id', 'v.pays_nom', 'v.pays_code', 'v.ville', 'v.region', 'v.device_type', 'v.navigateur', 'v.browser_version', 'v.os', 'v.os_version', 'v.phone_model', 'v.ip_address', 'v.traffic_source', 'v.isp', 'v.organisation', 'v.screen_resolution', 'v.langue_navigateur', 'v.timezone', 'v.latitude', 'v.longitude', DB::raw('COALESCE(v.visited_at, v.visite_date) AS created_at'), 'p.slug', 'p.prenom', 'p.nom', 'p.photo_path'])
            ->map(fn ($r) => (array) $r)->all();

        $cvVisits = DB::table('cv_visites as v')->join('cv as c', 'c.id', '=', 'v.cv_id')->where('c.user_id', $uid)
            ->orderByRaw('COALESCE(v.visited_at, v.visite_date) DESC')->limit(50)
            ->get(['v.id', 'v.ip', 'v.user_agent', 'v.referer', DB::raw('COALESCE(v.visited_at, v.visite_date) AS visited_at'), 'v.device_type', 'v.navigateur', 'v.browser_version', 'v.os', 'v.os_version', 'v.phone_model', 'v.pays_nom', 'v.pays_code', 'v.ville', 'v.region', 'v.traffic_source', 'v.isp', 'v.langue_navigateur', 'c.slug as cv_slug', 'c.prenom', 'c.nom', 'c.titre_poste', 'c.photo_path'])
            ->map(fn ($r) => (array) $r)->all();

        $paiementNotifs = PaiementNotifs::visibles($uid);
        PaiementNotifs::marquerLues($uid);

        return response()->view('user.notifications', $shell + [
            'paiementNotifs' => $paiementNotifs,
            'user_initials' => $shell['initials'], 'notifications' => $notifications,
            'recent_visits' => $visits, 'recent_cv_visits' => $cvVisits,
            'unreadIdsBeforeVisit' => $unreadIds, 'total_notif_tp' => $shell['nb_support_unread'],
            'nb_notifs_unread' => 0, 'nb_notifs_total_count' => DB::table('portfolio_notifications')->where('user_id', $uid)->whereIn('type', ['like', 'visit', 'cv_visit'])->count(),
            'nb_likes_total' => DB::table('portfolio_likes as l')->join('portfolios as p', 'p.id', '=', 'l.portfolio_id')->where('p.user_id', $uid)->count(),
            'nb_visits_total' => DB::table('portfolio_visites as v')->join('portfolios as p', 'p.id', '=', 'v.portfolio_id')->where('p.user_id', $uid)->count(),
            'nb_cv_visits_total' => DB::table('cv_visites as v')->join('cv as c', 'c.id', '=', 'v.cv_id')->where('c.user_id', $uid)->count(),
            'premium_plan_id' => DB::table('abonnements')->orderByDesc('prix')->value('id'),
        ]);
    }

    public function count(Request $request)
    {
        // Bulle de support (toutes les 2 s) : seulement le nombre de réponses non lues, deux requêtes légères.
        if ($request->boolean('support')) {
            $uid = (int) $request->user()->id;
            $n = \App\Support\Ui\NotifPrefs::lire($uid)['support']
                ? DB::table('support_messages')->where(['user_id' => $uid, 'sender' => 'admin', 'is_read' => 0])->count() : 0;

            return response()->json(['success' => true, 'support' => $n]);
        }

        return response()->json(\App\Support\Ui\NotifPrefs::etat($request->user()) + ['avis' => (string) \App\Models\Setting::value('annonce_site', '')]);
    }

    public function preference(Request $request)
    {
        $ok = \App\Support\Ui\NotifPrefs::changer((int) $request->user()->id, (string) $request->input('cle'), $request->boolean('actif'));

        return response()->json(['success' => $ok], $ok ? 200 : 422);
    }

    public function markRead(Request $request)
    {
        $uid = $request->user()->id;
        $id = (int) $request->json('id', 0);
        $q = DB::table('portfolio_notifications')->where('user_id', $uid);
        if ($id <= 0) {
            PaiementNotifs::marquerLues($uid);
        }
        $id > 0 ? $q->where('id', $id)->update(['is_read' => 1]) : $q->where('is_read', 0)->update(['is_read' => 1]);

        return response()->json(['success' => true, 'message' => 'Notifications marquées comme lues']);
    }

    public function hidePayment(Request $request)
    {
        PaiementNotifs::masquer((int) $request->user()->id, (string) $request->input('id'));

        return response()->json(['success' => true]);
    }

    public function clearHistory(Request $request)
    {
        $uid = $request->user()->id;
        $type = (string) $request->input('type');
        $deleted = 0;

        if ($type === 'notifs') {
            $deleted += DB::table('portfolio_notifications')->where('user_id', $uid)->delete();
            $deleted += PaiementNotifs::vider($uid);
        }
        if (in_array($type, ['portfolio', 'all'], true)) {
            $deleted += DB::table('portfolio_visites as v')->join('portfolios as p', 'p.id', '=', 'v.portfolio_id')->where('p.user_id', $uid)->delete();
            $deleted += DB::table('portfolio_notifications')->where(['user_id' => $uid, 'type' => 'visit'])->delete();
        }
        if (in_array($type, ['cv', 'all'], true)) {
            $deleted += DB::table('cv_visites as v')->join('cv as c', 'c.id', '=', 'v.cv_id')->where('c.user_id', $uid)->delete();
        }

        return response()->json(['success' => true, 'deleted' => $deleted]);
    }
}
