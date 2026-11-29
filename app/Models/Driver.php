<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    public const STATUS_INCOMPLETE = 'incomplete';
    public const STATUS_PENDING = 'pending_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const REQUIRED_DOCUMENTS = ['ktp', 'sim', 'stnk', 'vehicle_photo'];

    protected $fillable = [
        'user_id', 'verification_status', 'is_online', 'rejection_reason',
        'verified_by_user_id', 'verified_at', 'bank_name', 'bank_account',
        'last_lat', 'last_lng', 'last_location_at',
    ];

    protected function casts(): array
    {
        return [
            'is_online' => 'boolean',
            'verified_at' => 'datetime',
            'last_location_at' => 'datetime',
            'last_lat' => 'float',
            'last_lng' => 'float',
            // Nomor rekening disimpan terenkripsi.
            'bank_account' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DriverDocument::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('verification_status', self::STATUS_APPROVED);
    }

    public function isApproved(): bool
    {
        return $this->verification_status === self::STATUS_APPROVED;
    }

    public function hasAllRequiredDocuments(): bool
    {
        $uploaded = $this->documents()->pluck('doc_type')->all();

        return count(array_diff(self::REQUIRED_DOCUMENTS, $uploaded)) === 0;
    }
}
