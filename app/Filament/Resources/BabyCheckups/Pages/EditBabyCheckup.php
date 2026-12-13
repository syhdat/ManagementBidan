<?php

namespace App\Filament\Resources\BabyCheckups\Pages;

use App\Filament\Resources\BabyCheckups\BabyCheckupResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditBabyCheckup extends EditRecord
{
    protected static string $resource = BabyCheckupResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
