<?php

namespace App\Filament\Resources\Immunizations\Pages;

use App\Filament\Resources\Immunizations\ImmunizationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateImmunization extends CreateRecord
{
    protected static string $resource = ImmunizationResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
