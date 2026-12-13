<?php

namespace App\Filament\Resources\Payments;

use App\Filament\Concerns\HasModuleAccess;
use App\Filament\Support\Fields;
use App\Models\Payment;
use App\Models\Transaction;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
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

class PaymentResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'transactions';

    protected static ?string $model = Payment::class;

    protected static ?string $slug = 'pembayaran';

    protected static ?string $modelLabel = 'pembayaran';

    protected static ?string $pluralModelLabel = 'Pembayaran';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 2;

    /** Pembayaran adalah catatan keuangan final: tidak diubah, hanya dibatalkan oleh Super Admin. */
    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pembayaran')->icon('heroicon-o-banknotes')->description('Nomor kuitansi dibuat otomatis.')->columns(2)->columnSpanFull()->schema([
                Select::make('transaction_id')->label('Transaksi (belum lunas)')
                    ->options(fn () => Transaction::with('patient')->where('payment_status', 'belum_lunas')->where('total', '>', 0)->latest('transaction_date')->get()
                        ->mapWithKeys(fn ($t) => [$t->id => "{$t->invoice_number} · {$t->patient?->name} · sisa ".Money::idr($t->remaining)]))
                    ->default(fn () => request()->integer('transaction') ?: null)
                    ->searchable()->required()->live()
                    ->afterStateUpdated(fn ($state, Set $set) => $set('amount', Transaction::find($state)?->remaining))
                    ->columnSpanFull(),
                TextInput::make('amount')->label('Jumlah dibayar')->numeric()->prefix('Rp')->required()->minValue(1)
                    ->maxValue(fn (Get $get) => Transaction::find($get('transaction_id'))?->remaining),
                DateTimePicker::make('paid_at')->label('Waktu bayar')->native(false)->seconds(false)->default(now())->maxDate(now())->required(),
                ToggleButtons::make('method')->label('Metode pembayaran')->options(['tunai' => 'Tunai', 'transfer' => 'Transfer'])->inline()->default('tunai')->required()->live(),
                TextInput::make('reference')->label('No. referensi transfer')->visible(fn (Get $get) => $get('method') === 'transfer'),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('paid_at', 'desc')
            ->columns([
                TextColumn::make('receipt_number')->label('No. kuitansi')->searchable()->weight('semibold'),
                TextColumn::make('paid_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('transaction.invoice_number')->label('Invoice')->searchable(),
                Fields::patientColumn(),
                Fields::moneyColumn('amount', 'Jumlah')->weight('bold'),
                TextColumn::make('method')->label('Metode')->badge()->formatStateUsing(fn ($state) => ucfirst($state))
                    ->color(fn ($state) => $state === 'tunai' ? 'success' : 'info'),
                TextColumn::make('receiver.name')->label('Diterima oleh')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('method')->label('Metode')->options(['tunai' => 'Tunai', 'transfer' => 'Transfer']),
                Filter::make('today')->label('Hari ini')->query(fn (Builder $query) => $query->whereDate('paid_at', today())),
                Filter::make('month')->label('Bulan ini')->query(fn (Builder $query) => $query->where('paid_at', '>=', now()->startOfMonth())),
            ])
            ->recordActions([
                Action::make('print')->label('Cetak kuitansi')->icon('heroicon-o-printer')->color('gray')
                    ->url(fn (Payment $r) => route('print.receipt', $r), shouldOpenInNewTab: true),
                \Filament\Actions\DeleteAction::make()->label('Batalkan'),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayments::route('/'),
            'create' => Pages\CreatePayment::route('/create'),
        ];
    }
}
