<?php

namespace App\Filament\Resources\GrowthRecords\Pages;

use App\Filament\Resources\GrowthRecords\GrowthRecordResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGrowthRecord extends CreateRecord
{
    protected static string $resource = GrowthRecordResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
