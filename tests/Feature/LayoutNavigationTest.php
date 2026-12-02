<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Institution;
use App\Models\MonthlyReport;
use App\Models\User;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_button_links_to_latest_report(): void
    {
        $this->seed(SampleDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $latestReportId = MonthlyReport::max('id');

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertSee('href="'.route('reports.preview', $latestReportId).'"', false);
    }

    public function test_preview_button_is_hidden_when_no_reports_exist(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('Pratinjau PDF Sampel');
    }

    public function test_active_menu_link_is_marked_as_current_page(): void
    {
        $this->seed(SampleDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->first();

        $response = $this->actingAs($admin)->get(route('students.index'));

        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote(route('students.index'), '/').'"\s+aria-current="page"/',
            $response->getContent()
        );
        $this->assertDoesNotMatchRegularExpression(
            '/href="'.preg_quote(route('dashboard'), '/').'"\s+aria-current="page"/',
            $response->getContent()
        );
    }

    public function test_guru_sample_preview_links_to_report_of_own_classroom(): void
    {
        $this->seed(SampleDataSeeder::class);
        $ownClassroom = Classroom::whereHas('students.monthlyReports')->first();
        $guru = User::where('role', User::ROLE_GURU)->first();
        $guru->classrooms()->sync([$ownClassroom->id]);
        $latestOwnReportId = MonthlyReport::whereHas('student', fn ($query) => $query->where('classroom_id', $ownClassroom->id))->max('id');

        $response = $this->actingAs($guru)->get(route('modules.tahfidz'));

        $response->assertSee('href="'.route('reports.preview', $latestOwnReportId).'"', false);
    }

    public function test_dashboard_menu_is_hidden_from_classroom_staff(): void
    {
        $this->seed(SampleDataSeeder::class);
        $guru = User::where('role', User::ROLE_GURU)->first();

        $response = $this->actingAs($guru)->get(route('modules.tahfidz'));

        $response->assertDontSee('href="'.route('dashboard').'"', false);
    }

    public function test_dashboard_welcome_card_displays_institution_name(): void
    {
        $this->seed(SampleDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $institution = $admin->institution;

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Selamat Datang di '.$institution->name);
    }

    public function test_layout_sidebar_and_dashboard_display_institution_logo_when_uploaded(): void
    {
        $this->seed(SampleDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $institution = $admin->institution;
        $institution->update(['logo_path' => 'institutions/test-logo.jpg']);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee($institution->imageUrl('logo_path'));
        $response->assertSee('alt="'.$institution->name.'"', false);
    }

    public function test_multiple_roles_see_institution_logo_in_layout(): void
    {
        $this->seed(SampleDataSeeder::class);
        $institution = Institution::where('token', 'LPS-DEMO')->first();
        $institution->update(['logo_path' => 'institutions/test-logo.jpg']);

        $roles = [
            User::ROLE_ADMIN => route('dashboard'),
            User::ROLE_GURU => route('modules.tahfidz'),
            User::ROLE_WALI_KELAS => route('modules.akademik'),
            User::ROLE_KESANTRIAN => route('modules.kesantrian'),
            User::ROLE_TU => route('modules.administrasi'),
            User::ROLE_WALI_MURID => route('parent.dashboard'),
        ];

        foreach ($roles as $role => $url) {
            $user = User::where('role', $role)->first();
            if (! $user) {
                continue;
            }

            $response = $this->actingAs($user)->get($url);
            $response->assertOk();
            $response->assertSee($institution->imageUrl('logo_path'));
        }
    }

    public function test_header_displays_active_user_role_pill_and_unwrapped_logo(): void
    {
        $this->seed(SampleDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $institution = $admin->institution;
        $institution->update([
            'logo_path' => 'institutions/test-logo.jpg',
            'sub_title' => 'Madrasah Ibtidaiyah Tahfidz',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee($admin->name);
        $response->assertSee($admin->role_label);
        $response->assertSee($institution->name);
        $response->assertSee('Madrasah Ibtidaiyah Tahfidz');
        $response->assertSee('mix-blend-multiply', false);
        $response->assertSee('Akun aktif: '.$admin->name.' ('.$admin->role_label.')', false);
        $response->assertSee('<img src="'.$institution->imageUrl('logo_path').'"', false);
        $response->assertDontSee('navbar-brand lg:hidden w-9 h-9 rounded-xl', false);
        $response->assertDontSee('mouseenter="peek()"', false);
        $response->assertDontSee('Token: '.$institution->token);
    }
}
