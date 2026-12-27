<?php
/** D-112 — Heure du Bénin à l'affichage. Chargé par run.php. */

use App\Services\Commande\Chiffres;
use App\Support\Heure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('D-112 : heure du Bénin partout, dates enregistrées inchangées', function () {
    eq(config('app.timezone'), 'UTC', 'le site enregistre toujours en heure universelle');
    eq(Heure::date('d/m/Y à H:i', '2026-12-27 19:28:00'), '27/12/2026 à 20:28', 'une heure de plus que la date enregistrée');
    eq(Heure::date('d/m/Y H:i', '2026-07-10 23:30:00'), '11/07/2026 00:30', 'après minuit au Bénin : le bon jour, été comme hiver');
    eq(Heure::date('d/m/Y', '2026-12-27'), '27/12/2026', 'date sans heure : jour inchangé');
    eq(Heure::date('H:i', new DateTimeImmutable('2026-12-27 10:00:00+02:00')), '09:00', 'objet date accepté');
    $t = gmmktime(23, 30, 0, 12, 26, 2026);   // 27/12 à 0 h 30 au Bénin
    eq(gmdate('Y-m-d H:i', Heure::temps('midnight', $t)), '2026-12-26 23:00', 'minuit du Bénin = 23 h universelles');
    eq(gmdate('Y-m-d H:i', Heure::temps('first day of next month midnight', $t)), '2026-12-31 23:00', 'début du mois suivant');

    // horloge de la base (alwaysdata : heure de Paris)
    $hiver = gmmktime(12, 0, 0, 12, 27, 2026);
    $ete = gmmktime(12, 0, 0, 7, 10, 2026);
    eq([Heure::zone(3600, $hiver)->getName(), Heure::zone(7201, $ete)->getName()], ['Europe/Paris', 'Europe/Paris'], 'base à l\'heure de Paris reconnue, été et hiver');
    eq([Heure::zone(3600, $ete)->getName(), Heure::zone(0, $hiver)->getName(), Heure::zone(-19800, $hiver)->getName()], ['+01:00', '+00:00', '-05:30'], 'autre horloge : écart mesuré');
    eq(Heure::base('2026-12-27 10:00:00'), gmmktime(10, 0, 0, 12, 27, 2026), 'base de test : heure universelle');
    eq([Heure::base(null), Heure::base(''), Heure::base('n\'importe quoi')], [0, 0, 0], 'date vide ou illisible : zéro, jamais une erreur');

    // anciens paiements : écart retrouvé grâce à l'heure donnée par Moneroo
    $i = static fn (string $cree, ?string $initie, string $paye) => Heure::date('d/m/Y H:i', \App\Support\Paiement\PaiementAffichage::instant(['created_at' => $cree, 'initie_le' => $initie], $paye));
    eq($i('2026-10-08 21:24:40', '2026-10-08 19:24:40', '2026-10-08 21:26:00'), '08/10/2026 20:26', 'ancien paiement d\'été : deux heures retirées');
    eq($i('2026-11-15 23:45:10', '2026-11-15 22:45:10', '2026-11-15 23:46:08'), '15/11/2026 23:46', 'ancien paiement d\'hiver : une heure retirée');
    eq($i('2026-11-12 00:45:39', '2026-11-12 00:45:39', '2026-11-12 00:46:00'), '12/11/2026 01:46', 'ancien paiement déjà juste : inchangé');
    eq([$i('2026-12-27 19:19:05', '2026-12-27 17:19:05', '2026-12-27 19:19:46'), $i('2026-10-08 21:24:40', null, '2026-10-08 21:26:00')], ['27/12/2026 20:19', '08/10/2026 22:26'], 'paiement récent, ou sans heure de Moneroo : aucune correction');

    // périodes du centre de commandement
    $p = Chiffres::periode('jour');
    eq([Heure::date('H:i', $p['du']), Heure::date('H:i', $p['au']), $p['au'] - $p['du']], ['00:00', '00:00', 86400], 'aujourd\'hui : de minuit à minuit au Bénin');
    $p = Chiffres::periode('dates', '2026-12-20', '2026-12-10');
    eq([$p['nom'], gmdate('Y-m-d H:i', $p['du'])], ['du 10/12/2026 au 20/12/2026', '2026-12-09 23:00'], 'dates choisies : jours du Bénin');
    $p = Chiffres::periode('12m');
    eq(Heure::date('d H:i', $p['du']), '01 00:00', '12 mois : commence le premier du mois');
    $creee = ! Schema::hasTable('users');
    $complete = $creee || Schema::hasColumns('users', ['role', 'plan', 'plan_end_date', 'is_guest', 'created_at']);
    if (! $complete) {   // table réduite laissée par un autre groupe : mise de côté le temps du contrôle
        Schema::rename('users', 'users_avant_d112');
        $creee = true;
    }
    if ($creee) {
        Schema::create('users', function ($t) { $t->id(); $t->string('fullname')->nullable(); $t->string('email')->nullable(); $t->integer('role')->default(1); $t->integer('plan')->nullable(); $t->dateTime('plan_end_date')->nullable(); $t->integer('is_guest')->default(0); $t->timestamps(); });
    }
    try {
        $avant = Chiffres::calculer(Chiffres::periode('dates', '2026-11-05', '2026-11-05'), 'live');
        DB::table('users')->insert(['fullname' => 'Heure', 'email' => 'heure-d112@example.test', 'role' => 1, 'created_at' => '2026-11-04 23:30:00', 'updated_at' => '2026-11-04 23:30:00']);
        $c = Chiffres::calculer(Chiffres::periode('dates', '2026-11-05', '2026-11-05'), 'live');
        eq($c['courbes']['inscriptions']['total'] - $avant['courbes']['inscriptions']['total'], 1, 'inscription à 0 h 30 au Bénin : comptée le bon jour');
        eq([count($c['libelles']), $c['libelles'][0], $c['courbes']['inscriptions']['valeurs'][0]], [24, '00 h', 1], '… dans la première heure du jour');
        $m = Chiffres::calculer(Chiffres::periode('dates', '2026-01-01', '2026-11-30'), 'live');
        eq([$m['libelles'][0], end($m['libelles']), count($m['libelles'])], ['01/2026', '11/2026', 11], 'courbe par mois : chaque mois une seule fois');
    } finally {
        $creee ? Schema::drop('users') : DB::table('users')->where('email', 'heure-d112@example.test')->delete();
        if (! $complete) {
            Schema::rename('users_avant_d112', 'users');
        }
    }

    // plus aucune heure montrée sans passer par Heure
    $oublis = [];
    foreach (['app', 'resources/views'] as $d) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path($d), FilesystemIterator::SKIP_DOTS)) as $f) {
            if ($f->getExtension() === 'php' && preg_match('/(?<![\w:>$])date\(\'d\/m[^\']*H:i|->format\(\'d\/m[^\']*H:i/', (string) file_get_contents((string) $f)) === 1) {
                $oublis[] = $f->getFilename();
            }
        }
    }
    eq($oublis, [], 'aucune date avec heure affichée en heure universelle');
});
