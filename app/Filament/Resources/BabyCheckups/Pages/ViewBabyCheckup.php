<?php

namespace App\Filament\Resources\BabyCheckups\Pages;

use App\Filament\Resources\BabyCheckups\BabyCheckupResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBabyCheckup extends ViewRecord
{
    protected static string $resource = BabyCheckupResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
