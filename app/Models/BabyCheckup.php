<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class BabyCheckup extends Model
{
    use AuditsChanges, SoftDeletes;

    protected static string $auditLog = 'rekam_medis';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['checkup_date' => 'date', 'weight' => 'float', 'length' => 'float', 'head_circumference' => 'float'];
    }

    /** Setiap pemeriksaan bayi otomatis mengisi riwayat tumbuh kembang. */
    protected static function booted(): void
    {
        static::saved(function (BabyCheckup $c) {
            if ($c->weight || $c->length || $c->head_circumference) {
                GrowthRecord::updateOrCreate(
                    ['baby_checkup_id' => $c->id],
                    [
                        'baby_id' => $c->baby_id,
                        'measured_at' => $c->checkup_date,
                        'age_months' => $c->baby->ageInMonths($c->checkup_date),
                        'weight' => $c->weight,
                        'length' => $c->length,
                        'head_circumference' => $c->head_circumference,
                    ],
                );
            }
        });
        static::deleted(fn (BabyCheckup $c) => $c->growthRecord()->delete());
    }

    public function baby(): BelongsTo { return $this->belongsTo(Baby::class); }
    public function midwife(): BelongsTo { return $this->belongsTo(User::class, 'midwife_id'); }
    public function growthRecord(): HasOne { return $this->hasOne(GrowthRecord::class); }
}
