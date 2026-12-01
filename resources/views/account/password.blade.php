@extends('layouts.app', [
    'header' => 'Ubah Kata Sandi',
    'subheader' => 'Perbarui kata sandi akun Anda secara berkala untuk menjaga keamanan'
])

@section('content')
<div class="max-w-xl space-y-5">
    @if($isImpersonating)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium">
            Kata sandi akun tidak dapat diubah saat berada dalam mode bantuan Super Admin.
        </div>
    @elseif($isDemo)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium">
            Kata sandi akun pada lembaga demo (<span class="font-mono font-bold">DEMO</span>) dikunci agar tetap dapat digunakan bersama.
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
        <form action="{{ route('account.password.update') }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Saat Ini</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password"
                    @disabled($isDemo || $isImpersonating)
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition disabled:bg-slate-100 disabled:text-slate-400">
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Baru</label>
                <input id="password" type="password" name="password" required minlength="6" autocomplete="new-password"
                    @disabled($isDemo || $isImpersonating)
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition disabled:bg-slate-100 disabled:text-slate-400"
                    placeholder="Minimal 6 karakter">
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Kata Sandi Baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="6" autocomplete="new-password"
                    @disabled($isDemo || $isImpersonating)
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition disabled:bg-slate-100 disabled:text-slate-400"
                    placeholder="Ulangi kata sandi baru">
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route(auth()->user()->homeRouteName()) }}" class="px-4 py-2.5 text-slate-600 hover:text-slate-900 text-xs font-semibold transition">
                    Kembali
                </a>
                <button type="submit" @disabled($isDemo || $isImpersonating)
                    class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-xs transition disabled:opacity-50 disabled:cursor-not-allowed">
                    Simpan Kata Sandi
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
