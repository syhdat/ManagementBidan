<?php

namespace App\Filament\Resources\BabyCheckups\Pages;

use App\Filament\Resources\BabyCheckups\BabyCheckupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBabyCheckups extends ListRecords
{
    protected static string $resource = BabyCheckupResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
