<?php

namespace Tests\Feature;

use App\Http\Controllers\PlatformAuthenticatorController;
use App\Models\Institution;
use App\Models\User;
use App\Services\QrCodeSvg;
use App\Services\TenantContext;
use App\Services\TotpService;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

class SuperAdminTotpTest extends TestCase
{
    use RefreshDatabase;

    public function test_totp_service_matches_rfc6238_test_vector_and_blocks_replay(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame($secret, TotpService::base32Encode('12345678901234567890'));
        $this->assertSame('287082', TotpService::codeForStep($secret, 1));
        $this->assertSame('287082', TotpService::currentCode($secret, 59));
        $this->assertSame(1, TotpService::verify($secret, '287082', null, 1, 59));
        $this->assertNull(TotpService::verify($secret, '287082', 1, 1, 59));
        $this->assertNull(TotpService::verify($secret, '12345', null, 1, 59));
    }

    public function test_qr_code_svg_renders_valid_svg_for_otpauth_uri(): void
    {
        $uri = TotpService::provisioningUri('LPS', 'superadmin', TotpService::generateSecret());
        $svg = QrCodeSvg::render($uri, 210);

        $this->assertStringStartsWith('<svg ', $svg);
        $this->assertStringContainsString('viewBox="0 0 45 45"', $svg);
        $this->assertStringContainsString('<path d="', $svg);

        $this->expectException(InvalidArgumentException::class);
        QrCodeSvg::render(str_repeat('A', 107));
    }

    public function test_super_admin_can_enable_and_login_with_totp_or_password_and_replay_is_blocked(): void
    {
        $this->seed(SampleDataSeeder::class);
        $superAdmin = User::withoutGlobalScopes()->where('role', User::ROLE_SUPER_ADMIN)->firstOrFail();

        $this->get(route('login'))->assertOk()->assertDontSee('Masuk dengan Authenticator');
        $this->get(route('gateway.index'))->assertOk()->assertDontSee('Masuk dengan Authenticator');

        $setupPage = $this->actingAs($superAdmin)->get(route('platform.authenticator.index'));
        $setupPage->assertOk();
        $setupPage->assertSee('<svg ', false);

        $pendingSecret = session(PlatformAuthenticatorController::PENDING_SECRET_KEY);
        $this->assertIsString($pendingSecret);

        // Wrong code must not enable TOTP.
        $this->actingAs($superAdmin)
            ->post(route('platform.authenticator.enable'), ['totp_code' => '000000'])
            ->assertSessionHasErrors('totp_code');
        $this->assertFalse($superAdmin->fresh()->hasTotpEnabled());

        // Valid current code enables TOTP.
        $code = TotpService::currentCode($pendingSecret);
        $this->actingAs($superAdmin)
            ->post(route('platform.authenticator.enable'), ['totp_code' => $code])
            ->assertRedirect(route('platform.authenticator.index'))
            ->assertSessionHas('success');

        $superAdmin->refresh();
        $this->assertTrue($superAdmin->hasTotpEnabled());

        // Logout and confirm generic login & gateway Master Control offer Google Authenticator,
        // while the visible "Akses Super Admin" button is hidden behind the LPS logo.
        $this->actingAs($superAdmin)->post(route('logout'));
        $this->get(route('login'))->assertOk()->assertSee('Masuk dengan Authenticator');
        $this->get(route('gateway.index'))
            ->assertOk()
            ->assertDontSee('Akses Super Admin')
            ->assertSee("mode = (mode === 'token' ? 'admin' : 'token')", false)
            ->assertSee('Masuk dengan Authenticator')
            ->assertSee(route('login.totp'), false);

        // Selecting an institution token hides Super Admin Authenticator option on /login.
        $institution = Institution::where('is_active', true)->firstOrFail();
        $this->get(route('gateway.direct', $institution->token))->assertRedirect(route('login'));
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Masuk dengan Authenticator')
            ->assertDontSee('Google Authenticator');
        TenantContext::clear();

        // Login with next time-step code succeeds without password.
        $nextStep = intdiv(time(), TotpService::PERIOD) + 1;
        $nextCode = TotpService::codeForStep($pendingSecret, $nextStep);

        $this->travel(TotpService::PERIOD)->seconds();
        try {
            $loginResponse = $this->post(route('login.totp'), [
                'username' => $superAdmin->username,
                'totp_code' => $nextCode,
            ]);
            $loginResponse->assertRedirect(route('platform.institutions.index'));
            $this->assertAuthenticatedAs($superAdmin);

            // Logout and attempt replay of exact same code -> must be rejected.
            $this->post(route('logout'));
            $this->post(route('login.totp'), [
                'username' => $superAdmin->username,
                'totp_code' => $nextCode,
            ])->assertSessionHasErrors('totp_code');
            $this->assertGuest();

            // Password login still works as fallback option.
            $this->post(route('login.post'), [
                'username' => $superAdmin->username,
                'password' => 'password',
            ])->assertRedirect(route('platform.institutions.index'));
            $this->assertAuthenticatedAs($superAdmin);
        } finally {
            $this->travelBack();
        }
    }

