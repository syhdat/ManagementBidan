<?php

namespace App\Filament\Resources\Immunizations\Pages;

use App\Filament\Resources\Immunizations\ImmunizationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListImmunizations extends ListRecords
{
    protected static string $resource = ImmunizationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
