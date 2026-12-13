<?php

namespace App\Filament\Resources\PostnatalVisits\Pages;

use App\Filament\Resources\PostnatalVisits\PostnatalVisitResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPostnatalVisit extends ViewRecord
{
    protected static string $resource = PostnatalVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
