<?php

namespace App\Filament\Resources\MedicineOuts;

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

class MedicineOutResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'medicine_stock';

    protected static ?string $model = MedicineTransaction::class;

    protected static ?string $slug = 'obat-keluar';

    protected static ?string $modelLabel = 'obat keluar';

    protected static ?string $pluralModelLabel = 'Obat Keluar';

    protected static string|\UnitEnum|null $navigationGroup = 'Obat & Inventory';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?int $navigationSort = 4;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', 'out');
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
            Section::make('Obat Keluar')->icon('heroicon-o-arrow-up-tray')->columns(3)->columnSpanFull()->schema([
                Select::make('medicine_id')->label('Obat')
                    ->options(fn () => Medicine::where('is_active', true)->orderBy('name')->get()->pluck('label', 'id'))
                    ->default(fn () => request()->integer('medicine') ?: null)
                    ->searchable()->required()->live()
                    ->afterStateUpdated(fn ($state, Set $set) => $set('unit_price', ('out' === 'in' ? Medicine::find($state)?->purchase_price : Medicine::find($state)?->selling_price) ?? 0))
                    ->columnSpan(2),
                Select::make('reason')->label('Keterangan')->options(MedicineTransaction::REASONS_OUT)->default(array_key_first(MedicineTransaction::REASONS_OUT))->required(),
                TextInput::make('quantity')->label('Jumlah')->numeric()->minValue(1)->required()
                    ->suffix(fn (Get $get) => Medicine::find($get('medicine_id'))?->unit)
                    ->helperText(fn (Get $get) => ($m = Medicine::find($get('medicine_id'))) ? "Stok saat ini: {$m->stock} {$m->unit}" : null),
                TextInput::make('unit_price')->label('Harga satuan')->numeric()->minValue(0)->prefix('Rp')->default(0),
                DatePicker::make('transaction_date')->label('Tanggal')->native(false)->displayFormat('d M Y')->default(today())->maxDate(today())->required(),
                Fields::patient()->required(false)->default(null)->helperText('Isi jika obat keluar untuk pasien tertentu.'),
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
                TextColumn::make('reason')->label('Keterangan')->badge()->color('gray')->formatStateUsing(fn ($state) => MedicineTransaction::REASONS_OUT[$state] ?? ucfirst($state)),
                Fields::moneyColumn('unit_price', 'Harga satuan')->toggleable(),
                TextColumn::make('patient.name')->label('Pasien')->placeholder('—')->toggleable(),
                TextColumn::make('source_type')->label('Sumber')->formatStateUsing(fn ($state) => $state ? 'Otomatis' : 'Manual')->badge()
                    ->color(fn ($state) => $state ? 'info' : 'gray'),
                TextColumn::make('user.name')->label('Petugas')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('medicine_id')->label('Obat')->relationship('medicine', 'name')->searchable()->preload(),
                SelectFilter::make('reason')->label('Keterangan')->options(MedicineTransaction::REASONS_OUT),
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
            'index' => Pages\ListMedicineOuts::route('/'),
            'create' => Pages\CreateMedicineOut::route('/create'),
            'edit' => Pages\EditMedicineOut::route('/{record}/edit'),
        ];
    }
}
