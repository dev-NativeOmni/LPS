<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F5F5F7]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - {{ $tenant?->name ?? 'LPS (Laporan Pembelajaran Siswa)' }}</title>
    <link rel="icon" type="image/png" href="/favicon.png?v=2">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-[#F5F5F7] text-slate-900 antialiased relative overflow-x-hidden flex items-center justify-center p-4 sm:p-6">
    @if(! $errors->any())
        @if($tenant)
            <x-brand-reveal mode="institution" :institution="$tenant" />
        @else
            <x-brand-reveal mode="platform" />
        @endif
    @endif
    <!-- Subtle iOS Ambient Backdrop -->
    <div class="fixed inset-0 pointer-events-none overflow-hidden" aria-hidden="true">
        <div class="absolute -top-32 -left-24 w-96 h-96 rounded-full bg-emerald-200/45 blur-3xl"></div>
        <div class="absolute -bottom-32 -right-24 w-96 h-96 rounded-full bg-sky-200/45 blur-3xl"></div>
    </div>

    <div class="relative w-full max-w-[420px] space-y-5 my-4">
        <!-- App Icon & Header -->
        <div class="text-center">
            @php $platformLogo = \App\Models\Setting::platformLogoUrl(); @endphp
            @if($tenant?->logo_path && $tenant->imageUrl('logo_path'))
                <div class="w-16 h-16 rounded-[18px] mx-auto flex items-center justify-center bg-white shadow-[0_14px_30px_-10px_rgba(15,23,42,0.22)] ring-1 ring-black/5 mb-4 p-2 overflow-hidden">
                    <img src="{{ $tenant->imageUrl('logo_path') }}" alt="{{ $tenant->name }}" class="max-h-full max-w-full object-contain">
                </div>
            @elseif($platformLogo)
                <div class="w-16 h-16 rounded-[18px] mx-auto flex items-center justify-center bg-white shadow-[0_14px_30px_-10px_rgba(15,23,42,0.22)] ring-1 ring-black/5 mb-4 p-2 overflow-hidden">
                    <img src="{{ $platformLogo }}" alt="LPS" class="max-h-full max-w-full object-contain">
                </div>
            @elseif($tenant)
                <div class="w-16 h-16 rounded-[18px] mx-auto flex items-center justify-center font-bold text-white text-2xl shadow-[0_14px_30px_-10px_rgba(15,23,42,0.22)] ring-1 ring-black/5 mb-4"
                     style="background-color: {{ $tenant->accent_color ?: '#059669' }};">
                    {{ mb_substr($tenant->name, 0, 1) }}
                </div>
            @else
                <x-lps-logo class="w-16 h-16 mx-auto mb-4 shadow-[0_14px_30px_-10px_rgba(15,23,42,0.28)] ring-1 ring-black/10 rounded-[18px]" />
            @endif

            <h1 class="text-[22px] sm:text-2xl font-semibold text-slate-900 tracking-tight">{{ $tenant?->name ?? 'LPS (Laporan Pembelajaran Siswa)' }}</h1>
            <p class="text-[13px] text-slate-500 mt-0.5">Platform Laporan Bulanan Santri &amp; Evaluasi Berkala</p>

            @if($tenant)
                <div class="mt-3 inline-flex items-center gap-2 pl-3 pr-2 py-1 rounded-full bg-white/80 backdrop-blur-md border border-black/[0.06] shadow-xs text-xs text-slate-600">
                    <span class="w-2 h-2 rounded-full" style="background-color: {{ $tenant->accent_color ?: '#059669' }}"></span>
                    <span>Token: <strong class="font-mono font-semibold text-slate-900">{{ $tenant->token }}</strong></span>
                    <form action="{{ route('gateway.reset') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="px-2 py-0.5 rounded-full bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold text-emerald-700 transition cursor-pointer">
                            Ganti
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <!-- iOS Frosted Card -->
        <div class="bg-white/85 backdrop-blur-2xl rounded-[28px] p-6 sm:p-8 shadow-[0_24px_60px_-20px_rgba(15,23,42,0.14)] ring-1 ring-black/[0.06]">
            <!-- Flash Message -->
            @if(session('success'))
                <div class="mb-5 px-4 py-3 bg-emerald-500/10 border border-emerald-500/20 text-emerald-800 rounded-2xl text-xs font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 px-4 py-3 bg-rose-500/10 border border-rose-500/20 text-rose-700 rounded-2xl text-xs font-medium">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 px-4 py-3 bg-rose-500/10 border border-rose-500/20 text-rose-700 rounded-2xl text-xs font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            @if($demoAccounts->isNotEmpty())
                <!-- One-click login for the fictional DEMO institution -->
                <div class="mb-6">
                    <p class="text-sm font-semibold text-slate-900 tracking-tight">Masuk Cepat Akun Demo</p>
                    <p class="text-xs text-slate-500 mt-0.5 mb-3">Pilih peran untuk langsung mencoba aplikasi, tanpa kata sandi.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach($demoAccounts as $demoAccount)
                            <form action="{{ route('login.demo', $demoAccount->username) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full h-full px-3.5 py-2.5 rounded-2xl bg-[#F2F2F7]/90 hover:bg-emerald-50 border border-black/[0.05] hover:border-emerald-300 text-left transition active:scale-[0.98] cursor-pointer group">
                                    <span class="block text-xs font-semibold text-slate-900 group-hover:text-emerald-800">{{ $demoAccount->role_label }}</span>
                                    <span class="block text-[11px] text-slate-500 truncate">{{ $demoAccount->name }}</span>
                                </button>
                            </form>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-3 mt-5 text-[11px] font-medium text-slate-400">
                        <span class="flex-1 h-px bg-slate-200/80"></span>
                        <span>atau masuk manual</span>
                        <span class="flex-1 h-px bg-slate-200/80"></span>
                    </div>
                </div>
            @endif

            <div x-data="{ authMode: '{{ ! $tenant && ($superAdminTotpEnabled ?? false) ? old('auth_mode', 'password') : 'password' }}', showPassword: false }">
                @if(! $tenant && ($superAdminTotpEnabled ?? false))
                    <div class="grid grid-cols-2 gap-1 p-1 mb-4 rounded-2xl bg-[#F2F2F7] border border-slate-200/80 text-xs font-semibold">
                        <button type="button" @click="authMode = 'password'"
                                :class="authMode === 'password' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
                                class="py-2 rounded-xl transition cursor-pointer">
                            Kata Sandi
                        </button>
                        <button type="button" @click="authMode = 'totp'"
                                :class="authMode === 'totp' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
                                class="py-2 rounded-xl transition cursor-pointer">
                            Google Authenticator
                        </button>
                    </div>
                @endif

                <form x-show="authMode === 'password'" action="{{ route('login.post') }}" method="POST" class="space-y-4">
                    @csrf

                    <!-- iOS Grouped Inset Fields -->
                    <div class="rounded-2xl bg-[#F2F2F7]/90 border border-slate-200/80 overflow-hidden divide-y divide-slate-200/80 focus-within:ring-2 focus-within:ring-emerald-500/70 focus-within:border-emerald-500 transition">
                        <div class="px-4 py-2.5">
                            <label for="username" class="block text-[11px] font-medium text-slate-500 mb-0.5">Nama Pengguna (Username)</label>
                            <input type="text" name="username" id="username" value="{{ old('username') }}" required autocomplete="username" @if($demoAccounts->isEmpty()) autofocus @endif
                                class="w-full bg-transparent text-[15px] text-slate-900 placeholder:text-slate-400 outline-hidden"
                                placeholder="Masukkan username">
                        </div>

                        <div class="px-4 py-2.5">
                            <label for="password" class="block text-[11px] font-medium text-slate-500 mb-0.5">Kata Sandi</label>
                            <div class="flex items-center gap-2">
                                <input :type="showPassword ? 'text' : 'password'" name="password" id="password" required autocomplete="current-password"
                                    class="w-full bg-transparent text-[15px] text-slate-900 placeholder:text-slate-400 outline-hidden"
                                    placeholder="••••••••">
                                <button type="button" @click="showPassword = !showPassword"
                                        :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                        class="shrink-0 p-1 text-slate-400 hover:text-slate-700 transition cursor-pointer">
                                    <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- iOS Switch -->
                    <div class="flex items-center justify-between px-1 pt-0.5">
                        <span class="text-[13px] text-slate-600">Ingat saya</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="remember" class="sr-only peer">
                            <span class="w-11 h-6 bg-slate-300/80 rounded-full peer peer-checked:bg-emerald-500 transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:shadow-sm after:transition-all peer-checked:after:translate-x-5"></span>
                        </label>
                    </div>

                    <button type="submit" class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-500 active:scale-[0.985] text-white rounded-2xl text-[15px] font-semibold shadow-lg shadow-emerald-600/20 transition cursor-pointer">
                        Masuk ke Sistem
                    </button>
                </form>

                @if(! $tenant && ($superAdminTotpEnabled ?? false))
                    <form x-show="authMode === 'totp'" x-cloak action="{{ route('login.totp') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="auth_mode" value="totp">

                        <div class="rounded-2xl bg-[#F2F2F7]/90 border border-slate-200/80 overflow-hidden divide-y divide-slate-200/80 focus-within:ring-2 focus-within:ring-emerald-500/70 focus-within:border-emerald-500 transition">
                            <div class="px-4 py-2.5">
                                <label for="totp_username" class="block text-[11px] font-medium text-slate-500 mb-0.5">Username Super Admin</label>
                                <input type="text" name="username" id="totp_username" value="{{ old('username') }}" required autocomplete="username"
                                    class="w-full bg-transparent text-[15px] text-slate-900 placeholder:text-slate-400 outline-hidden"
                                    placeholder="Masukkan username">
                            </div>

                            <div class="px-4 py-2.5">
                                <label for="totp_code" class="block text-[11px] font-medium text-slate-500 mb-0.5">Kode 6 Digit Google Authenticator</label>
                                <input type="text" name="totp_code" id="totp_code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"
                                    class="w-full bg-transparent text-xl font-mono font-bold tracking-[0.35em] text-slate-900 placeholder:text-slate-400 placeholder:tracking-normal placeholder:text-[15px] placeholder:font-sans placeholder:font-normal outline-hidden"
                                    placeholder="6 digit angka">
                            </div>
                        </div>

                        <div class="flex items-center justify-between px-1 pt-0.5">
                            <span class="text-[13px] text-slate-600">Ingat saya</span>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="remember" class="sr-only peer">
                                <span class="w-11 h-6 bg-slate-300/80 rounded-full peer peer-checked:bg-emerald-500 transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:shadow-sm after:transition-all peer-checked:after:translate-x-5"></span>
                            </label>
                        </div>

                        <button type="submit" class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-500 active:scale-[0.985] text-white rounded-2xl text-[15px] font-semibold shadow-lg shadow-emerald-600/20 transition cursor-pointer">
                            Masuk dengan Authenticator
                        </button>

                        <p class="text-[11px] text-center text-slate-400">
                            Khusus akun Super Admin yang telah mengaktifkan Google Authenticator.
                        </p>
                    </form>
                @endif
            </div>

            <!-- Lupa Kata Sandi Help -->
            @php
                $rawPhone = $tenant?->phone ? preg_replace('/\D+/', '', $tenant->phone) : '';
                if ($rawPhone !== '' && str_starts_with($rawPhone, '0')) {
                    $rawPhone = '62'.substr($rawPhone, 1);
                }
                $waForgotText = $tenant
                    ? "Assalamu'alaikum Admin {$tenant->name}, saya lupa kata sandi akun LPS saya. Mohon bantuan reset kata sandi."
                    : '';
            @endphp
            <div x-data="{ showForgot: false }" class="mt-4 text-center">
                <button type="button" @click="showForgot = !showForgot"
                    class="text-xs font-medium text-emerald-700 hover:text-emerald-800 transition cursor-pointer">
                    Lupa kata sandi?
                </button>

                <div x-show="showForgot" x-cloak class="mt-3 p-3.5 rounded-2xl bg-[#F2F2F7]/90 border border-black/[0.05] text-left text-xs text-slate-600 space-y-2">
                    <p class="leading-relaxed">
                        <strong>Guru, Staf, &amp; Wali Murid:</strong> Silakan hubungi Admin {{ $tenant?->name ?? 'lembaga Anda' }} untuk dibuatkan kata sandi sementara melalui menu <em>Kelola Pengguna</em>.
                    </p>
                    <p class="leading-relaxed text-[11px] text-slate-500">
                        <strong>Admin Lembaga:</strong> Hubungi pengelola platform LPS untuk reset kata sandi akun Admin.
                    </p>
                    @if($rawPhone !== '')
                        <a href="https://wa.me/{{ $rawPhone }}?text={{ rawurlencode($waForgotText) }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex w-full items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold transition">
                            Hubungi Admin via WhatsApp ({{ $tenant->phone }})
                        </a>
                    @endif
                </div>
            </div>

            <!-- Quick Demo Role Switcher -->
            {{-- Demo accounts are only offered on local development installs, never in production. --}}
            @if(app()->environment('local') && $demoAccounts->isEmpty())
            @php
                $adminUser = 'admin';
                $guruUser = 'guru';
                $waliKelasUser = 'walikelas';
                $kesantrianUser = 'kesantrian';
                $tuUser = 'tu';
                $waliMuridUser = 'walimurid1';
            @endphp
            <div class="mt-6 pt-5 border-t border-slate-200/70">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">
                        Akun Uji Coba Cepat (1-Klik)
                    </p>
                    <form action="{{ route('gateway.reset') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="text-[11px] text-emerald-700 hover:text-emerald-800 font-semibold cursor-pointer">
                            Ganti Lembaga
                        </button>
                    </form>
                </div>
                <div class="grid grid-cols-2 gap-1.5 text-[11px]">
                    <button type="button" onclick="setCreds('{{ $adminUser }}', 'password')" class="p-2.5 rounded-xl bg-[#F2F2F7] hover:bg-emerald-50 hover:text-emerald-800 border border-black/[0.04] text-left transition cursor-pointer">
                        <span class="font-semibold block text-slate-800">Admin</span>
                        <span class="text-[10px] text-slate-400 font-mono">{{ $adminUser }}</span>
                    </button>
                    <button type="button" onclick="setCreds('{{ $guruUser }}', 'password')" class="p-2.5 rounded-xl bg-[#F2F2F7] hover:bg-emerald-50 hover:text-emerald-800 border border-black/[0.04] text-left transition cursor-pointer">
                        <span class="font-semibold block text-slate-800">Guru Tahfidz</span>
                        <span class="text-[10px] text-slate-400 font-mono">{{ $guruUser }}</span>
                    </button>
                    <button type="button" onclick="setCreds('{{ $waliKelasUser }}', 'password')" class="p-2.5 rounded-xl bg-[#F2F2F7] hover:bg-emerald-50 hover:text-emerald-800 border border-black/[0.04] text-left transition cursor-pointer">
                        <span class="font-semibold block text-slate-800">Wali Kelas</span>
                        <span class="text-[10px] text-slate-400 font-mono">{{ $waliKelasUser }}</span>
                    </button>
                    <button type="button" onclick="setCreds('{{ $kesantrianUser }}', 'password')" class="p-2.5 rounded-xl bg-[#F2F2F7] hover:bg-emerald-50 hover:text-emerald-800 border border-black/[0.04] text-left transition cursor-pointer">
                        <span class="font-semibold block text-slate-800">Kesantrian</span>
                        <span class="text-[10px] text-slate-400 font-mono">{{ $kesantrianUser }}</span>
                    </button>
                    <button type="button" onclick="setCreds('{{ $tuUser }}', 'password')" class="p-2.5 rounded-xl bg-[#F2F2F7] hover:bg-emerald-50 hover:text-emerald-800 border border-black/[0.04] text-left transition cursor-pointer">
                        <span class="font-semibold block text-slate-800">TU / Keuangan</span>
                        <span class="text-[10px] text-slate-400 font-mono">{{ $tuUser }}</span>
                    </button>
                    <button type="button" onclick="setCreds('{{ $waliMuridUser }}', 'password')" class="col-span-2 p-2.5 rounded-2xl bg-emerald-50 hover:bg-emerald-100 text-emerald-900 border border-emerald-200/80 text-left transition cursor-pointer">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold block">Wali Murid</span>
                            <span class="text-[10px] bg-emerald-200/60 px-2 py-0.5 rounded-full text-emerald-800 font-mono font-bold">{{ $waliMuridUser }}</span>
                        </div>
                        <span class="text-[10px] text-emerald-700 block mt-0.5">Password: <code class="font-mono font-bold">password</code></span>
                    </button>
                </div>
            </div>
            <script>
                function setCreds(username, password) {
                    document.getElementById('username').value = username;
                    document.getElementById('password').value = password;
                }
            </script>
            @endif
        </div>

        <p class="text-center text-xs text-slate-400">
            LPS (Laporan Pembelajaran Siswa) &copy; {{ date('Y') }}
        </p>
    </div>
</body>
</html>
