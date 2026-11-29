<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromotionUsage extends Model
{
    protected $fillable = ['promotion_id', 'user_id', 'booking_id', 'discount_amount'];
}
