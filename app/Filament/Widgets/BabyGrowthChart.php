<?php

namespace App\Filament\Widgets;

use App\Models\Baby;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Model;

/**
 * Grafik pertumbuhan per bayi (BB dan PB terhadap usia bulan).
 * Tampil di halaman detail bayi, bukan di dashboard.
 */
class BabyGrowthChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    public ?Model $record = null;

    protected ?string $heading = 'Grafik pertumbuhan';

    protected ?string $description = 'Berat badan (kg) dan panjang badan (cm) per usia bulan. Titik pertama adalah data lahir.';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '320px';

    protected function getData(): array
    {
        /** @var Baby $baby */
        $baby = $this->record;
        $rows = collect([[
            'age' => 0,
            'w' => $baby->birth_weight ? round($baby->birth_weight / 1000, 2) : null,
            'l' => $baby->birth_length,
        ]])->concat($baby->growthRecords()->orderBy('measured_at')->get()->map(fn ($g) => [
            'age' => $g->age_months, 'w' => $g->weight, 'l' => $g->length,
        ]));

        return [
            'datasets' => [
                [
                    'label' => 'Berat badan (kg)',
                    'data' => $rows->pluck('w')->all(),
                    'borderColor' => '#be185d',
                    'backgroundColor' => 'rgba(190,24,93,.12)',
                    'fill' => true,
                    'tension' => 0.35,
                    'yAxisID' => 'y',
                ],
                [
                    'label' => 'Panjang badan (cm)',
                    'data' => $rows->pluck('l')->all(),
                    'borderColor' => '#2f855a',
                    'borderDash' => [6, 4],
                    'tension' => 0.35,
                    'yAxisID' => 'y1',
                ],
            ],
            'labels' => $rows->pluck('age')->map(fn ($a) => $a.' bln')->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => [
                'y' => ['position' => 'left', 'title' => ['display' => true, 'text' => 'kg']],
                'y1' => ['position' => 'right', 'grid' => ['drawOnChartArea' => false], 'title' => ['display' => true, 'text' => 'cm']],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
