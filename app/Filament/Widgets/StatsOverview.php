<?php

namespace App\Filament\Widgets;

use App\Models\AncVisit;
use App\Models\Delivery;
use App\Models\Patient;
use App\Services\DashboardData;
use App\Support\Access;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class StatsOverview extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '60s';

    protected function getColumns(): int|array
    {
        return ['default' => 1, 'sm' => 2, 'lg' => 4];
    }

    /** Deret 7 hari untuk sparkline. */
    protected function trend(callable $countForDay): array
    {
        return collect(range(6, 0))->map(fn ($i) => $countForDay(today()->subDays($i)))->all();
    }

    protected function getStats(): array
    {
        $month = now()->startOfMonth();
        $lastMonth = now()->subMonthNoOverflow()->startOfMonth();
        $stats = [];

        if (Access::can('patients')) {
            $newThis = Patient::where('created_at', '>=', $month)->count();
            $newLast = Patient::whereBetween('created_at', [$lastMonth, $lastMonth->copy()->endOfMonth()])->count();
            $stats[] = Stat::make('Total pasien', number_format(Patient::where('is_active', true)->count(), 0, ',', '.'))
                ->description('Pasien aktif terdaftar')->descriptionIcon('heroicon-m-users')->color('primary')
                ->url(\App\Filament\Resources\Patients\PatientResource::getUrl());
            $stats[] = Stat::make('Pasien baru bulan ini', $newThis)
                ->description(($newThis >= $newLast ? 'Naik ' : 'Turun ').abs($newThis - $newLast).' dari bulan lalu')
                ->descriptionIcon($newThis >= $newLast ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($newThis >= $newLast ? 'success' : 'warning')
                ->chart($this->trend(fn (Carbon $d) => Patient::whereDate('created_at', $d)->count()));
        }

        $stats[] = Stat::make('Kunjungan hari ini', DashboardData::visitsToday())
            ->description('Semua jenis pelayanan')->descriptionIcon('heroicon-m-clipboard-document-check')->color('info')
            ->chart($this->trend(fn (Carbon $d) => DashboardData::visitCount($d, $d)));

        if (Access::can('anc')) {
            $stats[] = Stat::make('Pemeriksaan ANC bulan ini', AncVisit::where('visit_date', '>=', $month)->count())
                ->description(\App\Models\Pregnancy::where('status', 'aktif')->count().' ibu hamil aktif')->descriptionIcon('heroicon-m-heart')->color('primary')
                ->url(\App\Filament\Resources\AncVisits\AncVisitResource::getUrl());
        }
        if (Access::can('deliveries')) {
            $stats[] = Stat::make('Persalinan bulan ini', Delivery::where('delivered_at', '>=', $month)->count())
                ->description('Tahun ini: '.Delivery::whereYear('delivered_at', now()->year)->count())->descriptionIcon('heroicon-m-gift')->color('primary')
                ->url(\App\Filament\Resources\Deliveries\DeliveryResource::getUrl());
        }
        if (Access::can('immunizations')) {
            $due = \App\Models\Immunization::where('status', 'terjadwal')->whereBetween('scheduled_date', [today(), today()->addDays(7)])->count();
            $stats[] = Stat::make('Imunisasi bulan ini', \App\Models\Immunization::where('status', 'diberikan')->where('given_date', '>=', $month)->count())
                ->description($due.' jadwal dalam 7 hari')->descriptionIcon('heroicon-m-shield-check')->color($due ? 'warning' : 'success')
                ->url(\App\Filament\Resources\Immunizations\ImmunizationResource::getUrl());
        }
        if (Access::can('transactions')) {
            $today = DashboardData::revenue(today(), today());
            $thisMonth = DashboardData::revenue($month, now());
            $prev = DashboardData::revenue($lastMonth, $lastMonth->copy()->endOfMonth());
            $stats[] = Stat::make('Pendapatan hari ini', Money::idr($today))
                ->description('Pembayaran diterima')->descriptionIcon('heroicon-m-banknotes')->color('success')
                ->chart($this->trend(fn (Carbon $d) => DashboardData::revenue($d, $d)));
            $stats[] = Stat::make('Pendapatan bulan ini', Money::idr($thisMonth))
                ->description('Bulan lalu '.Money::idr($prev))->descriptionIcon('heroicon-m-calendar')->color('success');
        }

        return $stats;
    }
}
