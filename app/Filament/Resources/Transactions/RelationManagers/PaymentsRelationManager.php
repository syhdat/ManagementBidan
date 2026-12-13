<?php

namespace App\Filament\Resources\Transactions\RelationManagers;

use App\Support\Money;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Riwayat pembayaran';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('paid_at', 'desc')
            ->columns([
                TextColumn::make('receipt_number')->label('No. kuitansi')->weight('semibold'),
                TextColumn::make('paid_at')->label('Waktu')->dateTime('d M Y H:i'),
                TextColumn::make('amount')->label('Jumlah')->formatStateUsing(fn ($state) => Money::idr($state))->alignEnd(),
                TextColumn::make('method')->label('Metode')->badge()->formatStateUsing(fn ($state) => ucfirst($state)),
                TextColumn::make('receiver.name')->label('Diterima oleh'),
            ])
            ->recordActions([
                Action::make('print')->label('Kuitansi')->icon('heroicon-o-printer')->url(fn ($record) => route('print.receipt', $record), shouldOpenInNewTab: true),
            ]);
    }
}
