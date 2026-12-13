<?php

namespace App\Filament\Widgets;

use App\Services\DashboardData;
use Filament\Widgets\ChartWidget;

class ServiceMixChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Jenis pelayanan';

    protected ?string $description = 'Jumlah pelayanan bulan ini.';

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected ?string $maxHeight = '280px';

    /** Warna berurutan, dibedakan juga oleh label legenda (tidak hanya warna). */
    public const COLORS = ['#be185d', '#0369a1', '#7c3aed', '#b45309', '#0f766e', '#2f855a', '#6e5b63'];

    protected function getData(): array
    {
        $rows = DashboardData::visitsQuery(now()->startOfMonth(), now())
            ->selectRaw('type, COUNT(*) as n')->groupBy('type')->orderByDesc('n')->pluck('n', 'type');

        return [
            'datasets' => [[
                'data' => $rows->values()->all(),
                'backgroundColor' => array_slice(self::COLORS, 0, $rows->count()),
                'borderColor' => '#ffffff',
                'borderWidth' => 2,
            ]],
            'labels' => $rows->keys()->map(fn ($k) => $k.' ('.$rows[$k].')')->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'cutout' => '62%',
            'plugins' => ['legend' => ['position' => 'bottom', 'labels' => ['boxWidth' => 10, 'usePointStyle' => true]]],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
