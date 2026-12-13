<?php

namespace App\Filament\Resources\MedicineIns\Pages;

use App\Filament\Resources\MedicineIns\MedicineInResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMedicineIn extends CreateRecord
{
    protected static string $resource = MedicineInResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'type' => 'in'];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
