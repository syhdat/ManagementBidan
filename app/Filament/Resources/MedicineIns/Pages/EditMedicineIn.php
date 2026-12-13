<?php

namespace App\Filament\Resources\MedicineIns\Pages;

use App\Filament\Resources\MedicineIns\MedicineInResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMedicineIn extends EditRecord
{
    protected static string $resource = MedicineInResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }
}
