<?php

namespace App\Filament\Resources\Patients\RelationManagers;

use App\Filament\Resources\Pregnancies\PregnancyResource;
use App\Support\Obstetrics;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PregnanciesRelationManager extends RelationManager
{
    protected static string $relationship = 'pregnancies';

    protected static ?string $title = 'Riwayat kehamilan';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return PregnancyResource::canViewAny();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(PregnancyResource::formFields(withPatient: false));
    }

    public function isReadOnly(): bool
    {
        return ! PregnancyResource::canCreate();
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('lmp_date', 'desc')
            ->columns([
                TextColumn::make('gpa')->label('G/P/A')->state(fn ($record) => "G{$record->gravida} P{$record->para} A{$record->abortus}"),
                TextColumn::make('lmp_date')->label('HPHT')->date('d M Y'),
                TextColumn::make('edd_date')->label('HPL')->date('d M Y')->weight('semibold'),
                TextColumn::make('usia')->label('Usia kehamilan')
                    ->state(fn ($record) => $record->status === 'aktif' ? Obstetrics::format($record->gestational_age_days) : '—'),
                TextColumn::make('status')->badge()->color(fn ($state) => match ($state) { 'aktif' => 'primary', 'bersalin' => 'success', default => 'gray' }),
                TextColumn::make('risk_level')->label('Risiko')->badge()
                    ->formatStateUsing(fn ($state) => str($state)->replace('_', ' ')->title())
                    ->color(fn ($state) => $state === 'rendah' ? 'success' : 'danger'),
                TextColumn::make('anc_visits_count')->label('Kunjungan ANC')->counts('ancVisits'),
            ])
            ->headerActions([CreateAction::make()->label('Catat kehamilan')])
            ->recordActions([EditAction::make()]);
    }
}
