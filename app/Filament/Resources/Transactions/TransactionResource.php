<?php

namespace App\Filament\Resources\Transactions;

use App\Filament\Concerns\HasModuleAccess;
use App\Filament\Support\Fields;
use App\Models\Medicine;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Transaction;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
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

class TransactionResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'transactions';

    protected static ?string $model = Transaction::class;

    protected static ?string $slug = 'transaksi';

    protected static ?string $modelLabel = 'transaksi';

    protected static ?string $pluralModelLabel = 'Transaksi';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'invoice_number';

    /** Transaksi yang sudah ada pembayaran tidak bisa diubah item/diskonnya. */
    public static function canEdit(Model $record): bool
    {
        return $record->paid_amount == 0 && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return $record->paid_amount == 0 && parent::canDelete($record);
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Transaction::where('payment_status', 'belum_lunas')->count();

        return $n ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Belum lunas';
    }

    protected static function updateTotals(Get $get, Set $set, string $prefix = ''): void
    {
        $items = collect($get($prefix.'items') ?? []);
        $sum = $items->sum(fn ($i) => (int) ($i['quantity'] ?? 0) * (int) ($i['unit_price'] ?? 0));
        $set($prefix.'total_preview', Money::idr(max(0, $sum - (int) $get($prefix.'discount'))));
        $set($prefix.'subtotal_preview', Money::idr($sum));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Transaksi pasien')->icon('heroicon-o-user')
                ->description('Nomor invoice dibuat otomatis.')
                ->columns(3)->columnSpanFull()->schema([
                    Fields::patient(),
                    DatePicker::make('transaction_date')->label('Tanggal')->native(false)->displayFormat('d M Y')->default(today())->maxDate(today())->required(),
                    TextInput::make('invoice_number')->label('No. invoice')->disabled()->dehydrated(false)->placeholder('Otomatis'),
                ]),
            Section::make('Rincian biaya')->icon('heroicon-o-list-bullet')->columnSpanFull()->schema([
                Repeater::make('items')->hiddenLabel()->relationship()->minItems(1)->defaultItems(1)->addActionLabel('Tambah item')
                    ->columns(12)
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set) => static::updateTotals($get, $set))
                    ->deleteAction(fn ($action) => $action->after(fn (Get $get, Set $set) => static::updateTotals($get, $set)))
                    ->schema([
                        ToggleButtons::make('item_type')->label('Jenis')->options(['service' => 'Pelayanan', 'medicine' => 'Obat'])
                            ->default('service')->inline()->required()->live()->columnSpan(3),
                        Select::make('service_id')->label('Pelayanan')
                            ->options(fn () => Service::where('is_active', true)->orderBy('name')->get()->mapWithKeys(fn ($s) => [$s->id => "{$s->name} · ".Money::idr($s->price)]))
                            ->searchable()->live()
                            ->visible(fn (Get $get) => $get('item_type') === 'service')
                            ->required(fn (Get $get) => $get('item_type') === 'service')
                            ->afterStateUpdated(function ($state, Set $set) {
                                $s = Service::find($state);
                                $set('description', $s?->name);
                                $set('unit_price', $s?->price ?? 0);
                            })
                            ->columnSpan(5),
                        Select::make('medicine_id')->label('Obat')
                            ->options(fn () => Medicine::where('is_active', true)->orderBy('name')->get()->pluck('label', 'id'))
                            ->searchable()->live()
                            ->visible(fn (Get $get) => $get('item_type') === 'medicine')
                            ->required(fn (Get $get) => $get('item_type') === 'medicine')
                            ->afterStateUpdated(function ($state, Set $set) {
                                $m = Medicine::find($state);
                                $set('description', $m?->name);
                                $set('unit_price', $m?->selling_price ?? 0);
                            })
                            ->helperText('Stok berkurang otomatis.')
                            ->columnSpan(5),
                        Hidden::make('description'),
                        TextInput::make('quantity')->label('Qty')->numeric()->minValue(1)->default(1)->required()->live(onBlur: true)->columnSpan(1),
                        TextInput::make('unit_price')->label('Harga')->numeric()->minValue(0)->prefix('Rp')->required()->live(onBlur: true)->columnSpan(3),
                    ]),
                Grid::make(3)->schema([
                    TextInput::make('subtotal_preview')->label('Subtotal')->disabled()->dehydrated(false)
                        ->formatStateUsing(fn ($record) => $record ? Money::idr($record->service_total + $record->medicine_total) : 'Rp 0'),
                    TextInput::make('discount')->label('Diskon')->numeric()->minValue(0)->prefix('Rp')->default(0)->live(onBlur: true)
                        ->afterStateUpdated(fn (Get $get, Set $set) => static::updateTotals($get, $set)),
                    TextInput::make('total_preview')->label('Total pembayaran')->disabled()->dehydrated(false)
                        ->formatStateUsing(fn ($record) => Money::idr($record?->total ?? 0))
                        ->extraInputAttributes(['class' => 'font-bold']),
                ]),
                Textarea::make('notes')->label('Catatan')->rows(2),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Invoice')->icon('heroicon-o-receipt-percent')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('invoice_number')->label('No. invoice')->weight('bold')->copyable(),
                TextEntry::make('transaction_date')->label('Tanggal')->date('d M Y'),
                TextEntry::make('patient.name')->label('Pasien')->helperText(fn ($record) => $record->patient?->medical_record_number),
                TextEntry::make('payment_status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'lunas' ? 'Lunas' : 'Belum lunas')
                    ->color(fn ($state) => $state === 'lunas' ? 'success' : 'warning'),
                RepeatableEntry::make('items')->label('Rincian')->columnSpanFull()->table([
                    \Filament\Infolists\Components\RepeatableEntry\TableColumn::make('Item'),
                    \Filament\Infolists\Components\RepeatableEntry\TableColumn::make('Qty'),
                    \Filament\Infolists\Components\RepeatableEntry\TableColumn::make('Harga'),
                    \Filament\Infolists\Components\RepeatableEntry\TableColumn::make('Subtotal'),
                ])->schema([
                    TextEntry::make('description'),
                    TextEntry::make('quantity'),
                    TextEntry::make('unit_price')->formatStateUsing(fn ($state) => Money::idr($state)),
                    TextEntry::make('subtotal')->formatStateUsing(fn ($state) => Money::idr($state)),
                ]),
                TextEntry::make('service_total')->label('Biaya pelayanan')->formatStateUsing(fn ($state) => Money::idr($state)),
                TextEntry::make('medicine_total')->label('Biaya obat')->formatStateUsing(fn ($state) => Money::idr($state)),
                TextEntry::make('discount')->label('Diskon')->formatStateUsing(fn ($state) => Money::idr($state)),
                TextEntry::make('total')->label('Total')->formatStateUsing(fn ($state) => Money::idr($state))->weight('bold')->color('primary')->size('lg'),
                TextEntry::make('paid_amount')->label('Dibayar')->formatStateUsing(fn ($state) => Money::idr($state)),
                TextEntry::make('remaining')->label('Sisa tagihan')->formatStateUsing(fn ($state) => Money::idr($state))
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success'),
                TextEntry::make('cashier.name')->label('Kasir')->placeholder('—'),
                TextEntry::make('notes')->label('Catatan')->placeholder('—'),
            ]),
        ]);
    }

    public static function payAction(): Action
    {
        return Action::make('pay')->label('Bayar')->icon('heroicon-o-banknotes')->color('success')
            ->visible(fn (Transaction $r) => $r->payment_status !== 'lunas' && $r->total > 0 && static::canViewAny() && \App\Support\Access::can('transactions', 'create'))
            ->modalHeading(fn (Transaction $r) => "Pembayaran {$r->invoice_number}")
            ->modalDescription(fn (Transaction $r) => 'Sisa tagihan '.Money::idr($r->remaining))
            ->schema(fn (Transaction $r) => [
                TextInput::make('amount')->label('Jumlah dibayar')->numeric()->prefix('Rp')->required()->minValue(1)->maxValue($r->remaining)->default($r->remaining),
                ToggleButtons::make('method')->label('Metode pembayaran')->options(['tunai' => 'Tunai', 'transfer' => 'Transfer'])
                    ->icons(['tunai' => 'heroicon-o-banknotes', 'transfer' => 'heroicon-o-building-library'])->inline()->default('tunai')->required()->live(),
                TextInput::make('reference')->label('No. referensi transfer')->visible(fn (Get $get) => $get('method') === 'transfer'),
            ])
            ->action(function (Transaction $r, array $data) {
                $payment = Payment::create([...$data, 'transaction_id' => $r->id]);
                \Filament\Notifications\Notification::make()->success()
                    ->title('Pembayaran tersimpan')
                    ->body("Kuitansi {$payment->receipt_number}")
                    ->actions([\Filament\Actions\Action::make('print')->label('Cetak kuitansi')->url(route('print.receipt', $payment), shouldOpenInNewTab: true)])
                    ->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('transaction_date', 'desc')
            ->columns([
                TextColumn::make('invoice_number')->label('No. invoice')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('transaction_date')->label('Tanggal')->date('d M Y')->sortable(),
                Fields::patientColumn(),
                Fields::moneyColumn('service_total', 'Pelayanan')->toggleable(),
                Fields::moneyColumn('medicine_total', 'Obat')->toggleable(),
                Fields::moneyColumn('discount', 'Diskon')->toggleable(isToggledHiddenByDefault: true),
                Fields::moneyColumn('total', 'Total')->weight('bold'),
                TextColumn::make('payment_status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'lunas' ? 'Lunas' : 'Belum lunas')
                    ->color(fn ($state) => $state === 'lunas' ? 'success' : 'warning'),
            ])
            ->filters([
                SelectFilter::make('payment_status')->label('Status')->options(['lunas' => 'Lunas', 'belum_lunas' => 'Belum lunas']),
                Filter::make('period')->label('Periode')->schema([
                    DatePicker::make('from')->label('Dari')->native(false),
                    DatePicker::make('until')->label('Sampai')->native(false),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '>=', $v))
                    ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '<=', $v))),
                Filter::make('today')->label('Hari ini')->query(fn (Builder $query) => $query->whereDate('transaction_date', today())),
            ])
            ->recordActions([
                static::payAction(),
                ViewAction::make(),
                ActionGroup::make([
                    Action::make('invoice')->label('Cetak invoice')->icon('heroicon-o-printer')
                        ->url(fn (Transaction $r) => route('print.invoice', $r), shouldOpenInNewTab: true),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\PaymentsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactions::route('/'),
            'create' => Pages\CreateTransaction::route('/create'),
            'view' => Pages\ViewTransaction::route('/{record}'),
            'edit' => Pages\EditTransaction::route('/{record}/edit'),
        ];
    }
}
