<?php

namespace App\Support;

use App\Models\Baby;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

/**
 * Penomoran otomatis dan unik: rekam medis, invoice, kuitansi, identitas bayi.
 * Format dapat diatur dari halaman Pengaturan.
 * Token: {PREFIX} {YYYY} {YY} {MM} {DD} {SEQ}
 */
class NumberGenerator
{
    public static function medicalRecord(): string
    {
        return self::next(Patient::class, 'medical_record_number',
            Settings::get('mrn_format'), Settings::get('mrn_prefix'), (int) Settings::get('mrn_digits', 4), withTrashed: true);
    }

    public static function invoice(): string
    {
        return self::next(Transaction::class, 'invoice_number',
            Settings::get('invoice_format'), Settings::get('invoice_prefix'), (int) Settings::get('invoice_digits', 4), withTrashed: true);
    }

    public static function receipt(): string
    {
        return self::next(Payment::class, 'receipt_number', '{PREFIX}/{YYYY}{MM}/{SEQ}', Settings::get('receipt_prefix'), 4);
    }

    public static function baby(): string
    {
        return self::next(Baby::class, 'identity_number', '{PREFIX}-{YYYY}-{SEQ}', Settings::get('baby_prefix'), 4, withTrashed: true);
    }

    public static function preview(string $format, string $prefix, int $digits): string
    {
        return self::render($format, $prefix, str_pad('1', $digits, '0', STR_PAD_LEFT));
    }

    protected static function render(string $format, string $prefix, string $seq): string
    {
        $now = now();

        return strtr($format, [
            '{PREFIX}' => $prefix, '{YYYY}' => $now->format('Y'), '{YY}' => $now->format('y'),
            '{MM}' => $now->format('m'), '{DD}' => $now->format('d'), '{SEQ}' => $seq,
        ]);
    }

    /**
     * Cari nomor terakhir dengan pola yang sama (bagian sebelum {SEQ}),
     * lalu naikkan. Dibungkus lock agar aman dari input bersamaan.
     */
    protected static function next(string $model, string $column, string $format, string $prefix, int $digits, bool $withTrashed = false): string
    {
        return DB::transaction(function () use ($model, $column, $format, $prefix, $digits, $withTrashed) {
            $stem = self::render($format, $prefix, '%%SEQ%%');
            [$before, $after] = explode('%%SEQ%%', $stem) + [1 => ''];

            $query = $withTrashed ? $model::withTrashed() : $model::query();
            $last = $query->where($column, 'like', addcslashes($before, '%_').'%'.addcslashes($after, '%_'))
                ->lockForUpdate()
                ->orderByDesc(DB::raw("LENGTH($column)"))
                ->orderByDesc($column)
                ->value($column);

            $seq = 1;
            if ($last) {
                $num = substr($last, strlen($before), strlen($last) - strlen($before) - strlen($after));
                $seq = ((int) $num) + 1;
            }

            return $before.str_pad((string) $seq, $digits, '0', STR_PAD_LEFT).$after;
        });
    }
}
