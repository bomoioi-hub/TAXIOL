<?php

namespace App\Services\Pricing;

use App\Models\PricingRule;
use App\Models\VehicleCategory;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class PricingService
{
    /**
     * Menghitung rincian tarif dalam rupiah bulat.
     *
     * @return array<string, int|bool>
     */
    public function quote(
        VehicleCategory $category,
        float $distanceKm,
        int $durationMinutes,
        CarbonInterface $at,
        bool $airport = false,
        ?int $rentalDays = null,
        int $discount = 0,
    ): array {
        if ($category->base_fare === null) {
            throw new PricingException("Tarif dasar kategori {$category->name} belum ditetapkan.");
        }

        if ($distanceKm < 0 || $durationMinutes < 0 || $discount < 0) {
            throw new InvalidArgumentException('Jarak, durasi, dan diskon tidak boleh negatif.');
        }

        if ($rentalDays !== null && $rentalDays < 1) {
            throw new InvalidArgumentException('Durasi sewa minimal satu hari.');
        }

        $isRental = $rentalDays !== null;

        $baseCharge = $isRental ? $category->base_fare * $rentalDays : $category->base_fare;
        $distanceCharge = $isRental ? 0 : $this->round($distanceKm * $this->rate('per_km', $category));
        $timeCharge = $isRental ? 0 : $this->round($durationMinutes * $this->rate('per_minute', $category));
        $rentalCharge = $isRental ? $this->round($rentalDays * $this->rate('rental_per_day', $category)) : 0;

        $rawSubtotal = $baseCharge + $distanceCharge + $timeCharge + $rentalCharge;
        $minimum = $this->round($this->rate('minimum_fare', $category));
        $minimumApplied = $rawSubtotal < $minimum;
        $subtotal = max($rawSubtotal, $minimum);

        $nightPercent = $this->nightPercent($category, $at);
        $nightSurcharge = $this->round($subtotal * $nightPercent / 100);

        $fixedFees = $this->round($this->rate('additional_fee', $category))
            + ($airport ? $this->round($this->rate('airport_fee', $category)) : 0);

        $gross = $subtotal + $nightSurcharge + $fixedFees;
        $appliedDiscount = min($discount, $gross);

        return [
            'base_charge' => $baseCharge,
            'distance_charge' => $distanceCharge,
            'time_charge' => $timeCharge,
            'rental_charge' => $rentalCharge,
            'minimum_fare_applied' => $minimumApplied,
            'subtotal' => $subtotal,
            'night_percent' => $nightPercent,
            'night_surcharge' => $nightSurcharge,
            'fixed_fees' => $fixedFees,
            'discount' => $appliedDiscount,
            'total' => $gross - $appliedDiscount,
        ];
    }

    private function rate(string $type, VehicleCategory $category): float
    {
        $rule = $this->candidates($type, $category)->first();

        return $rule ? (float) $rule->value : 0.0;
    }

    private function nightPercent(VehicleCategory $category, CarbonInterface $at): float
    {
        foreach ($this->candidates('night_percent', $category) as $rule) {
            if ($this->inWindow($at, $rule->starts_at, $rule->ends_at)) {
                return (float) $rule->value;
            }
        }

        return 0.0;
    }

    /**
     * Aturan khusus kategori didahulukan. Aturan global dipakai jika tidak ada aturan khusus.
     */
    private function candidates(string $type, VehicleCategory $category)
    {
        return PricingRule::active()
            ->where('rule_type', $type)
            ->where(fn ($q) => $q->where('category_id', $category->id)->orWhereNull('category_id'))
            ->orderByRaw('category_id IS NULL')
            ->orderBy('id')
            ->get();
    }

    /**
     * Mendukung jendela yang melewati tengah malam, misalnya 22:00 sampai 05:00.
     */
    private function inWindow(CarbonInterface $at, ?string $start, ?string $end): bool
    {
        if ($start === null || $end === null) {
            return false;
        }

        $now = $at->format('H:i');
        $start = substr($start, 0, 5);
        $end = substr($end, 0, 5);

        return $start <= $end
            ? ($now >= $start && $now < $end)
            : ($now >= $start || $now < $end);
    }

    private function round(float $value): int
    {
        return (int) round($value);
    }
}
