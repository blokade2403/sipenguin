<?php

namespace App\Exports\SettingInput;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KomponenKategoriReferenceSheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles, WithColumnFormatting
{
    public function __construct(private Collection $jenisKategori)
    {
    }

    public function array(): array
    {
        return $this->jenisKategori
            ->map(fn ($kategori) => [
                $kategori->kode_jenis_kategori_rkbu,
                $kategori->nama_jenis_kategori_rkbu,
            ])
            ->all();
    }

    public function headings(): array
    {
        return ['kode_jenis_kategori_rkbu', 'nama_jenis_kategori_rkbu'];
    }

    public function title(): string
    {
        return 'Referensi Kategori';
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function columnFormats(): array
    {
        return ['A' => NumberFormat::FORMAT_TEXT];
    }
}
