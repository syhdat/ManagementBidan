<?php

namespace App\Filament\Resources\GrowthRecords\Pages;

use App\Filament\Resources\GrowthRecords\GrowthRecordResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGrowthRecord extends EditRecord
{
    protected static string $resource = GrowthRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }
}
