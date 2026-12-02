@php
    $creds = session('reset_credentials');
    $waNumber = \App\Services\ParentAccountProvisioner::toWaMeNumber($creds['phone'] ?? null);
    $waText = "Assalamu'alaikum {$creds['name']},\n\n"
        ."Akun LPS ({$creds['role_label']}) Anda di {$creds['institution']} siap digunakan.\n"
        ."Username: {$creds['username']}\n"
        ."Kata Sandi Sementara: {$creds['password']}\n\n"
        ."Masuk melalui: {$creds['portal_url']}\n"
        ."Demi keamanan, segera ganti kata sandi melalui menu \"Ubah Kata Sandi\" setelah login.";
    $copyText = "Portal: {$creds['portal_url']}\nUsername: {$creds['username']}\nPassword Sementara: {$creds['password']}";
@endphp
<div x-data="{ copied: false }" class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 sm:p-5 shadow-xs space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h3 class="text-sm font-bold text-emerald-950">{{ $creds['title'] ?? 'Kata Sandi Sementara (Hanya Ditampilkan Sekali)' }}</h3>
            <p class="text-xs text-emerald-800 mt-0.5">
                Untuk <strong>{{ $creds['name'] }}</strong> ({{ $creds['role_label'] }}) &bull; {{ $creds['institution'] }}. Segera kirimkan dan minta pengguna menggantinya setelah login.
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button"
                data-copy="{{ $copyText }}"
                @click="navigator.clipboard?.writeText($el.dataset.copy).then(() => { copied = true; setTimeout(() => copied = false, 2000); })"
                class="px-3 py-2 rounded-xl bg-white hover:bg-emerald-100 border border-emerald-200 text-emerald-900 text-xs font-semibold transition cursor-pointer">
                <span x-text="copied ? 'Tersalin!' : 'Salin'"></span>
            </button>
            <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
                <span>Kirim via WhatsApp</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 bg-white/80 rounded-xl border border-emerald-200/80 p-3 text-xs">
        <div>
            <span class="text-slate-500 block text-[10px] uppercase tracking-wider font-semibold">Username</span>
            <code class="font-mono font-bold text-slate-900 text-sm">{{ $creds['username'] }}</code>
        </div>
        <div>
            <span class="text-slate-500 block text-[10px] uppercase tracking-wider font-semibold">Kata Sandi Sementara</span>
            <code class="font-mono font-bold text-emerald-800 text-sm select-all">{{ $creds['password'] }}</code>
        </div>
    </div>
</div>
