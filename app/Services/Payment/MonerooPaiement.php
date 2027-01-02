<?php

namespace App\Services\Payment;

/**
 * Lecture défensive d'une transaction renvoyée par Moneroo (GET /v1/payments/{id}/verify ou /v1/payments/{id}) — D-059.
 *
 * Formes constatées (documentation officielle ET réponses réelles conservées en base) :
 *  - data.amount / data.currency.code : montant demandé au client, dans la devise du paiement (le prix du plan) ;
 *  - data.capture.amount / capture.currency.code / capture.rate : montant capturé chez le payeur, dans sa devise
 *    (ex. 3000 XOF demandés → 3030 XAF capturés au Cameroun, taux 1,01) ;
 *  - data.capture.metadata.amount_debited : total débité au client, frais compris (ex. 3125 pour 3000), parfois null (carte) ;
 *  - data.capture.metadata.fees : frais en TEXTE formaté (« F CFA 125 ») ; commission = un taux (0,04), jamais un montant ;
 *  - data.capture.method {name, short_code} : moyen réel (« MTN MoMo Benin », mtn_bj ; « Visa / MasterCard XOF », card_xof) ;
 *  - data.capture.gateway {name, short_code, transaction_id, transaction_status, transaction_failure_message} ;
 *  - data.capture.phone_number : chaîne OU objet {phone, country_code, …}, numéro EN CLAIR → toujours masqué ici ;
 *  - la forme « retrieve » de la documentation met method / gateway / payment_phone_number au premier niveau, devise en chaîne.
 * Moneroo ne renvoie ni la marque exacte ni les 4 derniers chiffres d'une carte (vérifié sur des paiements réels) :
 * rien n'est inventé, le détail de carte n'est affiché que s'il est présent.
 */
final class MonerooPaiement
{
    private function __construct(private array $d)
    {
    }

    public static function depuis(array $data): self
    {
        return new self($data);
    }

    public function id(): string
    {
        return $this->texte($this->d['id'] ?? '', 191);
    }

    /** initiated, pending, success, failed, cancelled (statuts officiels) ; tout autre texte est ramené à « inconnu ». */
    public function statut(): string
    {
        $s = strtolower(trim((string) ($this->d['status'] ?? '')));

        return in_array($s, ['initiated', 'pending', 'success', 'failed', 'cancelled'], true) ? $s : 'inconnu';
    }

    public function environnement(): ?string
    {
        $e = strtolower(trim((string) ($this->d['environment'] ?? '')));

        return $e === '' ? null : ($e === 'production' ? 'live' : $e);
    }

    /** Montant demandé (enregistré par Moneroo pour le marchand), dans la devise du paiement. */
    public function montant(): ?float
    {
        return self::nombre($this->d['amount'] ?? null);
    }

    public function devise(): ?string
    {
        return self::codeDevise($this->d['currency'] ?? null);
    }

    public function montantCapture(): ?float
    {
        return self::nombre($this->d['capture']['amount'] ?? null);
    }

    public function deviseCapture(): ?string
    {
        return self::codeDevise($this->d['capture']['currency'] ?? null) ?? $this->devise();
    }

    public function taux(): ?float
    {
        // Pas « nombre() » : il arrondit à deux décimales, et 0,001524 (franc CFA vers euro) deviendrait 0.
        $t = $this->d['capture']['rate'] ?? null;
        $t = is_string($t) ? str_replace(',', '.', trim($t)) : $t;

        return is_numeric($t) && is_finite((float) $t) && $t > 0 ? round((float) $t, 6) : null;
    }

    /** Frais appliqués (montant), dans la devise de capture ; null si Moneroo ne les donne pas. */
    public function frais(): ?float
    {
        $f = self::nombre($this->d['capture']['metadata']['fees'] ?? null);
        if ($f !== null) {
            return $f;
        }
        $debite = $this->debite();
        $base = $this->montantCapture() ?? $this->montant();
        if ($debite !== null && $base !== null && $debite >= $base) {
            return round($debite - $base, 2);
        }

        return null;
    }

