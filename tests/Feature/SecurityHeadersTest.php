<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_responses_include_security_headers_and_csp_nonce(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9]+)'/", $csp);
        preg_match("/'nonce-([A-Za-z0-9]+)'/", $csp, $matches);

        $this->assertStringContainsString('nonce="'.$matches[1].'"', $response->getContent());
    }

    public function test_cross_origin_referer_is_not_used_for_redirects(): void
    {
        $response = $this->post('/login', [
            'username' => 'tidak-ada',
            'password' => 'salah',
        ], [
            'referer' => 'https://evil.example/phish',
        ]);

        $response->assertRedirect();
        $this->assertStringNotContainsString(
            'evil.example',
            (string) $response->headers->get('Location')
        );
        $this->assertGuest();
    }
}
