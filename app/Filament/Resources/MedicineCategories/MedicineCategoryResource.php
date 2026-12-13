<?php

namespace App\Filament\Resources\MedicineCategories;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\MedicineCategory;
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

class MedicineCategoryResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'medicines';

    protected static ?string $model = MedicineCategory::class;

    protected static ?string $slug = 'kategori-obat';

    protected static ?string $modelLabel = 'kategori obat';

    protected static ?string $pluralModelLabel = 'Kategori Obat';

    protected static string|\UnitEnum|null $navigationGroup = 'Obat & Inventory';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama kategori')->required()->maxLength(255)->unique(ignoreRecord: true)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Kategori')->searchable()->sortable(),
                TextColumn::make('medicines_count')->label('Jumlah obat')->counts('medicines'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMedicineCategories::route('/')];
    }
}
