<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use App\Models\FamilyPlanningVisit;
use App\Models\Immunization;
use App\Support\Access;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;

class Calendar extends Page
{
    protected string $view = 'filament.pages.calendar';

    protected static ?string $slug = 'kalender';

    protected static ?string $title = 'Kalender';

    protected static string|\UnitEnum|null $navigationGroup = 'Jadwal & Antrean';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar';

    protected static ?int $navigationSort = 2;

    #[Url]
    public string $month = '';

    #[Url]
    public string $layer = 'all';

    public static function canAccess(): bool
    {
        return Access::can('appointments');
    }

    public function mount(): void
    {
        $this->month = $this->month ?: now()->format('Y-m');
    }

    public function shift(int $delta): void
    {
        $this->month = Carbon::createFromFormat('Y-m', $this->month)->startOfMonth()->addMonths($delta)->format('Y-m');
    }

    public function today(): void
    {
        $this->month = now()->format('Y-m');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('new')->label('Tambah jadwal')->icon('heroicon-o-plus')
                ->url(AppointmentResource::getUrl('create'))->visible(AppointmentResource::canCreate()),
        ];
    }

    protected function getViewData(): array
    {
        $start = Carbon::createFromFormat('Y-m', $this->month)->startOfMonth();
        $gridStart = $start->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $start->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $events = collect();
        if (in_array($this->layer, ['all', 'appointment'])) {
            Appointment::with(['patient', 'serviceCategory'])->whereBetween('scheduled_at', [$gridStart, $gridEnd->copy()->endOfDay()])->orderBy('scheduled_at')->get()
                ->each(fn ($a) => $events->push([
                    'date' => $a->scheduled_at->toDateString(),
                    'label' => $a->scheduled_at->format('H:i').' '.$a->patient?->name,
                    'title' => ($a->serviceCategory?->name ?? 'Jadwal').' · '.Appointment::STATUSES[$a->status],
                    'class' => 'is-'.$a->status,
                    'url' => AppointmentResource::getUrl('edit', ['record' => $a]),
                ]));
        }
        if (in_array($this->layer, ['all', 'imunisasi'])) {
            Immunization::with(['baby', 'vaccine'])->where('status', 'terjadwal')->whereBetween('scheduled_date', [$gridStart, $gridEnd])->get()
                ->each(fn ($i) => $events->push([
                    'date' => $i->scheduled_date->toDateString(),
                    'label' => 'Imunisasi '.$i->baby?->name,
                    'title' => $i->vaccine?->name.' dosis '.$i->dose_number,
                    'class' => 'is-waiting',
                    'url' => \App\Filament\Resources\Immunizations\ImmunizationResource::getUrl('edit', ['record' => $i]),
                ]));
        }
        if (in_array($this->layer, ['all', 'kb'])) {
            FamilyPlanningVisit::with('patient')->whereBetween('next_control_date', [$gridStart, $gridEnd])->get()
                ->each(fn ($k) => $events->push([
                    'date' => $k->next_control_date->toDateString(),
                    'label' => 'Kontrol KB '.$k->patient?->name,
                    'title' => str($k->contraception_type)->replace('_', ' '),
                    'class' => 'is-in_progress',
                    'url' => \App\Filament\Resources\FamilyPlanningVisits\FamilyPlanningVisitResource::getUrl('view', ['record' => $k]),
                ]));
        }

        $days = [];
        for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay()) {
            $days[] = ['date' => $d->copy(), 'out' => $d->month !== $start->month, 'events' => $events->where('date', $d->toDateString())->values()];
        }

        return ['days' => $days, 'monthLabel' => $start->translatedFormat('F Y'), 'total' => $events->count()];
    }
}
