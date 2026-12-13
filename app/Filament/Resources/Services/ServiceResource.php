<?php

namespace App\Filament\Resources\Services;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\Service;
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

class ServiceResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'tariffs';

    protected static ?string $model = Service::class;

    protected static ?string $slug = 'tarif-pelayanan';

    protected static ?string $modelLabel = 'tarif';

    protected static ?string $pluralModelLabel = 'Tarif Pelayanan';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('service_category_id')->label('Kategori pelayanan')->relationship('category', 'name')->preload()->required(),
            TextInput::make('code')->label('Kode')->required()->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nama pelayanan')->required()->maxLength(255),
            TextInput::make('price')->label('Tarif')->numeric()->minValue(0)->prefix('Rp')->required(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->filters([SelectFilter::make('service_category_id')->label('Kategori')->relationship('category', 'name')])
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Pelayanan')->searchable()->weight('semibold'),
                TextColumn::make('category.name')->label('Kategori')->badge()->color('gray'),
                TextColumn::make('price')->label('Tarif')->formatStateUsing(fn ($state) => \App\Support\Money::idr($state))->alignEnd()->sortable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageServices::route('/')];
    }
}
