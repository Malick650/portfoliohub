<?php

/** D-152 : chaque administrateur ne reçoit que les alertes cochées pour lui, et jamais celles d'une section fermée. */

use App\Models\User;
use App\Support\Admin\Droits;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Alertes des administrateurs, une par une (D-152)', function () use ($root) {
    $avant = config('database.default');
    config(['database.connections.d152' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'd152', 'cache.default' => 'array']);
    DB::purge('d152');
    Droits::oublier();
    try {
        Schema::create('users', function ($t) { $t->increments('id'); $t->string('email')->nullable(); $t->string('fullname')->nullable(); $t->integer('role'); $t->integer('super_admin')->default(0); $t->integer('is_active')->default(1); $t->integer('is_blocked')->default(0); $t->integer('is_guest')->default(0); });
        Schema::create('admin_permissions', function ($t) { $t->integer('admin_id'); $t->string('permission'); });
        Schema::create('settings', function ($t) { $t->string('setting_key')->primary(); $t->text('setting_value')->nullable(); $t->timestamps(); });
        Schema::create('support_messages', function ($t) { $t->increments('id'); $t->integer('user_id'); $t->string('sender'); $t->integer('is_read')->default(0); });
        Schema::create('admin_payment_notifications', function ($t) { $t->increments('id'); $t->integer('is_read')->default(0); });
        foreach ([1 => [0, 1], 2 => [0, 0], 3 => [0, 0], 4 => [1, 0]] as $id => [$role, $super]) { DB::table('users')->insert(['id' => $id, 'email' => "u$id@essai.test", 'fullname' => "U$id", 'role' => $role, 'super_admin' => $super]); }
        DB::table('support_messages')->insert(['user_id' => 4, 'sender' => 'user']);
        DB::table('admin_payment_notifications')->insert(['is_read' => 0]);
        $u = static fn (int $i) => User::find($i);
        Droits::enregistrer(2, ['support']);
        Droits::enregistrer(3, ['payment-history']);

        eq(Droits::alertes($u(2)), ['support', 'support_mail'], 'rien de choisi : les alertes de ses sections seulement');
        eq(Droits::alertes($u(4)), [], 'un utilisateur ne reçoit aucune alerte d’administration');
        eq(count(Droits::alertes($u(1))), count(Droits::ALERTES), 'super administrateur : toutes, tant qu’il n’a rien décoché');
        eq(Droits::destinataires('support_mail')->pluck('id')->all(), [2], 'e-mail du support : la personne chargée du support, pas les autres');

        Droits::enregistrerAlertes(2, ['support', 'paiements', 'securite', 'inventee', ['x']]);
        eq(Droits::alertes($u(2)), ['support'], 'contournement : alerte d’une section fermée ou inventée, jamais envoyée');
        eq(Droits::destinataires('support_mail')->pluck('id')->all(), [1], 'e-mail décoché : le super administrateur prend le relais, aucun message perdu');
        eq(Droits::destinataires('paiements')->pluck('id')->all(), [1, 3], 'paiements : seulement ceux qui ont la section');
        Droits::enregistrer(4, ['offres-emploi']);
        DB::table('settings')->insert(['setting_key' => 'admin_alertes_1', 'setting_value' => '["paiements"]']);
        ok(Droits::alerte('offres_mail', $u(1)) && ! Droits::alerte('securite', $u(1)), 'choix fait avant les alertes d’offres (D-185) : elles s’ajoutent, le reste ne change pas');
        Droits::enregistrerAlertes(1, ['paiements']);
        ok(! Droits::alerte('offres_mail', $u(1)), 'e-mail des offres décoché : respecté');
        DB::table('admin_permissions')->where('admin_id', 4)->delete();
        Droits::enregistrerAlertes(1, []);
        eq(Droits::destinataires('support_mail')->count() + Droits::destinataires('securite_mail')->count(), 0, 'tout décoché : plus aucun e-mail, même pour le super administrateur');
        DB::table('users')->where('id', 3)->update(['is_blocked' => 1]);
        eq(Droits::destinataires('paiements')->count(), 0, 'compte bloqué : plus aucune alerte');

        $etat = (new ReflectionMethod(App\Services\PushService::class, 'etat'));
        eq(array_keys($etat->invoke(null, $u(2))['ev']), ['support'], 'téléphone : seule l’alerte cochée est regardée');
        Droits::enregistrer(2, ['settings']);
        eq(array_keys($etat->invoke(null, $u(2))['ev']), [], 'section retirée : les alertes s’arrêtent tout de suite');

        $essai = static function (string $section, int $i) use ($u): int {
            $q = Illuminate\Http\Request::create('/api/admin/notifications/count');
            $q->setUserResolver(fn () => $u($i));
            try {
                return (new App\Http\Middleware\EnsureAdminPermission)->handle($q, fn () => response('ouvert'), $section)->getStatusCode();
            } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
                return $e->getStatusCode();
            }
        };
        eq([$essai('dashboard|support|payment-history', 2), $essai('dashboard|support|payment-history', 3)], [403, 200], 'page des notifications : une des trois sections suffit, aucune = refusé');
        $tb = (string) file_get_contents("$root/app/Legacy/admin_dashboard.php");
        ok(str_contains($tb, "json_encode(adminCan('payment-history') ? \$modeStats") && ! str_contains($tb, 'REV_TOTAL_ALL'), 'tableau de bord : aucun montant dans la page sans le droit');
    } finally {
        config(['database.default' => $avant]);
        Droits::oublier();
    }
});
