<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Support\Obstetrics;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pregnancy extends Model
{
    use AuditsChanges, SoftDeletes;

    protected static string $auditLog = 'rekam_medis';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['lmp_date' => 'date', 'edd_date' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(function (Pregnancy $p) {
            if ($p->lmp_date) {
                $p->edd_date = Obstetrics::eddFromLmp($p->lmp_date);
            }
        });
    }

    public function getGestationalAgeDaysAttribute(): ?int
    {
        return $this->lmp_date ? Obstetrics::gestationalAgeDays($this->lmp_date) : null;
    }

    public function getLabelAttribute(): string
    {
        return "G{$this->gravida}P{$this->para}A{$this->abortus} · HPL ".$this->edd_date?->translatedFormat('d M Y');
    }

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function ancVisits(): HasMany { return $this->hasMany(AncVisit::class); }
    public function deliveries(): HasMany { return $this->hasMany(Delivery::class); }
}
