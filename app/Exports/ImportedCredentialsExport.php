<?php

namespace App\Exports;

use App\Services\ImportCredentialStore;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class ImportedCredentialsExport implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithTitle
{
    /**
     * @param  array{
     *     institution_name: string,
     *     portal_url: string,
     *     items: list<array{role_label: string, name: string, context: string, username: string, password: string, phone: ?string}>
     * }  $batch
     */
    public function __construct(protected array $batch) {}

    public function title(): string
    {
        return 'Rekap_Akun_Baru';
    }

    public function headings(): array
    {
        return [
            'Peran',
            'Nama Lengkap',
            'Keterangan (Kelas / Anak)',
            'Username',
            'Password Sementara',
            'No. WhatsApp',
            'Link Portal Lembaga',
            'Link Kirim WhatsApp',
        ];
    }

    public function array(): array
    {
        $institutionName = $this->batch['institution_name'] ?? 'LPS';
        $portalUrl = $this->batch['portal_url'] ?? '';

        return array_map(function (array $item) use ($institutionName, $portalUrl): array {
            return [
                $item['role_label'] ?? '-',
                $item['name'] ?? '-',
                $item['context'] ?? '-',
                $item['username'] ?? '',
                $item['password'] ?? '',
                $item['phone'] ?? '',
                $portalUrl,
                ImportCredentialStore::whatsappShareUrl($item, $institutionName, $portalUrl),
            ];
        }, $this->batch['items'] ?? []);
    }

    public function bindValue(Cell $cell, $value): bool
    {
        $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

        return true;
    }
}
