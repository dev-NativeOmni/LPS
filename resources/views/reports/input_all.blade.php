@extends('layouts.app', [
    'header' => 'Input Capaian Evaluasi Santri',
    'subheader' => $report->student->name . ' (NIS: ' . $report->student->nis . ') - Periode: ' . $report->period_title
])

@section('content')
<form action="{{ route('reports.update-record', $report->id) }}" method="POST" class="space-y-8 max-w-4xl">
    @csrf
    @method('PUT')

    <!-- Card 0: Header Info Laporan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
        <h2 class="text-base font-bold text-slate-900 mb-1">Status & Periode Laporan</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Periode</label>
                <input type="text" name="period_title" value="{{ old('period_title', $report->period_title) }}"
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition uppercase">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Terbit Dokumen</label>
                <input type="date" name="report_date" value="{{ old('report_date', \Carbon\Carbon::parse($report->report_date)->format('Y-m-d')) }}"
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition bg-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Cut-off Administrasi</label>
                <input type="date" name="cutoff_date" value="{{ old('cutoff_date', \Carbon\Carbon::parse($report->cutoff_date)->format('Y-m-d')) }}"
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition bg-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Publikasi</label>
                <select name="status" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition bg-white">
                    <option value="draft" {{ old('status', $report->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="published" {{ old('status', $report->status) == 'published' ? 'selected' : '' }}>Published</option>
                </select>
            </div>
        </div>
    </div>

    @php
        $moduleSections = [
            [
                'badge' => 'A',
                'badgeClass' => 'bg-emerald-100 text-emerald-800',
                'title' => "Modul Tahfidz Al-Qur'an",
                'subtitle' => 'Input setoran hafalan, akumulasi tilawah, dan catatan perkembangan halaqah.',
                'fields' => $tahfidzFields,
            ],
            [
                'badge' => 'B',
                'badgeClass' => 'bg-blue-100 text-blue-800',
                'title' => 'Modul Kesantrian',
                'subtitle' => 'Penilaian adab karakter, data fisik pertumbuhan, dan catatan wali asrama.',
                'fields' => $kesantrianFields,
            ],
            [
                'badge' => 'C',
                'badgeClass' => 'bg-amber-100 text-amber-800',
                'title' => 'Modul Akademik / Wali Kelas',
                'subtitle' => 'Evaluasi keaktifan belajar dan capaian kegiatan belajar mengajar formal di kelas.',
                'fields' => $academicFields,
            ],
            [
                'badge' => 'D',
                'badgeClass' => 'bg-purple-100 text-purple-800',
                'title' => 'Modul Administrasi & Keuangan',
                'subtitle' => 'Status pelunasan pembayaran SPP, laundry, dan daftar ulang.',
                'fields' => $adminFields,
            ],
        ];
    @endphp

    @foreach($moduleSections as $section)
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
            <div class="flex items-center gap-3 mb-5">
                <span class="w-7 h-7 rounded-lg {{ $section['badgeClass'] }} flex items-center justify-center font-bold text-xs">{{ $section['badge'] }}</span>
                <div>
                    <h2 class="text-base font-bold text-slate-900">{{ $section['title'] }}</h2>
                    <p class="text-xs text-slate-500">{{ $section['subtitle'] }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                @forelse($section['fields'] as $index => $fld)
                    @php
                        $val = old($fld->key, $record->getFieldValue($fld->key));
                    @endphp
                    <div class="{{ $fld->type === 'textarea' ? 'sm:col-span-3' : '' }}">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            {{ $index + 1 }}. {{ $fld->displayLabel() }}
                            @if(filled($fld->suffix) && ! str_contains(strtolower($fld->label), strtolower($fld->suffix)))
                                <span class="text-slate-400 font-normal">({{ $fld->suffix }})</span>
                            @endif
                        </label>
                        @if($fld->type === 'textarea')
                            <textarea name="{{ $fld->key }}" rows="3"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition"
                                placeholder="{{ $fld->placeholder ?? '' }}">{{ $val }}</textarea>
                        @elseif($fld->type === 'select')
                            <select name="{{ $fld->key }}"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition bg-white">
                                <option value="">{{ $fld->placeholder ?: '- Pilih -' }}</option>
                                @foreach($fld->options ?? [] as $opt)
                                    <option value="{{ $opt }}" {{ (string) $val === (string) $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="{{ $fld->type === 'number' ? 'number' : 'text' }}"
                                name="{{ $fld->key }}"
                                value="{{ $val }}"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition"
                                placeholder="{{ $fld->placeholder ?? '' }}">
                        @endif
                    </div>
                @empty
                    <p class="sm:col-span-3 text-xs text-slate-400 italic">Tidak ada item penilaian aktif pada modul ini.</p>
                @endforelse
            </div>
        </div>
    @endforeach

    <!-- Action Bar -->
    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
        <a href="{{ route('reports.show', $report->id) }}" class="px-5 py-2.5 text-slate-600 hover:text-slate-900 text-sm font-medium transition">
            Batal
        </a>
        <button type="submit" class="px-7 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-xs transition">
            Simpan Seluruh Capaian
        </button>
    </div>
</form>
@endsection

