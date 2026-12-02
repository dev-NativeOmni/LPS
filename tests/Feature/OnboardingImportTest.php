<?php

namespace Tests\Feature;

use App\Imports\OnboardingImport;
use App\Models\Classroom;
use App\Models\Institution;
use App\Models\Student;
use App\Models\User;
use App\Services\ImportCredentialStore;
use App\Services\TenantContext;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class OnboardingImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_onboarding_import_routes(): void
    {
        $this->seed(SampleDataSeeder::class);
        $guru = User::where('role', User::ROLE_GURU)->firstOrFail();

        $this->actingAs($guru)->get(route('onboarding-import.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('onboarding-import.template'))->assertForbidden();
        $this->actingAs($guru)->post(route('onboarding-import.import'))->assertForbidden();
        $this->actingAs($guru)->get(route('onboarding-import.credentials'))->assertForbidden();
        $this->actingAs($guru)->post(route('onboarding-import.credentials.clear'))->assertForbidden();
    }

    public function test_admin_can_download_multi_sheet_onboarding_template_with_expected_sheets(): void
    {
        $this->seed(SampleDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $response = $this->actingAs($admin)->get(route('onboarding-import.template'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = $response->baseResponse->getFile()->getPathname();
        $sheetNames = OnboardingImport::detectSheetNames($path);

        $this->assertSame(['1_Kelas', '2_Guru_PJ', '3_Santri_dan_Wali', 'Panduan'], $sheetNames);
    }

    public function test_full_three_sheet_onboarding_import_provisions_classrooms_staff_students_and_merges_siblings(): void
    {
        [$institution, $admin] = $this->createFreshInstitutionWithAdmin();

        $workbook = $this->buildWorkbook([
            '1_Kelas' => [
                ['Nama Kelas', 'Target Juz', 'Keterangan Target'],
                ['1A', '30', "Juz 30 (Juz 'Amma)"],
                ['2A', '29', 'Juz 29 (Tabarak)'],
            ],
            '2_Guru_PJ' => [
                ['Nama Lengkap', 'Peran', 'No WA', 'Kelas Binaan', 'Username', 'Email', 'Password'],
                ['Ust. Ahmad Fauzi', 'guru', '+62 812-1111-2222', 'Kelas 1A, 2A', '', '', ''],
                ['Usth. Fatimah', 'Wali Kelas', '081233334444', '1A', '', '', ''],
                ['Ibu Rahma TU', 'tu', '', '', '', '', ''],
            ],
            '3_Santri_dan_Wali' => [
                ['NIS', 'Nama Lengkap', 'Kelas', 'Jenis Kelamin', 'Status Aktif', 'Nama Wali', 'No WA Wali'],
                ['2026001', 'Zayd bin Tsabit', '1A', 'L', 'Aktif', 'Bpk. Tsabit', '081399990001'],
                ['2026002', 'Aisyah binti Tsabit', 'Kelas 2A', 'P', 'Aktif', 'Bpk. Tsabit', '+6281399990001'],
                ['2026003', 'Umar Al-Faruq', 'Kelas 3B', 'L', 'Aktif', 'Ibu Khadijah', '081399990002'],
            ],
            'Panduan' => [
                ['Bagian', 'Penjelasan'],
                ['Info', 'Harus diabaikan oleh importer'],
            ],
        ]);

        $response = $this->actingAs($admin)->post(route('onboarding-import.import'), ['file' => $workbook]);

        $response->assertRedirect(route('onboarding-import.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('classrooms', ['institution_id' => $institution->id, 'name' => '1A', 'target_juz' => 30]);
        $this->assertDatabaseHas('classrooms', ['institution_id' => $institution->id, 'name' => '2A', 'target_juz' => 29]);
        $this->assertDatabaseHas('classrooms', ['institution_id' => $institution->id, 'name' => '3B']);

        $guru = User::where('username', '081211112222')->firstOrFail();
        $this->assertSame(User::ROLE_GURU, $guru->role);
        $this->assertSame(['1A', '2A'], $guru->classrooms->pluck('name')->sort()->values()->all());

        $waliKelas = User::where('username', '081233334444')->firstOrFail();
        $this->assertSame(User::ROLE_WALI_KELAS, $waliKelas->role);
        $this->assertSame(['1A'], $waliKelas->classrooms->pluck('name')->all());

        $tu = User::where('username', 'ibu_rahma_tu')->firstOrFail();
        $this->assertSame(User::ROLE_TU, $tu->role);

        $this->assertSame(3, Student::count());
        $this->assertSame(2, User::where('role', User::ROLE_WALI_MURID)->count());

        $tsabit = User::where('username', '081399990001')->firstOrFail();
        $this->assertSame(['2026001', '2026002'], $tsabit->children->pluck('nis')->sort()->values()->all());

        $batch = ImportCredentialStore::get();
        $this->assertNotNull($batch);
        $this->assertCount(5, $batch['items']);

        $guruCred = collect($batch['items'])->firstWhere('username', '081211112222');
        $this->assertNotNull($guruCred);
        $this->assertTrue(Hash::check($guruCred['password'], $guru->password));

        $tsabitCred = collect($batch['items'])->firstWhere('username', '081399990001');
        $this->assertNotNull($tsabitCred);
        $this->assertStringContainsString('Zayd bin Tsabit', $tsabitCred['context']);
        $this->assertStringContainsString('Aisyah binti Tsabit', $tsabitCred['context']);

        $download = $this->actingAs($admin)->get(route('onboarding-import.credentials'));
        $download->assertOk();
        $download->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin)
            ->post(route('onboarding-import.credentials.clear'))
            ->assertRedirect();
        $this->assertNull(ImportCredentialStore::get());
    }

    public function test_reuploading_same_onboarding_workbook_is_idempotent_and_preserves_passwords(): void
    {
        [, $admin] = $this->createFreshInstitutionWithAdmin();

        $sheets = [
            '1_Kelas' => [
                ['Nama Kelas', 'Target Juz', 'Keterangan Target'],
                ['1A', '30', 'Juz 30'],
            ],
            '2_Guru_PJ' => [
                ['Nama Lengkap', 'Peran', 'No WA', 'Kelas Binaan', 'Username', 'Email', 'Password'],
                ['Ust. Ahmad', 'guru', '081211112222', '1A', '', '', ''],
            ],
            '3_Santri_dan_Wali' => [
                ['NIS', 'Nama Lengkap', 'Kelas', 'Jenis Kelamin', 'Status Aktif', 'Nama Wali', 'No WA Wali'],
                ['2026001', 'Zayd', '1A', 'L', 'Aktif', 'Bpk. Zayd', '081399990001'],
            ],
        ];

        $this->actingAs($admin)->post(route('onboarding-import.import'), ['file' => $this->buildWorkbook($sheets)])
            ->assertRedirect(route('onboarding-import.index'));

        $guruHash = User::where('username', '081211112222')->firstOrFail()->password;
        $parentHash = User::where('username', '081399990001')->firstOrFail()->password;

        $this->actingAs($admin)->post(route('onboarding-import.credentials.clear'));

        $this->actingAs($admin)->post(route('onboarding-import.import'), ['file' => $this->buildWorkbook($sheets)])
            ->assertRedirect(route('onboarding-import.index'));

        $this->assertSame(1, Classroom::count());
        $this->assertSame(1, Student::count());
        $this->assertSame(1, User::where('role', User::ROLE_GURU)->count());
        $this->assertSame(1, User::where('role', User::ROLE_WALI_MURID)->count());
        $this->assertSame($guruHash, User::where('username', '081211112222')->firstOrFail()->password);
        $this->assertSame($parentHash, User::where('username', '081399990001')->firstOrFail()->password);
        $this->assertNull(ImportCredentialStore::get());
    }

    public function test_onboarding_staff_sheet_blocks_super_admin_and_other_admins(): void
    {
        $this->seed(SampleDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $superAdmin = User::withoutGlobalScopes()->where('role', User::ROLE_SUPER_ADMIN)->firstOrFail();
        $otherAdmin = User::factory()->create([
            'institution_id' => $admin->institution_id,
            'role' => User::ROLE_ADMIN,
            'password' => Hash::make('sandiAsliAdmin'),
        ]);

        $workbook = $this->buildWorkbook([
            '2_Guru_PJ' => [
                ['Nama Lengkap', 'Peran', 'No WA', 'Kelas Binaan', 'Username', 'Email', 'Password'],
                ['Coba Super', 'super_admin', '', '', 'coba_super', '', 'rahasia123'],
                ['Timpa Admin', 'admin', '', '', $otherAdmin->username, '', 'timpaSandi123'],
                ['Staf Sah', 'tu', '081200001111', '', '', '', ''],
            ],
        ]);

        $response = $this->actingAs($admin)->post(route('onboarding-import.import'), ['file' => $workbook]);

        $response->assertRedirect(route('onboarding-import.index'));
        $response->assertSessionHasErrors();
        $this->assertDatabaseMissing('users', ['username' => 'coba_super']);
        $this->assertSame(User::ROLE_SUPER_ADMIN, $superAdmin->fresh()->role);
        $this->assertTrue(Hash::check('sandiAsliAdmin', $otherAdmin->fresh()->password));
        $this->assertDatabaseHas('users', ['username' => '081200001111', 'role' => User::ROLE_TU]);
    }

    public function test_students_import_with_auto_create_classrooms_and_credential_download(): void
    {
        $this->seed(SampleDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $csv = "NIS,Nama Lengkap,Kelas,Jenis Kelamin,Status Aktif,Nama Wali,No WA Wali\n"
            ."AUTO-101,Santri Kelas Baru,Kelas 7A,L,Aktif,Bpk. Kelas Baru,081512341234\n";

        $file = UploadedFile::fake()->createWithContent('santri_auto.csv', $csv);
        $response = $this->actingAs($admin)->post(route('students.import'), [
            'file' => $file,
            'auto_create_classrooms' => '1',
        ]);

        $response->assertRedirect(route('students.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('classrooms', ['name' => '7A']);
        $this->assertDatabaseHas('students', ['nis' => 'AUTO-101', 'name' => 'Santri Kelas Baru']);

        $batch = ImportCredentialStore::get();
        $this->assertNotNull($batch);
        $this->assertCount(1, $batch['items']);
        $this->assertSame('081512341234', $batch['items'][0]['username']);
    }

    public function test_users_import_with_auto_create_classrooms_and_auto_generate_credentials(): void
    {
        $this->seed(SampleDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $csv = "Nama Lengkap,Username,Email,Peran,Kelas,NIS Santri,Password,No WA\n"
            ."Ust. Baru Otomatis,,,guru,Kelas 8B,,,081677778888\n";

        $file = UploadedFile::fake()->createWithContent('guru_auto.csv', $csv);
        $response = $this->actingAs($admin)->post(route('users.import'), [
            'file' => $file,
            'auto_create_classrooms' => '1',
            'auto_generate_credentials' => '1',
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('classrooms', ['name' => '8B']);
        $guru = User::where('username', '081677778888')->firstOrFail();
        $this->assertSame(User::ROLE_GURU, $guru->role);
        $this->assertSame(['8B'], $guru->classrooms->pluck('name')->all());

        $batch = ImportCredentialStore::get();
        $this->assertNotNull($batch);
        $this->assertCount(1, $batch['items']);
        $this->assertTrue(Hash::check($batch['items'][0]['password'], $guru->password));
    }

    /**
     * @return array{0: Institution, 1: User}
     */
    private function createFreshInstitutionWithAdmin(): array
    {
        $institution = Institution::create([
            'name' => 'MITQ Onboarding Test',
            'token' => 'ONBOARD',
            'city' => 'Sukoharjo',
            'director_name' => 'Ust. Mudir',
            'director_title' => 'Pimpinan',
            'is_active' => true,
        ]);
        TenantContext::setTenant($institution);

        $admin = User::create([
            'institution_id' => $institution->id,
            'name' => 'Admin Onboarding',
            'username' => 'admin_onboarding',
            'password' => 'password123',
            'role' => User::ROLE_ADMIN,
        ]);

        return [$institution, $admin];
    }

    /**
     * @param  array<string, list<list<string>>>  $sheetsData
     */
    private function buildWorkbook(array $sheetsData): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        foreach ($sheetsData as $title => $rows) {
            $worksheet = $spreadsheet->createSheet();
            $worksheet->setTitle($title);

            foreach ($rows as $rowIndex => $row) {
                foreach ($row as $colIndex => $value) {
                    $cellRef = Coordinate::stringFromColumnIndex($colIndex + 1).($rowIndex + 1);
                    $worksheet->setCellValueExplicit($cellRef, (string) $value, DataType::TYPE_STRING);
                }
            }
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'lps_onboard_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);
        $content = (string) file_get_contents($tmpPath);
        @unlink($tmpPath);

        return UploadedFile::fake()->createWithContent('onboarding.xlsx', $content);
    }
}
