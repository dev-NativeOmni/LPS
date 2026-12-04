<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TenantContext;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandRevealTest extends TestCase
{
    use RefreshDatabase;

    public function test_gateway_and_generic_login_render_platform_lps_brand_reveal(): void
    {
        $response = $this->get(route('gateway.index'));

        $response->assertOk();
        $response->assertSee('id="lps-intro-preloader"', false);
        $response->assertSee('lps-reveal-piece-1', false);
        $response->assertSee('lps-reveal-piece-2', false);
        $response->assertSee('lps-reveal-piece-3', false);
        $response->assertSee('Laporan Pembelajaran Siswa');

        $loginResponse = $this->get(route('login'));

        $loginResponse->assertOk();
        $loginResponse->assertSee('id="lps-intro-preloader"', false);
        $loginResponse->assertSee('Laporan Pembelajaran Siswa');
        $loginResponse->assertDontSee('data-only-on-reload="1"', false);
    }

    public function test_entering_school_portal_renders_institution_brand_reveal_with_school_name_and_logo(): void
    {
        $this->seed(SampleDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $institution = $admin->institution;
        $institution->update([
            'logo_path' => 'institutions/school-logo.jpg',
            'sub_title' => 'Madrasah Ibtidaiyah Tahfidz',
        ]);

        $directResponse = $this->get(route('gateway.direct', $institution->token));
        $directResponse->assertRedirect(route('login'));
        $directResponse->assertSessionHas('show_portal_reveal', true);

        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk();
        $loginResponse->assertSee('id="lps-intro-preloader"', false);
        $loginResponse->assertSee($institution->name);
        $loginResponse->assertSee('Madrasah Ibtidaiyah Tahfidz');
        $loginResponse->assertSee('lps-reveal-school-mark', false);
        $loginResponse->assertSee($institution->imageUrl('logo_path'));
    }

    public function test_institution_login_triggers_portal_reveal_once_on_dashboard(): void
    {
        $this->seed(SampleDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $institution = $admin->institution;

        $loginResponse = $this->post(route('login.post'), [
            'username' => $admin->username,
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect(route('dashboard'));
        $loginResponse->assertSessionHas('show_portal_reveal', true);

        $firstDashboard = $this->get(route('dashboard'));
        $firstDashboard->assertOk();
        $firstDashboard->assertSee('id="lps-intro-preloader"', false);
        $firstDashboard->assertSee($institution->name);
        $firstDashboard->assertSee('lps-reveal-school-mark', false);
        $firstDashboard->assertDontSee('data-only-on-reload="1"', false);

        // Subsequent navigation only keeps the reveal armed for browser reload (not normal clicks).
        $secondDashboard = $this->get(route('dashboard'));
        $secondDashboard->assertOk();
        $secondDashboard->assertSee('id="lps-intro-preloader"', false);
        $secondDashboard->assertSee('data-only-on-reload="1"', false);
    }

    public function test_super_admin_login_does_not_flash_school_portal_reveal(): void
    {
        $this->seed(SampleDataSeeder::class);
        $superAdmin = User::withoutGlobalScopes()->where('role', User::ROLE_SUPER_ADMIN)->firstOrFail();
        TenantContext::clear();

        $response = $this->post(route('login.post'), [
            'username' => $superAdmin->username,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('platform.institutions.index'));
        $response->assertSessionMissing('show_portal_reveal');
    }
}
