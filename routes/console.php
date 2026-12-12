<?php

use Illuminate\Support\Facades\Schedule;

/*
 | Tâches planifiées. Une seule entrée cron suffit sur le serveur :
 |   * * * * *  php /chemin/vers/portfoliohub-laravel/artisan schedule:run >> /dev/null 2>&1
 */
Schedule::command('ph:cron-cv-relance')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('ph:cron-portfolio-relance')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('ph:cron-job-import')->hourly()->withoutOverlapping()->onOneServer();
