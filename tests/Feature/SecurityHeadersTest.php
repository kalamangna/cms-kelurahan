<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_csp_excludes_vite_dev_sources_and_sets_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertNotEmpty($csp);
        $this->assertStringNotContainsString('5173', $csp);
        $this->assertStringNotContainsString('ws://', $csp);
        $this->assertStringNotContainsString('http:', $csp);

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_local_csp_includes_vite_dev_sources(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $response = $this->get('/');

        $response->assertStatus(200);
        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('http://*:5173', $csp);
        $this->assertStringContainsString('ws://*:5173', $csp);
    }
}
