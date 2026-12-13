<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    use AuditsChanges;

    protected static string $auditLog = 'jadwal';

    public const STATUSES = [
        'scheduled' => 'Terjadwal',
        'waiting' => 'Menunggu',
        'in_progress' => 'Diperiksa',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    public const STATUS_COLORS = [
        'scheduled' => 'gray',
        'waiting' => 'warning',
        'in_progress' => 'info',
        'completed' => 'success',
        'cancelled' => 'danger',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'checked_in_at' => 'datetime'];
    }

    /** Pasien hadir: masuk antrean dengan nomor urut harian. */
    public function checkIn(): void
    {
        $next = (int) static::whereDate('scheduled_at', $this->scheduled_at)->max('queue_number') + 1;
        $this->update(['status' => 'waiting', 'checked_in_at' => now(), 'queue_number' => $this->queue_number ?? $next]);
    }

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function baby(): BelongsTo { return $this->belongsTo(Baby::class); }
    public function serviceCategory(): BelongsTo { return $this->belongsTo(ServiceCategory::class); }
    public function midwife(): BelongsTo { return $this->belongsTo(User::class, 'midwife_id'); }
}
