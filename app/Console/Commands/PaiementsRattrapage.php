<?php

namespace App\Console\Commands;

use App\Models\PaiementAbonnement;
use App\Models\PaiementCv;
use App\Models\PaiementPortfolio;
use App\Services\Payment\MonerooPaiement;
use App\Services\Payment\PaymentService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * D-059 — Rattrapage des anciens paiements : retrouve ce que Moneroo a réellement encaissé (montant payé, frais, moyen,
 * numéro masqué…) pour les paiements enregistrés avant la correction.
 *
 *  - PAR DÉFAUT EN LECTURE SEULE : rien n'est écrit, un rapport est affiché.
 *  - Source : la réponse Moneroo déjà conservée dans la colonne metadata quand elle est complète ; sinon une lecture
 *    GET /v1/payments/{id}/verify auprès de Moneroo (désactivable avec --sans-moneroo).
 *  - --apply : remplit UNIQUEMENT les nouvelles colonnes D-059 encore vides, et seulement si le statut Moneroo correspond
 *    au statut enregistré. Statut, montant, metadata et effets (abonnement, publication) ne sont jamais modifiés.
 *  - Un paiement payé chez Moneroo mais resté « en attente » ici, ou l'inverse, est SIGNALÉ, jamais corrigé automatiquement.
 *  - En production : uniquement dans un plan validé (D-031).
 */
class PaiementsRattrapage extends Command
{
    protected $signature = 'ph:paiements-rattrapage {--apply : écrit les nouvelles colonnes (sinon lecture seule)} {--sans-moneroo : n\'interroge pas Moneroo, utilise seulement les réponses conservées} {--limite=500 : nombre maximal de paiements par table} {--numeros : complète seulement le numéro complet du payeur des paiements déjà vérifiés (D-060)}';

    protected $description = 'Retrouve les montants payés, frais et moyens réels des anciens paiements Moneroo (lecture seule par défaut)';

    public function handle(PaymentService $payments): int
    {
        if (! Schema::hasColumn('paiements', 'verifie_le')) {
            $this->error('Migration D-059 non appliquée (colonne verifie_le absente) : rien à faire.');

            return self::FAILURE;
        }
        $apply = (bool) $this->option('apply');
        if ($this->option('numeros')) {
            return $this->numeros($payments, $apply);
        }
        $this->info($apply ? 'Mode ÉCRITURE : seules les colonnes D-059 vides seront remplies.' : 'Mode LECTURE SEULE : aucune écriture.');

        $sources = ['abonnement' => PaiementAbonnement::class, 'portfolio' => PaiementPortfolio::class, 'cv' => PaiementCv::class];
        $bilan = ['lus' => 0, 'conserves' => 0, 'moneroo' => 0, 'a_remplir' => 0, 'remplis' => 0, 'sans_source' => 0, 'erreurs' => 0];
        $alertes = [];

        foreach ($sources as $kind => $model) {
            $lignes = $model::query()->whereNull('verifie_le')->orderBy('id')->limit(max(1, (int) $this->option('limite')))->get();
            foreach ($lignes as $p) {
                $bilan['lus']++;
                try {
                    $lecture = $this->depuisConservee($p);
                    if ($lecture) {
                        $bilan['conserves']++;
                    } elseif (! $this->option('sans-moneroo') && ($p->moneroo_payment_id ?? $p->reference)) {
                        $lecture = $payments->lire($p);
                        $bilan['moneroo']++;
                    } else {
                        $bilan['sans_source']++;

                        continue;
                    }
                } catch (Throwable $e) {
                    $bilan['erreurs']++;
                    $this->line("  ! {$kind} #{$p->id} : lecture impossible (" . $e->getMessage() . ')');

                    continue;
                }

                $local = $this->statutLocal($p->statut);
                $distant = match ($lecture->statut()) { 'success' => 'success', 'failed', 'cancelled' => 'failed', 'pending', 'initiated' => 'pending', default => 'inconnu' };
                if ($local !== $distant) {
                    $alertes[] = sprintf('%s #%d : statut du site « %s », Moneroo « %s »%s', $kind, $p->id, $p->statut, $lecture->statut(),
                        $distant === 'success' && $local === 'pending' ? ' → PAYÉ MAIS NON ACTIVÉ (à examiner, rien n\'est fait automatiquement)' : '');

                    continue;
                }
                if ($distant === 'success') {
                    $refus = $this->ecart($p, $lecture);
                    if ($refus !== null) {
                        $alertes[] = sprintf('%s #%d : %s', $kind, $p->id, $refus);
                    }
                }

                $cols = array_filter($lecture->colonnes(), fn ($v) => $v !== null) + ['verifie_le' => now()];
                if ($distant === 'success') {
                    $cols['paye_le'] = $p->date_paiement ?? $p->updated_at ?? $p->created_at;
                }
                // Jamais d'écrasement : seules les colonnes encore vides sont remplies.
                $cols = array_filter($cols, fn ($v, $k) => $p->getAttribute($k) === null, ARRAY_FILTER_USE_BOTH);
                $bilan['a_remplir']++;
                $this->line(sprintf('  %s #%d : %s · payé %s %s · frais %s · %s', $kind, $p->id, $lecture->statut(),
                    $lecture->montantPaye() ?? '?', $lecture->deviseCapture() ?? '', $lecture->frais() ?? '—', $lecture->moyenLibelle() ?? 'moyen inconnu'));
                if ($apply && $cols !== []) {
                    $model::query()->whereKey($p->id)->update($cols);
                    $bilan['remplis']++;
                }
            }
        }

        $this->newLine();
        $this->table(array_keys($bilan), [array_values($bilan)]);
        if ($alertes !== []) {
            $this->warn(count($alertes) . ' paiement(s) à examiner :');
            foreach ($alertes as $a) {
                $this->line('  - ' . $a);
            }
        }

        return self::SUCCESS;
    }

