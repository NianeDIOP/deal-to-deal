<?php

namespace App\Support;

/**
 * Masque les coordonnées (téléphone, e-mail, lien, pseudo) dans les textes
 * échangés entre acheteurs et fournisseurs : DEAL TO DEAL reste l'intermédiaire.
 *
 * Le texte d'origine n'est jamais conservé. Aucun filtre n'est infaillible
 * (un numéro peut être découpé en plusieurs messages) : les tentatives sont
 * donc aussi comptées, pour que l'administration repère les récidives.
 */
class ContactFilter
{
    public const MASK = '[coordonnée masquée]';

    private const DOMAINS = 'com|net|org|sn|fr|me|info|biz|shop|store|africa|link|site|online|io|co';

    /** @return array{0: string, 1: bool} le texte nettoyé, et s'il contenait des coordonnées */
    public static function scan(?string $text): array
    {
        $text = (string) $text;
        $clean = self::maskPhones(self::maskSpelledNumbers(self::maskAddresses($text)));

        return [$clean, $clean !== $text];
    }

    public static function clean(?string $text): ?string
    {
        return $text === null ? null : self::scan($text)[0];
    }

    private static function maskAddresses(string $text): string
    {
        $patterns = [
            // E-mails, y compris « nom (at) gmail . com » et « nom arobase gmail.com ».
            '/[\p{L}\d._%+-]+\s*(?:@|\(at\)|\[at\]|\barobase\b)\s*[\p{L}\d-]+(?:\s*(?:\.|\bpoint\b)\s*\p{L}{2,})+/iu',
            // Liens, sauf ceux de DEAL TO DEAL.
            '/\b(?:https?:\/\/|www\.)(?!(?:www\.)?dealtodeal\.sn\b)\S+/iu',
            '/\b(?!dealtodeal\.sn\b)(?:[a-z\d-]+\.)+(?:'.self::DOMAINS.')\b(?:\/\S*)?/iu',
            // Pseudos de réseaux sociaux : @boutique.awa
            '/(?<![\p{L}\d])@[\p{L}\d_.]{3,}/u',
        ];

        return preg_replace($patterns, self::MASK, $text) ?? $text;
    }

    /** « sept sept un deux trois quatre cinq six sept » : sept chiffres dictés à la suite ou plus. */
    private static function maskSpelledNumbers(string $text): string
    {
        $digit = '(?:z[ée]ro|une?|deux|trois|quatre|cinq|six|sept|huit|neuf)';

        return preg_replace('/\b'.$digit.'(?:[\s,.\-]+'.$digit.'){6,}\b/iu', self::MASK, $text) ?? $text;
    }

    /**
     * Numéros sénégalais (70, 71, 75 à 78, 30, 33, avec ou sans 221) et numéros
     * internationaux en « + », écrits d'un bloc ou séparés : 77 123 45 67, 77-123-45-67.
     * Les quantités et les prix (« 1 500 000 », « 750 000 000 FCFA ») restent lisibles.
     */
    private static function maskPhones(string $text): string
    {
        // La lettre O sert parfois de zéro : 77 12O 45 67.
        preg_match_all('/(?<![\p{L}\d])\+?\d[\doO]*(?![\p{L}\d])/u', $text, $found, PREG_OFFSET_CAPTURE);
        $tokens = $found[0];
        $ranges = [];

        for ($i = 0, $count = count($tokens); $i < $count; $i++) {
            $digits = '';
            $match = null;
            for ($j = $i; $j < $count; $j++) {
                if ($j > $i) {
                    $end = $tokens[$j - 1][1] + strlen($tokens[$j - 1][0]);
                    $between = substr($text, $end, $tokens[$j][1] - $end);
                    if (! preg_match('/^[\s.\-_\/()*\x{00A0}\x{202F}]{1,4}$/u', $between) || $tokens[$j][0][0] === '+') {
                        break;
                    }
                }
                $digits .= strtr(ltrim($tokens[$j][0], '+'), ['o' => '0', 'O' => '0']);
                if (strlen($digits) > 15) {
                    break;
                }
                $international = $tokens[$i][0][0] === '+' && strlen($digits) >= 8;
                if ($international || preg_match('/^(?:00221|221)?(?:7[015678]|3[03])\d{7}$/', $digits)) {
                    $stop = $tokens[$j][1] + strlen($tokens[$j][0]);
                    if ($international || ! self::isAmount(array_column(array_slice($tokens, $i, $j - $i + 1), 0), substr($text, $stop))) {
                        $match = [$tokens[$i][1], $stop, $j];
                    }
                }
            }
            if ($match) {
                $ranges[] = $match;
                $i = $match[2];
            }
        }

        foreach (array_reverse($ranges) as [$start, $stop]) {
            $text = substr_replace($text, self::MASK, $start, $stop - $start);
        }

        return $text;
    }

    /** Un montant : groupes de trois chiffres finissant par des zéros, ou suivis de « FCFA ». */
    private static function isAmount(array $groups, string $after): bool
    {
        $thousands = count($groups) === 1 || (strlen($groups[0]) <= 3
            && array_filter(array_slice($groups, 1), fn (string $g) => strlen($g) !== 3) === []);

        return $thousands && (str_ends_with(implode('', $groups), '000000')
            || preg_match('/^\s*(?:f\s?cfa|cfa|francs?|f)\b/iu', $after));
    }
}
