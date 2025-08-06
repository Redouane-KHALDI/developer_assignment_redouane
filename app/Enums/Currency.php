<?php

namespace App\Enums;

enum Currency: string
{
    case USD = 'USD';
    case EUR = 'EUR';
    case GBP = 'GBP';
    case CAD = 'CAD';
    case AUD = 'AUD';
    case JPY = 'JPY';
    case CHF = 'CHF';
    case CNY = 'CNY';
    case SEK = 'SEK';
    case NZD = 'NZD';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function symbol(): string
    {
        return match($this) {
            self::USD => '$',
            self::EUR => '€',
            self::GBP => '£',
            self::CAD => 'C$',
            self::AUD => 'A$',
            self::JPY => '¥',
            self::CHF => 'CHF',
            self::CNY => '¥',
            self::SEK => 'kr',
            self::NZD => 'NZ$',
        };
    }
}
