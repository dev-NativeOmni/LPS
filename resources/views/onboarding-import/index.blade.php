@extends('layouts.app', [
    'header' => 'Impor Awal Lembaga',
    'subheader' => 'Isi data kelas, guru/penanggung jawab, santri, dan akun wali murid sekaligus dalam 1 file Excel multi-sheet'
])

@section('content')
<div class="space-y-6">
    @includeWhen(\App\Services\ImportCredentialStore::has(), 'partials.import-credentials-banner')

    <!-- Current Master Data Summary -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total {{ \App\Models\Institution::term('class') }}</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $classroomsCount }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Guru &amp; Staf</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $staffCount }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total {{ \App\Models\Institution::term('student') }}</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $studentsCount }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Akun Wali Murid</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $parentsCount }}</div>
        </div>
    </div>

    @if($importSummary)
        <div class="bg-white rounded-2xl border border-emerald-200 p-5 shadow-xs space-y-3">
            <h2 class="text-sm font-bold text-slate-900">Ringkasan Hasil Impor Terakhir</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                    <span class="text-slate-500 block">Kelas</span>
                    <span class="font-bold text-slate-900 text-sm">
                        {{ $importSummary['classrooms_created'] + $importSummary['classrooms_auto_created'] }} baru
                    </span>
                    <span class="text-[11px] text-slate-500 block">
                        {{ $importSummary['classrooms_updated'] }} diperbarui
                        @if($importSummary['classrooms_auto_created'] > 0)
                            &bull; {{ $importSummary['classrooms_auto_created'] }} auto-buat
                        @endif
                    </span>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                    <span class="text-slate-500 block">Guru &amp; Penanggung Jawab</span>
                    <span class="font-bold text-slate-900 text-sm">{{ $importSummary['staff_created'] }} baru</span>
                    <span class="text-[11px] text-slate-500 block">{{ $importSummary['staff_updated'] }} diperbarui</span>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                    <span class="text-slate-500 block">{{ \App\Models\Institution::term('student') }}</span>
                    <span class="font-bold text-slate-900 text-sm">{{ $importSummary['students_created'] }} baru</span>
                    <span class="text-[11px] text-slate-500 block">{{ $importSummary['students_updated'] }} diperbarui</span>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                    <span class="text-slate-500 block">Akun Wali Murid</span>
                    <span class="font-bold text-slate-900 text-sm">{{ $importSummary['parents_created'] }} baru</span>
                    <span class="text-[11px] text-slate-500 block">{{ $importSummary['parents_linked'] }} ditautkan (kakak-adik)</span>
                </div>
            </div>
        </div>
    @endif

    <!-- Two-step Onboarding Flow -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Step 1: Download Template -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs flex flex-col justify-between space-y-5">
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold flex items-center justify-center shrink-0">1</span>
                    <h2 class="text-base font-bold text-slate-900">Unduh Template Excel Multi-Sheet</h2>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed">
                    Satu berkas Excel sudah berisi 3 tab data yang diproses otomatis secara berurutan, plus 1 tab <strong>Panduan</strong>:
                </p>

                <div class="space-y-2.5 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                        <div class="font-bold text-slate-800">Tab 1: <code class="text-emerald-700">1_Kelas</code> <span class="font-normal text-slate-400">(opsional)</span></div>
                        <p class="text-slate-500 mt-0.5">Daftar kelas &amp; target juz. Jika dikosongkan, kelas di tab 2/3 tetap <strong>dibuatkan otomatis</strong>.</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                        <div class="font-bold text-slate-800">Tab 2: <code class="text-emerald-700">2_Guru_PJ</code></div>
                        <p class="text-slate-500 mt-0.5">Data guru tahfidz, wali kelas, kesantrian, TU, &amp; kelas binaannya. Username &amp; password boleh dikosongkan untuk dibuat otomatis.</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                        <div class="font-bold text-slate-800">Tab 3: <code class="text-emerald-700">3_Santri_dan_Wali</code></div>
                        <p class="text-slate-500 mt-0.5">Data santri sekaligus nama &amp; No. WA wali murid. Anak dengan No. WA wali yang sama otomatis digabung ke <strong>1 akun orang tua</strong>.</p>
                    </div>
                </div>
            </div>

            <div class="pt-2">
                <a href="{{ route('onboarding-import.template') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-800 rounded-xl text-xs font-semibold shadow-xs transition">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Unduh Template_Impor_Awal_LPS.xlsx</span>
                </a>
            </div>
        </div>

        <!-- Step 2: Upload Workbook -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs flex flex-col justify-between space-y-5">
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center shrink-0">2</span>
                    <h2 class="text-base font-bold text-slate-900">Unggah &amp; Proses Data Sekaligus</h2>
                </div>

                <ul class="text-xs text-slate-600 space-y-1.5 list-disc pl-4">
                    <li>Aman diunggah ulang: data dicocokkan lewat <strong>Nama Kelas</strong>, <strong>Username / No. WA</strong>, dan <strong>NIS</strong> agar tidak terjadi duplikasi.</li>
                    <li>Password akun lama yang sudah terdaftar tidak akan tertimpa jika kolom Password dikosongkan.</li>
                    <li>Setelah selesai, daftar username &amp; password sementara untuk semua akun baru dapat langsung diunduh dalam 1 file Excel lengkap dengan link WhatsApp.</li>
                </ul>

                <form action="{{ route('onboarding-import.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4 pt-2">
                    @csrf
                    <div>
                        <label for="onboarding-file" class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Berkas Excel (.xlsx / .xls)</label>
                        <input id="onboarding-file" type="file" name="file" accept=".xlsx,.xls" required
                               class="w-full text-xs text-slate-600 p-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                    </div>

                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-xs transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-9l-4-4m0 0L8 7m4-4v12"/>
                        </svg>
                        <span>Impor Data Lembaga Sekarang</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
