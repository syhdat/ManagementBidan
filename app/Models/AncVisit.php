<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AncVisit extends Model
{
    use AuditsChanges, SoftDeletes;

    protected static string $auditLog = 'rekam_medis';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['visit_date' => 'date', 'next_visit_date' => 'date', 'weight' => 'float', 'fundal_height' => 'float', 'muac' => 'float'];
    }

    protected static function booted(): void
    {
        static::saving(function (AncVisit $v) {
            $pregnancy = $v->pregnancy;
            if ($pregnancy) {
                $v->patient_id = $pregnancy->patient_id;
                $v->gestational_age_days = \App\Support\Obstetrics::gestationalAgeDays($pregnancy->lmp_date, $v->visit_date);
            }
        });
    }

    public function pregnancy(): BelongsTo { return $this->belongsTo(Pregnancy::class); }

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function midwife(): BelongsTo { return $this->belongsTo(User::class, 'midwife_id'); }
    public function medicineUsages(): MorphMany { return $this->morphMany(MedicineUsage::class, 'usable'); }
}
