<?php

namespace App\Modules\Identidade\Domain;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/** E-mail ou celular da conta, na forma guardada no banco (OIK-ADR-0003 §1). */
final class Identificador
{
    private const PAIS_PADRAO = 'BR';

    /** E-mail em minúsculas; celular em E.164. O que não for reconhecido volta só sem espaços nas pontas. */
    public static function normalizar(string $valor): string
    {
        $texto = trim($valor);

        return str_contains($texto, '@') ? mb_strtolower($texto) : self::celularE164($texto);
    }

    /**
     * O que o identificador já normalizado é. Só celular recebe código por WhatsApp: telefone fixo não serve.
     *
     * @return 'email'|'celular'|null
     */
    public static function tipo(string $normalizado): ?string
    {
        if (str_contains($normalizado, '@')) {
            return filter_var($normalizado, FILTER_VALIDATE_EMAIL) === false ? null : 'email';
        }

        $telefones = PhoneNumberUtil::getInstance();

        try {
            $numero = $telefones->parse($normalizado, self::PAIS_PADRAO);
        } catch (NumberParseException) {
            return null;
        }

        return $telefones->isValidNumber($numero)
            && in_array($telefones->getNumberType($numero), [PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE], true)
                ? 'celular'
                : null;
    }

    private static function celularE164(string $texto): string
    {
        $telefones = PhoneNumberUtil::getInstance();

        try {
            $numero = $telefones->parse($texto, self::PAIS_PADRAO);
        } catch (NumberParseException) {
            return $texto;
        }

        return $telefones->isValidNumber($numero) ? $telefones->format($numero, PhoneNumberFormat::E164) : $texto;
    }
}
