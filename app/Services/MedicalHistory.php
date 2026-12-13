<?php

namespace App\Services;

use App\Models\Patient;
use App\Support\Money;
use App\Support\Obstetrics;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyatukan seluruh pelayanan seorang pasien menjadi satu riwayat kronologis
 * (rekam medis terintegrasi). Dipakai di detail pasien, rekam medis, dan cetak PDF.
 */
class MedicalHistory
{
    public const TYPES = [
        'umum' => ['Pemeriksaan umum', '#0369a1'],
        'anc' => ['ANC', '#be185d'],
        'persalinan' => ['Persalinan', '#7c3aed'],
        'nifas' => ['Nifas', '#b45309'],
        'kb' => ['KB', '#0f766e'],
        'imunisasi' => ['Imunisasi bayi', '#2f855a'],
        'obat' => ['Pemberian obat', '#6e5b63'],
    ];

    public static function for(Patient $patient, ?string $type = null, ?string $from = null, ?string $until = null): Collection
    {
        $patient->loadMissing([
            'generalExaminations.medicineUsages.medicine', 'generalExaminations.midwife',
            'ancVisits.pregnancy', 'ancVisits.midwife', 'ancVisits.medicineUsages.medicine',
            'deliveries.babies', 'deliveries.midwife',
            'postnatalVisits.midwife', 'postnatalVisits.medicineUsages.medicine',
            'familyPlanningVisits.midwife',
            'babies.immunizations.vaccine',
        ]);

        $items = collect();
        $meds = fn ($v) => $v->medicineUsages->map(fn ($u) => "{$u->medicine?->name} {$u->quantity} {$u->medicine?->unit}".($u->dosage ? " ({$u->dosage})" : ''))->implode(', ');

        foreach ($patient->generalExaminations as $e) {
            $items->push(self::item('umum', $e->exam_date, $e->diagnosis ?: 'Pemeriksaan umum', [
                'Keluhan' => $e->complaint,
                'TTV' => self::vitals($e),
                'Hasil' => $e->examination_result,
                'Tindakan' => $e->action,
                'Obat' => $meds($e),
                'Catatan' => $e->midwife_notes,
            ], $e->midwife?->name, \App\Filament\Resources\GeneralExaminations\GeneralExaminationResource::class, $e->id));
        }

        foreach ($patient->ancVisits as $v) {
            $items->push(self::item('anc', $v->visit_date, 'Kunjungan ANC · UK '.Obstetrics::format($v->gestational_age_days), [
                'Keluhan' => $v->complaint,
                'TD / BB' => trim(($v->systolic ? "{$v->systolic}/{$v->diastolic} mmHg" : '').($v->weight ? " · {$v->weight} kg" : ''), ' ·'),
                'TFU / LILA' => trim(($v->fundal_height ? "TFU {$v->fundal_height} cm" : '').($v->muac ? " · LILA {$v->muac} cm" : ''), ' ·'),
                'DJJ / Presentasi' => trim(($v->fetal_heart_rate ? "{$v->fetal_heart_rate} x/mnt" : '').($v->fetal_presentation ? " · {$v->fetal_presentation}" : ''), ' ·'),
                'Diagnosis' => $v->diagnosis,
                'Tindakan' => $v->action,
                'Obat' => $meds($v),
                'Kunjungan berikut' => $v->next_visit_date?->translatedFormat('d M Y'),
            ], $v->midwife?->name, \App\Filament\Resources\AncVisits\AncVisitResource::class, $v->id));
        }

        foreach ($patient->deliveries as $d) {
            $items->push(self::item('persalinan', $d->delivered_at, 'Persalinan '.str($d->delivery_type)->replace('_', ' '), [
                'Waktu' => $d->delivered_at->translatedFormat('d M Y, H:i'),
                'Usia kehamilan' => Obstetrics::format($d->gestational_age_days),
                'Penolong' => $d->birth_attendant,
                'Kondisi ibu' => $d->mother_condition,
                'Kondisi bayi' => $d->baby_condition,
                'Bayi' => $d->babies->map(fn ($b) => "{$b->name} ({$b->gender}, {$b->birth_weight} g)")->implode(', '),
                'Komplikasi' => $d->complications,
                'Tindakan' => $d->medical_actions,
            ], $d->midwife?->name, \App\Filament\Resources\Deliveries\DeliveryResource::class, $d->id));
        }

        foreach ($patient->postnatalVisits as $n) {
            $items->push(self::item('nifas', $n->visit_date, "Kunjungan nifas {$n->visit_stage}", [
                'TD' => $n->systolic ? "{$n->systolic}/{$n->diastolic} mmHg" : null,
                'Luka' => $n->wound_condition,
                'Involusi uterus' => $n->uterine_involution,
                'Perdarahan' => $n->bleeding,
                'Konseling menyusui' => $n->breastfeeding_counseling ? 'Ya'.($n->counseling_notes ? ": {$n->counseling_notes}" : '') : 'Tidak',
                'Obat' => $meds($n),
                'Kontrol berikut' => $n->next_control_date?->translatedFormat('d M Y'),
            ], $n->midwife?->name, \App\Filament\Resources\PostnatalVisits\PostnatalVisitResource::class, $n->id));
        }

        foreach ($patient->familyPlanningVisits as $k) {
            $items->push(self::item('kb', $k->service_date, 'KB '.str($k->contraception_type)->replace('_', ' ').' · '.str($k->service_type)->replace('_', ' '), [
                'Keluhan' => $k->complaint,
                'Efek samping' => $k->side_effects,
                'Pelepasan' => $k->removal_date?->translatedFormat('d M Y'),
                'Kontrol berikut' => $k->next_control_date?->translatedFormat('d M Y'),
                'Catatan' => $k->midwife_notes,
            ], $k->midwife?->name, \App\Filament\Resources\FamilyPlanningVisits\FamilyPlanningVisitResource::class, $k->id));
        }

        foreach ($patient->babies as $b) {
            foreach ($b->immunizations->where('status', 'diberikan') as $i) {
                $items->push(self::item('imunisasi', $i->given_date, "{$i->vaccine?->name} dosis {$i->dose_number}", [
                    'Bayi' => $b->name,
                    'No. batch' => $i->batch_number,
                ], null, \App\Filament\Resources\Immunizations\ImmunizationResource::class, $i->id));
            }
        }

        return $items
            ->when($type, fn ($c) => $c->where('type', $type))
            ->when($from, fn ($c) => $c->filter(fn ($i) => $i['date']->gte(Carbon::parse($from)->startOfDay())))
            ->when($until, fn ($c) => $c->filter(fn ($i) => $i['date']->lte(Carbon::parse($until)->endOfDay())))
            ->sortByDesc(fn ($i) => $i['date']->timestamp)
            ->values();
    }

