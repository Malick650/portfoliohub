<?php

use Illuminate\Support\Facades\Schedule;

/*
 | Tâches planifiées. Une seule entrée cron suffit sur le serveur :
 |   * * * * *  php /chemin/vers/portfoliohub-laravel/artisan schedule:run >> /dev/null 2>&1
 */
Schedule::command('ph:cron-cv-relance')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('ph:cron-portfolio-relance')->hourly()->withoutOverlapping()->onOneServer();
// Fin d'abonnement, paiement abandonné, proposition de formule (D-143)
Schedule::command('ph:abonnements-relance')->hourlyAt(20)->withoutOverlapping()->onOneServer();
// « Quelqu'un aime votre portfolio » : regroupé, un par jour au plus (D-183)
Schedule::call(fn () => \App\Services\CourrielJaime::envoyer())->name('courriel-jaime')->everyTenMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('ph:cron-job-import')->hourly()->withoutOverlapping()->onOneServer();
// D-059 : re-vérifie auprès de Moneroo, toutes les 5 minutes, les paiements restés en attente (client parti, webhook perdu), sans double activation.
Schedule::command('ph:paiements-relance')->everyFiveMinutes()->withoutOverlapping()->onOneServer();

/*
 | Détecteur d'opportunités (spécification § 13.3). Les chasses partent d'une recherche d'un utilisateur inscrit,
 | plus la recherche du soir des abonnés (opportunites:veille). Toujours dans la limite d'appels du plan.
 | File en base de données (table jobs) : n'importe quel serveur peut la traiter, ce qui prépare l'arrivée de répartiteurs de charge.
 */
Schedule::command('queue:work database --queue=opportunites --stop-when-empty --max-time=55 --tries=2 --timeout=50')
    ->everyMinute()->withoutOverlapping(2)->runInBackground();
Schedule::command('opportunites:apprendre')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('opportunites:expirer')->dailyAt('03:00')->withoutOverlapping()->onOneServer();
// Recherche du soir pour les abonnés (seule recherche lancée sans clic), avec les appels du jour non utilisés
Schedule::command('opportunites:veille')->dailyAt('23:00')->withoutOverlapping()->onOneServer();

\Illuminate\Support\Facades\Schedule::call(fn () => \App\Services\PushService::balayer())->name('push-balayage')->withoutOverlapping()->everyMinute();
// Alertes graves envoyées aux administrateurs, adresses hostiles bloquées une heure (D-096)
Schedule::call(fn () => \App\Services\Commande\Garde::passer())->name('garde')->withoutOverlapping()->everyFiveMinutes();
// Bing et Copilot prévenus chaque jour des pages publiques nouvelles ou modifiées (D-116)
Schedule::call(fn () => rescue(fn () => \App\Services\Seo\IndexNow::envoyer(), null, false))->name('indexnow')->withoutOverlapping()->dailyAt('05:00');
// Taux officiel du jour, seulement si la devise d'affichage en a besoin (D-103)
Schedule::call(fn () => \App\Support\Paiement\TauxChange::duJour())->name('taux-change')->withoutOverlapping()->cron('0 7,12,17,21 * * *');   // la Banque centrale publie vers 16 h les jours ouvrés
// Signe de vie de la tâche planifiée, montré dans le centre de commandement (D-095)
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::forever('ph:cron:vu', time()))->name('signe-de-vie')->everyMinute();
// Entrées périmées du cache en fichiers : retirées chaque nuit, l'espace disque reste stable (D-172)
Schedule::call(fn () => \App\Support\MenageCache::passer())->name('menage-cache')->withoutOverlapping()->dailyAt('04:10');
