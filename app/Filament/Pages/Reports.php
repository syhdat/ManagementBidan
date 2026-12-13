<?php

namespace App\Filament\Pages;

use App\Services\ReportBuilder;
use App\Support\Access;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Livewire\Attributes\Url;

class Reports extends Page
{
    protected string $view = 'filament.pages.reports';

    protected static ?string $slug = 'laporan';

    protected static ?string $title = 'Laporan';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?int $navigationSort = 1;

    #[Url]
    public ?string $type = null;

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $until = null;

    #[Url]
    public ?string $service = null;

    public static function canAccess(): bool
    {
        return Access::can('reports') && ReportBuilder::allowedTypes() !== [];
    }

    public function mount(): void
    {
        $this->type ??= array_key_first(ReportBuilder::allowedTypes());
        $this->from ??= now()->startOfMonth()->toDateString();
        $this->until ??= now()->toDateString();
        $this->form->fill(['type' => $this->type, 'from' => $this->from, 'until' => $this->until, 'service' => $this->service]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'md' => 4])->schema([
                Select::make('type')->label('Jenis laporan')->options(ReportBuilder::allowedTypes())->required()->native(false)->live()
                    ->afterStateUpdated(function ($state, Set $set) {
                        $this->type = $state;
                        $this->service = null;
                        $set('service', null);
                    }),
                DatePicker::make('from')->label('Dari tanggal')->native(false)->displayFormat('d M Y')->required()->live()
                    ->afterStateUpdated(fn ($state) => $this->from = $state),
                DatePicker::make('until')->label('Sampai tanggal')->native(false)->displayFormat('d M Y')->required()->live()
                    ->afterStateUpdated(fn ($state) => $this->until = $state),
                Select::make('service')->label('Jenis pelayanan')->placeholder('Semua pelayanan')
                    ->options(fn (Get $get) => ReportBuilder::serviceOptions($get('type') ?? ''))
                    ->visible(fn (Get $get) => in_array($get('type'), ReportBuilder::SERVICE_FILTERABLE))
                    ->live()->afterStateUpdated(fn ($state) => $this->service = $state),
            ]),
        ]);
    }

    protected function params(): array
    {
        return array_filter(['type' => $this->type, 'from' => $this->from, 'until' => $this->until, 'service' => $this->service]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('presets')->label('Bulan ini')->color('gray')->icon('heroicon-o-calendar')
                ->action(function () {
                    $this->from = now()->startOfMonth()->toDateString();
                    $this->until = now()->toDateString();
                    $this->form->fill($this->params());
                }),
            Action::make('print')->label('Print')->icon('heroicon-o-printer')->color('gray')
                ->url(fn () => route('reports.export', ['format' => 'print', ...$this->params()]), shouldOpenInNewTab: true),
            Action::make('excel')->label('Export Excel')->icon('heroicon-o-table-cells')->color('success')
                ->url(fn () => route('reports.export', ['format' => 'excel', ...$this->params()])),
            Action::make('pdf')->label('Export PDF')->icon('heroicon-o-document-arrow-down')
                ->url(fn () => route('reports.export', ['format' => 'pdf', ...$this->params()])),
        ];
    }

    protected function getViewData(): array
    {
        return ['report' => $this->type ? ReportBuilder::build($this->type, $this->from, $this->until, $this->service) : null];
    }
}
