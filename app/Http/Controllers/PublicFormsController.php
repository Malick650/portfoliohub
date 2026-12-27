<?php

namespace App\Http\Controllers;

use App\Mail\PortfolioVisitorMail;
use App\Models\Portfolio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Formulaires publics des portfolios (contact, newsletter) : limitation de débit, validation stricte, aucun HTML non échappé. */
class PublicFormsController extends Controller
{
    public function contact(Request $request)
    {
        $d = $request->json()->all() ?: $request->all();
        $nom = $this->clean($d['nom'] ?? '', 100);
        $email = trim((string) ($d['email'] ?? ''));
        $tel = $this->clean($d['telephone'] ?? '', 30);
        $service = $this->clean($d['service'] ?? '', 100);
        $message = trim(mb_substr((string) ($d['message'] ?? ''), 0, 3000));

        $errors = [];
        if (mb_strlen($nom) < 2) {
            $errors[] = 'Nom invalide.';
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191) {
            $errors[] = 'Email invalide.';
        }
        if (mb_strlen($message) < 5) {
            $errors[] = 'Message trop court.';
        }
        if ($errors) {
            return response()->json(['success' => false, 'message' => implode(' ', $errors)], 422);
        }

        $target = $this->target((string) ($d['slug'] ?? ''));
        if (! $target) {
            return response()->json(['success' => false, 'message' => 'Portfolio introuvable.'], 404);
        }

        return $this->deliver($target, new PortfolioVisitorMail('contact', ['Nom' => $nom, 'Email' => $email, 'Téléphone' => $tel, 'Service' => $service === 'Choisir un service' ? '' : $service, 'Message' => $message, 'Reçu le' => \App\Support\Heure::date('d/m/Y à H:i')], $email, $nom));
    }

    public function newsletter(Request $request)
    {
        $d = $request->json()->all() ?: $request->all();
        $email = trim((string) ($d['subscriber_email'] ?? ''));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191) {
            return response()->json(['success' => false, 'message' => 'Email invalide.'], 422);
        }
        $target = $this->target((string) ($d['slug'] ?? ''));
        if (! $target) {
            return response()->json(['success' => false, 'message' => 'Portfolio introuvable.'], 404);
        }

        return $this->deliver($target, new PortfolioVisitorMail('newsletter', ['Email de l’abonné' => $email, 'Reçu le' => \App\Support\Heure::date('d/m/Y à H:i')], $email, $email));
    }

    /** @return object{id:int,owner_email:string,owner_name:string}|null */
    private function target(string $slug): ?object
    {
        if (! preg_match('/^[A-Za-z0-9_\-]{1,120}$/', $slug)) {
            return null;
        }

        // Seuls les portfolios publiés et non désactivés reçoivent des messages.
        return DB::table('portfolios as p')->join('users as u', 'u.id', '=', 'p.user_id')
            ->where('p.slug', $slug)->where('p.est_publie', 1)->where('p.desactive_admin', 0)->where('u.is_active', 1)->where('u.is_blocked', 0)
            ->first(['p.id', 'u.email as owner_email', 'u.fullname as owner_name']);
    }

    private function deliver(object $target, PortfolioVisitorMail $mail)
    {
        // Plafond par portfolio : 30 messages par jour (anti-bombardement de la boîte du propriétaire).
        $key = 'ph.pubform.' . $target->id . '.' . now()->format('Ymd');
        Cache::add($key, 0, 86400);
        if ((int) Cache::increment($key) > 30) {
            return response()->json(['success' => false, 'message' => 'Trop de messages pour ce portfolio aujourd’hui. Réessayez demain.'], 429);
        }

        try {
            Mail::to($target->owner_email, $target->owner_name)->send($mail);
        } catch (Throwable $e) {
            Log::error('[public-form] ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => 'Envoi impossible pour le moment. Réessayez plus tard.'], 500);
        }

        return response()->json(['success' => true, 'message' => 'Message envoyé.']);
    }

    private function clean(mixed $v, int $max): string
    {
        return mb_substr(trim(preg_replace('/[\r\n\t]+/', ' ', (string) $v)), 0, $max);
    }
}
