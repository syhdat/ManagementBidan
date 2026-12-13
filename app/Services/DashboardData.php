<?php

namespace App\Services;

use App\Models\Appointment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Query agregat dashboard & laporan. Semua dihitung langsung dari database.
 */
class DashboardData
{
    /** Sumber kunjungan: tabel => [kolom tanggal, label jenis pelayanan]. */
    public const VISIT_SOURCES = [
        'general_examinations' => ['exam_date', 'Pemeriksaan umum'],
        'anc_visits' => ['visit_date', 'ANC'],
        'deliveries' => ['delivered_at', 'Persalinan'],
        'postnatal_visits' => ['visit_date', 'Nifas'],
        'family_planning_visits' => ['service_date', 'KB'],
        'baby_checkups' => ['checkup_date', 'Pemeriksaan bayi'],
    ];

    public static function visitsQuery(Carbon $from, Carbon $until)
    {
        $union = null;
        foreach (self::VISIT_SOURCES as $table => [$col, $label]) {
            $q = DB::table($table)->whereNull('deleted_at')
                ->whereBetween($col, [$from->copy()->startOfDay(), $until->copy()->endOfDay()])
                ->selectRaw("DATE($col) as d, ? as type", [$label]);
            $union = $union ? $union->unionAll($q) : $q;
        }
        $union->unionAll(
            DB::table('immunizations')->whereNull('deleted_at')->where('status', 'diberikan')
                ->whereBetween('given_date', [$from->toDateString(), $until->toDateString()])
                ->selectRaw("given_date as d, 'Imunisasi' as type")
        );

        return DB::query()->fromSub($union, 'v');
    }

    public static function visitCount(Carbon $from, Carbon $until): int
    {
        return (int) self::visitsQuery($from, $until)->count();
    }

    /** Kunjungan hari ini = pelayanan tercatat + jadwal yang sudah hadir tapi belum dicatat. */
    public static function visitsToday(): int
    {
        return max(
            self::visitCount(today(), today()),
            Appointment::whereDate('scheduled_at', today())->whereIn('status', ['waiting', 'in_progress', 'completed'])->count()
        );
    }

    public static function revenue(Carbon $from, Carbon $until): int
    {
        return (int) DB::table('payments')->whereBetween('paid_at', [$from->copy()->startOfDay(), $until->copy()->endOfDay()])->sum('amount');
    }
}
