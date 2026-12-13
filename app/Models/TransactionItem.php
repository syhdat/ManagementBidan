<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class TransactionItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['stock_deducted' => 'boolean', 'unit_price' => 'integer', 'subtotal' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (TransactionItem $i) {
            $i->subtotal = (int) $i->quantity * (int) $i->unit_price;
        });

        // Penjualan obat langsung dari kasir memotong stok (jika belum dipotong di pemeriksaan).
        static::created(function (TransactionItem $i) {
            if ($i->item_type === 'medicine' && $i->medicine_id && ! $i->stock_deducted) {
                $i->stockMovement()->create([
                    'medicine_id' => $i->medicine_id,
                    'patient_id' => $i->transaction?->patient_id,
                    'type' => 'out',
                    'reason' => 'penjualan',
                    'quantity' => $i->quantity,
                    'unit_price' => $i->unit_price,
                    'transaction_date' => $i->transaction?->transaction_date ?? now(),
                    'notes' => 'Penjualan '.$i->transaction?->invoice_number,
                ]);
                $i->updateQuietly(['stock_deducted' => true]);
            }
        });

        static::updated(function (TransactionItem $i) {
            if ($i->stockMovement) {
                $i->stockMovement->update(['medicine_id' => $i->medicine_id, 'quantity' => $i->quantity]);
            }
        });

        static::deleting(fn (TransactionItem $i) => $i->stockMovement?->delete());

        static::saved(fn (TransactionItem $i) => $i->transaction?->recalculate());
        static::deleted(fn (TransactionItem $i) => $i->transaction?->recalculate());
    }

    public function transaction(): BelongsTo { return $this->belongsTo(Transaction::class); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }
    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class)->withTrashed(); }
    public function stockMovement(): MorphOne { return $this->morphOne(MedicineTransaction::class, 'source'); }
}
