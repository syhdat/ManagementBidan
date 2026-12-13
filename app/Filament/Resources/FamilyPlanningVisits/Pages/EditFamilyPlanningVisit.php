<?php

namespace App\Filament\Resources\FamilyPlanningVisits\Pages;

use App\Filament\Resources\FamilyPlanningVisits\FamilyPlanningVisitResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditFamilyPlanningVisit extends EditRecord
{
    protected static string $resource = FamilyPlanningVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
