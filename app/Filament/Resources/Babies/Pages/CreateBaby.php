<?php

namespace App\Filament\Resources\Babies\Pages;

use App\Filament\Resources\Babies\BabyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBaby extends CreateRecord
{
    protected static string $resource = BabyResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
