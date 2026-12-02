<?php

namespace App\Imports;

use App\Models\Student;
use App\Services\ClassroomResolver;
use App\Services\ParentAccountProvisioner;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class StudentsImport implements ToCollection, WithCustomValueBinder, WithHeadingRow
{
    use Importable;

    public int $created = 0;

    public int $updated = 0;

    public int $parentsCreated = 0;

    public int $parentsLinked = 0;

    /** @var list<string> */
    public array $rowErrors = [];

    /** @var array<int, array{role_label: string, name: string, context: string, username: string, password: string, phone: ?string}> */
    public array $createdCredentials = [];

    public ClassroomResolver $classroomResolver;

    public function __construct(
        bool $autoCreateClassrooms = false,
        ?ClassroomResolver $classroomResolver = null,
        protected string $errorPrefix = '',
    ) {
        $this->classroomResolver = $classroomResolver ?? new ClassroomResolver($autoCreateClassrooms);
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
                $rowNumber = $index + 2;
                $this->rowErrors[] = "{$this->errorPrefix}Baris {$rowNumber}: {$error}";
            }
        }
    }

    /**
     * @param  array<string, string>  $row
     */
    protected function importRow(array $row): ?string
    {
        $validator = Validator::make($row, [
            'nis' => ['required', 'string', 'max:50'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'kelas' => ['required', 'string'],
            'jenis_kelamin' => ['required', 'string'],
        ], [
            'nis.required' => 'NIS wajib diisi.',
            'nama_lengkap.required' => 'Nama Lengkap wajib diisi.',
            'kelas.required' => 'Kelas wajib diisi.',
            'jenis_kelamin.required' => 'Jenis Kelamin wajib diisi.',
        ]);

        if ($validator->fails()) {
            return implode(' ', $validator->errors()->all());
        }

        $nis = trim($row['nis'] ?? '');
        $classroomName = trim($row['kelas'] ?? '');
        $classroom = $this->classroomResolver->resolve($classroomName);

        if ($classroom === null) {
            return "NIS {$nis}: Kelas '{$classroomName}' tidak ditemukan. Pastikan nama kelas sama persis dengan Data Kelas.";
        }

        $gender = $this->normalizeGender($row['jenis_kelamin'] ?? '');
        if ($gender === null) {
            return "NIS {$nis}: Jenis Kelamin harus diisi L atau P.";
        }

        $student = Student::where('nis', $nis)->first() ?? new Student;
        $isNew = ! $student->exists;

        $student->nis = $nis;
        $student->name = trim($row['nama_lengkap'] ?? '');
        $student->classroom_id = $classroom->id;
        $student->gender = $gender;
        $student->is_active = $this->normalizeActiveStatus($row['status_aktif'] ?? 'Aktif');
        $student->save();

        $isNew ? $this->created++ : $this->updated++;

        $parentPhone = trim($row['no_wa_wali'] ?? $row['no_hp_wali'] ?? '');
        $parentName = trim($row['nama_wali'] ?? '');

        if ($parentPhone !== '' || $parentName !== '') {
            $res = ParentAccountProvisioner::findOrCreateForStudent($student, $parentPhone, $parentName);
            $parent = $res['parent'];
            $childSummary = "{$student->name} ({$classroom->displayName()})";

            if ($res['created'] && $res['password'] !== null) {
                $this->parentsCreated++;
                $this->createdCredentials[$parent->id] = [
                    'role_label' => $parent->role_label,
                    'name' => $parent->name,
                    'context' => "Wali dari: {$childSummary}",
                    'username' => $parent->username,
                    'password' => $res['password'],
                    'phone' => $parent->phone,
                ];
            } else {
                $this->parentsLinked++;
                if (isset($this->createdCredentials[$parent->id])) {
                    $this->createdCredentials[$parent->id]['context'] .= ", {$childSummary}";
                }
            }
        }

        return null;
    }

    /**
     * Force every cell to be read as a plain string. Without this, PhpSpreadsheet
     * auto-detects numeric-looking values (e.g. NIS "0101") and casts them to
     * int/float, silently stripping leading zeros.
     */
    public function bindValue(Cell $cell, $value): bool
    {
        $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

        return true;
    }

    /**
     * @return list<string>
     */
    public function allErrorMessages(): array
    {
        return $this->rowErrors;
    }

    protected function normalizeGender(string $value): ?string
    {
        $value = strtoupper(trim($value));

        return match (true) {
            in_array($value, ['L', 'LAKI-LAKI', 'LAKI LAKI'], true) => 'L',
            in_array($value, ['P', 'PEREMPUAN'], true) => 'P',
            default => null,
        };
    }

    protected function normalizeActiveStatus(string $value): bool
    {
        $value = strtolower(trim($value));

        return ! in_array($value, ['tidak aktif', 'nonaktif', 'non-aktif', 'tidak', 'no', '0'], true);
    }
}
