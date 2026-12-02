<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\User;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ForgotPasswordManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_reset_institution_admin_password_and_invalidates_sessions(): void
    {
        $this->seed(SampleDataSeeder::class);
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'institution_id' => null]);
        $institution = Institution::firstOrFail();
        $admin = User::where('institution_id', $institution->id)->where('role', User::ROLE_ADMIN)->firstOrFail();
        $guru = User::where('institution_id', $institution->id)->where('role', User::ROLE_GURU)->firstOrFail();

        $admin->forceFill(['remember_token' => 'old-remember'])->save();
        DB::table('sessions')->insert([
            'id' => 'old-admin-session',
            'user_id' => $admin->id,
            'payload' => '',
            'last_activity' => time(),
        ]);

        $response = $this->actingAs($superAdmin)->post(route('platform.institutions.reset-admin-password', [$institution, $admin->id]));

        $response->assertRedirect(route('platform.institutions.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('reset_credentials');

        $creds = session('reset_credentials');
        $this->assertSame($admin->username, $creds['username']);
        $this->assertTrue(Hash::check($creds['password'], $admin->fresh()->password));
        $this->assertNull($admin->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-admin-session']);

        // Non-admin user ID on that institution cannot be reset via the admin reset endpoint.
        $this->actingAs($superAdmin)->post(route('platform.institutions.reset-admin-password', [$institution, $guru->id]))
            ->assertNotFound();

        // Demo institution is protected from password resets.
        $this->artisan('app:seed-demo-institution', ['--password' => 'rahasia-demo'])->assertSuccessful();
        $demo = Institution::where('token', Institution::DEMO_TOKEN)->firstOrFail();
        $demoAdmin = User::where('institution_id', $demo->id)->where('role', User::ROLE_ADMIN)->firstOrFail();

        $demoResponse = $this->actingAs($superAdmin)->post(route('platform.institutions.reset-admin-password', [$demo, $demoAdmin->id]));
        $demoResponse->assertRedirect(route('platform.institutions.index'));
        $demoResponse->assertSessionHas('error');
        $this->assertTrue(Hash::check('rahasia-demo', $demoAdmin->fresh()->password));
    }

    public function test_admin_can_reset_managed_user_password_and_invalidates_sessions(): void
    {
        $this->seed(SampleDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $guru = User::where('role', User::ROLE_GURU)->firstOrFail();
        $otherAdmin = User::factory()->create(['role' => User::ROLE_ADMIN, 'institution_id' => $admin->institution_id]);

        DB::table('sessions')->insert([
            'id' => 'old-guru-session',
            'user_id' => $guru->id,
            'payload' => '',
            'last_activity' => time(),
        ]);

        $response = $this->actingAs($admin)->post(route('users.reset-password', $guru));

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('reset_credentials');

        $creds = session('reset_credentials');
        $this->assertSame($guru->username, $creds['username']);
        $this->assertTrue(Hash::check($creds['password'], $guru->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'old-guru-session']);

        // Cannot reset own password via user management action.
        $this->actingAs($admin)->post(route('users.reset-password', $admin))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Cannot reset another admin's password.
        $this->actingAs($admin)->post(route('users.reset-password', $otherAdmin))
            ->assertForbidden();
    }

    public function test_login_page_displays_forgot_password_help_and_whatsapp_contact_when_phone_is_set(): void
    {
        $this->seed(SampleDataSeeder::class);
        $institution = Institution::firstOrFail();
        $institution->update(['phone' => '0812-3456-7890']);

        $this->get(route('gateway.direct', $institution->token))->assertRedirect(route('login'));

        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Lupa kata sandi?');
        $response->assertSee('https://wa.me/6281234567890?text=', false);
    }
}
