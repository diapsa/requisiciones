<?php

namespace App\Enums;

/**
 * The papers a vehicle needs up to date. Expiring only warns; the vehicle can still be used.
 */
enum VehicleDocument: string
{
    case Insurance = 'insurance';
    case Verification = 'verification';

    public function label(): string
    {
        return match ($this) {
            self::Insurance => 'Seguro',
            self::Verification => 'Verificación',
        };
    }

    /**
     * The column that keeps the last notice emailed about this document.
     */
    public function noticeColumn(): string
    {
        return "{$this->value}_last_notice";
    }
}
