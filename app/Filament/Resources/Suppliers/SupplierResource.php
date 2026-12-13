<?php

namespace App\Filament\Resources\Suppliers;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\Supplier;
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

class SupplierResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'medicines';

    protected static ?string $model = Supplier::class;

    protected static ?string $slug = 'supplier';

    protected static ?string $modelLabel = 'supplier';

    protected static ?string $pluralModelLabel = 'Supplier';

    protected static string|\UnitEnum|null $navigationGroup = 'Obat & Inventory';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama supplier')->required()->maxLength(255),
            TextInput::make('contact_person')->label('Kontak person')->maxLength(255),
            TextInput::make('phone')->label('Telepon')->tel()->maxLength(20),
            Textarea::make('address')->label('Alamat')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Supplier')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('contact_person')->label('Kontak'),
                TextColumn::make('phone')->label('Telepon'),
                TextColumn::make('medicines_count')->label('Obat')->counts('medicines'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSuppliers::route('/')];
    }
}
