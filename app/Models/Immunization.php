<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Immunization extends Model
{
    use AuditsChanges, SoftDeletes;

    protected static string $auditLog = 'rekam_medis';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['scheduled_date' => 'date', 'given_date' => 'date', 'next_schedule_date' => 'date'];
    }

    /**
     * Saat dosis diberikan dan jadwal berikutnya diisi, buat otomatis
     * jadwal dosis selanjutnya sebagai pengingat.
     */
    protected static function booted(): void
    {
        static::saved(function (Immunization $i) {
            if ($i->status !== 'diberikan' || ! $i->next_schedule_date) {
                return;
            }
            $nextDose = $i->dose_number + 1;
            if ($nextDose > max(1, (int) $i->vaccine?->total_doses)) {
                return;
            }
            static::firstOrCreate(
                ['baby_id' => $i->baby_id, 'vaccine_id' => $i->vaccine_id, 'dose_number' => $nextDose],
                ['scheduled_date' => $i->next_schedule_date, 'status' => 'terjadwal'],
            );
        });
    }

    public function baby(): BelongsTo { return $this->belongsTo(Baby::class); }
    public function vaccine(): BelongsTo { return $this->belongsTo(Vaccine::class); }
    public function administeredBy(): BelongsTo { return $this->belongsTo(User::class, 'administered_by'); }
}
