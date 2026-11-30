<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    public const CATEGORIES = [
        'safety' => 'Keselamatan',
        'fare' => 'Tarif',
        'driver_behaviour' => 'Perilaku pengemudi',
        'vehicle' => 'Kondisi kendaraan',
        'other' => 'Lainnya',
    ];

    public const OPEN_STATUSES = ['open', 'in_review'];

    protected $fillable = [
        'booking_id', 'reporter_user_id', 'against_user_id', 'category', 'description',
        'status', 'resolution_note', 'handled_by_user_id', 'resolved_at',
    ];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    public function against(): BelongsTo
    {
        return $this->belongsTo(User::class, 'against_user_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_user_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN_STATUSES);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }
}
