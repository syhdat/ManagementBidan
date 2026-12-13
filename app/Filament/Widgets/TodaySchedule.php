<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use App\Support\Access;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TodaySchedule extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['default' => 'full', '2xl' => 3];

    protected static ?string $heading = 'Jadwal pemeriksaan hari ini';

    public static function canView(): bool
    {
        return Access::can('appointments');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Appointment::query()->with(['patient', 'serviceCategory'])->whereDate('scheduled_at', today())->orderBy('scheduled_at'))
            ->heading('Jadwal pemeriksaan hari ini')
            ->columns([
                TextColumn::make('scheduled_at')->label('Jam')->time('H:i')->weight('bold'),
                TextColumn::make('patient.name')->label('Pasien')->description(fn ($record) => $record->patient?->medical_record_number),
                TextColumn::make('serviceCategory.name')->label('Pelayanan')->badge()->color('gray'),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Appointment::STATUSES[$state])->color(fn ($state) => Appointment::STATUS_COLORS[$state]),
            ])
            ->recordUrl(fn ($record) => AppointmentResource::canEdit($record) ? AppointmentResource::getUrl('edit', ['record' => $record]) : null)
            ->emptyStateHeading('Tidak ada jadwal hari ini')
            ->emptyStateIcon('heroicon-o-calendar')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }
}
