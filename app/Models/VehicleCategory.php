<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VehicleCategory extends Model
{
    protected $fillable = [
        'code', 'name', 'description', 'capacity_min', 'capacity_max', 'facilities',
        'base_fare', 'image_path', 'is_featured', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'capacity_min' => 'integer',
            'capacity_max' => 'integer',
            'facilities' => 'array',
            'base_fare' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function capacityLabel(): string
    {
        return $this->capacity_min === $this->capacity_max
            ? "{$this->capacity_max} penumpang"
            : "{$this->capacity_min}–{$this->capacity_max} penumpang";
    }

    public function iconClass(): string
    {
        return match ($this->code) {
            'xl' => 'bi-truck-front-fill',
            'executive' => 'bi-award-fill',
            'airport_express' => 'bi-airplane-fill',
            default => 'bi-car-front-fill',
        };
    }
}
