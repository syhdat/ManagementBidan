<?php

namespace App\Filament\Resources\FamilyPlanningVisits\Pages;

use App\Filament\Resources\FamilyPlanningVisits\FamilyPlanningVisitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFamilyPlanningVisits extends ListRecords
{
    protected static string $resource = FamilyPlanningVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
