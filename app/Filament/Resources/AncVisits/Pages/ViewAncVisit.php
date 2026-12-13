<?php

namespace App\Filament\Resources\AncVisits\Pages;

use App\Filament\Resources\AncVisits\AncVisitResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAncVisit extends ViewRecord
{
    protected static string $resource = AncVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
