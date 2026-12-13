<?php

namespace App\Filament\Resources\Medicines;

use App\Filament\Concerns\HasModuleAccess;
use App\Filament\Support\Fields;
use App\Models\Medicine;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class MedicineResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'medicines';

    protected static ?string $model = Medicine::class;

    protected static ?string $slug = 'obat';

    protected static ?string $modelLabel = 'obat';

    protected static ?string $pluralModelLabel = 'Data Obat';

    protected static string|\UnitEnum|null $navigationGroup = 'Obat & Inventory';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-beaker';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data obat')->icon('heroicon-o-beaker')->columns(3)->columnSpanFull()->schema([
                TextInput::make('code')->label('Kode obat')->required()->maxLength(30)->unique(ignoreRecord: true),
                TextInput::make('name')->label('Nama obat')->required()->maxLength(255)->columnSpan(2),
                Select::make('medicine_category_id')->label('Kategori')->relationship('category', 'name')->preload()->searchable()
                    ->createOptionForm([TextInput::make('name')->label('Nama kategori')->required()]),
                Select::make('unit')->label('Satuan')->options(Medicine::UNITS)->default('tablet')->required(),
                Select::make('supplier_id')->label('Supplier utama')->relationship('supplier', 'name')->preload()->searchable(),
            ]),
            Section::make('Harga & stok')->icon('heroicon-o-banknotes')
                ->description('Stok tidak diisi langsung. Gunakan menu Obat Masuk dan Obat Keluar agar riwayatnya tercatat.')
                ->columns(4)->columnSpanFull()->schema([
                    TextInput::make('purchase_price')->label('Harga beli')->numeric()->minValue(0)->prefix('Rp')->required()->default(0),
                    TextInput::make('selling_price')->label('Harga jual')->numeric()->minValue(0)->prefix('Rp')->required()->default(0)
                        ->gte('purchase_price')->validationMessages(['gte' => 'Harga jual tidak boleh di bawah harga beli.']),
                    TextInput::make('minimum_stock')->label('Stok minimum')->numeric()->minValue(0)->default(10)->required()
                        ->helperText('Peringatan muncul jika stok ≤ angka ini.'),
                    TextInput::make('stock')->label('Stok saat ini')->disabled()->dehydrated(false)->visibleOn(['edit', 'view']),
                    Textarea::make('description')->label('Keterangan')->rows(2)->columnSpan(3),
                    Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama obat')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('category.name')->label('Kategori')->badge()->color('gray')->toggleable(),
                TextColumn::make('unit')->label('Satuan')->formatStateUsing(fn ($state) => Medicine::UNITS[$state] ?? $state),
                Fields::moneyColumn('purchase_price', 'Harga beli')->toggleable(),
                Fields::moneyColumn('selling_price', 'Harga jual'),
                TextColumn::make('stock')->label('Stok')->sortable()->alignEnd()->weight('bold')
                    ->color(fn (Medicine $r) => $r->stock <= $r->minimum_stock ? 'danger' : 'success')
                    ->description(fn (Medicine $r) => $r->stock <= $r->minimum_stock ? 'Di bawah minimum' : null),
                TextColumn::make('expiry_date')->label('Kedaluwarsa')->date('d M Y')->sortable()
                    ->color(fn (Medicine $r) => $r->expiry_date && $r->expiry_date->lte(now()->addDays(Medicine::EXPIRY_WARNING_DAYS)) ? 'warning' : null),
                TextColumn::make('supplier.name')->label('Supplier')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('medicine_category_id')->label('Kategori')->relationship('category', 'name'),
                TernaryFilter::make('is_active')->label('Status')->trueLabel('Aktif')->falseLabel('Nonaktif')->default(true),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMedicines::route('/'),
            'create' => Pages\CreateMedicine::route('/create'),
            'edit' => Pages\EditMedicine::route('/{record}/edit'),
        ];
    }
}
