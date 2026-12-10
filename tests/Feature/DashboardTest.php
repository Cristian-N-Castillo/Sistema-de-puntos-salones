<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\TestCase;

final class DashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guests_are_sent_to_the_login(): void
    {
        foreach (['/', '/negocios', '/usuarios', '/reservas', '/suscripciones', '/facturacion', '/sistema', '/sistema/incidencias', '/sistema/configuracion', '/cuenta', '/negocios/1'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }

    public function test_request_parameters_cannot_grant_access(): void
    {
        $this->get('/?role=superadmin&view-platform=1&business=untrusted')->assertRedirect('/login');
        $this->getJson('/?role=superadmin')->assertUnauthorized();
    }

    public function test_login_page_is_public(): void
    {
        $this->get('/login')->assertOk()->assertInertia(fn ($page) => $page->component('Login')->where('user', null));
    }
}
