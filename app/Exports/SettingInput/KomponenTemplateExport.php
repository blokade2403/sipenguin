<?php

namespace App\Exports\SettingInput;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class KomponenTemplateExport implements WithMultipleSheets
{
    public function __construct(private Collection $jenisKategori)
    {
    }

    public function sheets(): array
    {
        return [
            new KomponenTemplateSheet(),
            new KomponenKategoriReferenceSheet($this->jenisKategori),
        ];
    }
}
