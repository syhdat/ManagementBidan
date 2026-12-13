<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Perhitungan administratif kehamilan. Hasil bersifat bantu dan tetap
 * harus divalidasi oleh bidan (lihat catatan SRS).
 */
class Obstetrics
{
    /** HPL dengan aturan Naegele: HPHT + 280 hari. */
    public static function eddFromLmp(CarbonInterface|string $lmp): Carbon
    {
        return Carbon::parse($lmp)->addDays(280);
    }

    public static function gestationalAgeDays(CarbonInterface|string|null $lmp, CarbonInterface|string|null $at = null): ?int
    {
        if (! $lmp) {
            return null;
        }
        $days = (int) Carbon::parse($lmp)->startOfDay()->diffInDays(Carbon::parse($at ?? now())->startOfDay(), false);

        return $days >= 0 ? $days : null;
    }

    /** Format "24 mgg 3 hr". */
    public static function format(?int $days): string
    {
        if ($days === null) {
            return '—';
        }

        return intdiv($days, 7).' mgg '.($days % 7).' hr';
    }

    public static function trimester(?int $days): ?int
    {
        if ($days === null) {
            return null;
        }

        return $days < 98 ? 1 : ($days < 196 ? 2 : 3);
    }
}
