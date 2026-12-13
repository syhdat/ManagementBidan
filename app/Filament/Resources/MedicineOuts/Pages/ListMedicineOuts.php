<?php

namespace App\Filament\Resources\MedicineOuts\Pages;

use App\Filament\Resources\MedicineOuts\MedicineOutResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMedicineOuts extends ListRecords
{
    protected static string $resource = MedicineOutResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
