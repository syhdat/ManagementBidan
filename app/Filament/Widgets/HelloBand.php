<?php

namespace App\Filament\Widgets;

use App\Models\Appointment;
use App\Models\Pregnancy;
use App\Support\Access;
use App\Support\Settings;
use Filament\Widgets\Widget;

/** Pita sapaan di atas dashboard: tanggal, praktik, ringkasan hari ini dalam satu kalimat. */
class HelloBand extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.hello-band';

    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $hour = (int) now()->format('H');
        $greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
        $today = Appointment::whereDate('scheduled_at', today());

        $links = collect([
            ['Pasien baru', \App\Filament\Resources\Patients\PatientResource::class, 'create', 'heroicon-m-user-plus'],
            ['Jadwal baru', \App\Filament\Resources\Appointments\AppointmentResource::class, 'create', 'heroicon-m-calendar-days'],
            ['Pemeriksaan ANC', \App\Filament\Resources\AncVisits\AncVisitResource::class, 'create', 'heroicon-m-sparkles'],
            ['Transaksi', \App\Filament\Resources\Transactions\TransactionResource::class, 'create', 'heroicon-m-receipt-percent'],
        ])->filter(fn ($l) => $l[1]::canCreate())->map(fn ($l) => ['label' => $l[0], 'url' => $l[1]::getUrl($l[2]), 'icon' => $l[3]]);

        return [
            'greet' => $greet,
            'name' => str(auth()->user()->name)->before(',')->toString(),
            'practice' => Settings::get('practice_name'),
            'scheduled' => (clone $today)->where('status', '!=', 'cancelled')->count(),
            'waiting' => (clone $today)->where('status', 'waiting')->count(),
            'dueSoon' => Access::can('anc') ? Pregnancy::where('status', 'aktif')->whereBetween('edd_date', [today(), today()->addDays(14)])->count() : null,
            'links' => $links,
        ];
    }
}
