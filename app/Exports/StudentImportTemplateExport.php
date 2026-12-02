<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class StudentImportTemplateExport implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings
{
    public function array(): array
    {
        return [
            ['2026001', 'Zayd bin Tsabit', '1', 'L', 'Aktif', 'Bpk. Tsabit', '081234567890'],
            ['2026002', 'Aisyah binti Tsabit', '1', 'P', 'Aktif', 'Bpk. Tsabit', '081234567890'],
        ];
    }

    public function headings(): array
    {
        return ['NIS', 'Nama Lengkap', 'Kelas', 'Jenis Kelamin', 'Status Aktif', 'Nama Wali', 'No WA Wali'];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

        return true;
    }
}
