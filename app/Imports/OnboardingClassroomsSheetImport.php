<?php

namespace App\Imports;

use App\Services\ClassroomResolver;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class OnboardingClassroomsSheetImport implements ToCollection, WithCustomValueBinder, WithHeadingRow
{
    public int $created = 0;

    public int $updated = 0;

    /** @var list<string> */
    public array $rowErrors = [];

    public function __construct(
        protected ClassroomResolver $classroomResolver,
        protected string $errorPrefix = '[Sheet 1_Kelas] ',
    ) {}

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

            $rowNumber = $index + 2;
            $rawName = trim((string) ($values['nama_kelas'] ?? $values['kelas'] ?? $values['nama'] ?? ''));

            if ($rawName === '') {
                $this->rowErrors[] = "{$this->errorPrefix}Baris {$rowNumber}: Nama Kelas wajib diisi.";

                continue;
            }

            $rawJuz = trim((string) ($values['target_juz'] ?? ''));
            $targetJuz = null;

            if ($rawJuz !== '') {
                if (! ctype_digit($rawJuz) || (int) $rawJuz < 1 || (int) $rawJuz > 30) {
                    $this->rowErrors[] = "{$this->errorPrefix}Baris {$rowNumber}: Target Juz harus berupa angka 1 s/d 30.";

                    continue;
                }

                $targetJuz = (int) $rawJuz;
            }

            $description = trim((string) ($values['keterangan_target'] ?? $values['target_hafalan'] ?? ''));

            $result = $this->classroomResolver->upsert($rawName, $targetJuz, $description);
            $result['created'] ? $this->created++ : $this->updated++;
        }
    }

    public function bindValue(Cell $cell, $value): bool
    {
        $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

        return true;
    }
}
