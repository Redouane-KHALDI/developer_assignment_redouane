<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case COMPLETED = 'completed';
    case PENDING = 'pending';
    case FAILED = 'failed';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match($this) {
            self::COMPLETED => 'Completed',
            self::PENDING => 'Pending',
            self::FAILED => 'Failed',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::COMPLETED => 'bg-green-100 text-green-800',
            self::PENDING => 'bg-yellow-100 text-yellow-800',
            self::FAILED => 'bg-red-100 text-red-800',
        };
    }
}
