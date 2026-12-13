<?php

namespace App\Filament\Resources\GrowthRecords\Pages;

use App\Filament\Resources\GrowthRecords\GrowthRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGrowthRecords extends ListRecords
{
    protected static string $resource = GrowthRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
