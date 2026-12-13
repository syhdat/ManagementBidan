<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medicine extends Model
{
    use AuditsChanges, SoftDeletes;

    protected static string $auditLog = 'obat';

    public const UNITS = ['tablet' => 'Tablet', 'kapsul' => 'Kapsul', 'botol' => 'Botol', 'ampul' => 'Ampul', 'vial' => 'Vial', 'tube' => 'Tube', 'sachet' => 'Sachet', 'strip' => 'Strip', 'pcs' => 'Pcs', 'set' => 'Set'];

    /** Batas hari untuk peringatan mendekati kedaluwarsa. */
    public const EXPIRY_WARNING_DAYS = 90;

    protected $guarded = ['id', 'stock'];

    protected function casts(): array
    {
        return ['expiry_date' => 'date', 'is_active' => 'boolean', 'purchase_price' => 'integer', 'selling_price' => 'integer'];
    }

    public function scopeLowStock(Builder $q): Builder
    {
        return $q->whereColumn('stock', '<=', 'minimum_stock');
    }

    public function scopeNearExpiry(Builder $q): Builder
    {
        return $q->whereNotNull('expiry_date')->whereDate('expiry_date', '<=', now()->addDays(self::EXPIRY_WARNING_DAYS));
    }

    public function getLabelAttribute(): string
    {
        return "{$this->name} (stok {$this->stock} {$this->unit})";
    }

    public function category(): BelongsTo { return $this->belongsTo(MedicineCategory::class, 'medicine_category_id'); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function transactions(): HasMany { return $this->hasMany(MedicineTransaction::class); }
}
