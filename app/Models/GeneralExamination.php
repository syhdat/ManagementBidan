<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class GeneralExamination extends Model
{
    use AuditsChanges, SoftDeletes;

    protected static string $auditLog = 'rekam_medis';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['exam_date' => 'date', 'next_visit_date' => 'date', 'temperature' => 'float', 'weight' => 'float'];
    }

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function midwife(): BelongsTo { return $this->belongsTo(User::class, 'midwife_id'); }
    public function medicineUsages(): MorphMany { return $this->morphMany(MedicineUsage::class, 'usable'); }
}
