<?php

namespace App\Filament\Resources\GeneralExaminations\Pages;

use App\Filament\Resources\GeneralExaminations\GeneralExaminationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGeneralExamination extends CreateRecord
{
    protected static string $resource = GeneralExaminationResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
