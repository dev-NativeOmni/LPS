<?php

namespace App\Imports;

use App\Models\Classroom;
use App\Models\Institution;
use App\Models\Student;
use App\Models\User;
use App\Services\ClassroomResolver;
use App\Services\ParentAccountProvisioner;
use App\Services\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

/**
 * Imports staff and parent (wali murid) accounts; a parent may list several
 * students (siblings) as comma-separated NIS values. Rows are matched by username
 * (or WhatsApp number when auto-provisioning is enabled): existing accounts are
 * updated, new usernames are created.
 */
class UsersImport implements ToCollection, WithCustomValueBinder, WithHeadingRow
{
    use Importable;

    public int $created = 0;

    public int $updated = 0;

    /** @var list<string> */
    public array $rowErrors = [];

    /** @var list<array{role_label: string, name: string, context: string, username: string, password: string, phone: ?string}> */
    public array $createdCredentials = [];

    public ClassroomResolver $classroomResolver;

    /** @var array<string, int> */
    protected array $studentIdsByNis;

    public function __construct(
        protected User $importer,
        protected bool $autoCreateClassrooms = false,
        protected bool $autoGenerateCredentials = false,
        ?ClassroomResolver $classroomResolver = null,
        protected string $errorPrefix = '',
        protected bool $disallowParentRoleHint = false,
    ) {
        $this->classroomResolver = $classroomResolver ?? new ClassroomResolver($autoCreateClassrooms);
        $this->studentIdsByNis = Student::pluck('id', 'nis')->all();
    }

    /**
     * @param  Collection<int, Collection<string, mixed>>  $rows
     */
    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $values = $row->map(fn ($value) => trim((string) $value))->all();

            if (implode('', $values) === '') {
                continue;
            }

            $error = $this->importRow($values);

