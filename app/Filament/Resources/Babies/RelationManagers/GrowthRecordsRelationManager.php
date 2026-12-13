<?php

namespace App\Filament\Resources\Babies\RelationManagers;

use App\Filament\Resources\GrowthRecords\GrowthRecordResource;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class GrowthRecordsRelationManager extends RelationManager
{
    protected static string $relationship = 'growthRecords';

    protected static ?string $title = 'Riwayat tumbuh kembang';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return GrowthRecordResource::canViewAny();
    }

    public function isReadOnly(): bool
    {
        return ! GrowthRecordResource::canCreate();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            DatePicker::make('measured_at')->label('Tanggal ukur')->native(false)->default(today())->maxDate(today())->required(),
            TextInput::make('weight')->label('Berat badan')->numeric()->step(0.01)->suffix('kg'),
            TextInput::make('length')->label('Panjang/tinggi')->numeric()->step(0.1)->suffix('cm'),
            TextInput::make('head_circumference')->label('Lingkar kepala')->numeric()->step(0.1)->suffix('cm'),
            Textarea::make('development_notes')->label('Catatan perkembangan')->rows(2)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('measured_at', 'desc')
            ->columns([
                TextColumn::make('measured_at')->label('Tanggal')->date('d M Y'),
                TextColumn::make('age_months')->label('Usia')->suffix(' bln'),
                TextColumn::make('weight')->label('BB')->suffix(' kg'),
                TextColumn::make('length')->label('PB/TB')->suffix(' cm'),
                TextColumn::make('head_circumference')->label('LK')->suffix(' cm'),
                TextColumn::make('development_notes')->label('Perkembangan')->limit(40)->placeholder('—'),
            ])
            ->headerActions([CreateAction::make()->label('Tambah pengukuran')])
            ->recordActions([EditAction::make()]);
    }
}
