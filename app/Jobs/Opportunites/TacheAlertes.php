<?php

declare(strict_types=1);

namespace App\Jobs\Opportunites;

use App\Services\Opportunites\Relation\Alertes;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Alertes des nouvelles offres (§ 12.1) : reçoit les ids des offres nouvelles d'une chasse, d'un dépôt de recruteur
 * ou d'un message WhatsApp, et alerte les profils qui correspondent. Aucun appel externe de recherche.
 */
final class TacheAlertes implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 50;

    /** @param list<int> $offreIds */
    public function __construct(public array $offreIds)
    {
    }

    public function handle(): void
    {
        Alertes::pourOffres($this->offreIds);
    }
}
