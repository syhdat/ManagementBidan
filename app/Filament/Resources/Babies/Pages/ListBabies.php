<?php

namespace App\Filament\Resources\Babies\Pages;

use App\Filament\Resources\Babies\BabyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBabies extends ListRecords
{
    protected static string $resource = BabyResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
