<?php

namespace App\Filament\Resources\Babies\Pages;

use App\Filament\Resources\Babies\BabyResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBaby extends ViewRecord
{
    protected static string $resource = BabyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('checkup')->label('Periksa bayi')->icon('heroicon-o-clipboard-document-check')
                ->url(fn () => \App\Filament\Resources\BabyCheckups\BabyCheckupResource::getUrl('create', ['baby' => $this->getRecord()->id]))
                ->visible(\App\Filament\Resources\BabyCheckups\BabyCheckupResource::canCreate()),
            EditAction::make()->color('gray'),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [\App\Filament\Widgets\BabyGrowthChart::class];
    }
}
