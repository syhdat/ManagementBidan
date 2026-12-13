<?php

namespace App\Filament\Resources\FamilyPlanningVisits\Pages;

use App\Filament\Resources\FamilyPlanningVisits\FamilyPlanningVisitResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewFamilyPlanningVisit extends ViewRecord
{
    protected static string $resource = FamilyPlanningVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
