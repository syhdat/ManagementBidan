<?php

namespace App\Filament\Resources\AncVisits\Pages;

use App\Filament\Resources\AncVisits\AncVisitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAncVisits extends ListRecords
{
    protected static string $resource = AncVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
