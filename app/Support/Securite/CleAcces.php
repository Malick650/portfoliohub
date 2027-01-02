<?php

declare(strict_types=1);

namespace App\Support\Securite;

/**
 * Clé d'accès d'un appareil (WebAuthn, D-188) : empreinte, visage ou code du téléphone. Le navigateur lie la signature à l'adresse du site :
 * une fausse page ne peut ni la demander ni la réutiliser. Lève RefusCle au moindre écart.
 */
final class CleAcces
{
    public const ALGOS = [-7, -257];   // ES256, RS256

    public static function b64(string $octets): string
    {
        return rtrim(strtr(base64_encode($octets), '+/', '-_'), '=');
    }

    public static function lire(mixed $texte, int $max = 8000): string
    {
        if (! is_string($texte) || $texte === '' || strlen($texte) > $max || ! preg_match('/^[A-Za-z0-9_-]+$/', $texte)
            || ($o = base64_decode(strtr($texte, '-_', '+/') . str_repeat('=', (4 - strlen($texte) % 4) % 4), true)) === false) {
            throw new RefusCle('donnée illisible');
        }

        return $o;
    }

    /** @return array{id:string,cle:string,compteur:int} nouvelle clé à enregistrer */
    public static function enregistrer(array $r, string $defi, string $origine, string $hote): array
    {
        self::client($r['client'] ?? null, 'webauthn.create', $defi, $origine);
        $id = self::lire($r['id'] ?? null, 1400);
        $a = self::appareil($donnees = self::lire($r['appareil'] ?? null), $hote);
        $n = strlen($donnees) >= 55 ? unpack('n', substr($donnees, 53, 2))[1] : 0;
        if (! ($a['drapeaux'] & 0x40) || $n === 0 || substr($donnees, 55, $n) !== $id) {
            throw new RefusCle('clé absente');
        }

        return ['id' => self::b64($id), 'cle' => self::publique(self::lire($r['cle'] ?? null)), 'compteur' => $a['compteur']];
    }

    /** Vérifie une signature. @return int nouveau compteur de la clé */
    public static function verifier(array $r, string $defi, string $origine, string $hote, string $pem, int $compteur): int
    {
        $client = self::client($r['client'] ?? null, 'webauthn.get', $defi, $origine);
        $donnees = self::lire($r['appareil'] ?? null);
        $a = self::appareil($donnees, $hote);
        if (openssl_verify($donnees . hash('sha256', $client, true), self::lire($r['signature'] ?? null), $pem, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RefusCle('signature fausse');
        }
        if (($a['compteur'] > 0 || $compteur > 0) && $a['compteur'] <= $compteur) {
            throw new RefusCle('clé copiée');   // le compteur d'un appareil ne recule jamais
        }

        return $a['compteur'];
    }

    private static function client(mixed $texte, string $type, string $defi, string $origine): string
    {
        $client = self::lire($texte);
        $d = json_decode($client, true);
        if (! is_array($d) || ($d['type'] ?? null) !== $type || ! is_string($d['challenge'] ?? null) || $defi === '' || ! hash_equals($defi, $d['challenge'])
            || ($d['origin'] ?? null) !== $origine || ($d['crossOrigin'] ?? false) === true) {
            throw new RefusCle('demande, adresse ou type différent');
        }

        return $client;
    }

    /** @return array{drapeaux:int,compteur:int} */
    private static function appareil(string $d, string $hote): array
    {
        if (strlen($d) < 37 || ! hash_equals(hash('sha256', $hote, true), substr($d, 0, 32))) {
            throw new RefusCle('autre site');
        }
        $f = ord($d[32]);
        if (($f & 0x05) !== 0x05) {
            throw new RefusCle('personne non vérifiée par l’appareil');   // présence ET empreinte, visage ou code
        }

        return ['drapeaux' => $f, 'compteur' => unpack('N', substr($d, 33, 4))[1]];
    }

    private static function publique(string $der): string
    {
        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
        $k = @openssl_pkey_get_public($pem);
        $i = $k ? openssl_pkey_get_details($k) : false;
        if (! $i || ! (($i['type'] === OPENSSL_KEYTYPE_EC && ($i['ec']['curve_name'] ?? '') === 'prime256v1') || ($i['type'] === OPENSSL_KEYTYPE_RSA && $i['bits'] >= 2048))) {
            throw new RefusCle('clé non acceptée');
        }

        return $pem;
    }
}
