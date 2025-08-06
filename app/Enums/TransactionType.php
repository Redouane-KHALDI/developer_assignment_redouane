<?php

namespace App\Enums;

enum TransactionType: string
{
    case PAYMENT = 'payment';
    case REFUND = 'refund';
    case CHARGEBACK = 'chargeback';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match($this) {
            self::PAYMENT => 'Payment',
            self::REFUND => 'Refund',
            self::CHARGEBACK => 'Chargeback',
        };
    }
}
