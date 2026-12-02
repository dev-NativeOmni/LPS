<?php

namespace App\Imports;

use App\Models\User;
use App\Services\ClassroomResolver;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\SkipsUnknownSheets;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class OnboardingImport implements Import, SkipsUnknownSheets, WithCustomValueBinder, WithMultipleSheets
{
    public ClassroomResolver $classroomResolver;

    public OnboardingClassroomsSheetImport $classroomsImport;

    public UsersImport $staffImport;

    public StudentsImport $studentsImport;

    /** @var array<string, object> */
    protected array $sheetMap = [];

    /**
     * @param  list<string>  $availableSheetNames
     */
    public function __construct(User $importer, array $availableSheetNames = [])
    {
        $this->classroomResolver = new ClassroomResolver(autoCreate: true);
        $this->classroomsImport = new OnboardingClassroomsSheetImport(
            classroomResolver: $this->classroomResolver,
            errorPrefix: '[Sheet Kelas] ',
        );
        $this->staffImport = new UsersImport(
            importer: $importer,
            autoCreateClassrooms: true,
            autoGenerateCredentials: true,
            classroomResolver: $this->classroomResolver,
            errorPrefix: '[Sheet Guru & PJ] ',
            disallowParentRoleHint: true,
        );
        $this->studentsImport = new StudentsImport(
            autoCreateClassrooms: true,
            classroomResolver: $this->classroomResolver,
            errorPrefix: '[Sheet Santri & Wali] ',
        );

        $this->sheetMap = $this->resolveSheetMap($availableSheetNames);
    }

    /**
     * @return list<string>
     */
    public static function detectSheetNames(string $filePath): array
    {
        try {
            $reader = IOFactory::createReaderForFile($filePath);
            $names = $reader->listWorksheetNames($filePath);

            return is_array($names) ? array_values($names) : [];
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, object>
     */
    public function sheets(): array
    {
        return $this->sheetMap;
    }

    public function hasRecognizedSheets(): bool
    {
        return $this->sheetMap !== [];
    }

    public function onUnknownSheet(string|int $sheetName): void {}

    /**
     * @return list<string>
     */
    public function allErrors(): array
    {
        return array_merge(
            $this->classroomsImport->rowErrors,
            $this->staffImport->rowErrors,
            $this->studentsImport->allErrorMessages(),
        );
    }

    /**
     * @return list<array{role_label: string, name: string, context: string, username: string, password: string, phone: ?string}>
     */
    public function createdCredentials(): array
    {
        return array_merge(
            $this->staffImport->createdCredentials,
            array_values($this->studentsImport->createdCredentials),
        );
    }

    /**
     * @return array{
     *     classrooms_created: int,
     *     classrooms_updated: int,
     *     classrooms_auto_created: int,
     *     staff_created: int,
     *     staff_updated: int,
     *     students_created: int,
     *     students_updated: int,
     *     parents_created: int,
     *     parents_linked: int,
     *     credentials_count: int
     * }
     */
    public function summary(): array
    {
        return [
            'classrooms_created' => $this->classroomsImport->created,
            'classrooms_updated' => $this->classroomsImport->updated,
            'classrooms_auto_created' => $this->classroomResolver->autoCreated,
            'staff_created' => $this->staffImport->created,
            'staff_updated' => $this->staffImport->updated,
            'students_created' => $this->studentsImport->created,
            'students_updated' => $this->studentsImport->updated,
            'parents_created' => $this->studentsImport->parentsCreated,
            'parents_linked' => $this->studentsImport->parentsLinked,
            'credentials_count' => count($this->createdCredentials()),
        ];
    }

    public function totalAffected(): int
    {
        return $this->classroomsImport->created
            + $this->classroomsImport->updated
            + $this->classroomResolver->autoCreated
            + $this->staffImport->created
            + $this->staffImport->updated
            + $this->studentsImport->created
            + $this->studentsImport->updated;
    }

    public function bindValue(Cell $cell, $value): bool
    {
        $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

        return true;
    }

    /**
     * Map actual worksheet names in strict dependency order: Classrooms -> Staff -> Students.
     *
     * @param  list<string>  $availableSheetNames
     * @return array<string, object>
     */
    protected function resolveSheetMap(array $availableSheetNames): array
    {
        if ($availableSheetNames === []) {
            return [
                '1_Kelas' => $this->classroomsImport,
                '2_Guru_PJ' => $this->staffImport,
                '3_Santri_dan_Wali' => $this->studentsImport,
            ];
        }

        $classroomSheet = null;
        $staffSheet = null;
        $studentSheet = null;

        foreach ($availableSheetNames as $name) {
            if (preg_match('/panduan|petunjuk|guide/i', $name) === 1) {
                continue;
            }

            if ($classroomSheet === null && preg_match('/kelas|halaqah|rombel/i', $name) === 1 && preg_match('/guru|staf|pj|santri|murid|siswa|wali/i', $name) === 0) {
                $classroomSheet = $name;

                continue;
            }

            if ($staffSheet === null && preg_match('/guru|staf|pj|pengguna|ustadz/i', $name) === 1 && preg_match('/santri|murid|siswa/i', $name) === 0) {
                $staffSheet = $name;

                continue;
            }

            if ($studentSheet === null && preg_match('/santri|murid|siswa/i', $name) === 1) {
                $studentSheet = $name;
            }
        }

        $map = [];
        if ($classroomSheet !== null) {
            $map[$classroomSheet] = $this->classroomsImport;
        }
        if ($staffSheet !== null) {
            $map[$staffSheet] = $this->staffImport;
        }
        if ($studentSheet !== null) {
            $map[$studentSheet] = $this->studentsImport;
        }

        return $map;
    }
}
