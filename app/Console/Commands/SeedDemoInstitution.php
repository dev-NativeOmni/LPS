<?php

namespace App\Console\Commands;

use App\Helpers\SurahHelper;
use App\Models\Classroom;
use App\Models\Institution;
use App\Models\ModuleField;
use App\Models\MonthlyReport;
use App\Models\ReportRecord;
use App\Models\Student;
use App\Models\TahfidzJournal;
use App\Models\User;
use App\Services\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SeedDemoInstitution extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:seed-demo-institution
                            {--password= : Password for every demo account (random when omitted)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create or refresh the fictional DEMO institution with accounts, students, tahfidz journals, and monthly reports';

    private const JOURNAL_DAYS = 28;

    /**
     * Fictional profile, only applied when the DEMO institution is first created.
     *
     * @var array<string, string>
     */
    private const PROFILE = [
        'name' => 'Pondok Pesantren Daarul Ilmi',
        'sub_title' => "Tahfidzul Qur'an & Pendidikan Karakter",
        'city' => 'Kota Harapan',
        'address' => 'Jl. Pesantren Indah No. 1, Kota Harapan',
        'phone' => '0800-0000-0000',
        'director_name' => 'Ust. Ahmad Fauzi, Lc., M.Pd.',
        'director_title' => 'Mudir Pesantren',
        'accent_color' => '#059669',
    ];

    /**
     * Classrooms with their tahfidz target and the surahs (ascending order of memorisation) taught there.
     *
     * @var array<string, array{juz: int, description: string, surahs: list<int>, teacher: string}>
     */
    private const CLASSROOMS = [
        'Kelas 1' => ['juz' => 30, 'description' => "Juz 30 (Juz 'Amma)", 'surahs' => [114, 113, 112, 111, 110, 109, 108, 107, 106, 105, 104, 103, 102, 101, 100, 99, 98, 97, 96, 95, 94, 93], 'teacher' => 'guru'],
        'Kelas 2' => ['juz' => 29, 'description' => 'Juz 29 (Tabarak)', 'surahs' => [67, 68, 69, 70, 71, 72, 73, 74, 75, 76, 77], 'teacher' => 'guru'],
        'Kelas 3' => ['juz' => 28, 'description' => "Juz 28 (Qad Sami'a)", 'surahs' => [58, 59, 60, 61, 62, 63, 64, 65, 66], 'teacher' => 'guru2'],
        'Kelas 4' => ['juz' => 27, 'description' => 'Juz 27 (Qala Fama Khatbukum)', 'surahs' => [52, 53, 54, 55, 56, 57], 'teacher' => 'guru2'],
    ];

    /**
     * Demo students. Profile drives journal scores, attendance, and report values so every
     * screen (analytics early warning, completeness, parent portal) has something to show.
     *
     * @var list<array{nis: string, name: string, gender: string, classroom: string, profile: string}>
     */
    private const STUDENTS = [
        ['nis' => '001', 'name' => 'Abdurrahman Al-Fatih', 'gender' => 'L', 'classroom' => 'Kelas 1', 'profile' => 'excellent'],
        ['nis' => '002', 'name' => 'Muhammad Rayyan', 'gender' => 'L', 'classroom' => 'Kelas 1', 'profile' => 'good'],
        ['nis' => '003', 'name' => 'Aisyah Humaira', 'gender' => 'P', 'classroom' => 'Kelas 2', 'profile' => 'excellent'],
        ['nis' => '004', 'name' => 'Fatimah Az-Zahra', 'gender' => 'P', 'classroom' => 'Kelas 2', 'profile' => 'good'],
        ['nis' => '005', 'name' => 'Zaid bin Tsabit', 'gender' => 'L', 'classroom' => 'Kelas 3', 'profile' => 'good'],
        ['nis' => '006', 'name' => 'Ali Zainal Abidin', 'gender' => 'L', 'classroom' => 'Kelas 3', 'profile' => 'excellent'],
        ['nis' => '007', 'name' => 'Umar Faruq Hakim', 'gender' => 'L', 'classroom' => 'Kelas 1', 'profile' => 'struggling'],
        ['nis' => '008', 'name' => 'Khadijah Nur Aini', 'gender' => 'P', 'classroom' => 'Kelas 1', 'profile' => 'good'],
        ['nis' => '009', 'name' => 'Maryam Shalihah', 'gender' => 'P', 'classroom' => 'Kelas 1', 'profile' => 'excellent'],
        ['nis' => '010', 'name' => 'Hamzah Asadullah', 'gender' => 'L', 'classroom' => 'Kelas 2', 'profile' => 'absent'],
        ['nis' => '011', 'name' => 'Bilal Rabbani', 'gender' => 'L', 'classroom' => 'Kelas 2', 'profile' => 'good'],
        ['nis' => '012', 'name' => 'Zainab Kamila', 'gender' => 'P', 'classroom' => 'Kelas 2', 'profile' => 'good'],
        ['nis' => '013', 'name' => 'Salman Al-Farisi', 'gender' => 'L', 'classroom' => 'Kelas 3', 'profile' => 'good'],
        ['nis' => '014', 'name' => 'Yusuf Habibullah', 'gender' => 'L', 'classroom' => 'Kelas 3', 'profile' => 'struggling'],
        ['nis' => '015', 'name' => 'Ruqayyah Azzahra', 'gender' => 'P', 'classroom' => 'Kelas 3', 'profile' => 'excellent'],
        ['nis' => '016', 'name' => 'Hasan Al-Bashri', 'gender' => 'L', 'classroom' => 'Kelas 1', 'profile' => 'good'],
        ['nis' => '017', 'name' => 'Sumayyah Nabila', 'gender' => 'P', 'classroom' => 'Kelas 2', 'profile' => 'excellent'],
        ['nis' => '018', 'name' => 'Ibrahim Khalilullah', 'gender' => 'L', 'classroom' => 'Kelas 3', 'profile' => 'good'],
        ['nis' => '019', 'name' => 'Abdullah Faqih', 'gender' => 'L', 'classroom' => 'Kelas 4', 'profile' => 'excellent'],
        ['nis' => '020', 'name' => 'Asma Nadhira', 'gender' => 'P', 'classroom' => 'Kelas 4', 'profile' => 'good'],
        ['nis' => '021', 'name' => 'Mush\'ab Ramadhan', 'gender' => 'L', 'classroom' => 'Kelas 4', 'profile' => 'struggling'],
        ['nis' => '022', 'name' => 'Hafshah Qonita', 'gender' => 'P', 'classroom' => 'Kelas 4', 'profile' => 'good'],
        ['nis' => '023', 'name' => 'Thariq Ziyad', 'gender' => 'L', 'classroom' => 'Kelas 4', 'profile' => 'absent'],
        ['nis' => '024', 'name' => 'Ummu Kultsum', 'gender' => 'P', 'classroom' => 'Kelas 4', 'profile' => 'excellent'],
    ];

    /**
     * Demo accounts keyed by username prefix (the suffix is the lower-cased token).
     *
     * @var array<string, array{name: string, role: string, classrooms?: list<string>, children?: list<string>}>
     */
    private const ACCOUNTS = [
        'admin' => ['name' => 'Ustadz Hanif (Admin Demo)', 'role' => User::ROLE_ADMIN],
        'guru' => ['name' => 'Ustadz Abdullah (Guru Tahfidz)', 'role' => User::ROLE_GURU, 'classrooms' => ['Kelas 1', 'Kelas 2']],
        'guru2' => ['name' => 'Ustadz Harun (Guru Tahfidz)', 'role' => User::ROLE_GURU, 'classrooms' => ['Kelas 3', 'Kelas 4']],
        'walikelas' => ['name' => 'Ustadz Ibrahim (Wali Kelas)', 'role' => User::ROLE_WALI_KELAS, 'classrooms' => ['Kelas 1', 'Kelas 2', 'Kelas 3', 'Kelas 4']],
        'kesantrian' => ['name' => 'Ustadz Salman (Kesantrian)', 'role' => User::ROLE_KESANTRIAN, 'classrooms' => ['Kelas 1', 'Kelas 2', 'Kelas 3', 'Kelas 4']],
        'tu' => ['name' => 'Ustadzah Nurul (Tata Usaha)', 'role' => User::ROLE_TU],
        'walimurid' => ['name' => 'Bapak Rahmat Hidayat (Wali Santri)', 'role' => User::ROLE_WALI_MURID, 'children' => ['001', '003']],
        'walimurid2' => ['name' => 'Ibu Siti Aminah (Wali Santri)', 'role' => User::ROLE_WALI_MURID, 'children' => ['010']],
    ];

    /**
     * Usernames of the seeded demo accounts, in display order (admin first, parents last).
     *
     * @return list<string>
     */
    public static function accountUsernames(): array
    {
        return array_map(fn (string $prefix) => $prefix.'_'.strtolower(Institution::DEMO_TOKEN), array_keys(self::ACCOUNTS));
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $institution = Institution::firstOrCreate(['token' => Institution::DEMO_TOKEN], [...self::PROFILE, 'is_active' => true]);
        $password = $this->option('password') ?: Str::password(12, symbols: false);
        $suffix = '_'.strtolower(Institution::DEMO_TOKEN);

        $this->info("Mengisi lembaga demo {$institution->name} (".Institution::DEMO_TOKEN.')...');
        TenantContext::setTenant($institution);

        try {
            $accounts = DB::transaction(function () use ($institution, $password, $suffix): array {
                ModuleField::seedDefaultFields();

                $classrooms = $this->seedClassrooms($institution);
                $students = $this->seedStudents($institution, $classrooms);
                $accounts = $this->seedAccounts($institution, $password, $suffix, $classrooms, $students);

                $this->seedJournals($institution, $students, $classrooms, $accounts);
                $this->seedMonthlyReports($institution, $students);

                return $accounts;
            });
        } finally {
            TenantContext::clear();
        }

        $this->newLine();
        $this->info('Selesai. Akun demo (semua memakai kata sandi yang sama):');
        $this->table(
            ['Peran', 'Nama', 'Username', 'Kata Sandi'],
            collect($accounts)->map(fn (User $user) => [$user->role_label, $user->name, $user->username, $password])->values()->all(),
        );
        $this->warn('Simpan kata sandi ini sekarang; tidak ditampilkan lagi. Jalankan ulang command untuk membuat kata sandi baru.');

        return self::SUCCESS;
    }

    /**
     * @return array<string, Classroom>
     */
    private function seedClassrooms(Institution $institution): array
    {
        return collect(self::CLASSROOMS)->mapWithKeys(fn (array $data, string $name) => [
            $name => Classroom::firstOrCreate(
                ['institution_id' => $institution->id, 'name' => $name],
                [
                    'tahfizh_days' => [1, 2, 3, 4, 5, 6],
                    'target_juz' => $data['juz'],
                    'target_description' => $data['description'],
                ],
            ),
        ])->all();
    }

    /**
     * Create the demo students, skipping any NIS already used by another student.
     *
     * @param  array<string, Classroom>  $classrooms
     * @return array<string, array{model: Student, profile: string, classroom: string}>
     */
    private function seedStudents(Institution $institution, array $classrooms): array
    {
        $prefix = $this->nisPrefix($institution);
        $existing = Student::query()
            ->where('institution_id', $institution->id)
            ->whereIn('nis', collect(self::STUDENTS)->map(fn (array $data) => $prefix.'-'.$data['nis']))
            ->get()
            ->keyBy('nis');

        $students = [];

        foreach (self::STUDENTS as $data) {
            $nis = $prefix.'-'.$data['nis'];
            $student = $existing->get($nis) ?? new Student(['institution_id' => $institution->id, 'nis' => $nis, 'name' => $data['name']]);

            if ($student->name !== $data['name']) {
                $this->warn("NIS {$nis} sudah dipakai santri '{$student->name}', dilewati.");

                continue;
            }

            // Demo students moved by visitors are put back in their class on the next refresh.
            $student->fill(['classroom_id' => $classrooms[$data['classroom']]->id, 'gender' => $data['gender'], 'is_active' => true])->save();

            $students[$data['nis']] = ['model' => $student, 'profile' => $data['profile'], 'classroom' => $data['classroom']];
        }

        return $students;
    }

    /**
     * Demo NIS are prefixed with the institution token, e.g. DEMO-001.
     */
    private function nisPrefix(Institution $institution): string
    {
        return strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $institution->token));
    }

    /**
     * @param  array<string, Classroom>  $classrooms
     * @param  array<string, array{model: Student, profile: string, classroom: string}>  $students
     * @return array<string, User>
     */
    private function seedAccounts(Institution $institution, string $password, string $suffix, array $classrooms, array $students): array
    {
        $accounts = [];
        $hashedPassword = Hash::make($password);

        foreach (self::ACCOUNTS as $prefix => $data) {
            $username = $prefix.$suffix;
            $email = $username.'@lps.id';
            $user = User::withoutGlobalScopes()->where('username', $username)->first();

            $usedElsewhere = $user
                ? $user->institution_id !== $institution->id
                : User::withoutGlobalScopes()->where('email', $email)->exists();

            if ($usedElsewhere) {
                $this->warn("Username/email {$username} sudah dipakai lembaga lain, dilewati.");

                continue;
            }

            $user ??= new User(['institution_id' => $institution->id, 'username' => $username, 'email' => $email]);
            $user->fill(['name' => $data['name'], 'role' => $data['role'], 'password' => $hashedPassword])->save();

            if (isset($data['classrooms'])) {
                $user->classrooms()->sync(collect($data['classrooms'])->map(fn (string $name) => $classrooms[$name]->id));
            }

            if (isset($data['children'])) {
                $user->children()->sync(collect($data['children'])->filter(fn (string $nis) => isset($students[$nis]))->map(fn (string $nis) => $students[$nis]['model']->id));
            }

            $accounts[$prefix] = $user;
        }

        return $accounts;
    }

    /**
     * Rebuild the last four weeks of halaqah days with attendance, ziyadah, and muraja'ah entries.
     * Entries in that window are replaced wholesale (bulk insert), which keeps the nightly refresh
     * fast over a remote database and also resets whatever demo visitors changed.
     *
     * @param  array<string, array{model: Student, profile: string, classroom: string}>  $students
     * @param  array<string, Classroom>  $classrooms
     * @param  array<string, User>  $accounts
     */
    private function seedJournals(Institution $institution, array $students, array $classrooms, array $accounts): void
    {
        $today = CarbonImmutable::today();
        $now = now();
        $journalModel = new TahfidzJournal;
        $rows = [];
        $studentIndex = 0;

        foreach ($students as $student) {
            $classroomData = self::CLASSROOMS[$student['classroom']];
            $tahfizhDays = $classrooms[$student['classroom']]->tahfizh_days ?: [1, 2, 3, 4, 5, 6];
            $surahs = $classroomData['surahs'];
            $sessionIndex = 0;

            for ($daysAgo = self::JOURNAL_DAYS; $daysAgo >= 1; $daysAgo--) {
                $date = $today->subDays($daysAgo);

                if (! in_array($date->dayOfWeekIso, $tahfizhDays, true)) {
                    continue;
                }

                $attendance = $this->attendanceFor($student['profile'], $sessionIndex, $studentIndex);
                $base = [
                    'institution_id' => $institution->id,
                    'student_id' => $student['model']->id,
                    'teacher_id' => ($accounts[$classroomData['teacher']] ?? null)?->id,
                    'date' => $journalModel->fromDateTime($date),
                    'attendance' => $attendance,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if ($attendance !== 'hadir') {
                    $rows[] = [...$base, 'type' => 'ziyadah', 'juz' => null, 'surah_id' => null, 'surah' => null, 'ayah_start' => null, 'ayah_end' => null,
                        'page_count' => null, 'score' => null, 'grade' => null, 'status' => null, 'notes' => 'Presensi: '.ucfirst($attendance)];
                    $sessionIndex++;

                    continue;
                }

                $surah = SurahHelper::find($surahs[($studentIndex + $sessionIndex) % count($surahs)]);
                $score = $this->scoreFor($student['profile'], $sessionIndex + $studentIndex);
                $rows[] = [...$base, 'type' => 'ziyadah', ...$this->setoran($surah, $score, min($surah['total_ayah'], 5 + ($sessionIndex % 3) * 5))];

                if ($sessionIndex % 3 === 2) {
                    $reviewSurah = SurahHelper::find($surahs[($studentIndex + $sessionIndex - 2) % count($surahs)]);
                    $rows[] = [...$base, 'type' => 'murajaah', ...$this->setoran($reviewSurah, min(100, $score + 4), $reviewSurah['total_ayah'])];
                }

                $sessionIndex++;
            }

            $studentIndex++;
        }

        TahfidzJournal::query()
            ->whereIn('student_id', collect($students)->map(fn (array $student) => $student['model']->id)->values())
            ->whereDate('date', '>=', $today->subDays(self::JOURNAL_DAYS))
            ->delete();

        foreach (array_chunk($rows, 200) as $chunk) {
            TahfidzJournal::query()->insert($chunk);
        }
    }

    /**
     * @param  array{number: int, name_latin: string, total_ayah: int, juz_start: int}  $surah
     * @return array<string, mixed>
     */
    private function setoran(array $surah, int $score, int $ayahEnd): array
    {
        $needsRepeat = $score < 70;

        return [
            'juz' => $surah['juz_start'],
            'surah_id' => $surah['number'],
            'surah' => $surah['name_latin'],
            'ayah_start' => 1,
            'ayah_end' => $ayahEnd,
            'page_count' => 1,
            'score' => $score,
            'grade' => $this->gradeFor($score),
            'status' => $needsRepeat ? 'need_repeat' : 'passed',
            'notes' => $needsRepeat
                ? 'Hafalan belum lancar, perlu diulang pada pertemuan berikutnya.'
                : ($score >= 90 ? 'Lancar dengan makhraj dan tajwid yang baik.' : 'Cukup lancar, perhatikan panjang pendek bacaan.'),
        ];
    }

    private function attendanceFor(string $profile, int $sessionIndex, int $studentIndex): string
    {
        if ($profile === 'absent' && $sessionIndex % 4 === 1) {
            return ['alpa', 'izin', 'sakit'][intdiv($sessionIndex, 4) % 3];
        }

        // An occasional sick day for everyone else, staggered per student.
        return ($sessionIndex + $studentIndex) % 17 === 0 ? 'sakit' : 'hadir';
    }

    private function scoreFor(string $profile, int $seed): int
    {
        return match ($profile) {
            'excellent' => 90 + ($seed * 7) % 9,
            'struggling' => 60 + ($seed * 5) % 16,
            default => 78 + ($seed * 3) % 12,
        };
    }

    private function gradeFor(int $score): string
    {
        return match (true) {
            $score >= 90 => 'Mumtaz (A)',
            $score >= 80 => 'Jayyid Jiddan (B)',
            $score >= 70 => 'Jayyid (C)',
            default => 'Maqbul (D)',
        };
    }

    /**
     * Two published past months plus a partly filled current month (draft) for the completeness board.
     *
     * @param  array<string, array{model: Student, profile: string, classroom: string}>  $students
     */
    private function seedMonthlyReports(Institution $institution, array $students): void
    {
        $currentMonth = CarbonImmutable::today()->startOfMonth()->locale('id');
        $periods = [
            [$currentMonth->subMonths(2), 'published'],
            [$currentMonth->subMonth(), 'published'],
            [$currentMonth, 'draft'],
        ];

        $reports = MonthlyReport::query()
            ->whereIn('student_id', collect($students)->map(fn (array $student) => $student['model']->id)->values())
            ->get()
            ->keyBy(fn (MonthlyReport $report) => $report->student_id.'|'.$report->period_title);
        $records = ReportRecord::query()->whereIn('monthly_report_id', $reports->pluck('id'))->get()->keyBy('monthly_report_id');

        $studentIndex = 0;

        foreach ($students as $student) {
            foreach ($periods as $periodIndex => [$month, $status]) {
                $periodTitle = mb_strtoupper($month->translatedFormat('F Y'));
                $report = $reports->get($student['model']->id.'|'.$periodTitle)
                    ?? new MonthlyReport(['institution_id' => $institution->id, 'student_id' => $student['model']->id, 'period_title' => $periodTitle]);
                $report->fill([
                    'report_date' => $month->endOfMonth()->toDateString(),
                    'cutoff_date' => $month->endOfMonth()->subDays(2)->toDateString(),
                    'status' => $status,
                ])->save();

                $isComplete = $status === 'published' || $studentIndex % 3 === 0;
                $values = $this->reportValues($student, $month, $periodIndex, $studentIndex);

                if (! $isComplete) {
                    // Current month in progress: only the tahfidz teacher has filled in some students.
                    $values = $studentIndex % 3 === 1
                        ? array_intersect_key($values, array_flip(['tahfidz_setoran', 'tahfidz_akumulasi', 'tahfidz_rincian_juz', 'tahfidz_notes', 'is_baligh']))
                        : ['is_baligh' => $values['is_baligh']];
                }

                ($records->get($report->id) ?? new ReportRecord(['monthly_report_id' => $report->id]))->fill($values)->save();
            }

            $studentIndex++;
        }
    }

    /**
     * @param  array{model: Student, profile: string, classroom: string}  $student
     * @return array<string, mixed>
     */
    private function reportValues(array $student, CarbonImmutable $month, int $periodIndex, int $studentIndex): array
    {
        $classroomData = self::CLASSROOMS[$student['classroom']];
        $classNumber = (int) filter_var($student['classroom'], FILTER_SANITIZE_NUMBER_INT);
        $surahs = $classroomData['surahs'];
        $firstSurah = SurahHelper::find($surahs[0])['name_latin'];
        $lastSurah = SurahHelper::find($surahs[min(count($surahs) - 1, 3 + $periodIndex * 2 + $studentIndex % 3)])['name_latin'];
        $name = $student['model']->name;
        $profile = $student['profile'];

        $adab = fn (int $offset): string => match ($profile) {
            'excellent' => 'A (Sangat Baik)',
            'struggling', 'absent' => $offset % 2 === 0 ? 'C (Cukup)' : 'B (Baik)',
            default => $offset % 3 === 0 ? 'A (Sangat Baik)' : 'B (Baik)',
        };

        $monthLabel = $month->translatedFormat('F Y');
        $hasArrears = $profile === 'absent' && $periodIndex > 0;

        return [
            'tahfidz_setoran' => "Ziyadah {$firstSurah} s.d. {$lastSurah}",
            'tahfidz_akumulasi' => ($periodIndex + $classNumber).' Juz '.(2 + $studentIndex % 8).' Hal',
            'tahfidz_rincian_juz' => $classroomData['description'],
            'tahfidz_notes' => match ($profile) {
                'excellent' => "Alhamdulillah, ananda {$name} sangat konsisten. Hafalan lancar dengan makhraj yang jelas.",
                'struggling' => "Ananda {$name} perlu pendampingan muraja'ah di rumah; beberapa setoran masih harus diulang.",
                'absent' => "Kehadiran ananda {$name} di halaqah perlu ditingkatkan agar target bulanan tercapai.",
                default => "Ananda {$name} menunjukkan perkembangan yang baik dan stabil di halaqah.",
            },
            'adab_ibadah' => $adab(0),
            'adab_akhlak' => $adab(1),
            'adab_kerapian' => $adab(2),
            'adab_kedisiplinan' => $adab(3),
            'body_height_cm' => 118 + $classNumber * 6 + $studentIndex % 5,
            'body_weight_kg' => 22 + $classNumber * 3 + $studentIndex % 4,
            'is_baligh' => $classNumber >= 3 && $student['model']->gender === 'P' ? 'Sudah' : 'Belum',
            'kesantrian_notes' => $profile === 'absent'
                ? 'Beberapa kali izin dan alpa pada kegiatan asrama; sudah dikomunikasikan dengan wali santri.'
                : 'Aktif mengikuti kegiatan asrama, menjaga kebersihan kamar, dan rajin shalat berjamaah.',
            'academic_notes' => $profile === 'excellent'
                ? 'Sangat aktif di kelas dan membantu teman yang kesulitan memahami materi.'
                : 'Mengikuti pelajaran dengan tertib; perlu meningkatkan keaktifan bertanya.',
            'last_spp' => $hasArrears ? 'Belum lunas ('.$monthLabel.')' : $monthLabel,
            'last_laundry' => $monthLabel,
            'registration_status' => $hasArrears ? 'Belum Lunas' : 'Lunas',
        ];
    }
}
