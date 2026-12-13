<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Support\NumberGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use AuditsChanges, SoftDeletes;

    protected static string $auditLog = 'keuangan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'service_total' => 'integer', 'medicine_total' => 'integer',
            'discount' => 'integer', 'total' => 'integer', 'paid_amount' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Transaction $t) {
            $t->invoice_number ??= NumberGenerator::invoice();
            $t->cashier_id ??= auth()->id();
            $t->transaction_date ??= now();
        });
        static::saved(function (Transaction $t) {
            if ($t->wasChanged('discount')) {
                $t->recalculate();
            }
        });
    }

    /** Hitung ulang subtotal, total dan status dari item dan pembayaran. */
    public function recalculate(): void
    {
        $this->service_total = (int) $this->items()->where('item_type', 'service')->sum('subtotal');
        $this->medicine_total = (int) $this->items()->where('item_type', 'medicine')->sum('subtotal');
        $this->total = max(0, $this->service_total + $this->medicine_total - (int) $this->discount);
        $this->paid_amount = (int) $this->payments()->sum('amount');
        $this->payment_status = $this->total > 0 && $this->paid_amount >= $this->total ? 'lunas' : 'belum_lunas';
        $this->saveQuietly();
    }

    public function getRemainingAttribute(): int
    {
        return max(0, $this->total - $this->paid_amount);
    }

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function cashier(): BelongsTo { return $this->belongsTo(User::class, 'cashier_id'); }
    public function items(): HasMany { return $this->hasMany(TransactionItem::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function source(): MorphTo { return $this->morphTo(); }
}
