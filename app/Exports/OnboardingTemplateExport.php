<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class OnboardingTemplateExport implements Export, WithMultipleSheets
{
    /**
     * @return list<StaticSheetExport>
     */
    public function sheets(): array
    {
        return [
            new StaticSheetExport(
                '1_Kelas',
                ['Nama Kelas', 'Target Juz', 'Keterangan Target'],
                [
                    ['1A', '30', "Juz 30 (Juz 'Amma)"],
                    ['1B', '30', "Juz 30 (Juz 'Amma)"],
                    ['2A', '29', 'Juz 29 (Tabarak)'],
                ],
            ),
            new StaticSheetExport(
                '2_Guru_PJ',
                ['Nama Lengkap', 'Peran', 'No WA', 'Kelas Binaan', 'Username', 'Email', 'Password'],
                [
                    ['Ust. Ahmad Fauzi', 'guru', '081211112222', '1A, 1B', '', '', ''],
                    ['Usth. Fatimah Az-Zahra', 'wali_kelas', '081233334444', '1A', '', '', ''],
                    ['Ust. Salman Al-Farisi', 'kesantrian', '081255556666', '1A, 1B', '', '', ''],
                    ['Ibu Rahma TU', 'tu', '081277778888', '', 'tu_rahma', '', ''],
                ],
            ),
            new StaticSheetExport(
                '3_Santri_dan_Wali',
                ['NIS', 'Nama Lengkap', 'Kelas', 'Jenis Kelamin', 'Status Aktif', 'Nama Wali', 'No WA Wali'],
                [
                    ['2026001', 'Zayd bin Tsabit', '1A', 'L', 'Aktif', 'Bpk. Tsabit', '081399990001'],
                    ['2026002', 'Aisyah binti Tsabit', '2A', 'P', 'Aktif', 'Bpk. Tsabit', '081399990001'],
                    ['2026003', 'Umar Al-Faruq', '1B', 'L', 'Aktif', 'Ibu Khadijah', '081399990002'],
                ],
            ),
            new StaticSheetExport(
                'Panduan',
                ['Bagian', 'Penjelasan'],
                [
                    ['1. Sheet 1_Kelas', 'Opsional. Jika dikosongkan, kelas yang tertulis di sheet 2 atau 3 tetap dibuat otomatis oleh sistem.'],
                    ['2. Kode Peran (Sheet 2)', 'Isi: admin, guru, wali_kelas, kesantrian, atau tu. Boleh juga menulis nama peran seperti Guru Tahfidz atau Wali Kelas.'],
                    ['3. Kelas Binaan (Sheet 2)', 'Untuk guru, wali_kelas, dan kesantrian. Bisa isi lebih dari satu kelas dipisah koma, contoh: 1A, 1B.'],
                    ['4. Username & Password Otomatis', 'Kosongkan kolom Username jika ingin memakai No WA otomatis (atau nama akun jika WA kosong). Kosongkan Password agar sistem membuatkan sandi acak 10 karakter yang bisa diunduh setelah impor.'],
                    ['5. Kakak-Adik 1 Akun Wali (Sheet 3)', 'Jika 2 anak atau lebih memiliki No WA Wali yang sama (contoh 081399990001), sistem otomatis menggabungkan semuanya ke 1 akun wali murid.'],
                    ['6. Aman Diulang (Idempotent)', 'Jika ada baris error, perbaiki file ini lalu unggah ulang. Data kelas (Nama), staf (Username/No WA), dan santri (NIS) dicocokkan agar tidak duplikat.'],
                ],
            ),
        ];
    }
}
