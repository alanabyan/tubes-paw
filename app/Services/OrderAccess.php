<?php

namespace App\Services;

use Illuminate\Contracts\Session\Session;

/**
 * Daftar kode pesanan yang boleh dibuka browser ini (PRD keamanan: halaman
 * pesanan hanya terbuka bila kode + no. HP/email cocok).
 *
 * Kode masuk ke daftar ini saat pesanan dibuat di browser ini, atau setelah
 * pelanggan lolos verifikasi di halaman cek pesanan.
 */
class OrderAccess
{
    private const SESSION_KEY = 'orders.accessible';

    public function __construct(private Session $session) {}

    public function grant(string $code): void
    {
        if (! $this->allows($code)) {
            $this->session->push(self::SESSION_KEY, $code);
        }
    }

    public function allows(string $code): bool
    {
        return in_array($code, $this->session->get(self::SESSION_KEY, []), true);
    }
}
