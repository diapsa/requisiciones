<?php

namespace App\Enums;

/**
 * Where a PDF export is: queued, being generated, ready to download or failed.
 */
enum DocumentExportStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En espera',
            self::Processing => 'Generando',
            self::Completed => 'Listo',
            self::Failed => 'Falló',
        };
    }

    /**
     * Whether the browser can stop asking for the status.
     */
    public function isFinished(): bool
    {
        return $this === self::Completed || $this === self::Failed;
    }
}
