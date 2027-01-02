<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\Concerns\BuildsShell;
use App\Models\Cv;
use App\Models\MoyenPaiement;
use App\Models\Portfolio;
use App\Models\Setting;
use App\Services\Billing\ConseilAbonnement;
use App\Services\Billing\PlanService;
use App\Services\Billing\Tarifs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Écrans de paiement : abonnement, publication d'un portfolio, publication d'un CV (+ pages de retour Moneroo). */
class PaymentPagesController extends Controller
{
    use BuildsShell;

    // ───────────── Abonnement ─────────────

    public function subscription(Request $request, ?int $id = null)
    {
        $user = $request->user();
        $planId = $id ?? (int) $request->query('plan_id', 0);
        $plan = $planId ? DB::table('abonnements')->where('id', $planId)->first() : null;
        if (! $plan) {
            return redirect('/utilisateur/abonnement');
        }
        $plan = (array) $plan;
        $isFree = (float) $plan['prix'] === 0.0;

        // Plan gratuit : l'activation modifie le compte => fenêtre de confirmation + formulaire POST protégé (CSRF),
        // jamais par un simple lien (l'ancien site pouvait être « rétrogradé » via une image ou un lien piégé).
        if ($isFree) {
            return redirect('/utilisateur/abonnement?activer=' . (int) $plan['id']);
        }

        return $this->render($request, 'user.paiement', [
            'planId' => $planId, 'plan' => $plan, 'planPrix' => (float) $plan['prix'], 'isFree' => false,
            'currentPlan' => $this->currentPlan($user->id),
            'activeMoyen' => MoyenPaiement::where('active', 1)->first()?->only(['id', 'nom', 'mode']),
            'activationError' => null,
        ]);
    }

