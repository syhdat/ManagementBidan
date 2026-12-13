<?php

namespace App\Filament\Resources\Babies\RelationManagers;

use App\Filament\Resources\Immunizations\ImmunizationResource;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ImmunizationsRelationManager extends RelationManager
{
    protected static string $relationship = 'immunizations';

    protected static ?string $title = 'Imunisasi';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return ImmunizationResource::canViewAny();
    }

    public function isReadOnly(): bool
    {
        return ! ImmunizationResource::canCreate();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components(ImmunizationResource::formFields(withBaby: false));
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('scheduled_date')
            ->columns([
                TextColumn::make('vaccine.name')->label('Imunisasi')->description(fn ($record) => 'Dosis '.$record->dose_number),
                TextColumn::make('scheduled_date')->label('Jadwal')->date('d M Y'),
                TextColumn::make('given_date')->label('Diberikan')->date('d M Y')->placeholder('—'),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => ImmunizationResource::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ImmunizationResource::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('administeredBy.name')->label('Petugas')->placeholder('—'),
            ])
            ->headerActions([CreateAction::make()->label('Catat imunisasi')])
            ->recordActions([ImmunizationResource::giveAction(), EditAction::make()]);
    }
}
