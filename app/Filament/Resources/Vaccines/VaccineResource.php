<?php

namespace App\Filament\Resources\Vaccines;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\Vaccine;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class VaccineResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'immunizations';

    protected static ?string $model = Vaccine::class;

    protected static ?string $slug = 'master-imunisasi';

    protected static ?string $modelLabel = 'jenis imunisasi';

    protected static ?string $pluralModelLabel = 'Master Imunisasi';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-eye-dropper';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama imunisasi')->required()->maxLength(255)->columnSpanFull(),
            TextInput::make('recommended_age_months')->label('Usia pemberian pertama')->numeric()->minValue(0)->maxValue(72)->suffix('bulan')->required(),
            TextInput::make('total_doses')->label('Jumlah dosis')->numeric()->minValue(1)->maxValue(10)->required(),
            Textarea::make('description')->label('Keterangan')->rows(2)->columnSpanFull(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('recommended_age_months')
            ->columns([
                TextColumn::make('name')->label('Imunisasi')->searchable()->weight('semibold'),
                TextColumn::make('recommended_age_months')->label('Usia')->suffix(' bln')->sortable(),
                TextColumn::make('total_doses')->label('Dosis'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageVaccines::route('/')];
    }
}
