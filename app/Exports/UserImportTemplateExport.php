<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class UserImportTemplateExport implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings
{
    public const HEADINGS = ['Nama Lengkap', 'Username', 'Email', 'Peran', 'Kelas', 'NIS Santri', 'Password'];

    public function array(): array
    {
        return [
            ['Ustadz Contoh', 'ustadz_contoh', 'ustadz@example.com', 'guru', '1, 2', '', 'GantiPassword123', '081211112222'],
            ['Ustadzah Contoh', '', '', 'wali_kelas', '1', '', '', '081233334444'],
            ['Bapak Wali Contoh', '', '', 'wali_murid', '', '2026001, 2026002', '', '081255556666'],
        ];
    }

    public function headings(): array
    {
        return [...self::HEADINGS, 'No WA'];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

        return true;
    }
}
