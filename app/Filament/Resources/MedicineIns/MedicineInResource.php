<?php

namespace App\Filament\Resources\MedicineIns;

use App\Filament\Concerns\HasModuleAccess;
use App\Filament\Support\Fields;
use App\Models\Medicine;
use App\Models\MedicineTransaction;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MedicineInResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'medicine_stock';

    protected static ?string $model = MedicineTransaction::class;

    protected static ?string $slug = 'obat-masuk';

    protected static ?string $modelLabel = 'obat masuk';

    protected static ?string $pluralModelLabel = 'Obat Masuk';

    protected static string|\UnitEnum|null $navigationGroup = 'Obat & Inventory';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-tray';

    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', 'in');
    }

    /** Mutasi otomatis (dari pemeriksaan/kasir) dikunci; ubah dari sumbernya. */
    public static function canEdit(Model $record): bool
    {
        return ! $record->source_type && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return ! $record->source_type && parent::canDelete($record);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Obat Masuk')->icon('heroicon-o-arrow-down-tray')->columns(3)->columnSpanFull()->schema([
                Select::make('medicine_id')->label('Obat')
                    ->options(fn () => Medicine::where('is_active', true)->orderBy('name')->get()->pluck('label', 'id'))
                    ->default(fn () => request()->integer('medicine') ?: null)
                    ->searchable()->required()->live()
                    ->afterStateUpdated(fn ($state, Set $set) => $set('unit_price', ('in' === 'in' ? Medicine::find($state)?->purchase_price : Medicine::find($state)?->selling_price) ?? 0))
                    ->columnSpan(2),
                Select::make('reason')->label('Keterangan')->options(MedicineTransaction::REASONS_IN)->default(array_key_first(MedicineTransaction::REASONS_IN))->required(),
                TextInput::make('quantity')->label('Jumlah')->numeric()->minValue(1)->required()
                    ->suffix(fn (Get $get) => Medicine::find($get('medicine_id'))?->unit)
                    ->helperText(fn (Get $get) => ($m = Medicine::find($get('medicine_id'))) ? "Stok saat ini: {$m->stock} {$m->unit}" : null),
                TextInput::make('unit_price')->label('Harga satuan')->numeric()->minValue(0)->prefix('Rp')->default(0),
                DatePicker::make('transaction_date')->label('Tanggal')->native(false)->displayFormat('d M Y')->default(today())->maxDate(today())->required(),
                Select::make('supplier_id')->label('Supplier')->relationship('supplier', 'name')->preload()->searchable()
                    ->createOptionForm([TextInput::make('name')->label('Nama supplier')->required(), TextInput::make('phone')->label('Telepon')]),
                TextInput::make('batch_number')->label('No. batch')->maxLength(50),
                DatePicker::make('expiry_date')->label('Tanggal kedaluwarsa')->native(false)->displayFormat('d M Y')->minDate(today())->required(),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('transaction_date', 'desc')
            ->columns([
                TextColumn::make('transaction_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('medicine.name')->label('Obat')->searchable()->weight('semibold'),
                TextColumn::make('quantity')->label('Jumlah')->alignEnd()->formatStateUsing(fn ($state, $record) => "$state {$record->medicine?->unit}"),
                TextColumn::make('reason')->label('Keterangan')->badge()->color('gray')->formatStateUsing(fn ($state) => MedicineTransaction::REASONS_IN[$state] ?? ucfirst($state)),
                Fields::moneyColumn('unit_price', 'Harga satuan')->toggleable(),
                TextColumn::make('supplier.name')->label('Supplier')->toggleable(),
                TextColumn::make('batch_number')->label('Batch')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('expiry_date')->label('Kedaluwarsa')->date('d M Y')->toggleable(),
                TextColumn::make('user.name')->label('Petugas')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('medicine_id')->label('Obat')->relationship('medicine', 'name')->searchable()->preload(),
                SelectFilter::make('reason')->label('Keterangan')->options(MedicineTransaction::REASONS_IN),
                Filter::make('period')->label('Periode')->schema([
                    DatePicker::make('from')->label('Dari')->native(false),
                    DatePicker::make('until')->label('Sampai')->native(false),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '>=', $v))
                    ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '<=', $v))),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMedicineIns::route('/'),
            'create' => Pages\CreateMedicineIn::route('/create'),
            'edit' => Pages\EditMedicineIn::route('/{record}/edit'),
        ];
    }
}
