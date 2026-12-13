<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Validation\ValidationException;

/**
 * Mutasi stok obat. Stok di tabel medicines selalu diturunkan dari mutasi ini:
 * masuk menambah, keluar mengurangi, hapus/ubah membalik efeknya.
 */
class MedicineTransaction extends Model
{
    use AuditsChanges;

    protected static string $auditLog = 'obat';

    public const REASONS_IN = ['pembelian' => 'Pembelian', 'retur' => 'Retur pasien', 'penyesuaian' => 'Penyesuaian stok opname'];

    public const REASONS_OUT = ['pemakaian' => 'Pemakaian pelayanan', 'penjualan' => 'Penjualan', 'kedaluwarsa' => 'Kedaluwarsa', 'rusak' => 'Rusak', 'penyesuaian' => 'Penyesuaian stok opname'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['transaction_date' => 'date', 'expiry_date' => 'date', 'quantity' => 'integer', 'unit_price' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (MedicineTransaction $t) {
            $t->user_id ??= auth()->id();
            $t->transaction_date ??= now();
            $t->guardStock($t->signedQuantity());
        });

        static::created(function (MedicineTransaction $t) {
            $t->medicine()->increment('stock', $t->signedQuantity());
            if ($t->type === 'in' && $t->expiry_date) {
                $t->refreshMedicineExpiry();
            }
        });

        static::updating(function (MedicineTransaction $t) {
            $old = ($t->getOriginal('type') === 'in' ? 1 : -1) * (int) $t->getOriginal('quantity');
            $t->guardStock($t->signedQuantity() - $old);
        });

        static::updated(function (MedicineTransaction $t) {
            $old = ($t->getOriginal('type') === 'in' ? 1 : -1) * (int) $t->getOriginal('quantity');
            $t->medicine()->increment('stock', $t->signedQuantity() - $old);
        });

        static::deleting(fn (MedicineTransaction $t) => $t->guardStock(-$t->signedQuantity()));
        static::deleted(fn (MedicineTransaction $t) => $t->medicine()->decrement('stock', $t->signedQuantity()));
    }

    public function signedQuantity(): int
    {
        return $this->type === 'in' ? (int) $this->quantity : -(int) $this->quantity;
    }

    protected function guardStock(int $delta): void
    {
        $medicine = Medicine::withTrashed()->find($this->medicine_id);
        if ($medicine && $delta < 0 && $medicine->stock + $delta < 0) {
            throw ValidationException::withMessages([
                'quantity' => "Stok {$medicine->name} tidak mencukupi (tersisa {$medicine->stock} {$medicine->unit}).",
            ]);
        }
    }

    /** Tanggal kedaluwarsa obat = batch masuk terdekat yang belum lewat. */
    protected function refreshMedicineExpiry(): void
    {
        $nearest = static::where('medicine_id', $this->medicine_id)->where('type', 'in')
            ->whereDate('expiry_date', '>=', now()->toDateString())->min('expiry_date');
        $this->medicine()->update(['expiry_date' => $nearest ?? $this->expiry_date]);
    }

    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class)->withTrashed(); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function source(): MorphTo { return $this->morphTo(); }
}
