<?php

namespace App\Filament\Resources\BabyCheckups\Pages;

use App\Filament\Resources\BabyCheckups\BabyCheckupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBabyCheckup extends CreateRecord
{
    protected static string $resource = BabyCheckupResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