    /** Riwayat pemberian obat (dari mutasi keluar yang tertaut ke pasien). */
    public static function medicines(Patient $patient): Collection
    {
        return $patient->medicineTransactions()->with('medicine')->where('type', 'out')->latest('transaction_date')->get();
    }

    protected static function item(string $type, $date, string $title, array $fields, ?string $by, string $resource, int $id): array
    {
        [$label, $color] = self::TYPES[$type];

        return [
            'type' => $type,
            'label' => $label,
            'color' => $color,
            'date' => Carbon::parse($date),
            'title' => $title,
            'fields' => array_filter($fields, fn ($v) => filled($v)),
            'by' => $by,
            'url' => $resource::canView(new ($resource::getModel())) ? $resource::getUrl('view', ['record' => $id]) : null,
        ];
    }

    protected static function vitals($e): ?string
    {
        $parts = array_filter([
            $e->systolic ? "TD {$e->systolic}/{$e->diastolic}" : null,
            $e->pulse ? "N {$e->pulse}" : null,
            $e->respiration ? "RR {$e->respiration}" : null,
            $e->temperature ? "S {$e->temperature}°C" : null,
            $e->weight ? "BB {$e->weight} kg" : null,
        ]);

        return $parts ? implode(' · ', $parts) : null;
    }
}
