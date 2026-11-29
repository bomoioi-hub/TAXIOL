<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Booking extends Model
{
    protected $fillable = [
        'passenger_id', 'driver_user_id', 'vehicle_id', 'category_id', 'promotion_id',
        'schedule_type', 'scheduled_at', 'rental_days',
        'pickup_address', 'pickup_lat', 'pickup_lng',
        'destination_address', 'dest_lat', 'dest_lng',
        'distance_km', 'duration_min', 'distance_actual_km', 'duration_actual_min', 'airport',
        'discount_amount', 'estimated_fare', 'final_fare', 'fare_breakdown', 'fare_source',
        'status', 'cancelled_by_user_id', 'cancel_reason', 'cancelled_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'scheduled_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
            'fare_breakdown' => 'array',
            'pickup_lat' => 'float',
            'pickup_lng' => 'float',
            'dest_lat' => 'float',
            'dest_lng' => 'float',
            'distance_km' => 'float',
            'distance_actual_km' => 'float',
            'duration_min' => 'integer',
            'duration_actual_min' => 'integer',
            'rental_days' => 'integer',
            'airport' => 'boolean',
            'discount_amount' => 'integer',
            'estimated_fare' => 'integer',
            'final_fare' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            $booking->booking_code ??= self::generateCode();
        });
    }

    private static function generateCode(): string
    {
        do {
            $code = 'TXL-'.now()->format('ymd').'-'.strtoupper(Str::random(4));
        } while (self::where('booking_code', $code)->exists());

        return $code;
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'passenger_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(VehicleCategory::class, 'category_id');
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function passengerCanCancel(): bool
    {
        return $this->status->passengerCanCancel();
    }
}
