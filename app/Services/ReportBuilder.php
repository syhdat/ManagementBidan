<?php

namespace App\Services;

use App\Models\AncVisit;
use App\Models\Baby;
use App\Models\Delivery;
use App\Models\FamilyPlanningVisit;
use App\Models\GrowthRecord;
use App\Models\Immunization;
use App\Models\Medicine;
use App\Models\MedicineTransaction;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\PostnatalVisit;
use App\Models\ServiceCategory;
use App\Models\Transaction;
use App\Support\Money;
use App\Support\Obstetrics;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Satu sumber data untuk semua laporan: dipakai pratinjau layar, PDF, Excel, dan cetak.
 * Hasil: ['title', 'period', 'columns' => [..], 'rows' => [[..]], 'summary' => [label => nilai]]
 */
class ReportBuilder
{
    public const TYPES = [
        'patients' => 'Laporan data pasien',
        'new_patients' => 'Laporan pasien baru',
        'visits' => 'Laporan kunjungan pasien',
        'anc' => 'Laporan pemeriksaan ANC',
        'deliveries' => 'Laporan persalinan',
        'postnatal' => 'Laporan nifas',
        'family_planning' => 'Laporan pelayanan KB',
        'immunizations' => 'Laporan imunisasi',
        'growth' => 'Laporan tumbuh kembang',
        'medicine_usage' => 'Laporan penggunaan obat',
        'medicine_stock' => 'Laporan stok obat',
        'transactions' => 'Laporan transaksi',
        'revenue' => 'Laporan pendapatan',
    ];

    /** Laporan yang mendukung filter jenis pelayanan. */
    public const SERVICE_FILTERABLE = ['visits', 'transactions'];

    /** Permission modul yang dibutuhkan per laporan (selain reports.view). */
    public const MODULE = [
        'patients' => 'patients', 'new_patients' => 'patients', 'visits' => 'patients',
        'anc' => 'anc', 'deliveries' => 'deliveries', 'postnatal' => 'postnatal', 'family_planning' => 'family_planning',
        'immunizations' => 'immunizations', 'growth' => 'growth',
        'medicine_usage' => 'medicines', 'medicine_stock' => 'medicines',
        'transactions' => 'transactions', 'revenue' => 'transactions',
    ];

    public static function allowedTypes(): array
    {
        return collect(self::TYPES)->filter(fn ($l, $t) => auth()->user()?->can('reports.view') && auth()->user()->can(self::MODULE[$t].'.view'))->all();
    }

