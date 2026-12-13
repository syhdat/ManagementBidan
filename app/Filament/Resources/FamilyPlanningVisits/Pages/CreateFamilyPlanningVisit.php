<?php

namespace App\Filament\Resources\FamilyPlanningVisits\Pages;

use App\Filament\Resources\FamilyPlanningVisits\FamilyPlanningVisitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFamilyPlanningVisit extends CreateRecord
{
    protected static string $resource = FamilyPlanningVisitResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
