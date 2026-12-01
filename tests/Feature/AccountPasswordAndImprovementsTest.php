<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Institution;
use App\Models\ModuleField;
use App\Models\MonthlyReport;
use App\Models\ReportRecord;
use App\Models\User;
use App\Services\TenantContext;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountPasswordAndImprovementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_gateway_verify_is_rate_limited(): void
    {
        $client = $this->withServerVariables(['REMOTE_ADDR' => '10.99.99.99']);

        for ($i = 0; $i < 20; $i++) {
            $client->post(route('gateway.verify'), ['token' => 'UNKNOWN'])
                ->assertRedirect();
        }

        $client->post(route('gateway.verify'), ['token' => 'UNKNOWN'])
            ->assertStatus(429);
    }

    public function test_authenticated_user_can_change_own_password(): void
    {
        $this->seed(SampleDataSeeder::class);
        $user = User::where('role', User::ROLE_GURU)->firstOrFail();

        $this->actingAs($user)->get(route('account.password.edit'))
            ->assertOk()
            ->assertSee('Ubah Kata Sandi');

        $invalid = $this->actingAs($user)->put(route('account.password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ]);
        $invalid->assertSessionHasErrors('current_password');

        $response = $this->actingAs($user)->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ]);

        $response->assertRedirect(route('account.password.edit'));
        $response->assertSessionHas('success');
        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }

    public function test_demo_institution_user_cannot_change_password(): void
    {
        $this->artisan('app:seed-demo-institution', ['--password' => 'rahasia-demo'])->assertSuccessful();
        $demoAdmin = User::where('username', 'admin_demo')->firstOrFail();

        $response = $this->actingAs($demoAdmin)->put(route('account.password.update'), [
            'current_password' => 'rahasia-demo',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertTrue(Hash::check('rahasia-demo', $demoAdmin->fresh()->password));
    }

    public function test_classroom_display_name_prevents_duplicate_prefix_and_respects_term(): void
    {
        $this->seed(SampleDataSeeder::class);

        $short = new Classroom(['name' => '1']);
        $prefixed = new Classroom(['name' => 'Kelas 1']);

        $this->assertSame('Kelas 1', $short->displayName());
        $this->assertSame('Kelas 1', $prefixed->displayName());

        $institution = Institution::firstOrFail();
        $institution->update(['term_class' => 'Halaqah']);
        TenantContext::setTenant($institution->fresh());

        $halaqah = new Classroom(['name' => '1']);
        $alreadyHalaqah = new Classroom(['name' => 'Halaqah 2']);

        $this->assertSame('Halaqah 1', $halaqah->displayName());
        $this->assertSame('Halaqah 2', $alreadyHalaqah->displayName());
    }

    public function test_parent_dashboard_renders_custom_module_field_and_report_show_has_whatsapp_link(): void
    {
        $this->seed(SampleDataSeeder::class);
        ModuleField::seedDefaultFields();

        ModuleField::create([
            'module' => ModuleField::MODULE_TAHFIDZ,
            'key' => 'custom_prestasi',
            'label' => '5. Prestasi Tambahan',
            'type' => 'text',
            'order_index' => 5,
            'is_active' => true,
            'is_system' => false,
        ]);

        $report = MonthlyReport::with(['student.classroom', 'record'])
            ->where('status', 'published')
            ->firstOrFail();

        $record = $report->record ?? ReportRecord::create(['monthly_report_id' => $report->id]);
        $record->update([
            'custom_fields' => array_merge($record->custom_fields ?? [], [
                'custom_prestasi' => 'Juara 1 Tahfidz',
            ]),
        ]);

        $parent = User::factory()->create(['role' => User::ROLE_WALI_MURID]);
        $parent->children()->sync([$report->student_id]);

        $parentResponse = $this->actingAs($parent)->get(route('parent.dashboard', ['student' => $report->student_id]));
        $parentResponse->assertOk();
        $parentResponse->assertSee('Prestasi Tambahan');
        $parentResponse->assertSee('Juara 1 Tahfidz');
        $parentResponse->assertDontSee('Kelas Kelas');

        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $showResponse = $this->actingAs($admin)->get(route('reports.show', $report->id));
        $showResponse->assertOk();
        $showResponse->assertSee('https://wa.me/?text=', false);
        $showResponse->assertDontSee('Kelas Kelas');
    }
}
