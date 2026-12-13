<?php

namespace App\Filament\Resources\PostnatalVisits\Pages;

use App\Filament\Resources\PostnatalVisits\PostnatalVisitResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePostnatalVisit extends CreateRecord
{
    protected static string $resource = PostnatalVisitResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
