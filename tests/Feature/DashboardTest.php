<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\TestCase;
use Inertia\Testing\AssertableInertia;

final class DashboardTest extends TestCase
{
    public function test_guest_only_receives_the_empty_dashboard(): void
    {
        $this->withoutVite();

        $this->get(route('dashboard'))->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->missing('business')
                ->where('user', null)
                ->has('notifications', 0)
        );
    }

    public function test_request_parameters_cannot_enable_admin_data(): void
    {
        $this->withoutVite();
        $version = $this->get(route('dashboard'))->assertOk()->viewData('page')['version'] ?? '';

        $this->get(route('dashboard', ['business' => 'untrusted', 'role' => 'superadmin']), [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $version,
        ])
            ->assertOk()
            ->assertJsonMissingPath('props.business')
            ->assertJsonPath('props.user', null)
            ->assertJsonCount(0, 'props.notifications');
    }
}
