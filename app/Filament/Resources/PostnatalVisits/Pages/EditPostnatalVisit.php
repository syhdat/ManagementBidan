<?php

namespace App\Filament\Resources\PostnatalVisits\Pages;

use App\Filament\Resources\PostnatalVisits\PostnatalVisitResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPostnatalVisit extends EditRecord
{
    protected static string $resource = PostnatalVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
