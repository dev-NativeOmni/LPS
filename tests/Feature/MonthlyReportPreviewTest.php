<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\MonthlyReport;
use App\Models\ReportRecord;
use App\Models\User;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyReportPreviewTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test previewing monthly report PDF.
     */
    public function test_can_preview_monthly_report_pdf(): void
    {
        $this->seed(SampleDataSeeder::class);
        $user = User::where('role', User::ROLE_ADMIN)->first();

        $report = MonthlyReport::first();
        $this->assertNotNull($report, 'Monthly report seed should exist');

        $response = $this->actingAs($user)->get(route('reports.preview', ['id' => $report->id]));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_monthly_report_pdf_and_show_render_clean_labels_without_double_numbering(): void
    {
        $this->seed(SampleDataSeeder::class);
        $user = User::where('role', User::ROLE_ADMIN)->first();
        $report = MonthlyReport::with(['student.classroom', 'record'])->firstOrFail();

        $showResponse = $this->actingAs($user)->get(route('reports.show', $report->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('1. Jumlah Setoran');
        $showResponse->assertDontSee('1. 1. Jumlah Setoran');

        $html = view('reports.monthly_pdf', [
            'report' => $report,
            'student' => $report->student,
            'record' => $report->record ?? new ReportRecord,
            'institution' => Institution::current(),
        ])->render();

        $this->assertStringContainsString('1. Jumlah Setoran', $html);
        $this->assertStringNotContainsString('1. 1. Jumlah Setoran', $html);
    }
}
