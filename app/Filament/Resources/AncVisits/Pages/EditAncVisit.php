<?php

namespace App\Filament\Resources\AncVisits\Pages;

use App\Filament\Resources\AncVisits\AncVisitResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAncVisit extends EditRecord
{
    protected static string $resource = AncVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