            if ($error !== null) {
                // +2: the heading row is row 1 and collection indexes start at 0.
                $this->rowErrors[] = $this->errorPrefix.'Baris '.($index + 2).": {$error}";
            }
        }
    }

    /**
     * @param  array<string, string>  $row
     * @return string|null an error message, or null when the row was saved
     */
    protected function importRow(array $row): ?string
    {
        $rawPhone = $row['no_wa'] ?? $row['no_hp'] ?? $row['whatsapp'] ?? '';
        $phone = ParentAccountProvisioner::normalizeWhatsapp($rawPhone);
        $role = $this->normalizeRole($row['peran'] ?? '');
        $username = trim($row['username'] ?? '');

        if ($this->disallowParentRoleHint && $role === User::ROLE_WALI_MURID && trim($row['nis_santri'] ?? '') === '') {
            return 'Akun wali_murid tidak perlu diisi di sheet ini. Cukup isi Nama Wali & No WA Wali pada sheet 3_Santri_dan_Wali.';
        }

        // Usernames are unique across the whole platform, so look beyond the active institution.
        $user = $username !== ''
            ? User::withoutGlobalScopes()->whereRaw('LOWER(username) = ?', [strtolower($username)])->first()
            : null;

        if ($user === null && $username === '' && $this->autoGenerateCredentials && $phone !== '') {
            $user = User::where(function ($query) use ($phone): void {
                $query->where('phone', $phone)->orWhere('username', $phone);
            })->first();

            if ($user !== null) {
                $username = $user->username;
            }
        }

        if ($user === null && $username === '' && $this->autoGenerateCredentials && filled($row['nama_lengkap'] ?? '')) {
            $username = $this->generateUniqueUsername($phone, $row['nama_lengkap']);
        }

        $rowForValidation = $row;
        $rowForValidation['username'] = $username;
        $rowForValidation['peran'] = $role;

        if ($user && ($user->isSuperAdmin() || $user->institution_id !== $this->importer->institution_id)) {
            return "Username @{$username} sudah dipakai akun lain di luar lembaga Anda. Gunakan username lain.";
        }

        if ($user && ! $this->importer->canManage($user)) {
            return "Akun @{$username} adalah Admin lain dan hanya dapat diubah oleh Super Admin.";
        }

        if ($user?->is($this->importer) && $role !== $user->role) {
            return 'Peran akun Anda sendiri tidak dapat diubah lewat impor.';
        }

        $passwordRule = ($user !== null || $this->autoGenerateCredentials) ? 'nullable' : 'required';

        $validator = Validator::make($rowForValidation, [
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'peran' => ['required', Rule::in($this->importer->assignableRoles())],
            'nis_santri' => ['nullable', 'required_if:peran,'.User::ROLE_WALI_MURID],
            'password' => [$passwordRule, 'string', 'min:8'],
        ], [
            'nama_lengkap.required' => 'Nama Lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip, dan garis bawah.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'peran.required' => 'Peran wajib diisi.',
            'peran.in' => "Peran '".($row['peran'] ?? '')."' tidak dikenal atau tidak boleh Anda berikan.",
            'nis_santri.required_if' => 'NIS Santri wajib diisi untuk peran wali_murid.',
            'password.required' => 'Password wajib diisi untuk akun baru.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        if ($validator->fails()) {
            return implode(' ', $validator->errors()->all());
        }

        $isClassroomScoped = in_array($role, User::CLASSROOM_SCOPED_ROLES, true);
        $rawClassrooms = $row['kelas_binaan'] ?? $row['kelas'] ?? '';
        $classroomNames = $this->splitList($rawClassrooms);

        /** @var list<Classroom> $resolvedClassrooms */
        $resolvedClassrooms = [];
        $unknownClassrooms = [];

        if ($isClassroomScoped) {
            foreach ($classroomNames as $classroomName) {
                $resolved = $this->classroomResolver->resolve($classroomName);
                if ($resolved === null) {
                    $unknownClassrooms[] = $classroomName;
                } else {
                    $resolvedClassrooms[$resolved->id] = $resolved;
                }
            }
        }

        if ($unknownClassrooms !== []) {
            return "Kelas '".implode("', '", $unknownClassrooms)."' tidak ditemukan. Pastikan nama kelas sama persis dengan Data Kelas.";
        }

        $isParent = $role === User::ROLE_WALI_MURID;
        $studentNisList = $this->splitList($row['nis_santri'] ?? '');
        $unknownNis = array_diff($studentNisList, array_map('strval', array_keys($this->studentIdsByNis)));

        if ($isParent && $unknownNis !== []) {
            return "NIS Santri '".implode("', '", $unknownNis)."' tidak ditemukan.";
        }

        $isNew = $user === null;
        $plainPassword = trim($row['password'] ?? '');
        if ($isNew && $plainPassword === '' && $this->autoGenerateCredentials) {
            $plainPassword = Str::password(10, symbols: false);
        }

        $savedUser = DB::transaction(function () use ($user, $row, $username, $phone, $role, $plainPassword, $isClassroomScoped, $resolvedClassrooms, $isParent, $studentNisList): User {
            $user ??= new User;
            $attributes = [
                'name' => $row['nama_lengkap'],
                'username' => $username,
                'email' => ($row['email'] ?? '') ?: null,
                'role' => $role,
            ];
            if ($phone !== '') {
                $attributes['phone'] = $phone;
            }
            $user->fill($attributes);

            if ($plainPassword !== '') {
                $user->password = $plainPassword;
            }

            $user->save();

            $user->classrooms()->sync(
                $isClassroomScoped ? array_keys($resolvedClassrooms) : []
            );
            $user->children()->sync(
                $isParent ? array_map(fn ($nis) => $this->studentIdsByNis[$nis], $studentNisList) : []
            );

            return $user;
        });

        $isNew ? $this->created++ : $this->updated++;

        if ($isNew && $this->autoGenerateCredentials && $plainPassword !== '') {
            $classContext = $resolvedClassrooms !== []
                ? Institution::term('class').': '.implode(', ', array_map(fn (Classroom $c) => $c->displayName(), $resolvedClassrooms))
                : '-';

            $this->createdCredentials[] = [
                'role_label' => $savedUser->role_label,
                'name' => $savedUser->name,
                'context' => $classContext,
                'username' => $savedUser->username,
                'password' => $plainPassword,
                'phone' => $savedUser->phone,
            ];
        }

        return null;
    }

    protected function normalizeRole(string $raw): string
    {
        $normalized = strtolower(trim((string) preg_replace('/\s+/', ' ', $raw)));

        return match ($normalized) {
            'admin', 'admin lembaga', 'administrator' => User::ROLE_ADMIN,
            'guru', 'guru tahfidz', 'ustadz', 'ustadzah', 'pengajar', 'musyrif', 'muhaffizh' => User::ROLE_GURU,
            'wali_kelas', 'wali kelas', 'walikelas' => User::ROLE_WALI_KELAS,
            'kesantrian', 'wali_asrama', 'wali asrama', 'pengasuhan' => User::ROLE_KESANTRIAN,
            'tu', 'tata_usaha', 'tata usaha', 'bendahara', 'administrasi', 'staff tu', 'staf tu' => User::ROLE_TU,
            'wali_murid', 'wali murid', 'wali santri', 'orang tua', 'ortu' => User::ROLE_WALI_MURID,
            default => trim($raw),
        };
    }

    protected function generateUniqueUsername(string $phone, string $name): string
    {
        $slug = substr(Str::slug($name, '_'), 0, 40);
        $base = $phone !== '' ? $phone : ($slug !== '' ? $slug : 'staf');
        $candidate = $base;
        $suffix = 2;

        while (TenantContext::withoutScope(fn () => User::whereRaw('LOWER(username) = ?', [strtolower($candidate)])->exists())) {
            $candidate = "{$base}_{$suffix}";
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Split a comma- or semicolon-separated cell ("1A, 1B") into trimmed, non-empty values.
     *
     * @return list<string>
     */
    protected function splitList(string $value): array
    {
        $parts = preg_split('/[,;]+/', $value) ?: [];

        return array_values(array_unique(array_filter(array_map('trim', $parts), fn ($item) => $item !== '')));
    }

    /**
     * Read every cell as a plain string so values like NIS "0101" or
     * WhatsApp numbers keep their leading zeros.
     */
    public function bindValue(Cell $cell, $value): bool
    {
        $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

        return true;
    }
}
