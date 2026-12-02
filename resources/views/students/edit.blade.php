@extends('layouts.app', [
    'header' => 'Edit Data Santri',
    'subheader' => 'Perbarui data identitas santri dan penempatan kelas'
])

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
    <form action="{{ route('students.update', $student->id) }}" method="POST" class="space-y-5">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor Induk Santri (NIS) <span class="text-rose-500">*</span></label>
            <input type="text" name="nis" value="{{ old('nis', $student->nis) }}" required
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition font-mono"
                placeholder="Contoh: 0206">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap Santri <span class="text-rose-500">*</span></label>
            <input type="text" name="name" value="{{ old('name', $student->name) }}" required
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition"
                placeholder="Contoh: Abdurrahman Faiz Al Hafidz">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kelas / Rombel <span class="text-rose-500">*</span></label>
            <select name="classroom_id" required
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition bg-white">
                <option value="">-- Pilih Kelas --</option>
                @foreach($classrooms as $room)
                    <option value="{{ $room->id }}" {{ old('classroom_id', $student->classroom_id) == $room->id ? 'selected' : '' }}>
                        {{ $room->displayName() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Kelamin <span class="text-rose-500">*</span></label>
            <div class="flex items-center gap-6 mt-1">
                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="gender" value="L" {{ old('gender', $student->gender) == 'L' ? 'checked' : '' }} class="text-emerald-600 focus:ring-emerald-500">
                    <span>Laki-laki (Ikhwan)</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="gender" value="P" {{ old('gender', $student->gender) == 'P' ? 'checked' : '' }} class="text-emerald-600 focus:ring-emerald-500">
                    <span>Perempuan (Akhwat)</span>
                </label>
            </div>
        </div>

        <div class="pt-2">
            <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $student->is_active) ? 'checked' : '' }} class="rounded-sm text-emerald-600 focus:ring-emerald-500">
                <span>Santri Berstatus Aktif</span>
            </label>
        </div>

        <!-- Tautan Akun Wali Murid -->
        <div class="pt-4 border-t border-slate-200 space-y-2.5">
            <input type="hidden" name="sync_parents" value="1">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Wali Murid Tertaut</h3>
                <p class="text-xs text-slate-500 mt-0.5">Centang akun wali murid yang berhak melihat rapor santri ini.</p>
            </div>

            @php
                $selectedParents = old('parent_ids', $student->parents->pluck('id')->all());
            @endphp
            @if($parents->isEmpty())
                <p class="text-xs text-slate-400 italic p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    Belum ada akun wali murid di lembaga ini.
                </p>
            @else
                <div class="max-h-48 overflow-y-auto rounded-xl border border-slate-200 divide-y divide-slate-100 bg-slate-50/50">
                    @foreach($parents as $parent)
                        <label class="flex items-center gap-3 px-3.5 py-2.5 text-xs hover:bg-white cursor-pointer transition">
                            <input type="checkbox" name="parent_ids[]" value="{{ $parent->id }}"
                                {{ in_array($parent->id, $selectedParents) ? 'checked' : '' }}
                                class="rounded-sm text-emerald-600 focus:ring-emerald-500">
                            <div class="min-w-0 flex-1">
                                <span class="font-semibold text-slate-800">{{ $parent->name }}</span>
                                <span class="font-mono text-slate-500 ml-1">({{ '@'.$parent->username }})</span>
                                @if($parent->children->isNotEmpty())
                                    <span class="block text-[11px] text-slate-400 truncate">Anak: {{ $parent->children->pluck('name')->join(', ') }}</span>
                                @endif
                            </div>
                        </label>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="flex items-center justify-end gap-3 pt-6 border-t border-slate-200">
            <a href="{{ route('students.index') }}" class="px-5 py-2.5 text-slate-600 hover:text-slate-900 text-sm font-medium transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-xs transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection

