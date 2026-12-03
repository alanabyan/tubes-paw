<?php

namespace App\Enums;

/**
 * Jenis biji kopi.
 */
enum CoffeeType: string
{
    case Arabika = 'arabika';
    case Robusta = 'robusta';

    /**
     * Label berbahasa Indonesia untuk ditampilkan di antarmuka.
     */
    public function label(): string
    {
        return match ($this) {
            self::Arabika => 'Arabika',
            self::Robusta => 'Robusta',
        };
    }
}
