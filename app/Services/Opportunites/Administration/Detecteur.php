<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Administration;

use App\Services\Opportunites\Budget\Budget;
use App\Services\Opportunites\Budget\ComptesCles;
use App\Services\Opportunites\Relation\Alertes;
use App\Services\Opportunites\WhatsApp\WhatsApp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Onglet « Détecteur » de /admin/offres-emploi (§ 14.1) : tableau de bord du jour, offres à vérifier (dépôts des recruteurs,
 * offres WhatsApp au pays deviné, anti-arnaque entre 40 et 59), WhatsApp de l'administrateur (passerelle, état, secrets en
 * écriture seule, expéditeurs autorisés, journal des messages). Aucun secret ni numéro en clair n'est renvoyé.
 */
final class Detecteur
{
    public static function donnees(): array
    {
        $jour = date('Y-m-d');
        $t = fn (string $table) => Schema::hasTable($table);
        $tableau = [
            'chasses_jour' => $t('chasses') ? DB::table('chasses')->where('created_at', '>=', $jour)->count() : 0,
            'offres_nouvelles_jour' => DB::table('job_offers')->where('created_at', '>=', $jour)->count(),
            'alertes_jour' => $t('alertes_envoyees') ? DB::table('alertes_envoyees')->where('created_at', '>=', $jour)->count() : 0,
            'depots_jour' => $t('depots_offres') ? DB::table('depots_offres')->where('created_at', '>=', $jour)->count() : 0,
            'a_verifier' => DB::table('job_offers')->where('statut', 'a_verifier')->count(),
            'serp_jour' => self::compteur(Budget::SERP),
            'ia_jour' => self::compteur(Budget::IA),
            'recherches' => $t('recherches_historique') ? DB::table('recherches_historique')->where('created_at', '>=', now()->subDays(7))
                ->selectRaw('requete_norm as requete, pays, COUNT(*) as n')->groupBy('requete_norm', 'pays')->orderByDesc('n')->limit(10)->get()->all() : [],
        ];
        $aVerifier = DB::table('job_offers')->where('statut', 'a_verifier')->orderByDesc('id')->limit(50)
            ->get(['id', 'titre', 'employeur', 'lieu', 'pays', 'canal', 'fiabilite_arnaque', 'description', 'lien_source', 'contact_email', 'contact_tel', 'created_at'])
            ->map(fn ($o) => ['id' => (int) $o->id, 'titre' => $o->titre, 'employeur' => $o->employeur, 'lieu' => $o->lieu, 'pays' => $o->pays, 'canal' => $o->canal,
                'arnaque' => $o->fiabilite_arnaque !== null ? (int) $o->fiabilite_arnaque : null, 'extrait' => mb_substr((string) $o->description, 0, 4000),
                'contact' => trim($o->contact_email . ' ' . $o->contact_tel), 'liens' => \App\Services\Opportunites\Relation\LiensSuspects::lire((string) $o->description, (string) $o->lien_source), 'le' => $o->created_at])->all();

        return ['tableau' => $tableau, 'a_verifier' => $aVerifier, 'recruteurs' => \App\Services\Seo\OffrePublique::aDecider(), 'whatsapp' => self::whatsapp()];
    }

    private static function compteur(string $fournisseur): int
    {
        try {
            return ComptesCles::totalDuJour($fournisseur);
        } catch (\Throwable) {
            return 0;
        }
    }

    public static function whatsapp(): array
    {
        if (! WhatsApp::pret()) {
            return ['pret' => false];
        }
        $e = WhatsApp::etat();

        return ['pret' => true, 'passerelle' => $e->passerelle, 'etat' => $e->etat, 'numero' => $e->numero_masque, 'lie_le' => $e->lie_le,
            'dernier_battement' => $e->dernier_battement, 'dernier_message_le' => $e->dernier_message_le, 'erreur' => $e->erreur,
            'qr' => $e->etat === 'qr' && $e->qr_expire_le && strtotime((string) $e->qr_expire_le) > time() ? $e->qr_courant : null,
            'secrets' => array_combine(WhatsApp::SECRETS, array_map(fn ($n) => WhatsApp::secretDefini($n), WhatsApp::SECRETS)),
            'webhook' => url('/webhooks/whatsapp'),
            'expediteurs' => DB::table('whatsapp_expediteurs')->orderBy('id')->get(['id', 'numero_masque', 'libelle', 'actif'])->all(),
            'messages' => DB::table('whatsapp_messages')->orderByDesc('id')->limit(30)
                ->get(['id', 'type', 'statut', 'motif', 'offres_creees', 'offres_fusionnees', 'offres_a_verifier', 'recu_le'])->all()];
    }

    /** Publier ou rejeter une offre à vérifier. */
    public static function decider(int $id, bool $publier): bool
    {
        $fait = DB::table('job_offers')->where(['id' => $id, 'statut' => 'a_verifier'])->update(['statut' => $publier ? 'actif' : 'rejete', 'updated_at' => now()]) === 1;
        if ($fait && Schema::hasTable('depots_offres')) {
            DB::table('depots_offres')->where(['offre_id' => $id, 'statut' => 'a_verifier'])->update(['statut' => $publier ? 'publie' : 'rejete']);
        }
        if ($fait && $publier) {
            Alertes::planifier([$id]);
        }

        return $fait;
    }
}
