<?php

namespace App\Http\Controllers;

use App\Exports\UserImportTemplateExport;
use App\Exports\UsersExport;
use App\Imports\UsersImport;
use App\Models\Classroom;
use App\Models\Institution;
use App\Models\Student;
use App\Models\User;
use App\Services\ImportCredentialStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserController extends Controller
{
    /**
     * Display a listing of the users.
     */
    public function index(Request $request): View
    {
        $users = $this->filteredUsers($request)->latest()->paginate(15)->withQueryString();

        return view('users.index', compact('users'));
    }

    /**
     * Export the users matching the current filters to an Excel file that can be re-imported.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $users = $this->filteredUsers($request)->orderBy('role')->orderBy('name')->get();

        return Excel::download(new UsersExport($users), 'Data_Pengguna.xlsx');
    }

    /**
     * Download an Excel template for importing staff and parent accounts.
     */
    public function importTemplate(): BinaryFileResponse
    {
        return Excel::download(new UserImportTemplateExport, 'Template_Import_Pengguna.xlsx');
    }

    /**
     * Import staff and parent accounts from an uploaded Excel/CSV file.
     * Existing accounts are matched and updated by username; the rest are created.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
            'auto_create_classrooms' => 'nullable|boolean',
            'auto_generate_credentials' => 'nullable|boolean',
        ]);

        $import = new UsersImport(
            importer: $request->user(),
            autoCreateClassrooms: $request->boolean('auto_create_classrooms', false),
            autoGenerateCredentials: $request->boolean('auto_generate_credentials', false),
        );

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            return back()->withErrors(["Gagal membaca berkas: {$e->getMessage()}. Pastikan formatnya sesuai template."]);
        }

        if ($import->created === 0 && $import->updated === 0) {
            return back()->withErrors($import->rowErrors ?: ['File tidak berisi data pengguna yang valid untuk diimpor.']);
        }

        if ($import->createdCredentials !== []) {
            ImportCredentialStore::put($import->createdCredentials);
        }

        $summary = "Impor selesai: {$import->created} akun baru dibuat, {$import->updated} akun diperbarui.";
        if ($import->classroomResolver->autoCreated > 0) {
            $summary .= " {$import->classroomResolver->autoCreated} kelas dibuat otomatis.";
        }

        $redirect = redirect()->route('users.index')->with('success', $summary);

        return $import->rowErrors ? $redirect->withErrors($import->rowErrors) : $redirect;
    }

    /**
     * Admins may only manage accounts below them; other Admins are left to the Super Admin.
     */
    private function authorizeManage(User $currentUser, User $target): void
    {
        abort_unless(
            $currentUser->canManage($target),
            403,
            $target->isSuperAdmin()
                ? 'Hanya Super Admin yang dapat mengubah akun Super Admin.'
                : 'Akun Admin lain hanya dapat diubah oleh Super Admin.',
        );
    }

    /**
     * @return Builder<User>
     */
    private function filteredUsers(Request $request): Builder
    {
        return User::with(['children.classroom', 'classrooms'])
            ->when($request->filled('role'), fn (Builder $query) => $query->where('role', $request->role))
            ->when($request->filled('search'), fn (Builder $query) => $query->where(function (Builder $query) use ($request) {
                $query->whereLike('name', "%{$request->search}%")
                    ->orWhereLike('username', "%{$request->search}%")
                    ->orWhereLike('email', "%{$request->search}%");
            }));
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        $students = Student::where('is_active', true)->with('classroom')->orderBy('name')->get();
        $classrooms = Classroom::orderBy('name')->get();
        $currentUser = Auth::user();

        // Admin cannot create Super Admin
        $roles = [
            User::ROLE_ADMIN => 'Admin',
            User::ROLE_GURU => 'Guru Tahfidz',
            User::ROLE_WALI_KELAS => 'Wali Kelas',
            User::ROLE_KESANTRIAN => 'Kesantrian / Wali Asrama',
            User::ROLE_TU => 'Tata Usaha (TU)',
            User::ROLE_WALI_MURID => 'Wali Murid',
        ];

        if ($currentUser->isSuperAdmin()) {
            $roles = [User::ROLE_SUPER_ADMIN => 'Super Admin'] + $roles;
        }

        return view('users.create', compact('students', 'classrooms', 'roles'));
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $allowedRoles = Auth::user()->assignableRoles();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:100|alpha_dash|unique:users,username',
            'email' => 'nullable|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::in($allowedRoles)],
            'student_ids' => 'nullable|required_if:role,wali_murid|array',
            'student_ids.*' => 'exists:students,id',
            'classroom_ids' => 'nullable|array',
            'classroom_ids.*' => 'exists:classrooms,id',
        ]);

        $classroomIds = $validated['classroom_ids'] ?? [];
        $studentIds = $validated['student_ids'] ?? [];
        unset($validated['classroom_ids'], $validated['student_ids']);

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        if (in_array($user->role, User::CLASSROOM_SCOPED_ROLES, true)) {
            $user->classrooms()->sync($classroomIds);
        }

        if ($user->role === User::ROLE_WALI_MURID) {
            $user->children()->sync($studentIds);
        }

        return redirect()->route('users.index')->with('success', "Pengguna {$validated['name']} (@{$validated['username']}) berhasil ditambahkan.");
    }

    /**
     * Show the form for editing the user.
     */
    public function edit(User $user): View
    {
        $students = Student::where('is_active', true)->with('classroom')->orderBy('name')->get();
        $classrooms = Classroom::orderBy('name')->get();
        $currentUser = Auth::user();
        $this->authorizeManage($currentUser, $user);

        $roles = [
            User::ROLE_ADMIN => 'Admin',
            User::ROLE_GURU => 'Guru Tahfidz',
            User::ROLE_WALI_KELAS => 'Wali Kelas',
            User::ROLE_KESANTRIAN => 'Kesantrian / Wali Asrama',
            User::ROLE_TU => 'Tata Usaha (TU)',
            User::ROLE_WALI_MURID => 'Wali Murid',
        ];

        if ($currentUser->isSuperAdmin()) {
            $roles = [User::ROLE_SUPER_ADMIN => 'Super Admin'] + $roles;
        } elseif ($user->is($currentUser)) {
            $roles = array_intersect_key($roles, [$user->role => true]);
        }

        return view('users.edit', compact('user', 'students', 'classrooms', 'roles'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $currentUser = Auth::user();
        $this->authorizeManage($currentUser, $user);

        // An Admin cannot change their own role (it would lock them out of this page).
        $allowedRoles = $user->is($currentUser) && ! $currentUser->isSuperAdmin()
            ? [$user->role]
            : $currentUser->assignableRoles();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'role' => ['required', Rule::in($allowedRoles)],
            'student_ids' => 'nullable|required_if:role,wali_murid|array',
            'student_ids.*' => 'exists:students,id',
            'classroom_ids' => 'nullable|array',
            'classroom_ids.*' => 'exists:classrooms,id',
        ]);

        $classroomIds = $validated['classroom_ids'] ?? [];
        $studentIds = $validated['student_ids'] ?? [];
        unset($validated['classroom_ids'], $validated['student_ids']);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        $user->classrooms()->sync(
            in_array($user->role, User::CLASSROOM_SCOPED_ROLES, true) ? $classroomIds : []
        );
        $user->children()->sync($user->role === User::ROLE_WALI_MURID ? $studentIds : []);

        return redirect()->route('users.index')->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Reset a managed user's password, issue a one-time temporary password,
     * and invalidate active sessions.
     */
    public function resetPassword(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Gunakan menu Ubah Kata Sandi untuk mengganti kata sandi akun Anda sendiri.');
        }

        $this->authorizeManage(Auth::user(), $user);

        if ($user->institution?->isDemo()) {
            return back()->with('error', 'Kata sandi akun demo tidak dapat di-reset.');
        }

        $temporaryPassword = Str::password(10, symbols: false);
        $user->forceFill([
            'password' => $temporaryPassword,
            'remember_token' => null,
        ])->save();

        DB::table('sessions')->where('user_id', $user->id)->delete();

        $institution = $user->institution ?? Institution::current();

        return redirect()->route('users.index')
            ->with('success', "Kata sandi pengguna {$user->name} (@{$user->username}) berhasil di-reset.")
            ->with('reset_credentials', [
                'name' => $user->name,
                'username' => $user->username,
                'role_label' => $user->role_label,
                'password' => $temporaryPassword,
                'phone' => $user->phone,
                'institution' => $institution->name,
                'portal_url' => route('gateway.direct', $institution->token),
            ]);
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $this->authorizeManage(Auth::user(), $user);

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Akun pengguna berhasil dihapus.');
    }
}
