<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Obat yang diberikan pada sebuah pemeriksaan. Setiap baris membuat
 * mutasi "keluar" sehingga stok berkurang otomatis.
 */
class MedicineUsage extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::created(function (MedicineUsage $u) {
            $u->stockMovement()->create([
                'medicine_id' => $u->medicine_id,
                'patient_id' => $u->usable?->patient_id,
                'type' => 'out',
                'reason' => 'pemakaian',
                'quantity' => $u->quantity,
                'unit_price' => (int) $u->medicine?->selling_price,
                'transaction_date' => now()->toDateString(),
                'notes' => 'Otomatis dari '.class_basename($u->usable_type).' #'.$u->usable_id,
            ]);
        });

        static::updated(function (MedicineUsage $u) {
            $u->stockMovement?->update(['medicine_id' => $u->medicine_id, 'quantity' => $u->quantity]);
        });

        static::deleting(fn (MedicineUsage $u) => $u->stockMovement?->delete());
    }

    public function usable(): MorphTo { return $this->morphTo(); }
    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class)->withTrashed(); }
    public function stockMovement(): MorphOne { return $this->morphOne(MedicineTransaction::class, 'source'); }
}
