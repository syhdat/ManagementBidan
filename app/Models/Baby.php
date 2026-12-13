<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Support\NumberGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Baby extends Model
{
    use AuditsChanges, SoftDeletes;

    protected static string $auditLog = 'rekam_medis';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['birth_date' => 'datetime', 'is_active' => 'boolean', 'birth_length' => 'float', 'head_circumference' => 'float'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Baby $b) => $b->identity_number ??= NumberGenerator::baby());
    }

    /** Usia dalam bulan pada tanggal tertentu. */
    public function ageInMonths($at = null): int
    {
        return (int) $this->birth_date->diffInMonths($at ?? now());
    }

    public function getAgeLabelAttribute(): string
    {
        $diff = $this->birth_date->diff(now());

        return $diff->y > 0 ? "{$diff->y} th {$diff->m} bln" : ($diff->m > 0 ? "{$diff->m} bln {$diff->d} hr" : "{$diff->d} hari");
    }

    public function getLabelAttribute(): string
    {
        return "{$this->identity_number} · {$this->name}";
    }

    public function mother(): BelongsTo { return $this->belongsTo(Patient::class, 'mother_id'); }
    public function delivery(): BelongsTo { return $this->belongsTo(Delivery::class); }
    public function checkups(): HasMany { return $this->hasMany(BabyCheckup::class); }
    public function growthRecords(): HasMany { return $this->hasMany(GrowthRecord::class)->orderBy('measured_at'); }
    public function immunizations(): HasMany { return $this->hasMany(Immunization::class); }
}
