<?php

namespace App\Filament\Resources\AncVisits\Pages;

use App\Filament\Resources\AncVisits\AncVisitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAncVisit extends CreateRecord
{
    protected static string $resource = AncVisitResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
