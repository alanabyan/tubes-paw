<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['/', 200])]
    #[TestWith(['/login', 200])]
    #[TestWith(['/alamat-yang-salah', 404])]
    public function test_pages_send_security_headers(string $path, int $status): void
    {
        $this->get($path)
            ->assertStatus($status)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
