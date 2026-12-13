<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrowthRecord extends Model
{
    use AuditsChanges;

    protected static string $auditLog = 'rekam_medis';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['measured_at' => 'date', 'weight' => 'float', 'length' => 'float', 'head_circumference' => 'float'];
    }

    protected static function booted(): void
    {
        static::saving(function (GrowthRecord $g) {
            if ($g->baby && $g->measured_at) {
                $g->age_months = $g->baby->ageInMonths($g->measured_at);
            }
        });
    }

    public function baby(): BelongsTo { return $this->belongsTo(Baby::class); }
    public function checkup(): BelongsTo { return $this->belongsTo(BabyCheckup::class, 'baby_checkup_id'); }
}
