@extends('layouts.app', [
    'header' => 'Tambah Santri Baru',
    'subheader' => 'Daftarkan data santri baru ke dalam sistem'
])

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
    <form action="{{ route('students.store') }}" method="POST" class="space-y-5">
        @csrf

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor Induk Santri (NIS) <span class="text-rose-500">*</span></label>
            <input type="text" name="nis" value="{{ old('nis') }}" required
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition font-mono"
                placeholder="Contoh: 0206">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap Santri <span class="text-rose-500">*</span></label>
            <input type="text" name="name" value="{{ old('name') }}" required
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition"
                placeholder="Contoh: Abdurrahman Faiz Al Hafidz">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kelas / Rombel <span class="text-rose-500">*</span></label>
            <select name="classroom_id" required
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition bg-white">
                <option value="">-- Pilih Kelas --</option>
                @foreach($classrooms as $room)
                    <option value="{{ $room->id }}" {{ old('classroom_id') == $room->id ? 'selected' : '' }}>
                        {{ $room->displayName() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Kelamin <span class="text-rose-500">*</span></label>
            <div class="flex items-center gap-6 mt-1">
                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="gender" value="L" {{ old('gender', 'L') == 'L' ? 'checked' : '' }} class="text-emerald-600 focus:ring-emerald-500">
                    <span>Laki-laki (Ikhwan)</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="gender" value="P" {{ old('gender') == 'P' ? 'checked' : '' }} class="text-emerald-600 focus:ring-emerald-500">
                    <span>Perempuan (Akhwat)</span>
                </label>
            </div>
        </div>

        <div class="pt-2">
            <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }} class="rounded-sm text-emerald-600 focus:ring-emerald-500">
                <span>Santri Berstatus Aktif</span>
            </label>
        </div>

        <!-- Akun Wali Murid (Otomatis / Pilih / Lewati) -->
        <div x-data="{ parentMode: '{{ old('parent_mode', 'auto') }}' }" class="pt-4 border-t border-slate-200 space-y-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Akun Wali Murid (Portal Orang Tua)</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Buat akun baru otomatis dari nomor WhatsApp atau gabungkan kakak-adik ke akun wali yang sama.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                       :class="parentMode === 'auto' ? 'border-emerald-500 bg-emerald-50/50' : 'border-slate-200 hover:border-slate-300'">
                    <input type="radio" name="parent_mode" value="auto" x-model="parentMode" class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                    <div>
                        <span class="block text-xs font-bold text-slate-800">Otomatis (No. WA)</span>
                        <span class="block text-[11px] text-slate-500">Buat baru / gabung jika No. WA sudah ada</span>
                    </div>
                </label>

                <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                       :class="parentMode === 'existing' ? 'border-emerald-500 bg-emerald-50/50' : 'border-slate-200 hover:border-slate-300'">
                    <input type="radio" name="parent_mode" value="existing" x-model="parentMode" class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                    <div>
                        <span class="block text-xs font-bold text-slate-800">Pilih Wali Terdaftar</span>
                        <span class="block text-[11px] text-slate-500">Pilih dari daftar wali murid yang ada</span>
                    </div>
                </label>

                <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                       :class="parentMode === 'none' ? 'border-emerald-500 bg-emerald-50/50' : 'border-slate-200 hover:border-slate-300'">
                    <input type="radio" name="parent_mode" value="none" x-model="parentMode" class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                    <div>
                        <span class="block text-xs font-bold text-slate-800">Atur Nanti</span>
                        <span class="block text-[11px] text-slate-500">Simpan data santri saja dulu</span>
                    </div>
                </label>
            </div>

            <!-- Mode Auto -->
            <div x-show="parentMode === 'auto'" class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">No. WhatsApp Wali (Username)</label>
                    <input type="text" name="parent_phone" value="{{ old('parent_phone') }}"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition font-mono"
                        placeholder="Contoh: 081234567890">
                    <p class="text-[11px] text-slate-500 mt-1">Jika No. WA sudah terdaftar di lembaga ini, santri otomatis digabung sebagai anak berikutnya (1 akun multi-anak).</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Wali Murid <span class="text-slate-400 font-normal">(opsional)</span></label>
                    <input type="text" name="parent_name" value="{{ old('parent_name') }}"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition"
                        placeholder="Kosongkan &rarr; otomatis &quot;Wali [Nama Santri]&quot;">
                    <p class="text-[11px] text-slate-500 mt-1">Jika keduanya dikosongkan, akun wali tidak akan dibuat.</p>
                </div>
            </div>

            <!-- Mode Existing -->
            <div x-show="parentMode === 'existing'" x-cloak class="p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Akun Wali Murid yang Sudah Ada</label>
                <select name="existing_parent_id"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition bg-white">
                    <option value="">-- Pilih Wali Murid --</option>
                    @foreach($parents as $parent)
                        <option value="{{ $parent->id }}" {{ old('existing_parent_id') == $parent->id ? 'selected' : '' }}>
                            {{ $parent->name }} (@ {{ $parent->username }})
                            @if($parent->children->isNotEmpty())
                                - Anak: {{ $parent->children->pluck('name')->join(', ') }}
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6 border-t border-slate-200">
            <a href="{{ route('students.index') }}" class="px-5 py-2.5 text-slate-600 hover:text-slate-900 text-sm font-medium transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-xs transition">
                Simpan Santri
            </button>
        </div>
    </form>
</div>
@endsection

