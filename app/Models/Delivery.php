<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Delivery extends Model
{
    use AuditsChanges, SoftDeletes;

    protected static string $auditLog = 'rekam_medis';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['delivered_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (Delivery $d) {
            if ($d->pregnancy) {
                $d->patient_id = $d->pregnancy->patient_id;
                $d->gestational_age_days = \App\Support\Obstetrics::gestationalAgeDays($d->pregnancy->lmp_date, $d->delivered_at);
            }
        });
        static::created(function (Delivery $d) {
            $d->pregnancy?->update(["status" => "bersalin"]);
        });
    }

    public function pregnancy(): BelongsTo { return $this->belongsTo(Pregnancy::class); }
    public function babies(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(Baby::class); }

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function midwife(): BelongsTo { return $this->belongsTo(User::class, 'midwife_id'); }
    public function medicineUsages(): MorphMany { return $this->morphMany(MedicineUsage::class, 'usable'); }
}
