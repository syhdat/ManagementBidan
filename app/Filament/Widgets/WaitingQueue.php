<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Queue;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use App\Support\Access;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class WaitingQueue extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = ['default' => 'full', '2xl' => 3];

    public static function canView(): bool
    {
        return Access::can('appointments');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Appointment::query()->with(['patient', 'serviceCategory'])->whereDate('scheduled_at', today())->whereIn('status', ['waiting', 'in_progress'])
                ->orderByRaw("FIELD(status, 'in_progress', 'waiting')")->orderBy('queue_number'))
            ->heading('Pasien yang sedang menunggu')
            ->poll('20s')
            ->headerActions([Action::make('all')->label('Buka antrean')->link()->url(Queue::getUrl())])
            ->columns([
                TextColumn::make('queue_number')->label('No.')->weight('bold')->size('lg'),
                TextColumn::make('patient.name')->label('Pasien')->description(fn ($record) => $record->serviceCategory?->name),
                TextColumn::make('checked_in_at')->label('Menunggu')->since(),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Appointment::STATUSES[$state])->color(fn ($state) => Appointment::STATUS_COLORS[$state]),
            ])
            ->recordActions(AppointmentResource::flowActions())
            ->emptyStateHeading('Tidak ada pasien menunggu')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->paginated(false);
    }
}
