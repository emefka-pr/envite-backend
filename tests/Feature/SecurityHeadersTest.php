<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_responses_include_security_headers(): void
    {
        $response = $this->get('/login');

        $this->assertSecurityHeaders($response);
    }

    public function test_api_responses_include_security_headers(): void
    {
        $response = $this->get('/api');

        $this->assertSecurityHeaders($response);
    }

    public function test_hsts_is_only_sent_on_secure_requests(): void
    {
        $insecure = $this->get('/login');
        $insecure->assertHeaderMissing('Strict-Transport-Security');

        $secure = $this->get('https://app.example.com/login');
        $secure->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    private function assertSecurityHeaders(TestResponse $response): void
    {
        $response->assertHeader('Content-Security-Policy');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }
}
