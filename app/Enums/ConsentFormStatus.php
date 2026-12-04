<?php

namespace App\Enums;

/**
 * Signature state of an uploaded consent form.
 */
enum ConsentFormStatus: string
{
    case Signed = 'signed';
    case Unsigned = 'unsigned';

    /**
     * Get all stored status values.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get a human-readable status label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Signed => 'Signed',
            self::Unsigned => 'Unsigned',
        };
    }
}