    /**
     * Montant final payé par le client : le total débité frais compris quand Moneroo le donne,
     * sinon le montant capturé chez le payeur, sinon le montant demandé (jamais une addition supposée).
     */
    public function montantPaye(): ?float
    {
        return $this->debite() ?? $this->montantCapture() ?? $this->montant();
    }

    public function moyenCode(): ?string
    {
        $m = $this->methode();
        $c = strtolower($this->texte($m['short_code'] ?? $m['code'] ?? '', 60));

        return $c !== '' ? $c : null;
    }

    public function moyenLibelle(): ?string
    {
        $m = $this->methode();
        $n = $this->texte($m['name'] ?? '', 120);
        if ($n !== '') {
            return $n;
        }
        $c = $this->moyenCode();

        return $c !== null ? self::libelleDepuisCode($c) : null;
    }

    /** mobile_money, carte, virement, crypto, test, autre. */
    public function moyenType(): ?string
    {
        $c = $this->moyenCode();
        if ($c === null) {
            return null;
        }

        return self::typeDepuisCode($c);
    }

    /** Numéro du payeur masqué (« +229 ••••••80 ») ou carte masquée (« •••• 4242 ») quand Moneroo la donne. */
    public function payeurMasque(): ?string
    {
        $last4 = $this->derniersChiffresCarte();
        if ($last4 !== null) {
            return '•••• ' . $last4;
        }
        if ($this->moyenType() === 'carte') {
            return null; // le numéro de téléphone du client n'est pas le moyen de paiement d'une carte
        }
        $p = $this->d['capture']['phone_number'] ?? ($this->d['payment_phone_number'] ?? null);
        if (is_array($p)) {
            $p = $p['phone'] ?? ($p['number'] ?? ($p['national_number'] ?? null));
        }

        return is_scalar($p) ? self::masquerTelephone((string) $p) : null;
    }

    /**
     * D-060 : numéro complet qui a payé (Mobile Money), au format international « +229 97123480 », comme le tableau de bord
     * Moneroo. Carte : null (Moneroo ne communique pas le numéro de carte).
     */
    public function payeurNumero(): ?string
    {
        if ($this->moyenType() === 'carte') {
            return null;
        }
        $p = $this->d['capture']['phone_number'] ?? ($this->d['payment_phone_number'] ?? null);
        if (is_array($p)) {
            $p = $p['phone'] ?? ($p['number'] ?? ($p['national_number'] ?? null));
        }

        return is_scalar($p) ? self::formaterTelephone((string) $p) : null;
    }

    /** « 22997123480 » → « +229 97123480 » ; un numéro sans indicatif est gardé tel quel (chiffres seulement). */
    public static function formaterTelephone(string $p): ?string
    {
        $d = preg_replace('/\D+/', '', $p) ?? '';
        $n = strlen($d);
        if ($n < 6 || $n > 18) {
            return null;
        }

        return $n >= 11 ? '+' . substr($d, 0, 3) . ' ' . substr($d, 3) : $d;
    }

    public function passerelle(): ?string
    {
        $g = $this->passerelleBrute();
        $n = $this->texte($g['name'] ?? '', 120);

        return $n !== '' ? $n : null;
    }

    public function passerelleRef(): ?string
    {
        $g = $this->passerelleBrute();
        $r = $this->texte($g['transaction_id'] ?? '', 191);

        return $r !== '' ? $r : null;
    }

    public function motifEchec(): ?string
    {
        $c = $this->d['capture'] ?? [];
        $m = $this->texte($c['failure_message'] ?? ($c['gateway']['transaction_failure_message'] ?? ''), 255);

        return $m !== '' ? $m : null;
    }

    public function initieLe(): ?string
    {
        return self::date($this->d['initiated_at'] ?? ($this->d['created_at'] ?? null));
    }

    /** Valeur de metadata.<clé> que NOUS avons envoyée à l'initialisation (user_id, plan_id, cv_id, portfolio_id). */
    public function metadonnee(string $cle): ?string
    {
        $v = $this->d['metadata'][$cle] ?? null;

        return is_scalar($v) ? (string) $v : null;
    }

