<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_landing_page_is_publicly_accessible(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertSee('Rumah nyaman.')
            ->assertSee('gsap.min.js')
            ->assertSee('ScrollTrigger.min.js')
            ->assertSee('lenis.min.js')
            ->assertSee('assets/motion.js');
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
