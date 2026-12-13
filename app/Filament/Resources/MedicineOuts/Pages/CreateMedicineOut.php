<?php

namespace App\Filament\Resources\MedicineOuts\Pages;

use App\Filament\Resources\MedicineOuts\MedicineOutResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMedicineOut extends CreateRecord
{
    protected static string $resource = MedicineOutResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'type' => 'out'];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