    /** Colonnes D-059 à enregistrer (aucune donnée personnelle en clair). */
    public function colonnes(): array
    {
        return [
            'montant_paye' => $this->montantPaye(),
            'devise_payee' => $this->deviseCapture(),
            'frais' => $this->frais(),
            'montant_recu' => $this->montant(),
            'devise_recue' => $this->devise(),
            'taux_change' => $this->taux(),
            'moyen_code' => $this->moyenCode(),
            'moyen_libelle' => $this->moyenLibelle(),
            'moyen_type' => $this->moyenType(),
            'payeur_masque' => $this->payeurMasque(),
            'payeur_numero' => $this->payeurNumero(),
            'passerelle' => $this->passerelle(),
            'passerelle_ref' => $this->passerelleRef(),
            'moneroo_id' => $this->id() !== '' ? $this->id() : null,
            'moneroo_statut' => $this->statut(),
            'moneroo_env' => $this->environnement(),
            'motif_echec' => $this->statut() === 'success' ? null : $this->motifEchec(),
            'initie_le' => $this->initieLe(),
        ];
    }

    /**
     * Copie réduite de la réponse, gardée dans la colonne metadata : sans numéro en clair, sans e-mail, sans adresse IP
     * ni empreinte du navigateur (minimum de données personnelles).
     */
    public function resume(): array
    {
        $c = $this->d['capture'] ?? [];
        $m = is_array($c['metadata'] ?? null) ? $c['metadata'] : [];
        $g = $this->passerelleBrute();

        return array_filter([
            'id' => $this->id(), 'status' => $this->statut(), 'environment' => $this->environnement(),
            'amount' => $this->montant(), 'currency' => $this->devise(), 'initiated_at' => $this->d['initiated_at'] ?? null,
            'metadata' => is_array($this->d['metadata'] ?? null) ? array_map(fn ($v) => is_scalar($v) ? $v : null, $this->d['metadata']) : null,
            'capture' => array_filter([
                'amount' => $this->montantCapture(), 'currency' => self::codeDevise($c['currency'] ?? null), 'rate' => $this->taux(),
                'amount_debited' => $this->debite(), 'fees' => $this->frais(), 'fees_text' => is_scalar($m['fees'] ?? null) ? (string) $m['fees'] : null,
                'commission_rate' => self::nombre($m['commission'] ?? null),
                'selected_payment_method' => is_scalar($m['selected_payment_method'] ?? null) ? (string) $m['selected_payment_method'] : null,
                'network_transaction_id' => is_scalar($m['network_transaction_id'] ?? null) ? (string) $m['network_transaction_id'] : null,
                'method' => ['name' => $this->moyenLibelle(), 'short_code' => $this->moyenCode()],
                'gateway' => array_filter(['name' => $this->passerelle(), 'short_code' => is_scalar($g['short_code'] ?? $g['code'] ?? null) ? (string) ($g['short_code'] ?? $g['code']) : null,
                    'transaction_id' => $this->passerelleRef(), 'transaction_status' => is_scalar($g['transaction_status'] ?? null) ? (string) $g['transaction_status'] : null], fn ($v) => $v !== null),
                'payer' => $this->payeurMasque(), 'failure_message' => $this->motifEchec(),
            ], fn ($v) => $v !== null && $v !== ''),
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    // ───────────────────────────── outils ─────────────────────────────

    private function debite(): ?float
    {
        $v = self::nombre($this->d['capture']['metadata']['amount_debited'] ?? null);

        return $v !== null && $v > 0 ? $v : null;
    }

    private function methode(): array
    {
        $m = $this->d['capture']['method'] ?? ($this->d['method'] ?? null);

        return is_array($m) ? $m : [];
    }

    private function passerelleBrute(): array
    {
        $g = $this->d['capture']['gateway'] ?? ($this->d['gateway'] ?? null);

        return is_array($g) ? $g : [];
    }

    /** Seulement si Moneroo fournit un jour ces chiffres sous un nom explicite : rien n'est déduit. */
    private function derniersChiffresCarte(): ?string
    {
        $c = $this->d['capture'] ?? [];
        foreach ([$c['card']['last4'] ?? null, $c['card']['last_4'] ?? null, $c['metadata']['card_last4'] ?? null, $c['metadata']['last4'] ?? null, $c['card_last4'] ?? null] as $v) {
            if (is_scalar($v) && preg_match('/^\d{4}$/', (string) $v)) {
                return (string) $v;
            }
        }

        return null;
    }

    private function texte(mixed $v, int $max): string
    {
        if (! is_scalar($v)) {
            return '';
        }
        $s = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $v) ?? '');

        return mb_substr($s, 0, $max);
    }

    /** Nombre depuis un entier, un décimal, « 3125 », « 3,000 », « F CFA 125 », « 1 250,50 ». */
    public static function nombre(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return is_finite((float) $v) ? round((float) $v, 2) : null;
        }
        if (! is_string($v)) {
            return null;
        }
        $s = preg_replace('/[\s\x{00A0}\x{202F}\x{2009}]+/u', '', $v) ?? '';
        if (! preg_match('/-?\d[\d.,]*/', $s, $m)) {
            return null;
        }
        $n = rtrim($m[0], '.,');
        if (preg_match('/^-?[1-9]\d{0,2}([.,]\d{3})+$/', $n)) {
            $n = str_replace([',', '.'], '', $n);                    // 3,000 / 1.250 : séparateurs de milliers
        } elseif (str_contains($n, ',') && str_contains($n, '.')) {
            $n = strrpos($n, ',') > strrpos($n, '.') ? str_replace(['.', ','], ['', '.'], $n) : str_replace(',', '', $n);
        } else {
            $n = str_replace(',', '.', $n);
        }

        return is_numeric($n) ? round((float) $n, 2) : null;
    }

