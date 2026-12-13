<?php

namespace App\Filament\Resources\MedicalRecords\Pages;

use App\Filament\Resources\MedicalRecords\MedicalRecordResource;
use Filament\Resources\Pages\ListRecords;

class ListMedicalRecords extends ListRecords
{
    protected static string $resource = MedicalRecordResource::class;

    public function getSubheading(): ?string
    {
        return 'Cari pasien dengan nama, no. RM atau NIK. Rekam medis hanya bisa diubah dari modul pelayanan dan setiap perubahan tercatat di audit log.';
    }
}
