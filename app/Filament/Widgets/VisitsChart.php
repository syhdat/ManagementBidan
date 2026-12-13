<?php

namespace App\Filament\Widgets;

use App\Services\DashboardData;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class VisitsChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Statistik kunjungan pasien';

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 4];

    protected ?string $maxHeight = '280px';

    public ?string $filter = '30d';

    protected function getFilters(): ?array
    {
        return ['7d' => '7 hari', '30d' => '30 hari', '12m' => '12 bulan'];
    }

    protected function getData(): array
    {
        if ($this->filter === '12m') {
            $from = now()->subMonths(11)->startOfMonth();
            $rows = DashboardData::visitsQuery($from, now())->selectRaw("DATE_FORMAT(d, '%Y-%m') as k, COUNT(*) as n")->groupBy('k')->pluck('n', 'k');
            $keys = collect(range(11, 0))->map(fn ($i) => now()->subMonths($i)->format('Y-m'));
            $labels = $keys->map(fn ($k) => Carbon::createFromFormat('Y-m', $k)->translatedFormat('M y'));
        } else {
            $days = $this->filter === '7d' ? 7 : 30;
            $from = today()->subDays($days - 1);
            $rows = DashboardData::visitsQuery($from, today())->selectRaw('d as k, COUNT(*) as n')->groupBy('k')->pluck('n', 'k');
            $keys = collect(range($days - 1, 0))->map(fn ($i) => today()->subDays($i)->toDateString());
            $labels = $keys->map(fn ($k) => Carbon::parse($k)->translatedFormat('d M'));
        }

        return [
            'datasets' => [[
                'label' => 'Kunjungan',
                'data' => $keys->map(fn ($k) => (int) ($rows[$k] ?? 0))->all(),
                'borderColor' => '#be185d',
                'backgroundColor' => 'rgba(190,24,93,.10)',
                'pointBackgroundColor' => '#be185d',
                'pointRadius' => 2.5,
                'fill' => true,
                'tension' => 0.3,
                'cubicInterpolationMode' => 'monotone',
            ]],
            'labels' => $labels->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]], 'x' => ['grid' => ['display' => false]]],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
