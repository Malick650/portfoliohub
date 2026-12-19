<?php

declare(strict_types=1);

namespace App\Jobs\Opportunites;

use App\Services\Opportunites\WhatsApp\LectureMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/** Lecture d'un message transféré au WhatsApp de l'administrateur (§ 12.3) ; 3 essais espacés de 1, 5 et 15 minutes. */
final class TacheMessageWhatsApp implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 50;

    /** @var list<int> */
    public array $backoff = [60, 300, 900];

    public function __construct(public int $messageId)
    {
    }

    public function handle(): void
    {
        try {
            LectureMessage::traiter($this->messageId);
        } catch (\Throwable $e) {
            DB::table('whatsapp_messages')->where('id', $this->messageId)->update(['statut' => 'erreur', 'motif' => mb_substr($e->getMessage(), 0, 160),
                'essais' => DB::raw('essais + 1')]);
            throw $e;
        }
    }
}
