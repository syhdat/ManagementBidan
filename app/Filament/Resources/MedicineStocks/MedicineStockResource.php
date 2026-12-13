<?php

namespace App\Filament\Resources\MedicineStocks;

use App\Filament\Concerns\HasModuleAccess;
use App\Filament\Resources\MedicineIns\MedicineInResource;
use App\Models\Medicine;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Ringkasan stok: posisi stok, nilai persediaan, status minimum & kedaluwarsa. */
class MedicineStockResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'medicine_stock';

    protected static ?string $model = Medicine::class;

    protected static ?string $slug = 'stok-obat';

    protected static ?string $modelLabel = 'stok obat';

    protected static ?string $pluralModelLabel = 'Stok Obat';

    protected static string|\UnitEnum|null $navigationGroup = 'Obat & Inventory';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';

    protected static ?int $navigationSort = 2;

    protected static bool $isGloballySearchable = false;

    public static function getNavigationBadge(): ?string
    {
        $n = Medicine::where('is_active', true)->where(fn ($query) => $query->lowStock()->orWhere(fn ($query) => $query->nearExpiry()))->count();

        return $n ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Obat stok menipis atau mendekati kedaluwarsa';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true)->withSum(['transactions as qty_in' => fn ($query) => $query->where('type', 'in')->where('transaction_date', '>=', now()->startOfMonth())], 'quantity')
                ->withSum(['transactions as qty_out' => fn ($query) => $query->where('type', 'out')->where('transaction_date', '>=', now()->startOfMonth())], 'quantity'))
            ->defaultSort(fn ($query) => $query->orderByRaw('CAST(stock AS SIGNED) - CAST(minimum_stock AS SIGNED)'))
            ->columns([
                TextColumn::make('name')->label('Obat')->description(fn ($record) => $record->code)->searchable(['name', 'code'])->weight('semibold'),
                TextColumn::make('stock')->label('Stok')->alignEnd()->weight('bold')->formatStateUsing(fn ($state, $record) => "$state {$record->unit}")
                    ->color(fn ($record) => $record->stock <= $record->minimum_stock ? 'danger' : 'success'),
                TextColumn::make('minimum_stock')->label('Minimum')->alignEnd(),
                TextColumn::make('status')->label('Status')->badge()
                    ->state(fn ($record) => $record->stock <= 0 ? 'Habis' : ($record->stock <= $record->minimum_stock ? 'Menipis' : 'Aman'))
                    ->color(fn ($state) => match ($state) { 'Habis' => 'danger', 'Menipis' => 'warning', default => 'success' }),
                TextColumn::make('qty_in')->label('Masuk bln ini')->alignEnd()->placeholder('0'),
                TextColumn::make('qty_out')->label('Keluar bln ini')->alignEnd()->placeholder('0'),
                TextColumn::make('expiry_date')->label('Kedaluwarsa terdekat')->date('d M Y')->sortable()
                    ->color(fn ($record) => $record->expiry_date?->isPast() ? 'danger' : ($record->expiry_date?->lte(now()->addDays(Medicine::EXPIRY_WARNING_DAYS)) ? 'warning' : null))
                    ->description(fn ($record) => $record->expiry_date ? ($record->expiry_date->isPast() ? 'Sudah kedaluwarsa' : $record->expiry_date->diffForHumans()) : null),
                TextColumn::make('value')->label('Nilai persediaan')->alignEnd()
                    ->state(fn ($record) => \App\Support\Money::idr($record->stock * $record->purchase_price)),
            ])
            ->filters([
                Filter::make('low')->label('Stok menipis')->query(fn (Builder $query) => $query->lowStock()),
                Filter::make('expiry')->label('Mendekati kedaluwarsa (90 hari)')->query(fn (Builder $query) => $query->nearExpiry()),
            ])
            ->recordActions([
                Action::make('restock')->label('Tambah stok')->icon('heroicon-o-plus')->color('primary')
                    ->url(fn ($record) => MedicineInResource::getUrl('create', ['medicine' => $record->id]))
                    ->visible(fn () => MedicineInResource::canCreate()),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMedicineStocks::route('/')];
    }
}