    public static function build(string $type, ?string $from, ?string $until, ?string $service = null): array
    {
        abort_unless(array_key_exists($type, self::allowedTypes()), 403);

        $from = Carbon::parse($from ?: now()->startOfMonth())->startOfDay();
        $until = Carbon::parse($until ?: now())->endOfDay();
        $d = fn ($v) => $v ? Carbon::parse($v)->translatedFormat('d/m/Y') : '-';

        $report = match ($type) {
            'patients' => (function () use ($d) {
                $rows = Patient::where('is_active', true)->orderBy('name')->get();

                return [
                    'columns' => ['No. RM', 'Nama', 'NIK', 'Tgl lahir', 'Usia', 'Gol. darah', 'Telepon', 'Alamat'],
                    'rows' => $rows->map(fn ($p) => [$p->medical_record_number, $p->name, $p->nik ?? '-', $d($p->birth_date), $p->age ?? '-', $p->blood_type, $p->phone ?? '-', $p->address ?? '-'])->all(),
                    'summary' => ['Total pasien aktif' => $rows->count()],
                    'period_free' => true,
                ];
            })(),
            'new_patients' => (function () use ($from, $until, $d) {
                $rows = Patient::whereBetween('created_at', [$from, $until])->orderBy('created_at')->get();

                return [
                    'columns' => ['Tgl daftar', 'No. RM', 'Nama', 'Usia', 'Telepon', 'Alamat'],
                    'rows' => $rows->map(fn ($p) => [$d($p->created_at), $p->medical_record_number, $p->name, $p->age ?? '-', $p->phone ?? '-', $p->address ?? '-'])->all(),
                    'summary' => ['Pasien baru' => $rows->count()],
                ];
            })(),
            'visits' => (function () use ($from, $until, $service) {
                $labels = collect(DashboardData::VISIT_SOURCES)->pluck(1)->push('Imunisasi');
                $q = DashboardData::visitsQuery($from, $until);
                if ($service) {
                    $q->where('type', $service);
                }
                $rows = (clone $q)->selectRaw('d, type, COUNT(*) as n')->groupBy('d', 'type')->orderBy('d')->get();
                $byDay = $rows->groupBy('d');
                $types = $service ? collect([$service]) : $labels;

                return [
                    'columns' => ['Tanggal', ...$types->all(), 'Total'],
                    'rows' => $byDay->map(fn ($r, $day) => [
                        Carbon::parse($day)->translatedFormat('d/m/Y'),
                        ...$types->map(fn ($t) => (int) ($r->firstWhere('type', $t)->n ?? 0))->all(),
                        (int) $r->sum('n'),
                    ])->values()->all(),
                    'summary' => ['Total kunjungan' => (int) $rows->sum('n'), 'Rata-rata per hari' => round($rows->sum('n') / max(1, $from->diffInDays($until) + 1), 1)],
                ];
            })(),
            'anc' => (function () use ($from, $until, $d) {
                $rows = AncVisit::with(['patient', 'midwife'])->whereBetween('visit_date', [$from, $until])->orderBy('visit_date')->get();

                return [
                    'columns' => ['Tanggal', 'No. RM', 'Nama ibu', 'UK', 'TD', 'BB', 'TFU', 'LILA', 'DJJ', 'Presentasi', 'Diagnosis'],
                    'rows' => $rows->map(fn ($v) => [$d($v->visit_date), $v->patient?->medical_record_number, $v->patient?->name, Obstetrics::format($v->gestational_age_days),
                        $v->systolic ? "{$v->systolic}/{$v->diastolic}" : '-', $v->weight ?? '-', $v->fundal_height ?? '-', $v->muac ?? '-', $v->fetal_heart_rate ?? '-', $v->fetal_presentation ?? '-', $v->diagnosis ?? '-'])->all(),
                    'summary' => [
                        'Total kunjungan ANC' => $rows->count(),
                        'Ibu hamil diperiksa' => $rows->pluck('patient_id')->unique()->count(),
                        'TD ≥ 140/90' => $rows->filter(fn ($v) => $v->systolic >= 140 || $v->diastolic >= 90)->count(),
                        'LILA < 23,5 cm' => $rows->filter(fn ($v) => $v->muac && $v->muac < 23.5)->count(),
                    ],
                ];
            })(),
            'deliveries' => (function () use ($from, $until) {
                $rows = Delivery::with(['patient', 'babies'])->whereBetween('delivered_at', [$from, $until])->orderBy('delivered_at')->get();

                return [
                    'columns' => ['Waktu', 'No. RM', 'Nama ibu', 'Jenis', 'UK', 'Penolong', 'Bayi', 'Komplikasi'],
                    'rows' => $rows->map(fn ($x) => [$x->delivered_at->translatedFormat('d/m/Y H:i'), $x->patient?->medical_record_number, $x->patient?->name,
                        str($x->delivery_type)->replace('_', ' ')->title(), Obstetrics::format($x->gestational_age_days), $x->birth_attendant ?? '-',
                        $x->babies->map(fn ($b) => "{$b->gender} {$b->birth_weight}g")->implode(', ') ?: '-', $x->complications ?? '-'])->all(),
                    'summary' => [
                        'Total persalinan' => $rows->count(),
                        'Spontan' => $rows->where('delivery_type', 'spontan')->count(),
                        'Dirujuk' => $rows->where('delivery_type', 'rujuk_sc')->count(),
                        'Bayi lahir' => $rows->sum(fn ($x) => $x->babies->count()),
                        'BBLR (< 2500 g)' => $rows->sum(fn ($x) => $x->babies->where('birth_weight', '<', 2500)->count()),
                    ],
                ];
            })(),
            'postnatal' => (function () use ($from, $until, $d) {
                $rows = PostnatalVisit::with('patient')->whereBetween('visit_date', [$from, $until])->orderBy('visit_date')->get();

                return [
                    'columns' => ['Tanggal', 'No. RM', 'Nama ibu', 'Kunjungan', 'TD', 'Luka', 'Involusi', 'Perdarahan', 'Konseling ASI'],
                    'rows' => $rows->map(fn ($v) => [$d($v->visit_date), $v->patient?->medical_record_number, $v->patient?->name, $v->visit_stage,
                        $v->systolic ? "{$v->systolic}/{$v->diastolic}" : '-', $v->wound_condition ?? '-', $v->uterine_involution ?? '-', $v->bleeding ?? '-', $v->breastfeeding_counseling ? 'Ya' : 'Tidak'])->all(),
                    'summary' => collect(['KF1', 'KF2', 'KF3', 'KF4'])->mapWithKeys(fn ($s) => [$s => $rows->where('visit_stage', $s)->count()])->prepend($rows->count(), 'Total kunjungan')->all(),
                ];
            })(),
            'family_planning' => (function () use ($from, $until, $d) {
                $rows = FamilyPlanningVisit::with('patient')->whereBetween('service_date', [$from, $until])->orderBy('service_date')->get();
                $methods = \App\Filament\Resources\FamilyPlanningVisits\FamilyPlanningVisitResource::METHODS;

                return [
                    'columns' => ['Tanggal', 'No. RM', 'Nama', 'Metode', 'Layanan', 'Kontrol berikut', 'Efek samping'],
                    'rows' => $rows->map(fn ($v) => [$d($v->service_date), $v->patient?->medical_record_number, $v->patient?->name, $methods[$v->contraception_type] ?? $v->contraception_type,
                        str($v->service_type)->replace('_', ' ')->ucfirst(), $d($v->next_control_date), $v->side_effects ?? '-'])->all(),
                    'summary' => $rows->groupBy('contraception_type')->map->count()->mapWithKeys(fn ($n, $k) => [$methods[$k] ?? $k => $n])->prepend($rows->count(), 'Total pelayanan')->all(),
                ];
            })(),
            'immunizations' => (function () use ($from, $until, $d) {
                $rows = Immunization::with(['baby.mother', 'vaccine', 'administeredBy'])->where('status', 'diberikan')->whereBetween('given_date', [$from, $until])->orderBy('given_date')->get();

                return [
                    'columns' => ['Tanggal', 'No. identitas', 'Nama bayi', 'Ibu', 'Imunisasi', 'Dosis', 'Batch', 'Petugas'],
                    'rows' => $rows->map(fn ($i) => [$d($i->given_date), $i->baby?->identity_number, $i->baby?->name, $i->baby?->mother?->name, $i->vaccine?->name, $i->dose_number, $i->batch_number ?? '-', $i->administeredBy?->name ?? '-'])->all(),
                    'summary' => $rows->groupBy(fn ($i) => $i->vaccine?->name)->map->count()->prepend($rows->count(), 'Total imunisasi diberikan')->all(),
                ];
            })(),
            'growth' => (function () use ($from, $until, $d) {
                $rows = GrowthRecord::with('baby')->whereBetween('measured_at', [$from, $until])->orderBy('baby_id')->orderBy('measured_at')->get();

                return [
                    'columns' => ['Tanggal', 'No. identitas', 'Nama bayi', 'Usia (bln)', 'BB (kg)', 'PB/TB (cm)', 'LK (cm)', 'Catatan perkembangan'],
                    'rows' => $rows->map(fn ($g) => [$d($g->measured_at), $g->baby?->identity_number, $g->baby?->name, $g->age_months, $g->weight ?? '-', $g->length ?? '-', $g->head_circumference ?? '-', $g->development_notes ?? '-'])->all(),
                    'summary' => ['Total pengukuran' => $rows->count(), 'Bayi dipantau' => $rows->pluck('baby_id')->unique()->count(), 'Bayi aktif' => Baby::where('is_active', true)->count()],
                ];
            })(),
            'medicine_usage' => (function () use ($from, $until) {
                $rows = MedicineTransaction::with('medicine')->where('type', 'out')->whereBetween('transaction_date', [$from, $until])
                    ->selectRaw('medicine_id, reason, SUM(quantity) as qty, SUM(quantity * unit_price) as value')->groupBy('medicine_id', 'reason')->get();

                return [
                    'columns' => ['Obat', 'Keterangan', 'Jumlah', 'Satuan', 'Nilai'],
                    'rows' => $rows->sortBy(fn ($r) => $r->medicine?->name)->map(fn ($r) => [$r->medicine?->name, MedicineTransaction::REASONS_OUT[$r->reason] ?? $r->reason, (int) $r->qty, $r->medicine?->unit, Money::idr($r->value)])->values()->all(),
                    'summary' => ['Jenis obat keluar' => $rows->pluck('medicine_id')->unique()->count(), 'Total nilai' => Money::idr($rows->sum('value'))],
                ];
            })(),
            'medicine_stock' => (function () use ($from, $until, $d) {
                $rows = Medicine::with('category')->where('is_active', true)->orderBy('name')
                    ->withSum(['transactions as qin' => fn ($q) => $q->where('type', 'in')->whereBetween('transaction_date', [$from, $until])], 'quantity')
                    ->withSum(['transactions as qout' => fn ($q) => $q->where('type', 'out')->whereBetween('transaction_date', [$from, $until])], 'quantity')
                    ->get();

                return [
                    'columns' => ['Kode', 'Obat', 'Kategori', 'Masuk', 'Keluar', 'Stok akhir', 'Minimum', 'Status', 'Kedaluwarsa', 'Nilai persediaan'],
                    'rows' => $rows->map(fn ($m) => [$m->code, $m->name, $m->category?->name ?? '-', (int) $m->qin, (int) $m->qout, "{$m->stock} {$m->unit}", $m->minimum_stock,
                        $m->stock <= 0 ? 'Habis' : ($m->stock <= $m->minimum_stock ? 'Menipis' : 'Aman'), $d($m->expiry_date), Money::idr($m->stock * $m->purchase_price)])->all(),
                    'summary' => [
                        'Jenis obat' => $rows->count(),
                        'Stok menipis' => $rows->filter(fn ($m) => $m->stock <= $m->minimum_stock)->count(),
                        'Mendekati kedaluwarsa' => $rows->filter(fn ($m) => $m->expiry_date && $m->expiry_date->lte(now()->addDays(Medicine::EXPIRY_WARNING_DAYS)))->count(),
                        'Nilai persediaan' => Money::idr($rows->sum(fn ($m) => $m->stock * $m->purchase_price)),
                    ],
                ];
            })(),
            'transactions' => (function () use ($from, $until, $service, $d) {
                $q = Transaction::with('patient')->whereBetween('transaction_date', [$from, $until])->orderBy('transaction_date');
                if ($service && ($cat = ServiceCategory::where('name', $service)->orWhere('code', $service)->first())) {
                    $q->whereHas('items.service', fn ($s) => $s->where('service_category_id', $cat->id));
                }
                $rows = $q->get();

                return [
                    'columns' => ['Tanggal', 'No. invoice', 'Pasien', 'Pelayanan', 'Obat', 'Diskon', 'Total', 'Dibayar', 'Status'],
                    'rows' => $rows->map(fn ($t) => [$d($t->transaction_date), $t->invoice_number, $t->patient?->name, Money::idr($t->service_total), Money::idr($t->medicine_total),
                        Money::idr($t->discount), Money::idr($t->total), Money::idr($t->paid_amount), $t->payment_status === 'lunas' ? 'Lunas' : 'Belum lunas'])->all(),
                    'summary' => [
                        'Jumlah transaksi' => $rows->count(),
                        'Total tagihan' => Money::idr($rows->sum('total')),
                        'Total dibayar' => Money::idr($rows->sum('paid_amount')),
                        'Piutang' => Money::idr($rows->sum('total') - $rows->sum('paid_amount')),
                    ],
                ];
            })(),
            'revenue' => (function () use ($from, $until) {
                $monthly = $from->diffInDays($until) > 62;
                $fmt = $monthly ? '%Y-%m' : '%Y-%m-%d';
                $rows = Payment::whereBetween('paid_at', [$from, $until])
                    ->selectRaw("DATE_FORMAT(paid_at, '$fmt') as k, SUM(CASE WHEN method='tunai' THEN amount ELSE 0 END) as cash, SUM(CASE WHEN method='transfer' THEN amount ELSE 0 END) as transfer, SUM(amount) as total, COUNT(*) as n")
                    ->groupBy('k')->orderBy('k')->get();

                return [
                    'columns' => [$monthly ? 'Bulan' : 'Tanggal', 'Jumlah pembayaran', 'Tunai', 'Transfer', 'Total'],
                    'rows' => $rows->map(fn ($r) => [
                        $monthly ? Carbon::createFromFormat('Y-m', $r->k)->translatedFormat('F Y') : Carbon::parse($r->k)->translatedFormat('d/m/Y'),
                        (int) $r->n, Money::idr($r->cash), Money::idr($r->transfer), Money::idr($r->total),
                    ])->all(),
                    'summary' => [
                        'Total pendapatan' => Money::idr($rows->sum('total')),
                        'Tunai' => Money::idr($rows->sum('cash')),
                        'Transfer' => Money::idr($rows->sum('transfer')),
                        'Rekap' => $monthly ? 'Bulanan' : 'Harian',
                    ],
                ];
            })(),
        };

        return [
            'type' => $type,
            'title' => self::TYPES[$type],
            'period' => ($report['period_free'] ?? false) ? 'Per '.now()->translatedFormat('d F Y') : $from->translatedFormat('d F Y').' sampai '.$until->translatedFormat('d F Y'),
            'service' => $service,
            ...$report,
        ];
    }

    /** Pilihan filter jenis pelayanan untuk laporan tertentu. */
    public static function serviceOptions(string $type): array
    {
        return match ($type) {
            'visits' => collect(DashboardData::VISIT_SOURCES)->pluck(1)->push('Imunisasi')->mapWithKeys(fn ($l) => [$l => $l])->all(),
            'transactions' => ServiceCategory::orderBy('name')->pluck('name', 'name')->all(),
            default => [],
        };
    }
}
