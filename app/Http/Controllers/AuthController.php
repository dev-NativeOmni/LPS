<?php

namespace App\Http\Controllers;

use App\Console\Commands\SeedDemoInstitution;
use App\Models\ImpersonationLog;
use App\Models\Institution;
use App\Models\User;
use App\Services\TenantContext;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    /**
     * Show the login form.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        $tenant = TenantContext::getTenant();
        $demoAccounts = $tenant?->isDemo() ? $this->demoAccounts($tenant) : collect();
        $superAdminTotpEnabled = $tenant === null && TenantContext::withoutScope(fn () => User::where('role', User::ROLE_SUPER_ADMIN)
            ->whereNotNull('totp_secret')
            ->whereNotNull('totp_confirmed_at')
            ->exists());

        return view('auth.login', compact('tenant', 'demoAccounts', 'superAdminTotpEnabled'));
    }

    /**
     * One-click login for the seeded accounts of the fictional DEMO institution, so demo
     * credentials never have to be shared. Every other account still needs its password.
     */
    public function demoLogin(Request $request, string $username): RedirectResponse
    {
        $demo = Institution::where('token', Institution::DEMO_TOKEN)->where('is_active', true)->first();
        $user = $demo ? $this->demoAccounts($demo)->firstWhere('username', $username) : null;

        abort_if($user === null, 404);

        $request->session()->regenerate();
        Auth::login($user);
        TenantContext::setTenant($demo);

        return $this->redirectBasedOnRole($user)
            ->with('success', "Anda masuk ke lembaga demo sebagai {$user->name} ({$user->role_label}).")
            ->with('show_portal_reveal', true);
    }

    /**
     * Handle authentication attempt using username.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');
        $throttleKey = Str::transliterate(Str::lower($credentials['username']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);

            return back()->withErrors([
                'username' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$minutes} menit.",
            ])->onlyInput('username', 'gateway_mode');
        }

        $tenantId = TenantContext::getTenantId();
        $cleanUsername = strtolower(trim($credentials['username']));

        // Find user ignoring scope to inspect their institution
        $user = TenantContext::withoutScope(function () use ($cleanUsername) {
            return User::whereRaw('LOWER(username) = ?', [$cleanUsername])->first();
        });

        if ($user) {
            // If user has an institution and a different tenant is selected, ensure isolation
            if ($tenantId !== null && $user->institution_id !== null && $user->institution_id !== $tenantId && ! $user->isSuperAdmin()) {
                return back()->withErrors([
                    'username' => 'Akun ini tidak terdaftar pada lembaga yang sedang dipilih.',
                ])->onlyInput('username', 'gateway_mode');
            }

            if ($user->institution && ! $user->institution->is_active && Hash::check($credentials['password'], $user->password)) {
                return back()->withErrors([
                    'username' => 'Lembaga Anda sedang dinonaktifkan. Hubungi pengelola platform.',
                ])->onlyInput('username', 'gateway_mode');
            }

            if (Hash::check($credentials['password'], $user->password)) {
                RateLimiter::clear($throttleKey);
                $request->session()->regenerate();
                Auth::login($user, $remember);

                if ($user->institution) {
                    TenantContext::setTenant($user->institution);
                } else {
                    TenantContext::clear();
                }

                $redirect = $this->redirectBasedOnRole($user)
                    ->with('success', "Selamat datang kembali, {$user->name} ({$user->role_label})!");

                return $user->institution ? $redirect->with('show_portal_reveal', true) : $redirect;
            }
        }

        RateLimiter::hit($throttleKey, 300);

        return back()->withErrors([
            'username' => 'Username atau kata sandi yang Anda masukkan tidak sesuai.',
        ])->onlyInput('username', 'gateway_mode');
    }

    /**
     * Handle Super Admin login using a 6-digit Google Authenticator (TOTP) code.
     */
    public function loginTotp(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'totp_code' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'totp_code.required' => 'Kode 6 digit Google Authenticator wajib diisi.',
        ]);

        $remember = $request->boolean('remember');
        $throttleKey = 'totp-login|'.Str::transliterate(Str::lower($credentials['username'])).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);

            return back()->withErrors([
                'totp_code' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$minutes} menit.",
            ])->withInput([
                'username' => $credentials['username'],
                'auth_mode' => 'totp',
                'gateway_mode' => $request->input('gateway_mode'),
            ]);
        }

        $cleanUsername = strtolower(trim($credentials['username']));
        $user = TenantContext::withoutScope(function () use ($cleanUsername) {
            return User::whereRaw('LOWER(username) = ?', [$cleanUsername])->first();
        });

        if ($user !== null && $user->hasTotpEnabled()) {
            $matchedStep = TotpService::verify(
                (string) $user->totp_secret,
                $credentials['totp_code'],
                $user->totp_last_used_step,
            );

            if ($matchedStep !== null) {
                $user->forceFill(['totp_last_used_step' => $matchedStep])->save();
                RateLimiter::clear($throttleKey);
                $request->session()->regenerate();
                Auth::login($user, $remember);
                TenantContext::clear();

                $redirect = $this->redirectBasedOnRole($user)
                    ->with('success', "Selamat datang kembali, {$user->name} ({$user->role_label})!");

                return $user->institution ? $redirect->with('show_portal_reveal', true) : $redirect;
            }
        }

        RateLimiter::hit($throttleKey, 300);

        return back()->withErrors([
            'totp_code' => 'Username atau kode Google Authenticator tidak valid atau sudah digunakan.',
        ])->withInput([
            'username' => $credentials['username'],
            'auth_mode' => 'totp',
            'gateway_mode' => $request->input('gateway_mode'),
        ]);
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request): RedirectResponse
    {
        // Logging out in the middle of a support session still closes its log entry.
        if ($logId = $request->session()->get(ImpersonationController::LOG_KEY)) {
            ImpersonationLog::whereKey($logId)->whereNull('ended_at')->update(['ended_at' => now()]);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('gateway.index')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }

    /**
     * Seeded demo accounts of the given demo institution, in the seeder's display order.
     *
     * @return Collection<int, User>
     */
    private function demoAccounts(Institution $demo): Collection
    {
        $usernames = SeedDemoInstitution::accountUsernames();

        return TenantContext::withoutScope(fn () => User::query()
            ->where('institution_id', $demo->id)
            ->whereIn('username', $usernames)
            ->get())
            ->sortBy(fn (User $user) => array_search($user->username, $usernames, true))
            ->values();
    }

    /**
     * Helper redirect based on role.
     */
    private function redirectBasedOnRole(User $user): RedirectResponse
    {
        return redirect()->route($user->homeRouteName());
    }
}
