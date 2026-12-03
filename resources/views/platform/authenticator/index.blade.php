@extends('layouts.app', [
    'header' => 'Google Authenticator Super Admin',
    'subheader' => 'Aktifkan login cepat 6 digit via Google Authenticator sebagai alternatif kata sandi',
])

@section('content')
<div class="max-w-3xl space-y-6">
    <!-- Status Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-2.5">
                <span class="text-sm font-bold text-slate-900">Akun Super Admin: <code class="font-mono text-emerald-700">{{ '@'.$user->username }}</code></span>
                @if($enabled)
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Aktif
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                        Belum Aktif
                    </span>
                @endif
            </div>
            <p class="text-xs text-slate-500">
                @if($enabled)
                    Diaktifkan sejak {{ $user->totp_confirmed_at?->translatedFormat('d M Y H:i') }}. Pada halaman login, Anda dapat memilih masuk menggunakan Kata Sandi atau kode 6 digit Google Authenticator.
                @else
                    Pindai QR Code di bawah menggunakan aplikasi <strong>Google Authenticator</strong> di ponsel Anda, lalu masukkan kode 6 digit untuk mengaktifkan.
                @endif
            </p>
        </div>
    </div>

    @if(! $enabled)
        <!-- Setup Card -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs flex flex-col items-center text-center space-y-4">
                <div class="w-full flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">1. Pindai QR Code</h2>
                    <form action="{{ route('platform.authenticator.regenerate') }}" method="POST">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-emerald-700 hover:underline cursor-pointer">
                            Buat Kunci Baru
                        </button>
                    </form>
                </div>

                <div class="p-3 rounded-2xl bg-white border border-slate-200 shadow-xs">
                    {!! $qrSvg !!}
                </div>

                <div x-data="{ copied: false }" class="w-full space-y-1.5">
                    <div class="text-[11px] text-slate-500">Atau masukkan kunci setup secara manual:</div>
                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200">
                        <code class="font-mono text-xs font-semibold text-slate-800 break-all select-all">{{ $formattedSecret }}</code>
                        <button type="button"
                                data-secret="{{ str_replace(' ', '', $formattedSecret) }}"
                                @click="navigator.clipboard?.writeText($el.dataset.secret).then(() => { copied = true; setTimeout(() => copied = false, 2000); })"
                                class="shrink-0 px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-700 cursor-pointer">
                            <span x-text="copied ? 'Tersalin' : 'Salin'"></span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs flex flex-col justify-between space-y-5">
                <div class="space-y-3">
                    <h2 class="text-sm font-bold text-slate-900">2. Verifikasi &amp; Aktifkan</h2>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Setelah akun muncul di aplikasi Google Authenticator (bernama <strong>LPS:{{ $user->username }}</strong>), ketik kode 6 digit yang tampil saat ini untuk menyelesaikan pemasangan.
                    </p>

                    <form action="{{ route('platform.authenticator.enable') }}" method="POST" class="space-y-4 pt-2">
                        @csrf
                        <div>
                            <label for="totp_code" class="block text-xs font-semibold text-slate-700 mb-1.5">Kode 6 Digit Google Authenticator</label>
                            <input type="text" name="totp_code" id="totp_code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" autofocus
                                   placeholder="000000"
                                   class="w-full px-4 py-3 rounded-xl border border-slate-300 text-lg font-mono font-bold tracking-[0.35em] text-center focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden">
                        </div>

                        <button type="submit" class="w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-xs transition cursor-pointer">
                            Aktifkan Google Authenticator
                        </button>
                    </form>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 text-[11px] text-slate-500 leading-relaxed">
                    Login menggunakan kata sandi tetap aktif sebagai cadangan jika perangkat Anda tidak tersedia.
                </div>
            </div>
        </div>
    @else
        <!-- Active & Disable Card -->
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 text-xs text-emerald-900 space-y-2">
            <div class="font-bold text-sm">Google Authenticator Siap Dipakai</div>
            <p class="leading-relaxed text-emerald-800">
                Lain kali saat masuk di <code class="font-mono font-semibold">/login</code>, cukup pilih tab <strong>Google Authenticator</strong>, isi username <code class="font-mono font-semibold">{{ $user->username }}</code>, dan ketik kode 6 digit dari ponsel Anda tanpa perlu mengetik kata sandi.
            </p>
        </div>

        <div class="bg-white rounded-2xl border border-rose-200/80 p-6 shadow-xs space-y-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Nonaktifkan Google Authenticator</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Masukkan kata sandi akun Super Admin atau kode 6 digit Authenticator terbaru untuk melepas tautan perangkat ini.
                </p>
            </div>

            <form action="{{ route('platform.authenticator.disable') }}" method="POST" class="flex flex-col sm:flex-row gap-3">
                @csrf
                @method('DELETE')
                <input type="text" name="verification" required placeholder="Kata sandi atau kode 6 digit"
                       class="flex-1 px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-rose-500 focus:border-rose-500 outline-hidden">
                <button type="submit" onclick="return confirm('Yakin ingin menonaktifkan login Google Authenticator?');"
                        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-semibold shadow-xs transition cursor-pointer shrink-0">
                    Nonaktifkan
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
