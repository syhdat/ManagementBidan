<?php

namespace App\Filament\Resources\ServiceCategories;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\ServiceCategory;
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

class ServiceCategoryResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'tariffs';

    protected static ?string $model = ServiceCategory::class;

    protected static ?string $slug = 'kategori-pelayanan';

    protected static ?string $modelLabel = 'kategori pelayanan';

    protected static ?string $pluralModelLabel = 'Kategori Pelayanan';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(20)->unique(ignoreRecord: true)->alphaDash(),
            TextInput::make('name')->label('Nama kategori')->required()->maxLength(255),
            Textarea::make('description')->label('Keterangan')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->badge()->color('gray'),
                TextColumn::make('name')->label('Kategori')->searchable()->weight('semibold'),
                TextColumn::make('services_count')->label('Jumlah tarif')->counts('services'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageServiceCategories::route('/')];
    }
}
