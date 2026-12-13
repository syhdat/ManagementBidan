<?php

namespace App\Filament\Resources\PostnatalVisits\Pages;

use App\Filament\Resources\PostnatalVisits\PostnatalVisitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPostnatalVisits extends ListRecords
{
    protected static string $resource = PostnatalVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
