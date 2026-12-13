<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Support\NumberGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use AuditsChanges, SoftDeletes;

    protected static string $auditLog = 'pasien';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Patient $patient) {
            $patient->medical_record_number ??= NumberGenerator::medicalRecord();
        });
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date?->age;
    }

    public function getLabelAttribute(): string
    {
        return "{$this->medical_record_number} · {$this->name}";
    }

    public function pregnancies(): HasMany { return $this->hasMany(Pregnancy::class); }
    public function activePregnancy(): HasOne { return $this->hasOne(Pregnancy::class)->where('status', 'aktif')->latestOfMany(); }
    public function ancVisits(): HasMany { return $this->hasMany(AncVisit::class); }
    public function generalExaminations(): HasMany { return $this->hasMany(GeneralExamination::class); }
    public function deliveries(): HasMany { return $this->hasMany(Delivery::class); }
    public function postnatalVisits(): HasMany { return $this->hasMany(PostnatalVisit::class); }
    public function familyPlanningVisits(): HasMany { return $this->hasMany(FamilyPlanningVisit::class); }
    public function babies(): HasMany { return $this->hasMany(Baby::class, 'mother_id'); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
    public function transactions(): HasMany { return $this->hasMany(Transaction::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function medicineTransactions(): HasMany { return $this->hasMany(MedicineTransaction::class); }
}
