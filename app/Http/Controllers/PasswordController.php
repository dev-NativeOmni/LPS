<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordController extends Controller
{
    /**
     * Show the self-service password update form.
     */
    public function edit(Request $request): View
    {
        return view('account.password', [
            'isDemo' => (bool) $request->user()->institution?->isDemo(),
            'isImpersonating' => $request->session()->has(ImpersonationController::LOG_KEY),
        ]);
    }

    /**
     * Update the authenticated user's own password.
     */
    public function update(Request $request): RedirectResponse
    {
        if ($request->session()->has(ImpersonationController::LOG_KEY)) {
            return back()->with('error', 'Kata sandi tidak dapat diubah saat berada dalam mode bantuan Super Admin.');
        }

        if ($request->user()->institution?->isDemo()) {
            return back()->with('error', 'Kata sandi akun demo tidak dapat diubah.');
        }

        $validated = $request->validate([
            'current_password' => 'required|string|current_password',
            'password' => 'required|string|min:6|confirmed|different:current_password',
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        $request->session()->regenerateToken();

        return redirect()->route('account.password.edit')
            ->with('success', 'Kata sandi Anda berhasil diperbarui.');
    }
}
