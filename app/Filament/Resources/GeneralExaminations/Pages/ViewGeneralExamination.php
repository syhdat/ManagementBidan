<?php

namespace App\Filament\Resources\GeneralExaminations\Pages;

use App\Filament\Resources\GeneralExaminations\GeneralExaminationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewGeneralExamination extends ViewRecord
{
    protected static string $resource = GeneralExaminationResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
