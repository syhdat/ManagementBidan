<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Resources\Patients\PatientResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPatient extends ViewRecord
{
    protected static string $resource = PatientResource::class;

    protected function getHeaderActions(): array
    {
        $id = $this->getRecord()->id;
        $links = [
            ['Pemeriksaan umum', \App\Filament\Resources\GeneralExaminations\GeneralExaminationResource::class, 'heroicon-o-clipboard-document-list'],
            ['Pemeriksaan ANC', \App\Filament\Resources\AncVisits\AncVisitResource::class, 'heroicon-o-sparkles'],
            ['Persalinan', \App\Filament\Resources\Deliveries\DeliveryResource::class, 'heroicon-o-gift'],
            ['Kunjungan nifas', \App\Filament\Resources\PostnatalVisits\PostnatalVisitResource::class, 'heroicon-o-hand-raised'],
            ['Pelayanan KB', \App\Filament\Resources\FamilyPlanningVisits\FamilyPlanningVisitResource::class, 'heroicon-o-shield-check'],
            ['Jadwal kontrol', \App\Filament\Resources\Appointments\AppointmentResource::class, 'heroicon-o-calendar-days'],
            ['Transaksi', \App\Filament\Resources\Transactions\TransactionResource::class, 'heroicon-o-receipt-percent'],
        ];

        return [
            \Filament\Actions\ActionGroup::make(collect($links)->map(fn ($l) => \Filament\Actions\Action::make(str($l[0])->slug())
                ->label($l[0])->icon($l[2])->url($l[1]::getUrl('create', ['patient' => $id]))->visible($l[1]::canCreate()))->all())
                ->label('Catat pelayanan')->icon('heroicon-o-plus')->button()->color('primary'),
            \Filament\Actions\Action::make('rm')->label('Rekam medis')->icon('heroicon-o-document-text')->color('gray')
                ->url(\App\Filament\Resources\MedicalRecords\MedicalRecordResource::getUrl('view', ['record' => $id]))
                ->visible(\App\Filament\Resources\MedicalRecords\MedicalRecordResource::canViewAny()),
            EditAction::make()->color('gray'),
        ];
    }
}