    public function activateFree(Request $request)
    {
        $user = $request->user();
        $plan = DB::table('abonnements')->where('id', (int) $request->input('plan_id'))->first();
        if (! $plan || (float) $plan->prix !== 0.0 || \App\Services\Billing\PlanService::dejaUtilise($user, $plan)) {
            return redirect('/utilisateur/abonnement');
        }

        DB::transaction(function () use ($user, $plan) {
            $end = ! empty($plan->duree_jours) ? now()->addDays((int) $plan->duree_jours) : null;
            DB::table('users')->where('id', $user->id)->update(['plan' => $plan->id, 'plan_end_date' => $end, 'updated_at' => now()]);
            if ($end) {
                \App\Services\Billing\PlanService::noterUtilise((int) $user->id, (int) $plan->id);   // une seule fois par compte (D-145)
            }
            \App\Services\Payment\IntegritePaiements::scellerFormule((int) $user->id);

            $tpl = DB::table('templates')->where('abonnement_id', $plan->id)->orderBy('nb_utilisations')->first();
            if (! $tpl) {
                return;
            }
            $has = DB::table('portfolios')->where('user_id', $user->id)->exists();
            $flag = (int) DB::table('users')->where('id', $user->id)->value('portfolio_deja_cree');
            [$first, $last] = array_pad(explode(' ', trim((string) $user->fullname), 2), 2, '');

            if ($has) {
                DB::table('portfolios')->where('user_id', $user->id)->update(['template_id' => $tpl->id, 'updated_at' => now()]);
                DB::table('templates')->where('id', $tpl->id)->increment('nb_utilisations');
            } elseif (! $flag) {
                DB::table('portfolios')->insert([
                    'user_id' => $user->id, 'template_id' => $tpl->id, 'slug' => 'portfolio-' . $user->id . '-' . time(),
                    'prenom' => mb_substr($first, 0, 100), 'nom' => mb_substr($last, 0, 30), 'titre' => '', 'est_publie' => 0,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('templates')->where('id', $tpl->id)->increment('nb_utilisations');
            }
            DB::table('users')->where('id', $user->id)->update(['portfolio_deja_cree' => 1]);
        });

        return redirect('/utilisateur/dashboard?activated=1&plan=' . urlencode($plan->nom));
    }

    // ───────────── Portfolio / CV ─────────────

    public function portfolio(Request $request, string $slug)
    {
        return $this->itemPage($request, 'portfolio', rawurldecode($slug));
    }

    public function cv(Request $request, string $slug)
    {
        return $this->itemPage($request, 'cv', rawurldecode($slug));
    }

    private function itemPage(Request $request, string $kind, string $slug)
    {
        $isCv = $kind === 'cv';
        $user = $request->user();
        $item = ($isCv ? Cv::where('slug', $slug) : Portfolio::where('slug', $slug))->first();
        $listUrl = $isCv ? '/utilisateur/cv' : '/utilisateur/portfolios';
        if (! $item) {
            return redirect($listUrl);
        }

        $isOwner = (int) $item->user_id === $user->id;
        $collabMods = 0;
        if (! $isOwner) {
            $collab = DB::table('collaborateurs')->where(['item_type' => $kind, 'item_id' => $item->id, 'user_id' => $user->id, 'access_level' => 'edit'])->first();
            if (! $collab) {
                return redirect($listUrl);
            }
            $collabMods = (int) $collab->nb_modifications;
        }

        $plan = app(PlanService::class)->forUser($user);
        $publicUrl = ($isCv ? '/cv/' : '/portfolio/') . $slug;
        $editUrl = $isCv ? '/utilisateur/cv/' . $item->id . '/edit' : '/utilisateur/portfolios?portfolio_id=' . $item->id;

        // Actions « automatiques » (publication incluse dans l'abonnement / premier élément gratuit) :
        // jamais déclenchées par un lien venant d'un autre site (anti-CSRF).
        if ($this->navigationIsSafe($request)) {
            if ($plan->price > 0) {
                if ($isOwner && \App\Services\Billing\Brouillons::horsFormule($user, $isCv ? 'cv' : 'portfolio', (int) $item->id)) {
                    return redirect('/utilisateur/abonnement');
                }
                if ($isOwner) {
                    $item->forceFill(['est_publie' => 1])->save();

                    return redirect($publicUrl);
                }

                return redirect($editUrl);
            }
            if ($isOwner) {
                $count = ($isCv ? Cv::class : Portfolio::class)::where('user_id', $user->id)->count();
                $usedFlag = $isCv ? 'cv_gratuit_utilise' : 'portfolio_gratuit_utilise';
                if ($count <= 1 && (int) $item->est_publie === 0 && ! (int) $user->$usedFlag
                    && Setting::value($isCv ? 'premier_cv_gratuit' : 'premier_portfolio_gratuit') === '1') {
                    $item->forceFill(['est_publie' => 1])->save();
                    $user->forceFill([$usedFlag => 1])->save();

                    return redirect($publicUrl);
                }
            }
        }

        $limit = $isCv ? $plan->cvModificationLimit : $plan->portfolioModificationLimit;
        if ($isOwner) {
            $limitReached = $limit > 0 && (int) $item->nb_modifications >= $limit;
            // D-036 : un modèle changé depuis le paiement se paie à nouveau (même règle que PaymentService::initItem).
            $modeleNonPaye = $isCv && $item->modele_paye_id !== null && (int) $item->modele_paye_id !== (int) $item->template_id;
            $alreadyPaid = (int) $item->est_publie === 1 && ! $limitReached && ! $modeleNonPaye;
        } else {
            $alreadyPaid = ! ($limit > 0 && $collabMods >= $limit);
        }

        $price = $isCv ? $plan->cvCreationPrice : $plan->portfolioCreationPrice;
        $devise = $plan->currency;
        if ($price <= 0) {
            $col = $isCv ? 'prix_creation_cv' : 'prix_creation_portfolio';
            $d = DB::table('abonnements')->where($col, '>', 0)->orderBy($col)->first();
            $price = (float) ($d->$col ?? ($isCv ? 500 : 5000));
            $devise = $d->devise ?? 'XOF';
        }

        $vars = [
            'slug' => $slug, 'alreadyPaid' => $alreadyPaid, 'devise' => $devise,
            'currentPlan' => $this->currentPlan($user->id),
            'activeMoyen' => MoyenPaiement::where('active', 1)->first()?->only(['id', 'nom', 'mode']),
            // D-098 : plan conseillé avant de payer à l'unité. Un souci ici ne doit jamais empêcher de payer.
            'conseil' => $alreadyPaid ? null : rescue(fn () => ConseilAbonnement::pour($user, $kind, $item, (float) $price, (string) $devise,
                $isOwner ? (int) $item->nb_modifications : $collabMods), null),
        ];
        if ($isCv) {
            $vars += ['cvId' => $item->id, 'cvNom' => trim($item->prenom . ' ' . $item->nom), 'cvTitre' => $item->titre_poste, 'isOwnerCv' => $isOwner, 'prixCv' => $price];
        } else {
            $vars += ['portfolio' => $item->getAttributes(), 'portfolioId' => $item->id, 'isOwnerPf' => $isOwner, 'prixPortfolio' => $price];
        }

        return $this->render($request, $isCv ? 'user.payer-cv' : 'user.payer', $vars);
    }

    /** Achat d'un service à l'unité (D-144) : traduction, adaptation ou lettre. */
    public function service(Request $request, string $code)
    {
        $t = Tarifs::un($code);
        abort_if(! $t || Tarifs::SERVICES[$code][1] === null, 404);

        return $this->render($request, 'user.payer-cv', [
            'service' => $t, 'alreadyPaid' => false, 'cvId' => 0, 'slug' => '', 'prixCv' => $t['prix'], 'devise' => $t['devise'], 'isOwnerCv' => true, 'cvTitre' => '', 'cvNom' => $t['nom'], 'contenu' => Tarifs::contenu($t), 'solde' => Tarifs::solde((int) $request->user()->id, $code),
            'retour' => \App\Support\Paiement\RetourPaiement::valider((string) $request->query('retour', '')) ?? ($code === 'lettre' ? '/utilisateur/lettres' : '/utilisateur/cv'),
            'activeMoyen' => MoyenPaiement::where('active', 1)->first()?->only(['id', 'nom', 'mode']),
        ]);
    }

    /** Réponse à la fenêtre de conseil (D-098) : vue, acceptée, ignorée ou fermée. Seulement pour un document de cette personne. */
    public function conseil(Request $request)
    {
        $d = $request->validate(['type' => 'required|in:cv,portfolio', 'id' => 'required|integer|min:1', 'choix' => 'nullable|string|in:' . implode(',', ConseilAbonnement::CHOIX)]);
        $user = $request->user();
        $item = ($d['type'] === 'cv' ? Cv::query() : Portfolio::query())->find((int) $d['id']);
        if (! $item) {
            return response()->json(['success' => false], 404);
        }
        $mods = (int) $item->nb_modifications;
        if ((int) $item->user_id !== (int) $user->id) {
            $collab = DB::table('collaborateurs')->where(['item_type' => $d['type'], 'item_id' => $item->id, 'user_id' => $user->id, 'access_level' => 'edit'])->first();
            if (! $collab) {
                return response()->json(['success' => false], 404);
            }
            $mods = (int) $collab->nb_modifications;
        }
        ConseilAbonnement::noter($user, $d['type'], $item, $d['choix'] ?? null, $mods);

        return response()->json(['success' => true]);
    }

    /**
     * Retour après l'abonnement pris depuis la fenêtre de conseil (D-098) : le document est publié s'il est compris dans le plan,
     * puis la personne retrouve son éditeur, où le résultat du paiement s'affiche. Plan non payé : rien n'est publié.
     */
    public function apresAbonnement(Request $request, string $type, int $id)
    {
        $user = $request->user();
        $isCv = $type === 'cv';
        $item = ($isCv ? Cv::query() : Portfolio::query())->find($id);
        if ($item && (int) $item->user_id === (int) $user->id && $this->navigationIsSafe($request)
            && app(PlanService::class)->forUser($user)->price > 0 && ! \App\Services\Billing\Brouillons::horsFormule($user, $type, $id)) {
            $item->forceFill($isCv ? ['est_publie' => 1, 'modele_paye_id' => $item->template_id] : ['est_publie' => 1])->save();
        }

        return redirect(\App\Support\Paiement\RetourPaiement::parDefaut($type, $item ? $id : null));
    }

    // ───────────── Fin du paiement (adresse de retour donnée à Moneroo, D-059) ─────────────

    /**
     * /utilisateur/paiement/fin/{fenetre|onglet}?paymentId=… : aucune décision ici (le statut de l'adresse est ignoré).
     * Onglet (téléphone) : renvoi vers la page de paiement, qui vérifie auprès du serveur puis ramène le client à sa page d'origine.
     * Fenêtre (ordinateur) : petite page qui prévient la page de paiement restée ouverte, puis se ferme.
     */
    public function fin(Request $request, string $mode)
    {
        $ref = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($request->query('paymentId') ?? $request->query('monerooPaymentId') ?? $request->query('payment_id') ?? ''));
        $ref = substr((string) $ref, 0, 191);
        $page = $ref !== '' ? $this->pagePaiement($request->user()->id, $ref) : null;
        if ($page === null) {   // référence inconnue ou d'un autre compte : renvoi neutre, sans rien répéter
            return redirect('/utilisateur/transactions');
        }
        if ($mode !== 'fenetre') {
            return redirect($page . (str_contains($page, '?') ? '&' : '?') . 'payment_return=1&paymentId=' . rawurlencode($ref));
        }

        return response()->view('user.paiement-fin', ['ref' => $ref, 'pageUrl' => $page])->header('Cache-Control', 'no-store');
    }

    /** Retour vers l'application installée (D-071) : page publique et neutre ; seule une personne connectée obtient sa page de paiement. */
    public function retourApplication(Request $request)
    {
        $ref = substr((string) preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($request->query('paymentId') ?? $request->query('monerooPaymentId') ?? '')), 0, 191);
        $page = $ref !== '' && $request->user() ? $this->pagePaiement((int) $request->user()->id, $ref) : null;

        return response()->view('user.paiement-retour-app', [
            'suite' => $page ? $page . '?payment_return=1&paymentId=' . rawurlencode($ref) : '/utilisateur/dashboard?source=application',
        ])->header('Cache-Control', 'no-store');
    }

