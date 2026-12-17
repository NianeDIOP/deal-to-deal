<?php

namespace Tests\Feature;

use App\Support\ContactFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContactFilterTest extends TestCase
{
    public static function contacts(): array
    {
        return array_map(fn (string $text) => [$text], [
            'Appelez-moi au 771234567',
            'Mon numéro : 77 123 45 67, merci',
            'tel 77-123-45-67',
            '77.123.45.67',
            '77/123/45/67',
            '(77) 123 45 67',
            '+221 77 123 45 67',
            '00221771234567',
            '221 78 123 45 67',
            '7 7 1 2 3 4 5 6 7',
            '77 12O 45 67',
            'fixe 33 820 12 34',
            '+33 6 12 34 56 78',
            'Je prends 200 pièces, 76 123 45 67',
            'awa.diop@gmail.com',
            'awa (at) gmail . com',
            'awa arobase gmail point com',
            'https://wa.me/221771234567',
            'wa.me/221771234567',
            'www.maboutique.sn',
            'allez sur maboutique.com',
            'suivez @boutique_awa sur Instagram',
            'sept sept un deux trois quatre cinq six sept',
            '771234567 FCFA c\'est mon numéro 78 123 45 67',
        ]);
    }

    #[DataProvider('contacts')]
    public function test_contacts_are_masked(string $text): void
    {
        [$clean, $masked] = ContactFilter::scan($text);
        $this->assertTrue($masked, $text);
        $this->assertStringContainsString(ContactFilter::MASK, $clean);
        $this->assertDoesNotMatchRegularExpression('/123.?45.?67|gmail|wa\.me|maboutique/', str_replace('771234567 FCFA', '', $clean));
    }

    public static function ordinaryTexts(): array
    {
        return array_map(fn (string $text) => [$text], [
            'Bonjour, je cherche 200 polos bleu marine en XL.',
            'Pour 200 pièces je peux descendre à 1 250 FCFA.',
            'Total 1 500 000 FCFA, livraison 2 000 FCFA.',
            'Budget : 750 000 000 FCFA',
            'Chiffre de 770 000 000 par an',
            'Tailles 36, 37, 38, 39, 40, 41, 42',
            'Tours de taille 70, 75, 80, 85, 90, 95',
            'Livraison le 17/12/2026 à 14 h 30',
            'Commande CMD-261217-LPFLF et devis DV-261217-TY0E',
            'Batterie 10 000 mAh, 22,5 W',
            'Bazin 10 m, 5 rouleaux, 33 cartons',
            'Il me faut deux ou trois cartons, pas dix.',
            'Voir https://dealtodeal.sn/produits/polo',
            'Coton 100%.Livraison rapide',
            'Dimensions 120 x 80 x 75 cm',
        ]);
    }

    #[DataProvider('ordinaryTexts')]
    public function test_ordinary_texts_are_untouched(string $text): void
    {
        $this->assertSame([$text, false], ContactFilter::scan($text));
    }
}
