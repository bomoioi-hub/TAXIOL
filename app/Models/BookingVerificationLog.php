<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingVerificationLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'booking_verification_id', 'actor_id', 'actor_role', 'action',
        'verification_status', 'ip_address', 'user_agent', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function verification(): BelongsTo
    {
        return $this->belongsTo(BookingVerification::class, 'booking_verification_id');
    }
}
