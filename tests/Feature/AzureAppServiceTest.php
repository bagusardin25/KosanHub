<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Perilaku yang dibutuhkan saat aplikasi berjalan di Azure App Service (jalur PaaS).
 */
class AzureAppServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_url_asset_memakai_https_saat_di_belakang_load_balancer_azure(): void
    {
        // App Service meneruskan request HTTPS ke container sebagai HTTP + X-Forwarded-Proto.
        $html = $this->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('/')
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('#href="https://[^"]+/css/kosanhub\.css#', $html);
        $this->assertDoesNotMatchRegularExpression('#href="http://[^"]+/css/kosanhub\.css#', $html);
    }

    public function test_url_asset_tetap_http_tanpa_proxy(): void
    {
        // Jalur IaaS (VM, port 80 langsung) tidak mengirim X-Forwarded-Proto.
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#href="http://[^"]+/css/kosanhub\.css#', $html);
    }
}
