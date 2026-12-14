<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /**
     * Test tidak bergantung pada hasil build aset (npm run build), tidak
     * memakai server key Midtrans asli, dan tidak boleh memanggil API luar.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        config(['services.midtrans.server_key' => 'SB-Mid-server-test', 'services.midtrans.is_production' => false]);
        Http::preventStrayRequests();
    }
}
