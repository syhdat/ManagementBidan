<?php

namespace App\Filament\Widgets;

use App\Models\AncVisit;
use App\Models\FamilyPlanningVisit;
use App\Models\GeneralExamination;
use App\Models\Immunization;
use App\Models\Medicine;
use App\Models\PostnatalVisit;
use App\Support\Access;
use App\Support\Settings;
use Filament\Widgets\Widget;

/** Notifikasi: kontrol pasien, imunisasi jatuh tempo, stok menipis, obat mendekati kedaluwarsa. */
class Alerts extends Widget
{
    protected string $view = 'filament.widgets.alerts';

    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $days = (int) Settings::get('reminder_days', 3);
        $until = today()->addDays($days);
        $cards = [];

        if (Access::can('appointments') || Access::can('anc')) {
            $controls = collect()
                ->concat(AncVisit::with('patient')->whereBetween('next_visit_date', [today(), $until])->get()->map(fn ($v) => [$v->patient, $v->next_visit_date, 'ANC']))
                ->concat(GeneralExamination::with('patient')->whereBetween('next_visit_date', [today(), $until])->get()->map(fn ($v) => [$v->patient, $v->next_visit_date, 'Kontrol']))
                ->concat(PostnatalVisit::with('patient')->whereBetween('next_control_date', [today(), $until])->get()->map(fn ($v) => [$v->patient, $v->next_control_date, 'Nifas']))
                ->concat(FamilyPlanningVisit::with('patient')->whereBetween('next_control_date', [today(), $until])->get()->map(fn ($v) => [$v->patient, $v->next_control_date, 'KB']))
                ->filter(fn ($r) => $r[0])
                ->sortBy(fn ($r) => $r[1])
                ->map(fn ($r) => [
                    'who' => "{$r[0]->name} · {$r[2]}",
                    'when' => $r[1]->isToday() ? 'Hari ini' : $r[1]->translatedFormat('d M'),
                    'url' => \App\Filament\Resources\Patients\PatientResource::getUrl('view', ['record' => $r[0]]),
                ]);
            $cards[] = ['title' => 'Jadwal kontrol pasien', 'hint' => "{$days} hari ke depan", 'icon' => 'heroicon-o-calendar-days', 'tone' => 'info', 'rows' => $controls, 'empty' => 'Tidak ada kontrol terjadwal.'];
        }

        if (Access::can('immunizations')) {
            $imm = Immunization::with(['baby', 'vaccine'])->where('status', 'terjadwal')
                ->whereBetween('scheduled_date', [today()->subDays(30), today()->addDays(7)])->orderBy('scheduled_date')->get()
                ->map(fn ($i) => [
                    'who' => "{$i->baby?->name} · {$i->vaccine?->name}",
                    'when' => $i->scheduled_date->isPast() && ! $i->scheduled_date->isToday() ? 'Lewat '.$i->scheduled_date->diffInDays(today()).' hr' : ($i->scheduled_date->isToday() ? 'Hari ini' : $i->scheduled_date->translatedFormat('d M')),
                    'url' => \App\Filament\Resources\Immunizations\ImmunizationResource::getUrl('edit', ['record' => $i]),
                ]);
            $cards[] = ['title' => 'Imunisasi jatuh tempo', 'hint' => '7 hari ke depan & terlewat', 'icon' => 'heroicon-o-eye-dropper', 'tone' => 'warning', 'rows' => $imm, 'empty' => 'Tidak ada imunisasi jatuh tempo.'];
        }

        if (Access::can('medicines') || Access::can('medicine_stock')) {
            $low = Medicine::where('is_active', true)->lowStock()->orderBy('stock')->get()
                ->map(fn ($m) => ['who' => $m->name, 'when' => "{$m->stock} / min {$m->minimum_stock}", 'url' => \App\Filament\Resources\MedicineStocks\MedicineStockResource::getUrl()]);
            $exp = Medicine::where('is_active', true)->nearExpiry()->orderBy('expiry_date')->get()
                ->map(fn ($m) => ['who' => $m->name, 'when' => $m->expiry_date->isPast() ? 'Kedaluwarsa' : $m->expiry_date->translatedFormat('d M Y'), 'url' => \App\Filament\Resources\MedicineStocks\MedicineStockResource::getUrl()]);
            $cards[] = ['title' => 'Stok obat menipis', 'hint' => 'Stok ≤ minimum', 'icon' => 'heroicon-o-archive-box-x-mark', 'tone' => 'danger', 'rows' => $low, 'empty' => 'Semua stok aman.'];
            $cards[] = ['title' => 'Obat mendekati kedaluwarsa', 'hint' => Medicine::EXPIRY_WARNING_DAYS.' hari ke depan', 'icon' => 'heroicon-o-clock', 'tone' => 'warning', 'rows' => $exp, 'empty' => 'Tidak ada obat mendekati kedaluwarsa.'];
        }

        return ['cards' => $cards];
    }
}
