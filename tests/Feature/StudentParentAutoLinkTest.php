<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Institution;
use App\Models\Student;
use App\Models\User;
use App\Services\TenantContext;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentParentAutoLinkTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Classroom $classroom;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SampleDataSeeder::class);

        $this->admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $this->classroom = Classroom::where('name', '1')->firstOrFail();
    }

    public function test_creating_student_with_whatsapp_auto_creates_parent_and_flashes_credentials(): void
    {
        $response = $this->actingAs($this->admin)->post(route('students.store'), [
            'nis' => 'WA-001',
            'name' => 'Zayd bin Tsabit',
            'classroom_id' => $this->classroom->id,
            'gender' => 'L',
            'is_active' => '1',
            'parent_mode' => 'auto',
            'parent_phone' => '+62 812-3456-7890',
            'parent_name' => 'Bpk. Ahmad',
        ]);

        $response->assertRedirect(route('students.index'));
        $response->assertSessionHas('reset_credentials');

        $creds = session('reset_credentials');
        $this->assertSame('081234567890', $creds['username']);
        $this->assertSame('081234567890', $creds['phone']);

        $parent = User::where('username', '081234567890')->firstOrFail();
        $this->assertSame(User::ROLE_WALI_MURID, $parent->role);
        $this->assertSame('Bpk. Ahmad', $parent->name);
        $this->assertTrue(Hash::check($creds['password'], $parent->password));

        $student = Student::where('nis', 'WA-001')->firstOrFail();
        $this->assertTrue($parent->children()->where('students.id', $student->id)->exists());
    }

    public function test_creating_second_sibling_with_same_whatsapp_auto_links_to_same_parent_account(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), [
            'nis' => 'SIB-001',
            'name' => 'Hasan Sulaiman',
            'classroom_id' => $this->classroom->id,
            'gender' => 'L',
            'is_active' => '1',
            'parent_mode' => 'auto',
            'parent_phone' => '081234567890',
            'parent_name' => 'Bpk. Sulaiman',
        ])->assertRedirect(route('students.index'));

        $secondResponse = $this->actingAs($this->admin)->post(route('students.store'), [
            'nis' => 'SIB-002',
            'name' => 'Husain Sulaiman',
            'classroom_id' => $this->classroom->id,
            'gender' => 'L',
            'is_active' => '1',
            'parent_mode' => 'auto',
            'parent_phone' => '6281234567890',
            'parent_name' => 'Ibu Sulaiman',
        ]);

        $secondResponse->assertRedirect(route('students.index'));
        $secondResponse->assertSessionMissing('reset_credentials');
        $secondResponse->assertSessionHas('success');

        $this->assertSame(1, User::where('role', User::ROLE_WALI_MURID)->where('phone', '081234567890')->count());
        $parent = User::where('username', '081234567890')->firstOrFail();
        $this->assertSame(2, $parent->children()->count());
    }

    public function test_different_parents_with_same_name_get_unique_usernames(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), [
            'nis' => 'SAME-1',
            'name' => 'Anak Satu',
            'classroom_id' => $this->classroom->id,
            'gender' => 'L',
            'parent_mode' => 'auto',
            'parent_phone' => '081111111111',
            'parent_name' => 'Budi Santoso',
        ])->assertRedirect();

        $this->actingAs($this->admin)->post(route('students.store'), [
            'nis' => 'SAME-2',
            'name' => 'Anak Dua',
            'classroom_id' => $this->classroom->id,
            'gender' => 'L',
            'parent_mode' => 'auto',
            'parent_phone' => '082222222222',
            'parent_name' => 'Budi Santoso',
        ])->assertRedirect();

        $this->actingAs($this->admin)->post(route('students.store'), [
            'nis' => 'SAME-3',
            'name' => 'Anak Tiga',
            'classroom_id' => $this->classroom->id,
            'gender' => 'L',
            'parent_mode' => 'auto',
            'parent_name' => 'Budi Santoso',
        ])->assertRedirect();

        $this->actingAs($this->admin)->post(route('students.store'), [
            'nis' => 'SAME-4',
            'name' => 'Anak Empat',
            'classroom_id' => $this->classroom->id,
            'gender' => 'P',
            'parent_mode' => 'auto',
            'parent_name' => 'Budi Santoso',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['username' => '081111111111', 'name' => 'Budi Santoso']);
        $this->assertDatabaseHas('users', ['username' => '082222222222', 'name' => 'Budi Santoso']);
        $this->assertDatabaseHas('users', ['username' => 'wali_budi_santoso', 'name' => 'Budi Santoso']);
        $this->assertDatabaseHas('users', ['username' => 'wali_budi_santoso_2', 'name' => 'Budi Santoso']);
    }

    public function test_cross_tenant_whatsapp_collision_gets_unique_username_while_same_tenant_sibling_still_merges(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), [
            'nis' => 'XA-001',
            'name' => 'Anak Lembaga A',
            'classroom_id' => $this->classroom->id,
            'gender' => 'L',
            'parent_mode' => 'auto',
            'parent_phone' => '081300001111',
            'parent_name' => 'Wali Lintas',
        ])->assertRedirect();

        $instB = Institution::create([
            'name' => 'Lembaga B',
            'token' => 'LEMBAGAB',
            'city' => 'Bandung',
            'director_name' => 'Ust. B',
            'director_title' => 'Mudir',
            'is_active' => true,
        ]);
        TenantContext::setTenant($instB);
        $classroomB = Classroom::create(['institution_id' => $instB->id, 'name' => '1']);
        $adminB = User::create([
            'institution_id' => $instB->id,
            'name' => 'Admin B',
            'username' => 'admin_b_auto',
            'password' => 'password123',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($adminB)->post(route('students.store'), [
            'nis' => 'XB-001',
            'name' => 'Anak Pertama B',
            'classroom_id' => $classroomB->id,
            'gender' => 'L',
            'parent_mode' => 'auto',
            'parent_phone' => '081300001111',
            'parent_name' => 'Wali Lintas',
        ])->assertRedirect();

        $this->actingAs($adminB)->post(route('students.store'), [
            'nis' => 'XB-002',
            'name' => 'Anak Kedua B',
            'classroom_id' => $classroomB->id,
            'gender' => 'P',
            'parent_mode' => 'auto',
            'parent_phone' => '081300001111',
            'parent_name' => 'Wali Lintas',
        ])->assertRedirect();

        $parentB = User::where('username', '081300001111_2')->firstOrFail();
        $this->assertSame($instB->id, $parentB->institution_id);
        $this->assertSame('081300001111', $parentB->phone);
        $this->assertSame(2, $parentB->children()->count());
    }

    public function test_creating_student_with_existing_parent_option_and_csv_import_with_whatsapp_siblings(): void
    {
        $existingParent = User::where('role', User::ROLE_WALI_MURID)->firstOrFail();

        $this->actingAs($this->admin)->post(route('students.store'), [
            'nis' => 'EX-001',
            'name' => 'Anak Pilihan Manual',
            'classroom_id' => $this->classroom->id,
            'gender' => 'L',
            'parent_mode' => 'existing',
            'existing_parent_id' => $existingParent->id,
        ])->assertRedirect(route('students.index'));

        $student = Student::where('nis', 'EX-001')->firstOrFail();
        $this->assertTrue($existingParent->children()->where('students.id', $student->id)->exists());

        $csv = "NIS,Nama Lengkap,Kelas,Jenis Kelamin,Status Aktif,Nama Wali,No WA Wali\n"
            ."IMP-101,Kakak Impor,1,L,Aktif,Bpk. Impor,081599998888\n"
            ."IMP-102,Adik Impor,1,P,Aktif,Bpk. Impor,+6281599998888\n";

        $file = UploadedFile::fake()->createWithContent('santri_wali.csv', $csv);
        $response = $this->actingAs($this->admin)->post(route('students.import'), ['file' => $file]);

        $response->assertRedirect(route('students.index'));
        $importedParent = User::where('username', '081599998888')->firstOrFail();
        $this->assertSame(2, $importedParent->children()->count());
    }
}
