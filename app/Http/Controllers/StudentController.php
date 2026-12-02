<?php

namespace App\Http\Controllers;

use App\Exports\StudentImportTemplateExport;
use App\Exports\StudentsExport;
use App\Imports\StudentsImport;
use App\Models\Classroom;
use App\Models\Institution;
use App\Models\Student;
use App\Models\User;
use App\Services\ImportCredentialStore;
use App\Services\ParentAccountProvisioner;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentController extends Controller
{
    /**
     * Display a listing of the students.
     */
    public function index(Request $request): View
    {
        $classrooms = Classroom::orderBy('name')->get();
        $query = Student::with(['classroom', 'parents'])->latest();

        if ($request->filled('classroom_id')) {
            $query->where('classroom_id', $request->classroom_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('nis', "%{$search}%");
            });
        }

        $students = $query->paginate(15)->withQueryString();

        return view('students.index', compact('students', 'classrooms'));
    }

    /**
     * Show the form for creating a new student.
     */
    public function create(): View
    {
        $classrooms = Classroom::orderBy('name')->get();
        $parents = User::where('role', User::ROLE_WALI_MURID)
            ->with('children:id,name')
            ->orderBy('name')
            ->get();

        return view('students.create', compact('classrooms', 'parents'));
    }

    /**
     * Store a newly created student.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:50', Rule::unique('students', 'nis')->where('institution_id', TenantContext::getTenantId())],
            'name' => 'required|string|max:255',
            'classroom_id' => 'required|exists:classrooms,id',
            'gender' => 'required|in:L,P',
            'is_active' => 'nullable|boolean',
            'parent_mode' => 'nullable|in:auto,existing,none',
            'parent_phone' => 'nullable|string|max:30',
            'parent_name' => 'nullable|string|max:255',
            'existing_parent_id' => 'nullable|integer|exists:users,id',
        ]);

        $studentData = [
            'nis' => $validated['nis'],
            'name' => $validated['name'],
            'classroom_id' => $validated['classroom_id'],
            'gender' => $validated['gender'],
            'is_active' => $request->boolean('is_active', true),
        ];

        $mode = $request->input('parent_mode', 'none');

        $outcome = DB::transaction(function () use ($studentData, $mode, $request): array {
            $student = Student::create($studentData);

            if ($mode === 'existing' && $request->filled('existing_parent_id')) {
                $parent = User::where('role', User::ROLE_WALI_MURID)
                    ->findOrFail($request->integer('existing_parent_id'));
                $student->parents()->syncWithoutDetaching([$parent->id]);

                return [
                    'student' => $student,
                    'parent' => $parent,
                    'created' => false,
                    'password' => null,
                    'action' => 'existing',
                ];
            }

            if ($mode === 'auto' && ($request->filled('parent_phone') || $request->filled('parent_name'))) {
                $provisioned = ParentAccountProvisioner::findOrCreateForStudent(
                    $student,
                    $request->input('parent_phone'),
                    $request->input('parent_name')
                );

                return [
                    'student' => $student,
                    'parent' => $provisioned['parent'],
                    'created' => $provisioned['created'],
                    'password' => $provisioned['password'],
                    'action' => $provisioned['created'] ? 'created' : 'merged',
                ];
            }

            return [
                'student' => $student,
                'parent' => null,
                'created' => false,
                'password' => null,
                'action' => 'none',
            ];
        });

        $student = $outcome['student'];
        $parent = $outcome['parent'];

        if ($outcome['action'] === 'created' && $parent) {
            $institution = Institution::current();

            return redirect()->route('students.index')
                ->with('success', "Data santri {$student->name} dan akun wali @{$parent->username} berhasil dibuat.")
                ->with('reset_credentials', [
                    'title' => 'Akun Wali Murid Baru (Hanya Ditampilkan Sekali)',
                    'name' => $parent->name,
                    'username' => $parent->username,
                    'role_label' => $parent->role_label,
                    'password' => $outcome['password'],
                    'phone' => $parent->phone,
                    'institution' => $institution->name,
                    'portal_url' => route('gateway.direct', $institution->token),
                ]);
        }

        if ($outcome['action'] === 'merged' && $parent) {
            return redirect()->route('students.index')
                ->with('success', "Data santri {$student->name} berhasil ditambahkan dan otomatis digabungkan ke akun wali yang sudah ada: {$parent->name} (@{$parent->username}).");
        }

        if ($outcome['action'] === 'existing' && $parent) {
            return redirect()->route('students.index')
                ->with('success', "Data santri {$student->name} berhasil ditambahkan dan ditautkan ke wali {$parent->name} (@{$parent->username}).");
        }

        return redirect()->route('students.index')->with('success', 'Data santri berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the student.
     */
    public function edit(Student $student): View
    {
        $student->load('parents');
        $classrooms = Classroom::orderBy('name')->get();
        $parents = User::where('role', User::ROLE_WALI_MURID)
            ->with('children:id,name')
            ->orderBy('name')
            ->get();

        return view('students.edit', compact('student', 'classrooms', 'parents'));
    }

    /**
     * Update the specified student.
     */
    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:50', Rule::unique('students', 'nis')->where('institution_id', TenantContext::getTenantId())->ignore($student->id)],
            'name' => 'required|string|max:255',
            'classroom_id' => 'required|exists:classrooms,id',
            'gender' => 'required|in:L,P',
            'is_active' => 'nullable|boolean',
            'sync_parents' => 'nullable|boolean',
            'parent_ids' => 'nullable|array',
            'parent_ids.*' => 'integer|exists:users,id',
        ]);

        $student->update([
            'nis' => $validated['nis'],
            'name' => $validated['name'],
            'classroom_id' => $validated['classroom_id'],
            'gender' => $validated['gender'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($request->boolean('sync_parents')) {
            $validParentIds = User::where('role', User::ROLE_WALI_MURID)
                ->whereIn('id', $request->input('parent_ids', []))
                ->pluck('id')
                ->all();
            $student->parents()->sync($validParentIds);
        }

        return redirect()->route('students.index')->with('success', 'Data santri berhasil diperbarui.');
    }

    /**
     * Display the specified student profile, progress trends, and report history.
     */
    public function show(Request $request, Student $student): View
    {
        abort_unless($request->user()->canViewClassroom($student->classroom_id), 403, 'Akses Ditolak: Anda tidak bertanggung jawab atas kelas santri ini.');

        $student->load(['classroom', 'monthlyReports.record', 'parents', 'tahfidzJournals']);
        $trends = $student->getProgressTrends();
        $reports = $student->monthlyReports()->with('record')->orderBy('report_date', 'desc')->get();
        $latestReport = $reports->first();

        return view('students.show', compact('student', 'trends', 'reports', 'latestReport'));
    }

    /**
     * Remove the specified student.
     */
    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return redirect()->route('students.index')->with('success', 'Data santri berhasil dihapus.');
    }

    /**
     * Export students matching the current filters to an Excel file.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $query = Student::with('classroom')->orderBy('name');

        if ($request->filled('classroom_id')) {
            $query->where('classroom_id', $request->classroom_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('nis', "%{$search}%");
            });
        }

        return Excel::download(new StudentsExport($query->get()), 'Data_Santri.xlsx');
    }

    /**
     * Download a blank Excel template for importing students.
     */
    public function importTemplate(): BinaryFileResponse
    {
        return Excel::download(new StudentImportTemplateExport, 'Template_Import_Santri.xlsx');
    }

    /**
     * Import students from an uploaded Excel/CSV file.
     * Existing students are matched and updated by NIS; the rest are created.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
            'auto_create_classrooms' => 'nullable|boolean',
        ]);

        $import = new StudentsImport(
            autoCreateClassrooms: $request->boolean('auto_create_classrooms', false),
        );

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            return back()->withErrors(["Gagal membaca berkas: {$e->getMessage()}. Pastikan formatnya sesuai template."]);
        }

        $errors = $import->allErrorMessages();

        if ($import->created === 0 && $import->updated === 0) {
            return back()->withErrors($errors ?: ['File tidak berisi data santri yang valid untuk diimpor.']);
        }

        if ($import->createdCredentials !== []) {
            ImportCredentialStore::put(array_values($import->createdCredentials));
        }

        $summary = "Impor selesai: {$import->created} santri baru ditambahkan, {$import->updated} santri diperbarui.";
        if ($import->classroomResolver->autoCreated > 0) {
            $summary .= " {$import->classroomResolver->autoCreated} kelas dibuat otomatis.";
        }
        if ($import->parentsCreated > 0 || $import->parentsLinked > 0) {
            $summary .= " Akun wali: {$import->parentsCreated} dibuat baru, {$import->parentsLinked} ditautkan ke akun yang sudah ada.";
        }

        $redirect = redirect()->route('students.index')->with('success', $summary);

        return $errors ? $redirect->withErrors($errors) : $redirect;
    }
}
