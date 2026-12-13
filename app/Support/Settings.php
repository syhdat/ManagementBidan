<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan aplikasi (profil praktik, penomoran, dll.) disimpan key-value.
 */
class Settings
{
    public const DEFAULTS = [
        'practice_name' => 'Praktik Mandiri Bidan',
        'practice_address' => '',
        'practice_phone' => '',
        'practice_email' => '',
        'practice_logo' => null,
        'midwife_name' => '',
        'midwife_str' => '',
        'midwife_sip' => '',
        'mrn_prefix' => 'RM',
        'mrn_format' => '{PREFIX}-{YY}{MM}-{SEQ}',
        'mrn_digits' => 4,
        'invoice_prefix' => 'INV',
        'invoice_format' => '{PREFIX}/{YYYY}{MM}/{SEQ}',
        'invoice_digits' => 4,
        'receipt_prefix' => 'KW',
        'baby_prefix' => 'BY',
        'backup_enabled' => true,
        'backup_time' => '23:00',
        'backup_keep_days' => 14,
        'reminder_days' => 3,
    ];

    public static function all(): array
    {
        return Cache::rememberForever('app-settings', function () {
            if (! Schema::hasTable('settings')) {
                return self::DEFAULTS;
            }

            $stored = Setting::pluck('value', 'key')
                ->map(fn ($v) => json_decode($v, true) ?? $v)
                ->all();

            return array_merge(self::DEFAULTS, $stored);
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => json_encode($value)]);
        }
        Cache::forget('app-settings');
    }
}
