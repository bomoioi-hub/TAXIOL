<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingVerification extends Model
{
    public const STATUSES = ['pending', 'verified', 'failed', 'expired'];

    protected $fillable = [
        'booking_id', 'passenger_id', 'driver_id',
        'passenger_status', 'driver_status',
        'verification_code_hash', 'code_expires_at', 'attempts', 'locked_until',
        'passenger_verified_at', 'driver_verified_at', 'trip_started_at',
    ];

    // Hash kode tidak boleh ikut keluar lewat JSON atau serialisasi.
    protected $hidden = ['verification_code_hash'];

    protected function casts(): array
    {
        return [
            'code_expires_at' => 'datetime',
            'locked_until' => 'datetime',
            'passenger_verified_at' => 'datetime',
            'driver_verified_at' => 'datetime',
            'trip_started_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'passenger_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(BookingVerificationLog::class)->orderBy('id');
    }

    public function isBothVerified(): bool
    {
        return $this->passenger_status === 'verified' && $this->driver_status === 'verified';
    }
}