    /** Page de paiement d'origine d'une référence appartenant au client (abonnement, CV ou portfolio). */
    private function pagePaiement(int $userId, string $ref): ?string
    {
        $ab = DB::table('paiements')->where(['user_id' => $userId, 'reference' => $ref])->value('abonnement_id');
        if ($ab) {
            return '/utilisateur/paiement/' . (int) $ab;
        }
        $service = DB::table('paiement_cv')->where('user_id', $userId)->where(fn ($q) => $q->where('moneroo_payment_id', $ref)->orWhere('reference', $ref))->first();
        if ($service->service ?? null) {
            return '/utilisateur/service/' . $service->service;
        }
        foreach (['paiement_cv' => ['cv_slug', '/utilisateur/payer_cv/'], 'paiement' => ['portfolio_slug', '/utilisateur/payer/']] as $t => [$col, $prefix]) {
            $slug = DB::table($t)->where('user_id', $userId)->where(fn ($q) => $q->where('moneroo_payment_id', $ref)->orWhere('reference', $ref))->value($col);
            if ($slug) {
                return $prefix . rawurlencode((string) $slug);
            }
        }

        return null;
    }

    // ───────────── Communs ─────────────

    private function render(Request $request, string $view, array $vars)
    {
        $user = $request->user();
        $shell = $this->shell($user);
        [$first, $last] = array_pad(explode(' ', trim((string) $user->fullname), 2), 2, '');
        $initials = strtoupper(mb_substr($first, 0, 1) . ($last !== '' ? mb_substr($last, 0, 1) : mb_substr($first, 1, 1))) ?: strtoupper(mb_substr((string) $user->fullname, 0, 2));

        $ref = trim((string) ($request->query('monerooPaymentId') ?? $request->query('paymentId') ?? $request->query('payment_id') ?? ''));
        $paymentReturn = $request->query('payment_return') === '1' || $request->routeIs('*.retour') || $ref !== '';

        return response()->view($view, $vars + [
            'fullName' => (string) $user->fullname, 'firstName' => $first, 'lastName' => $last, 'email' => $user->email,
            'phone' => (string) $user->phone, 'country' => (string) $user->country, 'avatar' => (string) $user->avatar_url, 'initials' => $initials,
            'nb_notifs_unread' => $shell['nb_notifs_unread'], 'nb_support_unread' => $shell['nb_support_unread'],
            'total_notif' => $shell['nb_notifs_unread'] + $shell['nb_support_unread'],
            'paymentReturn' => $paymentReturn, 'transactionRef' => preg_replace('/[^A-Za-z0-9_\-]/', '', $ref),
            'directPaymentStatus' => (string) ($request->query('paymentStatus') ?? $request->query('payment_status') ?? ''),
        ]);
    }

    private function currentPlan(int $userId): ?array
    {
        $r = DB::table('users as u')->leftJoin('abonnements as a', 'a.id', '=', 'u.plan')->where('u.id', $userId)->first(['u.plan', 'u.plan_end_date', 'a.nom']);

        return $r ? (array) $r : null;
    }

    /** Navigation légitime : directe, ou depuis notre propre site (en-têtes Fetch Metadata / Referer). */
    private function navigationIsSafe(Request $request): bool
    {
        $site = $request->headers->get('Sec-Fetch-Site');
        if ($site !== null) {
            return in_array($site, ['same-origin', 'same-site', 'none'], true);
        }
        $ref = $request->headers->get('referer');

        return $ref === null || $ref === '' || parse_url($ref, PHP_URL_HOST) === $request->getHost();
    }
}
