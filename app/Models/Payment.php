<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Support\NumberGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use AuditsChanges;

    protected static string $auditLog = 'keuangan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'amount' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $p) {
            $p->receipt_number ??= NumberGenerator::receipt();
            $p->received_by ??= auth()->id();
            $p->paid_at ??= now();
            $p->patient_id ??= $p->transaction?->patient_id;
        });
        static::saved(fn (Payment $p) => $p->transaction?->recalculate());
        static::deleted(fn (Payment $p) => $p->transaction?->recalculate());
    }

    public function transaction(): BelongsTo { return $this->belongsTo(Transaction::class); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function receiver(): BelongsTo { return $this->belongsTo(User::class, 'received_by'); }
}
