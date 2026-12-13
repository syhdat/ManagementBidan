<?php

namespace App\Filament\Resources\GeneralExaminations\Pages;

use App\Filament\Resources\GeneralExaminations\GeneralExaminationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGeneralExaminations extends ListRecords
{
    protected static string $resource = GeneralExaminationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