    public function test_non_super_admin_cannot_access_authenticator_page_or_login_via_totp(): void
    {
        $this->seed(SampleDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->actingAs($admin)->get(route('platform.authenticator.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('platform.authenticator.enable'), ['totp_code' => '123456'])->assertForbidden();
        $this->actingAs($admin)->post(route('platform.authenticator.regenerate'))->assertForbidden();
        $this->actingAs($admin)->delete(route('platform.authenticator.disable'), ['verification' => 'password'])->assertForbidden();

        $secret = TotpService::generateSecret();
        $admin->forceFill([
            'totp_secret' => $secret,
            'totp_confirmed_at' => now(),
        ])->save();

        $this->post(route('logout'));
        Auth::logout();

        $this->post(route('login.totp'), [
            'username' => $admin->username,
            'totp_code' => TotpService::currentCode($secret),
        ])->assertSessionHasErrors('totp_code');
        $this->assertGuest();
    }

    public function test_super_admin_can_disable_authenticator_using_totp_or_password(): void
    {
        $this->seed(SampleDataSeeder::class);
        $superAdmin = User::withoutGlobalScopes()->where('role', User::ROLE_SUPER_ADMIN)->firstOrFail();
        $secret = TotpService::generateSecret();

        $superAdmin->forceFill([
            'totp_secret' => $secret,
            'totp_confirmed_at' => now(),
        ])->save();

        $this->actingAs($superAdmin)
            ->delete(route('platform.authenticator.disable'), ['verification' => 'salah123'])
            ->assertSessionHasErrors('verification');
        $this->assertTrue($superAdmin->fresh()->hasTotpEnabled());

        $code = TotpService::currentCode($secret);
        $this->actingAs($superAdmin)
            ->delete(route('platform.authenticator.disable'), ['verification' => $code])
            ->assertRedirect(route('platform.authenticator.index'))
            ->assertSessionHas('success');

        $superAdmin->refresh();
        $this->assertFalse($superAdmin->hasTotpEnabled());
        $this->assertNull($superAdmin->totp_secret);
        $this->assertNull($superAdmin->totp_confirmed_at);
    }

    public function test_sync_super_admin_command_resets_existing_super_admin_password_and_revokes_sessions(): void
    {
        $this->seed(SampleDataSeeder::class);
        $superAdmin = User::withoutGlobalScopes()->where('role', User::ROLE_SUPER_ADMIN)->firstOrFail();

        DB::table('sessions')->insert([
            'id' => 'stale-super-session',
            'user_id' => $superAdmin->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        putenv('SUPER_ADMIN_USERNAME=boss_platform');
        putenv('SUPER_ADMIN_PASSWORD=SandiBaruSuper123');

        try {
            $this->artisan('app:sync-super-admin')->assertSuccessful();
        } finally {
            putenv('SUPER_ADMIN_USERNAME');
            putenv('SUPER_ADMIN_PASSWORD');
        }

        $superAdmin->refresh();
        $this->assertSame('boss_platform', $superAdmin->username);
        $this->assertTrue(Hash::check('SandiBaruSuper123', $superAdmin->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'stale-super-session']);
    }
}
