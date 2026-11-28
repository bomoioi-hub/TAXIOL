<?php

namespace App\Models;

use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $fillable = [
        'code', 'title', 'description', 'discount_type', 'discount_value', 'max_discount',
        'valid_from', 'valid_until', 'show_in_announcement', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'float',
            'max_discount' => 'float',
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
            'show_in_announcement' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** Promo yang aktif, ditandai tampil, dan masih dalam masa berlaku. */
    public function scopeAnnounced(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where('show_in_announcement', true)
            ->where(fn (Builder $q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', $now))
            ->orderBy('id');
    }

    public function discountLabel(): string
    {
        return $this->discount_type === 'percent'
            ? 'Diskon '.rtrim(rtrim(number_format($this->discount_value, 2, ',', '.'), '0'), ',').'%'
            : 'Potongan '.Rupiah::format((int) $this->discount_value);
    }
}
