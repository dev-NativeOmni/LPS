<?php

namespace App\Http\Controllers;

use App\Services\QrCodeSvg;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PlatformAuthenticatorController extends Controller
{
    public const PENDING_SECRET_KEY = 'platform_totp_pending_secret';

    public function index(Request $request): View
    {
        $user = $request->user();
        $enabled = $user->hasTotpEnabled();
        $pendingSecret = null;
        $formattedSecret = null;
        $qrSvg = null;

        if (! $enabled) {
            $pendingSecret = $request->session()->get(self::PENDING_SECRET_KEY);
            if (! is_string($pendingSecret) || $pendingSecret === '') {
                $pendingSecret = TotpService::generateSecret();
                $request->session()->put(self::PENDING_SECRET_KEY, $pendingSecret);
            }

            $uri = TotpService::provisioningUri('LPS', $user->username, $pendingSecret);
            $qrSvg = QrCodeSvg::render($uri, 210);
            $formattedSecret = TotpService::formatSecret($pendingSecret);
        }

        return view('platform.authenticator.index', compact('user', 'enabled', 'qrSvg', 'formattedSecret'));
    }

    public function enable(Request $request): RedirectResponse
    {
        $request->validate([
            'totp_code' => ['required', 'string'],
        ], [
            'totp_code.required' => 'Masukkan kode 6 digit dari aplikasi Google Authenticator.',
        ]);

        $pendingSecret = $request->session()->get(self::PENDING_SECRET_KEY);
        if (! is_string($pendingSecret) || $pendingSecret === '') {
            return redirect()->route('platform.authenticator.index')->withErrors([
                'totp_code' => 'Sesi QR Code telah kedaluwarsa. Silakan pindai ulang QR Code baru.',
            ]);
        }

        $matchedStep = TotpService::verify($pendingSecret, (string) $request->input('totp_code'));
        if ($matchedStep === null) {
            return back()->withErrors([
                'totp_code' => 'Kode 6 digit tidak cocok. Pastikan waktu di ponsel Anda sinkron (otomatis) lalu coba kode terbaru.',
            ]);
        }

        $request->user()->forceFill([
            'totp_secret' => $pendingSecret,
            'totp_confirmed_at' => now(),
            'totp_last_used_step' => $matchedStep,
        ])->save();

        $request->session()->forget(self::PENDING_SECRET_KEY);

        return redirect()->route('platform.authenticator.index')
            ->with('success', 'Google Authenticator berhasil diaktifkan! Sekarang Anda bisa masuk dengan Password atau kode 6 digit Authenticator.');
    }

    public function regenerate(Request $request): RedirectResponse
    {
        $request->session()->put(self::PENDING_SECRET_KEY, TotpService::generateSecret());

        return redirect()->route('platform.authenticator.index')
            ->with('success', 'Kunci QR Code baru telah dibuat. Pindai ulang sebelum memasukkan kode 6 digit.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate([
            'verification' => ['required', 'string'],
        ], [
            'verification.required' => 'Masukkan kata sandi atau kode 6 digit Google Authenticator untuk menonaktifkan.',
        ]);

        $user = $request->user();
        $verification = (string) $request->input('verification');
        $passwordValid = Hash::check($verification, $user->password);
        $totpValid = $user->hasTotpEnabled()
            && TotpService::verify((string) $user->totp_secret, $verification, $user->totp_last_used_step) !== null;

        if (! $passwordValid && ! $totpValid) {
            return back()->withErrors([
                'verification' => 'Kata sandi atau kode Google Authenticator tidak cocok.',
            ]);
        }

        $user->forceFill([
            'totp_secret' => null,
            'totp_confirmed_at' => null,
            'totp_last_used_step' => null,
        ])->save();

        $request->session()->forget(self::PENDING_SECRET_KEY);

        return redirect()->route('platform.authenticator.index')
            ->with('success', 'Google Authenticator berhasil dinonaktifkan.');
    }
}
