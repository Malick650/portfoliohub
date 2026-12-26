<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\KeyManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Données minimales indispensables au fonctionnement du site.
 * 100 % idempotent : chaque bloc n'insère que ce qui manque (jamais de remplacement).
 */
class EssentialDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->settings();
        $this->plans();
        $this->portfolioTemplates();
        $this->cvTemplates();
        $this->paymentMethods();
        $this->admin();
    }

    private function settings(): void
    {
        $defaults = [
            'app_name' => config('portfoliohub.name'),
            'app_tagline' => config('portfoliohub.tagline'),
            'maintenance_mode' => '0',
            'premier_cv_gratuit' => '1',
            'premier_portfolio_gratuit' => '1',
        ];

        foreach ($defaults as $key => $value) {
            DB::table('settings')->insertOrIgnore([
                'setting_key' => $key,
                'setting_value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function plans(): void
    {
        $plans = [
            [1, 'BASIC', "Portfolios limités;\nCV limités;\nDeux modèles pour CV et portfolio;\nSupport prioritaire", 0, 0, 1, 8000, 1000, 1, 3],
            [2, 'STANDARD', "Plus de portfolios;\nPlus de CV;\nPlus de modèles;\nAnalytics avancés;\nSupport prioritaire", 10000, 30, 2, 8000, 1000, 2, 0],
            [3, 'PREMIUM', "Portfolios massifs;\nCV massifs;\nTous les modèles;\nAnalytics avancés;\nSupport prioritaire", 20000, 30, 8, 8000, 1000, 30, 0],
        ];

        foreach ($plans as [$id, $nom, $desc, $prix, $jours, $pmax, $pp, $pc, $cvmax, $tent]) {
            DB::table('abonnements')->insertOrIgnore([
                'id' => $id, 'nom' => $nom, 'description' => $desc, 'prix' => $prix, 'devise' => 'XOF',
                'duree_jours' => $jours, 'nombre_portfolios_max' => $pmax,
                'prix_creation_portfolio' => $pp, 'prix_creation_cv' => $pc,
                'nombre_cv_max' => $cvmax, 'nb_tentatives_modification' => $tent,
            ]);
        }
    }

    private function portfolioTemplates(): void
    {
        // [id, nom, fichier] — rattachés au plan 1 (BASIC) comme en production.
        $templates = [
            [7, 'ras', 'ras'], [8, 'solo', 'solo'], [9, 'side', 'side'], [10, 'clair', 'clair'],
            [11, 'marron', 'marron'], [12, 'Nova', 'nova'], [15, 'Dorée', 'doree'],
            [16, 'Lima', 'lima'], [17, 'mack', 'mack'],
        ];

        foreach ($templates as [$id, $nom, $file]) {
            DB::table('templates')->insertOrIgnore([
                'id' => $id, 'nom' => $nom, 'file_path' => "pages/utilisateur/templates/$file.php",
                'abonnement_id' => 1, 'nb_utilisations' => 0, 'is_active' => 1,
            ]);
        }
    }

    private function cvTemplates(): void
    {
        $cv = [
            [1, 'CV Moderne', 'cvmoderne', 'Design épuré avec couleurs modernes et mise en page créative'],
            [2, 'CV Classique', 'cvclassique', 'Présentation professionnelle traditionnelle, sobre et efficace'],
            [3, 'CV Teal', 'cvteal', 'Sidebar turquoise et design professionnel.'],
            [4, 'CV Navy', 'cvnavy', 'En-tête bleu marine, style finance et administration.'],
            [5, 'CV Gris', 'cvgray', 'Sidebar grise, style minimaliste et sobre.'],
            [6, 'CV Orange', 'cvorange', 'Accents orange, profils créatifs et commerciaux.'],
            [7, 'CV Rouge', 'cvrouge', 'Grand en-tête rouge, impactant.'],
            [8, 'CV Vert', 'cvgreen', 'Géométrique vert moderne.'],
            [9, 'CV Deux Colonnes', 'cvtwocol', 'Deux colonnes avec en-tête teal, toutes professions.'],
        ];

        foreach ($cv as [$id, $nom, $slug, $desc]) {
            DB::table('cv_templates')->insertOrIgnore([
                'id' => $id, 'nom' => $nom, 'slug' => $slug, 'file_path' => "pages/utilisateur/cvtemplates/$slug.php",
                'description' => $desc, 'is_active' => 1, 'abonnement_id' => 1,
            ]);
        }
    }

    /**
     * Clés API de paiement : lues dans .env, stockées chiffrées. Jamais en dur dans le code.
     *  - table vide            : la ligne MONEROO est créée ;
     *  - ligne déjà présente   : seules les clés vides ou illisibles sont complétées (une clé qui fonctionne n'est jamais écrasée).
     */
    private function paymentMethods(): void
    {
        $r = (new KeyManager())->applyEnvKeys(false);

        if ($r['action'] === 'rien à faire' && ! DB::table('moyens_paiements')->exists()) {
            Log::warning('[seed] moyens_paiements vide et aucune clé MONEROO_* dans .env : renseignez-les dans .env (puis « php artisan ph:keys --apply ») ou depuis l’admin.');
        }
    }

    private function admin(): void
    {
        if (User::where('role', User::ROLE_ADMIN)->exists()) {
            return;
        }

        $email = config('portfoliohub.admin.email');
        $password = config('portfoliohub.admin.password');

        if (! $email || ! $password) {
            Log::warning('[seed] Aucun administrateur : définissez ADMIN_EMAIL et ADMIN_PASSWORD dans .env puis lancez « php artisan ph:heal ».');

            return;
        }

        $user = new User([
            'fullname' => config('portfoliohub.admin.fullname'),
            'email' => strtolower($email),
            'username' => 'admin_' . substr(bin2hex(random_bytes(4)), 0, 6),
            'password' => $password,
            'auth_method' => 'form',
            'plan' => 3,
        ]);
        $user->role = User::ROLE_ADMIN;
        $user->is_active = true;
        $user->is_blocked = false;
        $user->email_verified_at = now();
        $user->save();
        \App\Services\Payment\IntegritePaiements::scellerFormule((int) $user->id);
    }
}
