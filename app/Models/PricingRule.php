<?php

namespace App\Models;

use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PricingRule extends Model
{
    public const TYPES = [
        'per_km' => ['label' => 'Tarif per kilometer', 'unit' => 'Rp per km'],
        'per_minute' => ['label' => 'Tarif per menit', 'unit' => 'Rp per menit'],
        'minimum_fare' => ['label' => 'Tarif minimum', 'unit' => 'Rp per perjalanan'],
        'night_percent' => ['label' => 'Tarif malam', 'unit' => 'persen tambahan, wajib isi jendela waktu'],
        'airport_fee' => ['label' => 'Biaya bandara', 'unit' => 'Rp per perjalanan bandara'],
        'additional_fee' => ['label' => 'Biaya tambahan', 'unit' => 'Rp per perjalanan'],
        'rental_per_day' => ['label' => 'Tarif sewa harian', 'unit' => 'Rp per hari sewa'],
    ];

    protected $fillable = ['category_id', 'rule_type', 'value', 'starts_at', 'ends_at', 'is_active'];

    protected function casts(): array
    {
        return [
            'value' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(VehicleCategory::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->rule_type]['label'] ?? $this->rule_type;
    }

    public function formattedValue(): string
    {
        return $this->rule_type === 'night_percent'
            ? rtrim(rtrim(number_format($this->value, 2, ',', '.'), '0'), ',').'%'
            : Rupiah::format((int) round($this->value));
    }
}
