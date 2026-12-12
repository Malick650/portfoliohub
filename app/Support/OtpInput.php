<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Code à 6 chiffres saisi soit en un champ « code », soit dans les 6 cases d1…d6 de l'interface d'origine. */
final class OtpInput
{
    public static function code(Request $request): string
    {
        $code = (string) $request->input('code', '');
        if ($code === '') {
            for ($i = 1; $i <= 6; $i++) {
                $code .= (string) $request->input('d' . $i, '');
            }
        }

        return preg_replace('/\D/', '', $code) ?? '';
    }

    public static function maskEmail(string $email): string
    {
        [$u, $d] = array_pad(explode('@', $email, 2), 2, '');
        if ($d === '') {
            return $email;
        }

        return mb_substr($u, 0, min(2, mb_strlen($u))) . str_repeat('*', max(1, mb_strlen($u) - 2)) . '@' . $d;
    }
}
