@extends('layouts.app', [
    'header' => 'Platform LPS',
    'subheader' => 'Pantau seluruh lembaga dan bantu admin lembaga bila ada kendala',
])

@php
    $inputClass = 'w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden';
    $labelClass = 'block text-xs font-semibold text-slate-700 mb-1';
@endphp

@section('content')
@php
    $isEditError = $errors->any() && old('_method') === 'PUT';
    $initialEditing = [
        'action' => old('edit_action', ''),
        'name' => old('name', ''),
        'token' => old('token', ''),
        'sub_title' => old('sub_title', ''),
        'city' => old('city', ''),
        'address' => old('address', ''),
        'phone' => old('phone', ''),
        'director_name' => old('director_name', ''),
        'director_title' => old('director_title', ''),
        'accent_color' => old('accent_color', '#059669'),
        'term_student' => old('term_student', 'Santri'),
        'term_teacher' => old('term_teacher', 'Guru'),
        'term_class' => old('term_class', 'Kelas'),
    ];
@endphp
<div class="space-y-6" x-data="{
    createModal: {{ ! $isEditError && $errors->hasAny(['name', 'token', 'city', 'admin_name', 'admin_username', 'admin_password']) ? 'true' : 'false' }},
    editModal: {{ $isEditError ? 'true' : 'false' }},
    editing: @js($initialEditing),
    openEdit(inst) {
        this.editing = { ...inst };
        this.editModal = true;
    }
}">
    @includeWhen(session('reset_credentials'), 'partials.reset-credentials-card')

    <!-- Platform Metrics -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        @foreach([
            ['Lembaga', $institutions->count(), $institutions->where('is_active', true)->count().' aktif'],
            ['Santri', $institutions->sum('students_count'), 'di semua lembaga'],
            ['Pengguna', $institutions->sum('users_count'), 'staf & wali murid'],
            ['Laporan Bulanan', $institutions->sum('monthly_reports_count'), 'tersimpan'],
        ] as [$label, $value, $note])
            <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
                <div class="text-xs font-medium text-slate-500">{{ $label }}</div>
                <div class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($value) }}</div>
                <div class="text-[11px] text-slate-400 mt-1">{{ $note }}</div>
            </div>
        @endforeach
    </div>

    <!-- Platform Branding / Logo Management -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-4 sm:p-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center bg-slate-900 border border-slate-800 shadow-md shrink-0 overflow-hidden {{ $platformLogoUrl ? 'p-2' : '' }}">
                    @if($platformLogoUrl)
                        <img src="{{ $platformLogoUrl }}" alt="Logo Platform LPS" class="max-h-full max-w-full object-contain">
                    @else
                        <x-lps-logo class="w-14 h-14" />
                    @endif
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Logo &amp; Branding Umum LPS</h2>
                    <p class="text-xs text-slate-500 mt-0.5 max-w-xl">
                        Logo ini ditampilkan di Gerbang Token (Gateway), halaman Login umum, dan panel platform Super Admin (serta fallback jika lembaga belum mengunggah logo sendiri).
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <form action="{{ route('platform.settings.logo') }}" method="POST" enctype="multipart/form-data" class="flex items-center gap-2">
                    @csrf
                    <label class="px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-xs transition cursor-pointer inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span>{{ $platformLogoUrl ? 'Ganti Logo' : 'Unggah Logo' }}</span>
                        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="hidden" onchange="this.form.submit()">
                    </label>
                </form>

                @if($platformLogoUrl)
                    <form action="{{ route('platform.settings.logo.delete') }}" method="POST" onsubmit="return confirm('Hapus logo kustom LPS dan kembali ke default?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-2 bg-white hover:bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs font-semibold shadow-xs transition cursor-pointer">
                            Hapus Logo
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    <!-- Institutions -->
    <section class="space-y-3">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-sm font-bold text-slate-900">Lembaga Terdaftar</h2>
            <button type="button" @click="createModal = true"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-xs transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Lembaga</span>
            </button>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            @forelse($institutions as $inst)
                <article class="min-w-0 bg-white rounded-2xl border border-slate-200 shadow-xs p-4 sm:p-5 space-y-4 {{ $inst->is_active ? '' : 'opacity-75' }}">
                    <header class="flex items-start gap-3">
                        @if($inst->logo_path && $inst->imageUrl('logo_path'))
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-white border border-slate-200 shadow-xs p-1 shrink-0 overflow-hidden">
                                <img src="{{ $inst->imageUrl('logo_path') }}" alt="{{ $inst->name }}" class="max-h-full max-w-full object-contain">
                            </div>
                        @else
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center font-bold text-white shrink-0" style="background-color: {{ $inst->accent_color ?: '#059669' }};">
                                {{ mb_substr($inst->name, 0, 1) }}
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold text-slate-900 leading-snug">{{ $inst->name }}</h3>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[11px]">
                                <span class="font-mono font-bold px-1.5 py-0.5 rounded-sm bg-slate-100 text-slate-700 border border-slate-200">{{ $inst->token }}</span>
                                <span class="text-slate-400">{{ $inst->city }}</span>
                                <span class="px-2 py-0.5 rounded-full font-semibold border {{ $inst->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                    {{ $inst->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                        </div>
                    </header>

                    <dl class="grid grid-cols-4 gap-2 text-center">
                        @foreach(['Santri' => $inst->students_count, 'Kelas' => $inst->classrooms_count, 'Pengguna' => $inst->users_count, 'Laporan' => $inst->monthly_reports_count] as $label => $count)
                            <div class="rounded-xl bg-slate-50 py-2">
                                <dd class="text-base font-bold text-slate-900">{{ number_format($count) }}</dd>
                                <dt class="text-[10px] text-slate-500">{{ $label }}</dt>
                            </div>
                        @endforeach
                    </dl>

                    <p class="text-[11px] text-slate-500">
                        Aktivitas laporan terakhir:
                        <strong class="text-slate-700">
                            {{ $inst->monthly_reports_max_updated_at ? \Carbon\Carbon::parse($inst->monthly_reports_max_updated_at)->diffForHumans() : 'belum ada' }}
                        </strong>
                    </p>

                    <div class="space-y-2">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Bantu sebagai Admin</div>
                        @forelse($inst->admins as $admin)
                            <div class="flex items-stretch gap-2">
                                <form method="POST" action="{{ route('platform.institutions.impersonate', [$inst, $admin->id]) }}"
                                      class="flex-1 min-w-0"
                                      onsubmit="return confirm('Masuk ke {{ addslashes($inst->name) }} sebagai {{ addslashes($admin->name) }}? Sesi ini akan dicatat.')">
                                    @csrf
                                    <button type="submit" class="w-full h-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl border border-slate-200 hover:border-emerald-400 hover:bg-emerald-50/50 text-left transition cursor-pointer">
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-slate-800 truncate">{{ $admin->name }}</span>
                                            <span class="block text-[11px] font-mono text-slate-400">{{ '@'.$admin->username }}</span>
                                        </span>
                                        <span class="shrink-0 text-xs font-semibold text-emerald-700">Masuk &rarr;</span>
                                    </button>
                                </form>
                                @if(! $inst->isDemo())
                                    <form method="POST" action="{{ route('platform.institutions.reset-admin-password', [$inst, $admin->id]) }}"
                                          class="shrink-0"
                                          onsubmit="return confirm('Reset kata sandi admin {{ addslashes($admin->name) }}? Sesi login lama akan langsung dikeluarkan.')">
                                        @csrf
                                        <button type="submit" title="Reset kata sandi admin" class="h-full px-3 py-2 rounded-xl border border-slate-200 bg-white hover:border-amber-300 hover:bg-amber-50 text-xs font-semibold text-slate-700 hover:text-amber-800 transition cursor-pointer">
                                            Reset Sandi
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">Lembaga ini belum memiliki akun Admin.</p>
                        @endforelse
                    </div>

                    <footer class="flex flex-col sm:flex-row sm:items-center gap-2 pt-1">
                        <p class="flex-1 text-[11px] text-slate-400">Logo, stempel, dan tanda tangan diatur oleh admin lembaga.</p>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button"
                                    @click="openEdit(@js([
                                        'action' => route('platform.institutions.update', $inst),
                                        'name' => $inst->name,
                                        'token' => $inst->token,
                                        'sub_title' => $inst->sub_title ?? '',
                                        'city' => $inst->city,
                                        'address' => $inst->address ?? '',
                                        'phone' => $inst->phone ?? '',
                                        'director_name' => $inst->director_name,
                                        'director_title' => $inst->director_title,
                                        'accent_color' => $inst->accent_color ?: '#059669',
                                        'term_student' => $inst->term_student ?: 'Santri',
                                        'term_teacher' => $inst->term_teacher ?: 'Guru',
                                        'term_class' => $inst->term_class ?: 'Kelas',
                                    ]))"
                                    class="px-3 py-2 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition">
                                Edit Detail
                            </button>
                            <form method="POST" action="{{ route('platform.institutions.toggle', $inst) }}"
                                  onsubmit="return confirm('{{ $inst->is_active ? 'Nonaktifkan lembaga ini? Semua penggunanya tidak bisa masuk sampai diaktifkan kembali.' : 'Aktifkan kembali lembaga ini?' }}')">
                                @csrf
                                <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold border transition {{ $inst->is_active ? 'bg-white border-amber-200 text-amber-700 hover:bg-amber-50' : 'bg-white border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}">
                                    {{ $inst->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </div>
                    </footer>
                </article>
            @empty
                <p class="text-sm text-slate-400 bg-white rounded-2xl border border-slate-200 p-8 text-center lg:col-span-2">Belum ada lembaga terdaftar.</p>
            @endforelse
        </div>
    </section>

    <!-- Support Session Log -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-4 sm:p-5">
        <h2 class="text-sm font-bold text-slate-900">Riwayat Sesi Bantuan</h2>
        <p class="text-xs text-slate-500 mt-0.5 mb-3">Setiap kali Super Admin masuk sebagai admin lembaga tercatat di sini.</p>
        <ul class="divide-y divide-slate-100">
            @forelse($supportSessions as $session)
                <li class="py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-xs">
                    <span class="text-slate-700">
                        <strong>{{ $session->institution?->name ?? 'Lembaga terhapus' }}</strong>
                        sebagai {{ $session->impersonatedUser?->name ?? 'akun terhapus' }}
                    </span>
                    <span class="text-slate-400">
                        {{ $session->started_at->translatedFormat('d M Y H:i') }}
                        &ndash;
                        {{ $session->ended_at?->translatedFormat('H:i') ?? 'masih berlangsung' }}
                    </span>
                </li>
            @empty
                <li class="py-3 text-xs text-slate-400">Belum ada sesi bantuan.</li>
            @endforelse
        </ul>
    </section>

    <!-- Create Institution Modal -->
    <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-900/60" @keydown.escape.window="createModal = false">
        <div class="bg-white w-full sm:max-w-lg max-h-[92vh] overflow-y-auto rounded-t-3xl sm:rounded-3xl p-5 sm:p-7 shadow-2xl" @click.outside="createModal = false">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <h3 class="text-base font-bold text-slate-900">Tambah Lembaga Baru</h3>
                <button type="button" @click="createModal = false" class="p-1 text-slate-400 hover:text-slate-600" aria-label="Tutup">&times;</button>
            </div>

            <form action="{{ route('platform.institutions.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="{{ $labelClass }}">Nama Lembaga / Pesantren</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Pondok Pesantren Al-Hikmah" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Token Akses Lembaga (opsional)</label>
                    <input type="text" name="token" value="{{ old('token') }}" placeholder="Kosongkan untuk dibuat otomatis" class="{{ $inputClass }} font-mono uppercase">
                    <p class="text-[11px] text-slate-400 mt-1">Dipakai guru dan wali murid untuk memilih lembaga saat masuk.</p>
                </div>
                <div>
                    <label class="{{ $labelClass }}">Kota</label>
                    <input type="text" name="city" value="{{ old('city') }}" required class="{{ $inputClass }}">
                    <p class="text-[11px] text-slate-400 mt-1">Pimpinan, logo, stempel, dan warna dilengkapi sendiri oleh admin lembaga di Profil Lembaga.</p>
                </div>

                <fieldset class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                    <legend class="px-1 text-xs font-bold text-slate-800">Akun Admin Lembaga</legend>
                    <p class="text-[11px] text-slate-500">Admin inilah yang mengelola data lembaga. Berikan username dan password ini kepada pengelola lembaga.</p>
                    <div>
                        <label class="{{ $labelClass }}">Nama Admin</label>
                        <input type="text" name="admin_name" value="{{ old('admin_name') }}" required class="{{ $inputClass }}">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="{{ $labelClass }}">Username</label>
                            <input type="text" name="admin_username" value="{{ old('admin_username') }}" required class="{{ $inputClass }} font-mono">
                        </div>
                        <div>
                            <label class="{{ $labelClass }}">Password (min. 8 karakter)</label>
                            <input type="password" name="admin_password" required minlength="8" autocomplete="new-password" class="{{ $inputClass }}">
                        </div>
                    </div>
                </fieldset>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2">
                    <button type="button" @click="createModal = false" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200 transition">Batal</button>
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">Buat Lembaga & Admin</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Institution Modal -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-900/60" @keydown.escape.window="editModal = false">
        <div class="bg-white w-full sm:max-w-lg max-h-[92vh] overflow-y-auto rounded-t-3xl sm:rounded-3xl p-5 sm:p-7 shadow-2xl" @click.outside="editModal = false">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <h3 class="text-base font-bold text-slate-900">Edit Detail Lembaga</h3>
                <button type="button" @click="editModal = false" class="p-1 text-slate-400 hover:text-slate-600" aria-label="Tutup">&times;</button>
            </div>

            <form :action="editing.action" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="edit_action" :value="editing.action">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="{{ $labelClass }}">Nama Lembaga / Pesantren</label>
                        <input type="text" name="name" x-model="editing.name" required class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Token Akses Lembaga</label>
                        <input type="text" name="token" x-model="editing.token" required class="{{ $inputClass }} font-mono uppercase">
                    </div>
                </div>

                <div>
                    <label class="{{ $labelClass }}">Sub Judul / Tagline (opsional)</label>
                    <input type="text" name="sub_title" x-model="editing.sub_title" class="{{ $inputClass }}">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="{{ $labelClass }}">Kota</label>
                        <input type="text" name="city" x-model="editing.city" required class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">No. Telepon (opsional)</label>
                        <input type="text" name="phone" x-model="editing.phone" class="{{ $inputClass }}">
                    </div>
                </div>

                <div>
                    <label class="{{ $labelClass }}">Alamat (opsional)</label>
                    <textarea name="address" rows="2" x-model="editing.address" class="{{ $inputClass }}"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="{{ $labelClass }}">Nama Pimpinan</label>
                        <input type="text" name="director_name" x-model="editing.director_name" required class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Jabatan Pimpinan</label>
                        <input type="text" name="director_title" x-model="editing.director_title" required class="{{ $inputClass }}">
                    </div>
                </div>

                <div>
                    <label class="{{ $labelClass }}">Warna Aksen</label>
                    <div class="flex items-center gap-2">
                        <input type="color" x-model="editing.accent_color" class="h-9 w-12 rounded-lg border border-slate-300 cursor-pointer p-0.5 bg-white">
                        <input type="text" name="accent_color" x-model="editing.accent_color" required class="{{ $inputClass }} font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="{{ $labelClass }}">Sebutan Siswa</label>
                        <select name="term_student" x-model="editing.term_student" class="{{ $inputClass }}">
                            <option value="Santri">Santri</option>
                            <option value="Siswa">Siswa</option>
                        </select>
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Sebutan Pengajar</label>
                        <select name="term_teacher" x-model="editing.term_teacher" class="{{ $inputClass }}">
                            <option value="Guru">Guru</option>
                            <option value="Musyrif">Musyrif</option>
                        </select>
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Sebutan Rombel</label>
                        <select name="term_class" x-model="editing.term_class" class="{{ $inputClass }}">
                            <option value="Kelas">Kelas</option>
                            <option value="Halaqah">Halaqah</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200 transition">Batal</button>
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
