<?php

namespace App\Http\Controllers;

use App\Exports\ImportedCredentialsExport;
use App\Exports\OnboardingTemplateExport;
use App\Imports\OnboardingImport;
use App\Models\Classroom;
use App\Models\Institution;
use App\Models\Student;
use App\Models\User;
use App\Services\ImportCredentialStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class OnboardingImportController extends Controller
{
    public function index(): View
    {
        return view('onboarding-import.index', [
            'classroomsCount' => Classroom::count(),
            'staffCount' => User::whereIn('role', [
                User::ROLE_ADMIN,
                User::ROLE_GURU,
                User::ROLE_WALI_KELAS,
                User::ROLE_KESANTRIAN,
                User::ROLE_TU,
            ])->count(),
            'studentsCount' => Student::count(),
            'parentsCount' => User::where('role', User::ROLE_WALI_MURID)->count(),
            'importSummary' => session('onboarding_summary'),
        ]);
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new OnboardingTemplateExport, 'Template_Impor_Awal_LPS.xlsx');
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.mimes' => 'Format berkas harus Excel (.xlsx atau .xls) sesuai template multi-sheet.',
        ]);

        $file = $request->file('file');
        $sheetNames = $file->getRealPath()
            ? OnboardingImport::detectSheetNames($file->getRealPath())
            : [];

        $import = new OnboardingImport($request->user(), $sheetNames);

        if (! $import->hasRecognizedSheets()) {
            return back()->withErrors([
                'Nama sheet pada berkas Excel tidak dikenali. Gunakan template resmi (1_Kelas, 2_Guru_PJ, 3_Santri_dan_Wali).',
            ]);
        }

        try {
            Excel::import($import, $file);
        } catch (Throwable $e) {
            return back()->withErrors([
                "Gagal membaca berkas Excel: {$e->getMessage()}. Pastikan formatnya sesuai template.",
            ]);
        }

        $errors = $import->allErrors();
        if ($import->totalAffected() === 0) {
            return back()->withErrors($errors ?: ['Tidak ada baris valid yang ditemukan untuk diimpor pada berkas tersebut.']);
        }

        $credentials = $import->createdCredentials();
        if ($credentials !== []) {
            ImportCredentialStore::put($credentials);
        }

        $summary = $import->summary();
        $totalClassrooms = $summary['classrooms_created'] + $summary['classrooms_auto_created'];
        $message = 'Impor awal selesai: '
            ."{$totalClassrooms} kelas baru ({$summary['classrooms_updated']} diperbarui), "
            ."{$summary['staff_created']} staf/guru baru ({$summary['staff_updated']} diperbarui), "
            ."{$summary['students_created']} santri baru ({$summary['students_updated']} diperbarui), "
            ."{$summary['parents_created']} akun wali baru ({$summary['parents_linked']} ditautkan).";

        $redirect = redirect()->route('onboarding-import.index')
            ->with('success', $message)
            ->with('onboarding_summary', $summary);

        return $errors !== [] ? $redirect->withErrors($errors) : $redirect;
    }

    public function downloadCredentials(): BinaryFileResponse|RedirectResponse
    {
        $batch = ImportCredentialStore::get();
        if ($batch === null) {
            return redirect()->route('onboarding-import.index')->withErrors([
                'Tidak ada rekap akun baru di sesi ini. Silakan lakukan impor data terlebih dahulu.',
            ]);
        }

        $token = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($batch['institution_token'] ?? Institution::current()->token ?? 'LPS'));
        $filename = "Rekap_Akun_Baru_{$token}_".now()->format('Ymd_His').'.xlsx';

        return Excel::download(new ImportedCredentialsExport($batch), $filename);
    }

    public function clearCredentials(): RedirectResponse
    {
        ImportCredentialStore::clear();

        return back()->with('success', 'Rekap kata sandi sementara telah dihapus dari sesi.');
    }
}
