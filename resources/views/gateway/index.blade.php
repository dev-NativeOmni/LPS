<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F5F5F7]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerbang Akses Lembaga - LPS (Laporan Pembelajaran Siswa)</title>
    <link rel="icon" type="image/png" href="/favicon.png?v=2">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-[#F5F5F7] text-slate-900 antialiased relative overflow-x-hidden flex items-center justify-center p-4 sm:p-6" x-data="{ mode: '{{ (old('gateway_mode') === 'admin' || old('auth_mode') === 'totp') ? 'admin' : 'token' }}', adminAuthMode: '{{ old('auth_mode', ($superAdminTotpEnabled ?? false) ? 'totp' : 'password') }}', showAdminPassword: false }">
    @if(! $errors->any() && old('gateway_mode') !== 'admin')
        <x-brand-reveal mode="platform" />
    @endif
    <!-- Subtle iOS Ambient Backdrop -->
    <div class="fixed inset-0 pointer-events-none overflow-hidden" aria-hidden="true">
        <div class="absolute -top-32 -left-24 w-96 h-96 rounded-full bg-emerald-200/45 blur-3xl"></div>
        <div class="absolute -bottom-32 -right-24 w-96 h-96 rounded-full bg-sky-200/45 blur-3xl"></div>
    </div>

    <div class="relative w-full max-w-[420px] space-y-5 my-4">
        <!-- App Icon & Header (Logo can be clicked to toggle Super Admin login) -->
        <div class="text-center">
            @php $platformLogo = \App\Models\Setting::platformLogoUrl(); @endphp
            <button type="button" @click="mode = (mode === 'token' ? 'admin' : 'token')"
                    title="Akses Platform"
                    class="w-16 h-16 rounded-[18px] bg-white hover:scale-[1.03] active:scale-95 mx-auto flex items-center justify-center shadow-[0_14px_30px_-10px_rgba(15,23,42,0.25)] ring-1 ring-black/5 mb-4 transition cursor-pointer select-none overflow-hidden {{ $platformLogo ? 'p-2' : '' }}">
                @if($platformLogo)
                    <img src="{{ $platformLogo }}" alt="Logo LPS" class="max-h-full max-w-full object-contain">
                @else
                    <x-lps-logo class="w-16 h-16" />
                @endif
            </button>
            <h1 class="text-[22px] sm:text-2xl font-semibold text-slate-900 tracking-tight">LPS</h1>
            <p class="text-xs font-semibold text-emerald-700 tracking-wide mt-0.5">Laporan Pembelajaran Siswa</p>
            <p class="text-[13px] text-slate-500 mt-1" x-show="mode === 'token'">Sistem Pelaporan &amp; Evaluasi Santri Berbasis Lembaga Mandiri</p>
            <p class="text-[13px] text-emerald-700 mt-1 font-medium" x-show="mode === 'admin'" x-cloak>Portal Khusus Super Admin Platform</p>
        </div>

        <!-- 1. Form Token Lembaga (Default) -->
        <div x-show="mode === 'token'" class="bg-white/85 backdrop-blur-2xl rounded-[28px] p-6 sm:p-8 shadow-[0_24px_60px_-20px_rgba(15,23,42,0.14)] ring-1 ring-black/[0.06] space-y-5">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-700 text-[11px] font-semibold mb-2">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    Akses Lembaga
                </div>
                <h2 class="text-lg font-semibold text-slate-900 tracking-tight">Masukkan Token Lembaga</h2>
                <p class="text-xs text-slate-500 mt-0.5">Masukkan kode unik lembaga Anda untuk menuju portal login.</p>
            </div>

            <!-- Flash Messages -->
            @if(session('success'))
                <div class="px-4 py-3 bg-emerald-500/10 border border-emerald-500/20 text-emerald-800 rounded-2xl text-xs font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('info'))
                <div class="px-4 py-3 bg-sky-500/10 border border-sky-500/20 text-sky-800 rounded-2xl text-xs font-medium">
                    {{ session('info') }}
                </div>
            @endif

            @if(session('error'))
                <div class="px-4 py-3 bg-rose-500/10 border border-rose-500/20 text-rose-700 rounded-2xl text-xs font-medium">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="px-4 py-3 bg-rose-500/10 border border-rose-500/20 text-rose-700 rounded-2xl text-xs font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('gateway.verify') }}" method="POST" class="space-y-4">
                @csrf

                <div class="rounded-2xl bg-[#F2F2F7]/90 border border-slate-200/80 px-4 py-2.5 focus-within:ring-2 focus-within:ring-emerald-500/70 focus-within:border-emerald-500 transition">
                    <label for="token" class="block text-[11px] font-medium text-slate-500 mb-0.5">Kode / Token Lembaga</label>
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                        <input type="text" name="token" id="token" value="{{ old('token') }}" required autofocus
                            class="w-full bg-transparent text-base font-mono font-bold uppercase tracking-wider text-slate-900 placeholder:normal-case placeholder:font-sans placeholder:font-normal placeholder:text-sm placeholder:tracking-normal placeholder:text-slate-400 outline-hidden"
                            placeholder="Masukkan token lembaga"
                            style="text-transform: uppercase;">
                    </div>
                </div>

                <button type="submit" class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-500 active:scale-[0.985] text-white rounded-2xl text-[15px] font-semibold shadow-lg shadow-emerald-600/20 transition cursor-pointer">
                    Lanjutkan &rarr;
                </button>
            </form>

            <!-- Demo institution shortcut & alternative logins -->
            <div class="pt-4 border-t border-slate-200/70 space-y-2.5">
                @if($demoInstitution)
                    <a href="{{ route('gateway.direct', $demoInstitution->token) }}" class="w-full py-2.5 px-3.5 rounded-2xl bg-emerald-500/10 hover:bg-emerald-500/15 text-emerald-800 text-xs font-semibold flex items-center justify-between transition border border-emerald-500/20">
                        <span class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Coba Lembaga Demo ({{ $demoInstitution->token }})</span>
                        </span>
                        <span>&rarr;</span>
                    </a>
                @endif

                <div class="flex items-center justify-between text-xs pt-0.5 px-1">
                    <a href="{{ route('login') }}" class="text-slate-500 hover:text-emerald-700 font-medium transition">
                        Form Login Reguler
                    </a>
                    <button type="button" @click="mode = 'admin'" class="text-slate-500 hover:text-slate-900 font-medium transition cursor-pointer">
                        Akses Super Admin
                    </button>
                </div>
            </div>
        </div>

        <!-- 2. Form Login Super Admin (Hidden, revealed by clicking logo or link) -->
        <div x-show="mode === 'admin'" x-cloak class="bg-white/85 backdrop-blur-2xl rounded-[28px] p-6 sm:p-8 shadow-[0_24px_60px_-20px_rgba(15,23,42,0.14)] ring-1 ring-black/[0.06] space-y-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-900 text-emerald-400 text-[11px] font-semibold mb-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        Master Control
                    </div>
                    <h2 class="text-lg font-semibold text-slate-900 tracking-tight">Masuk Super Admin</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Akses pengelola platform multi-tenant.</p>
                </div>
                <button type="button" @click="mode = 'token'" class="px-3 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-xs font-medium text-slate-600 transition cursor-pointer">
                    Kembali
                </button>
            </div>

            @if($errors->any())
                <div class="px-4 py-3 bg-rose-500/10 border border-rose-500/20 text-rose-700 rounded-2xl text-xs font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            @if($superAdminTotpEnabled ?? false)
                <div class="grid grid-cols-2 gap-1 p-1 rounded-2xl bg-[#F2F2F7] border border-slate-200/80 text-xs font-semibold">
                    <button type="button" @click="adminAuthMode = 'totp'"
                            :class="adminAuthMode === 'totp' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-500 hover:text-slate-900'"
                            class="py-2 rounded-xl transition cursor-pointer">
                        Google Authenticator
                    </button>
                    <button type="button" @click="adminAuthMode = 'password'"
                            :class="adminAuthMode === 'password' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-500 hover:text-slate-900'"
                            class="py-2 rounded-xl transition cursor-pointer">
                        Kata Sandi
                    </button>
                </div>

                <form x-show="adminAuthMode === 'totp'" x-cloak action="{{ route('login.totp') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="auth_mode" value="totp">
                    <input type="hidden" name="gateway_mode" value="admin">

                    <div class="rounded-2xl bg-[#F2F2F7]/90 border border-slate-200/80 overflow-hidden divide-y divide-slate-200/80 focus-within:ring-2 focus-within:ring-slate-900/30 focus-within:border-slate-500 transition">
                        <div class="px-4 py-2.5">
                            <label for="admin_totp_username" class="block text-[11px] font-medium text-slate-500 mb-0.5">Username Master</label>
                            <input type="text" name="username" id="admin_totp_username" value="{{ old('username') }}" required autocomplete="username"
                                class="w-full bg-transparent text-[15px] text-slate-900 placeholder:text-slate-400 outline-hidden"
                                placeholder="Username super admin">
                        </div>

                        <div class="px-4 py-2.5">
                            <label for="admin_totp_code" class="block text-[11px] font-medium text-slate-500 mb-0.5">Kode 6 Digit Google Authenticator</label>
                            <input type="text" name="totp_code" id="admin_totp_code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"
                                class="w-full bg-transparent text-xl font-mono font-bold tracking-[0.35em] text-slate-900 placeholder:text-slate-400 placeholder:tracking-normal placeholder:text-[15px] placeholder:font-sans placeholder:font-normal outline-hidden"
                                placeholder="6 digit angka">
                        </div>
                    </div>

                    <button type="submit" class="w-full py-3.5 bg-slate-900 hover:bg-slate-800 active:scale-[0.985] text-white rounded-2xl text-[15px] font-semibold shadow-lg shadow-slate-900/20 transition cursor-pointer">
                        Masuk dengan Authenticator
                    </button>
                </form>
            @endif

            <form x-show="adminAuthMode === 'password'" action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="gateway_mode" value="admin">

                <div class="rounded-2xl bg-[#F2F2F7]/90 border border-slate-200/80 overflow-hidden divide-y divide-slate-200/80 focus-within:ring-2 focus-within:ring-slate-900/30 focus-within:border-slate-500 transition">
                    <div class="px-4 py-2.5">
                        <label for="admin_username" class="block text-[11px] font-medium text-slate-500 mb-0.5">Username Master</label>
                        <input type="text" name="username" id="admin_username" value="{{ old('username') }}" required autocomplete="username"
                            class="w-full bg-transparent text-[15px] text-slate-900 placeholder:text-slate-400 outline-hidden"
                            placeholder="Username super admin">
                    </div>

                    <div class="px-4 py-2.5">
                        <label for="admin_password" class="block text-[11px] font-medium text-slate-500 mb-0.5">Kata Sandi</label>
                        <div class="flex items-center gap-2">
                            <input :type="showAdminPassword ? 'text' : 'password'" name="password" id="admin_password" required autocomplete="current-password"
                                class="w-full bg-transparent text-[15px] text-slate-900 placeholder:text-slate-400 outline-hidden"
                                placeholder="••••••••">
                            <button type="button" @click="showAdminPassword = !showAdminPassword"
                                    :aria-label="showAdminPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                    class="shrink-0 p-1 text-slate-400 hover:text-slate-700 transition cursor-pointer">
                                <svg x-show="!showAdminPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <svg x-show="showAdminPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full py-3.5 bg-slate-900 hover:bg-slate-800 active:scale-[0.985] text-white rounded-2xl text-[15px] font-semibold shadow-lg shadow-slate-900/20 transition cursor-pointer">
                    Masuk sebagai Super Admin
                </button>
            </form>
        </div>

        <!-- Footer Info -->
        <p class="text-center text-xs text-slate-400">
            LPS (Laporan Pembelajaran Siswa) &copy; {{ date('Y') }}. Hak Cipta Dilindungi.
        </p>
    </div>
</body>
</html>
