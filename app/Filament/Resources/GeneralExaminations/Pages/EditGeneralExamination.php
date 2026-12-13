<?php

namespace App\Filament\Resources\GeneralExaminations\Pages;

use App\Filament\Resources\GeneralExaminations\GeneralExaminationResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditGeneralExamination extends EditRecord
{
    protected static string $resource = GeneralExaminationResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