    public static function codeDevise(mixed $c): ?string
    {
        if (is_array($c)) {
            $c = $c['code'] ?? null;
        }
        if (! is_string($c)) {
            return null;
        }
        $c = strtoupper(trim($c));

        return preg_match('/^[A-Z]{3}$/', $c) ? $c : null;
    }

    /** Garde l'indicatif (3 premiers chiffres d'un numéro international) et les 2 derniers chiffres. */
    public static function masquerTelephone(string $p): ?string
    {
        $d = preg_replace('/\D+/', '', $p) ?? '';
        $n = strlen($d);
        if ($n < 6) {
            return null;
        }
        $debut = $n >= 11 ? '+' . substr($d, 0, 3) . ' ' : '';
        $milieu = $n - strlen(trim($debut, '+ ')) - 2;

        return $debut . str_repeat('•', max(2, $milieu)) . substr($d, -2);
    }

    public static function typeDepuisCode(string $c): string
    {
        return match (true) {
            preg_match('/^(card|visa|mastercard)/', $c) === 1 || $c === 'cc' => 'carte',
            str_starts_with($c, 'crypto') => 'crypto',
            str_starts_with($c, 'bank') || str_starts_with($c, 'ussd') || str_starts_with($c, 'qr_') => 'virement',
            str_contains($c, 'demo') || str_contains($c, 'test') => 'test',
            (bool) preg_match('/^(mtn|moov|orange|wave|airtel|mpesa|tigo|vodacom|vodafone|free|e_money|eu_mobile|wizall|togocel|mobi_cash|halopesa|tnm|zamtel|barter|sbin|celtiis|coris|bestcash)/', $c) => 'mobile_money',
            default => 'autre',
        };
    }

    public static function libelleDepuisCode(string $c): string
    {
        $op = ['mtn' => 'MTN MoMo', 'moov' => 'Moov Money', 'orange' => 'Orange Money', 'wave' => 'Wave', 'airtel' => 'Airtel Money',
            'mpesa' => 'M-Pesa', 'card' => 'Carte bancaire', 'crypto' => 'Crypto-monnaie', 'togocel' => 'T-Money (Togocel)', 'freemoney' => 'Free Money'];
        $pre = explode('_', $c)[0];

        return $op[$pre] ?? $c;
    }

    private static function date(mixed $v): ?string
    {
        if (! is_string($v) || $v === '') {
            return null;
        }
        $t = strtotime($v);

        return $t ? date('Y-m-d H:i:s', $t) : null;
    }
}
