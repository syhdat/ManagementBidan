<?php

namespace App\Filament\Resources\Immunizations\Pages;

use App\Filament\Resources\Immunizations\ImmunizationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewImmunization extends ViewRecord
{
    protected static string $resource = ImmunizationResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
