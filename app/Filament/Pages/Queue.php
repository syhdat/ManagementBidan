<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Support\Fields;
use App\Models\Appointment;
use App\Support\Access;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/** Antrean pasien hari ini: yang hadir diurutkan nomor antrean. */
class Queue extends Page implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions, InteractsWithSchemas, InteractsWithTable;

    protected string $view = 'filament.pages.queue';

    protected static ?string $slug = 'antrean';

    protected static ?string $title = 'Antrean Pasien';

    protected static string|\UnitEnum|null $navigationGroup = 'Jadwal & Antrean';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-queue-list';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return Access::can('appointments');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Appointment::whereDate('scheduled_at', today())->where('status', 'waiting')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pasien menunggu';
    }

    public function getSubheading(): ?string
    {
        return now()->translatedFormat('l, d F Y').'. Halaman diperbarui otomatis setiap 15 detik.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('callNext')->label('Panggil berikutnya')->icon('heroicon-o-megaphone')
                ->visible(fn () => Access::can('appointments', 'update'))
                ->disabled(fn () => ! Appointment::whereDate('scheduled_at', today())->where('status', 'waiting')->exists())
                ->action(function () {
                    $next = Appointment::whereDate('scheduled_at', today())->where('status', 'waiting')->orderBy('queue_number')->first();
                    $next?->update(['status' => 'in_progress']);
                    \Filament\Notifications\Notification::make()->success()
                        ->title($next ? "Nomor {$next->queue_number}: {$next->patient->name}" : 'Antrean kosong')->send();
                }),
            Action::make('new')->label('Daftar & jadwal baru')->icon('heroicon-o-plus')->color('gray')
                ->url(AppointmentResource::getUrl('create'))->visible(AppointmentResource::canCreate()),
        ];
    }

    public function getStats(): array
    {
        $today = Appointment::whereDate('scheduled_at', today());

        return [
            'Menunggu' => (clone $today)->where('status', 'waiting')->count(),
            'Diperiksa' => (clone $today)->where('status', 'in_progress')->count(),
            'Selesai' => (clone $today)->where('status', 'completed')->count(),
            'Belum hadir' => (clone $today)->where('status', 'scheduled')->count(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Appointment::query()->with(['patient', 'serviceCategory'])->whereDate('scheduled_at', today())->where('status', '!=', 'cancelled'))
            ->poll('15s')
            ->defaultSort(fn ($query) => $query->orderByRaw("FIELD(status, 'in_progress', 'waiting', 'scheduled', 'completed')")->orderBy('queue_number')->orderBy('scheduled_at'))
            ->columns([
                TextColumn::make('queue_number')->label('No.')->placeholder('—')->weight('bold')->size('lg')->alignCenter(),
                Fields::patientColumn(),
                TextColumn::make('serviceCategory.name')->label('Pelayanan')->badge()->color('gray'),
                TextColumn::make('scheduled_at')->label('Jadwal')->time('H:i'),
                TextColumn::make('checked_in_at')->label('Hadir')->time('H:i')->placeholder('—')
                    ->description(fn ($record) => $record->checked_in_at && $record->status === 'waiting' ? 'menunggu '.$record->checked_in_at->diffForHumans(null, true) : null),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Appointment::STATUSES[$state])->color(fn ($state) => Appointment::STATUS_COLORS[$state]),
            ])
            ->recordActions(AppointmentResource::flowActions())
            ->emptyStateHeading('Belum ada jadwal hari ini')
            ->emptyStateDescription('Pasien yang dijadwalkan untuk hari ini akan muncul di sini.')
            ->paginated(false);
    }
}
