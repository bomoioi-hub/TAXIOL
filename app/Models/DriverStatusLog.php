<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DriverStatusLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['driver_id', 'status', 'changed_at'];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }
}