    /**
     * D-060 — Numéro complet du payeur pour les paiements déjà vérifiés (Mobile Money) : lu dans la réponse conservée si elle
     * le contient, sinon chez Moneroo. N'écrit QUE la colonne payeur_numero, et seulement si elle est vide.
     */
    private function numeros(PaymentService $payments, bool $apply): int
    {
        if (! Schema::hasColumn('paiements', 'payeur_numero')) {
            $this->error('Migration D-060 non appliquée (colonne payeur_numero absente) : rien à faire.');

            return self::FAILURE;
        }
        $this->info($apply ? 'Mode ÉCRITURE : seul le numéro complet (colonne vide) sera rempli.' : 'Mode LECTURE SEULE : aucune écriture.');
        $bilan = ['lus' => 0, 'trouves' => 0, 'remplis' => 0, 'sans_numero' => 0, 'erreurs' => 0];
        foreach (['abonnement' => PaiementAbonnement::class, 'portfolio' => PaiementPortfolio::class, 'cv' => PaiementCv::class] as $kind => $model) {
            $lignes = $model::query()->whereNull('payeur_numero')->whereNotNull('moyen_code')
                ->where(fn ($q) => $q->whereNull('moyen_type')->orWhere('moyen_type', '!=', 'carte'))
                ->orderBy('id')->limit(max(1, (int) $this->option('limite')))->get();
            foreach ($lignes as $p) {
                $bilan['lus']++;
                try {
                    $lecture = $this->depuisConservee($p);
                    $numero = $lecture?->payeurNumero();
                    if ($numero === null && ! $this->option('sans-moneroo')) {
                        $numero = $payments->lire($p)->payeurNumero();
                    }
                } catch (Throwable $e) {
                    $bilan['erreurs']++;
                    $this->line("  ! {$kind} #{$p->id} : lecture impossible (" . $e->getMessage() . ')');

                    continue;
                }
                if ($numero === null) {
                    $bilan['sans_numero']++;

                    continue;
                }
                $bilan['trouves']++;
                $this->line(sprintf('  %s #%d : numéro trouvé (%s)', $kind, $p->id, MonerooPaiement::masquerTelephone($numero)));
                if ($apply) {
                    $bilan['remplis'] += $model::query()->whereKey($p->id)->whereNull('payeur_numero')->update(['payeur_numero' => $numero]);
                }
            }
        }
        $this->newLine();
        $this->table(array_keys($bilan), [array_values($bilan)]);

        return self::SUCCESS;
    }

    /** Réponse Moneroo complète déjà conservée (format d'avant D-059 : réponse brute de /verify). */
    private function depuisConservee(Model $p): ?MonerooPaiement
    {
        $m = json_decode((string) ($p->metadata ?? ''), true);
        if (! is_array($m) || ! isset($m['status']) || ! isset($m['amount'])) {
            return null; // ex. réponse d'initialisation (id + checkout_url) : sans statut ni montant final
        }
        $ref = (string) ($p->moneroo_payment_id ?? $p->reference ?? '');
        if (isset($m['id']) && $ref !== '' && (string) $m['id'] !== $ref) {
            return null;
        }

        return MonerooPaiement::depuis($m);
    }

    private function statutLocal(?string $s): string
    {
        $s = strtolower((string) $s);

        return match (true) {
            in_array($s, ['success', 'succes'], true) => 'success',
            in_array($s, ['failed', 'cancelled', 'echec', 'expire', 'invalidated'], true) => 'failed',
            default => 'pending',
        };
    }

    private function ecart(Model $p, MonerooPaiement $l): ?string
    {
        if ($l->montant() !== null && (int) round($l->montant()) !== (int) round((float) $p->montant)) {
            return 'montant Moneroo ' . $l->montant() . ' différent du montant enregistré ' . $p->montant;
        }
        if ($l->devise() !== null && $l->devise() !== strtoupper((string) ($p->devise ?: 'XOF'))) {
            return 'devise Moneroo ' . $l->devise() . ' différente de ' . $p->devise;
        }

        return null;
    }
}
