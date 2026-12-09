<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_landing_page_is_publicly_accessible(): void
    {
        $response = $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertSee('Rumah nyaman.')
            ->assertSee('skip-link')
            ->assertSee('gsap.min.js')
            ->assertSee('ScrollTrigger.min.js')
            ->assertSee('lenis.min.js')
            ->assertSee('assets/motion.js');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' https://cdn.jsdelivr.net", $csp);
        $this->assertStringNotContainsString("'unsafe-inline'", explode(';', $csp)[1] ?? '');
    }

    public function test_login_page_is_available_for_guests(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke akun')
            ->assertSee('gsap.min.js')
            ->assertSee('lenis.min.js');
    }
}
