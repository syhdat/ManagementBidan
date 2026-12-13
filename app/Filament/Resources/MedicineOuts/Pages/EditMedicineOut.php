<?php

namespace App\Filament\Resources\MedicineOuts\Pages;

use App\Filament\Resources\MedicineOuts\MedicineOutResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMedicineOut extends EditRecord
{
    protected static string $resource = MedicineOutResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }
}
