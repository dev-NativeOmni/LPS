@php
    $batch = \App\Services\ImportCredentialStore::get();
@endphp

@if($batch)
<div x-data="{ showPreview: false }" class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 sm:p-5 shadow-xs space-y-4">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-600 text-white">
                    {{ count($batch['items']) }} Akun Baru Siap Dibagikan
                </span>
                <span class="text-xs font-semibold text-emerald-950">Rekap Kredensial Sementara</span>
            </div>
            <p class="text-xs text-emerald-800 leading-relaxed">
                Password sementara hanya disimpan di sesi ini dan tidak bisa dilihat lagi setelah sesi berakhir atau dihapus. Segera unduh file Excel rekap untuk dibagikan ke guru &amp; wali murid.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('onboarding-import.credentials') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Unduh Rekap Akun &amp; Password (.xlsx)</span>
            </a>

            <button type="button" @click="showPreview = !showPreview"
                    class="px-3 py-2 rounded-xl bg-white hover:bg-emerald-100 border border-emerald-200 text-emerald-900 text-xs font-semibold transition cursor-pointer">
                <span x-text="showPreview ? 'Tutup Pratinjau' : 'Lihat Pratinjau ({{ min(15, count($batch['items'])) }})'"></span>
            </button>

            <form action="{{ route('onboarding-import.credentials.clear') }}" method="POST"
                  onsubmit="return confirm('Hapus daftar password sementara ini dari sesi sekarang? Pastikan file Excel sudah Anda unduh.');">
                @csrf
                <button type="submit"
                        class="px-3 py-2 rounded-xl bg-white hover:bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold transition cursor-pointer">
                    Hapus Rekap dari Sesi
                </button>
            </form>
        </div>
    </div>

    <div x-show="showPreview" x-cloak style="display: none;" class="bg-white rounded-xl border border-emerald-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-emerald-50/70 text-[11px] uppercase font-semibold text-emerald-900 border-b border-emerald-100">
                    <tr>
                        <th class="px-4 py-2.5">Peran</th>
                        <th class="px-4 py-2.5">Nama</th>
                        <th class="px-4 py-2.5">Keterangan</th>
                        <th class="px-4 py-2.5">Username</th>
                        <th class="px-4 py-2.5">Password Sementara</th>
                        <th class="px-4 py-2.5 text-right">Bagikan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach(array_slice($batch['items'], 0, 15) as $item)
                        @php
                            $waUrl = \App\Services\ImportCredentialStore::whatsappShareUrl($item, $batch['institution_name'], $batch['portal_url']);
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-2.5 font-medium text-slate-700">{{ $item['role_label'] }}</td>
                            <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $item['name'] }}</td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $item['context'] }}</td>
                            <td class="px-4 py-2.5 font-mono font-bold text-slate-800">{{ $item['username'] }}</td>
                            <td class="px-4 py-2.5 font-mono font-bold text-emerald-700 select-all">{{ $item['password'] }}</td>
                            <td class="px-4 py-2.5 text-right">
                                @if($waUrl !== '')
                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold transition">
                                        Kirim WA
                                    </a>
                                @else
                                    <span class="text-[11px] text-slate-400">Tanpa No WA</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(count($batch['items']) > 15)
            <div class="px-4 py-2 bg-slate-50 border-t border-slate-100 text-[11px] text-slate-500">
                Menampilkan 15 dari {{ count($batch['items']) }} akun. Unduh file Excel untuk melihat dan membagikan seluruh daftar.
            </div>
        @endif
    </div>
</div>
@endif
