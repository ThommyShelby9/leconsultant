<?php

namespace App\Support;

/**
 * Numéro Mobile Money béninois (03/12/2026) : PayPlus ne peut débiter qu'un numéro du Bénin. Formats acceptés :
 * 01 + 8 chiffres (format actuel, 10 chiffres), ancien format à 8 chiffres (devient 01 + 8 chiffres), avec ou sans 229.
 * Un numéro d'un autre pays (ex. 0704 657 0567, nigérian) est refusé avec un message clair au lieu d'un paiement voué à l'échec.
 */
class Telephone
{
    public const MESSAGE = 'Saisissez un numéro Mobile Money du Bénin : 10 chiffres commençant par 01 (ex. 01 97 00 00 00). Pour un numéro d\'un autre pays, contactez-nous.';

    /** Numéro au format PayPlus (229 + 10 chiffres), ou null s'il n'est pas béninois. */
    public static function benin(?string $saisie): ?string
    {
        $d = preg_replace('/\D/', '', (string) $saisie);
        if (str_starts_with($d, '00229')) {
            $d = substr($d, 2);
        }
        if (strlen($d) === 13 && str_starts_with($d, '22901')) {
            return $d;
        }
        if (strlen($d) === 11 && str_starts_with($d, '229')) {
            return '22901' . substr($d, 3); // 229 + ancien format à 8 chiffres
        }
        if (strlen($d) === 10 && str_starts_with($d, '01')) {
            return '229' . $d;
        }
        if (strlen($d) === 8) {
            return '22901' . $d; // ancien format à 8 chiffres
        }
        return null;
    }

    /** Règle de validation Laravel. */
    public static function regle(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (!self::benin((string) $value)) {
                $fail(self::MESSAGE);
            }
        };
    }
}
