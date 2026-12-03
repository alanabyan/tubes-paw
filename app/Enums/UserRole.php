<?php

namespace App\Enums;

/**
 * Peran pengguna yang bisa login.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Owner = 'owner';

    /**
     * Label berbahasa Indonesia untuk ditampilkan di antarmuka.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Owner => 'Owner',
        };
    }
}
