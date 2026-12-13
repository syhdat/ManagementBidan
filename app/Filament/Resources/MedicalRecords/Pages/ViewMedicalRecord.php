<?php

namespace App\Filament\Resources\MedicalRecords\Pages;

use App\Filament\Resources\MedicalRecords\MedicalRecordResource;
use App\Filament\Resources\Patients\PatientResource;
use App\Services\MedicalHistory;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

class ViewMedicalRecord extends Page
{
    use InteractsWithRecord;

    protected static string $resource = MedicalRecordResource::class;

    protected string $view = 'filament.pages.medical-record';

    #[Url]
    public ?string $type = null;

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $until = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(MedicalRecordResource::canView($this->record), 403);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Rekam medis · '.$this->record->name;
    }

    public function getSubheading(): ?string
    {
        return $this->record->medical_record_number.($this->record->age !== null ? " · {$this->record->age} tahun" : '').($this->record->blood_type !== '-' ? " · Gol. darah {$this->record->blood_type}" : '');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('profile')->label('Profil pasien')->icon('heroicon-o-user')->color('gray')
                ->url(PatientResource::getUrl('view', ['record' => $this->record]))
                ->visible(PatientResource::canViewAny()),
            Action::make('print')->label('Cetak rekam medis')->icon('heroicon-o-printer')
                ->url(fn () => route('print.medical-record', ['patient' => $this->record, 'type' => $this->type, 'from' => $this->from, 'until' => $this->until]), shouldOpenInNewTab: true),
        ];
    }

    protected function getViewData(): array
    {
        return [
            'items' => MedicalHistory::for($this->record, $this->type, $this->from, $this->until),
            'medicines' => MedicalHistory::medicines($this->record),
            'types' => MedicalHistory::TYPES,
            'pregnancies' => $this->record->pregnancies()->latest('lmp_date')->get(),
        ];
    }
}
