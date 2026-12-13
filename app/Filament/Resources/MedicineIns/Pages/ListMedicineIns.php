<?php

namespace App\Filament\Resources\MedicineIns\Pages;

use App\Filament\Resources\MedicineIns\MedicineInResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMedicineIns extends ListRecords
{
    protected static string $resource = MedicineInResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
