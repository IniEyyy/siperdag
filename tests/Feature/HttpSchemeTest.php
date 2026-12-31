<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Paksa skema HTTPS hanya di production, agar redirect otomatis aman di balik proxy.
 * Di lingkungan testing (non-production) skema harus tetap mengikuti permintaan.
 */
class HttpSchemeTest extends TestCase
{
    public function test_skema_http_di_luar_production(): void
    {
        $this->assertSame('http', parse_url(URL::to('/'), PHP_URL_SCHEME));
    }
}
