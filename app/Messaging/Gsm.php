<?php

namespace App\Messaging;

/**
 * Texte de SMS. Un SMS avec un seul caractère hors de l'alphabet GSM (ê, ç, « », ’…) passe
 * de 160 à 70 caractères par SMS et coûte jusqu'à deux fois plus : on remplace ces caractères.
 * Les accents é, è, à, ù restent, ils font partie de l'alphabet GSM.
 */
class Gsm
{
    private const BASIC = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
    private const EXTENDED = '^{}\\[~]|€';

    private const REPLACE = [
        'ê' => 'e', 'ë' => 'e', 'â' => 'a', 'á' => 'a', 'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ó' => 'o',
        'û' => 'u', 'ú' => 'u', 'ç' => 'c', 'œ' => 'oe', 'Ê' => 'E', 'È' => 'E', 'Ë' => 'E', 'À' => 'A', 'Â' => 'A',
        'Î' => 'I', 'Ô' => 'O', 'Û' => 'U', 'Ù' => 'U', 'Œ' => 'OE', "«\u{00A0}" => '"', "\u{00A0}»" => '"', '« ' => '"', ' »' => '"', '«' => '"', '»' => '"', '“' => '"', '”' => '"',
        '‘' => "'", '’' => "'", '–' => '-', '—' => '-', '…' => '...', "\u{00A0}" => ' ', "\u{202F}" => ' ', '•' => '-',
    ];

    public static function clean(string $text): string
    {
        $text = strtr($text, self::REPLACE);

        return preg_replace_callback('/./u', fn ($m) => self::isGsm($m[0]) ? $m[0] : '?', $text);
    }

    /** Nombre de SMS facturés : 160 caractères pour un seul, 153 par morceau au-delà. */
    public static function segments(string $text): int
    {
        $length = 0;
        foreach (mb_str_split($text) as $char) {
            $length += str_contains(self::EXTENDED, $char) ? 2 : 1;
        }

        return $length <= 160 ? 1 : (int) ceil($length / 153);
    }

    private static function isGsm(string $char): bool
    {
        return str_contains(self::BASIC, $char) || str_contains(self::EXTENDED, $char);
    }
}
