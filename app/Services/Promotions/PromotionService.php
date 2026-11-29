<?php

namespace App\Services\Promotions;

use App\Models\Promotion;
use App\Models\PromotionUsage;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PromotionService
{
    /**
     * Memvalidasi kode promo dan menghitung potongannya terhadap tarif kotor.
     *
     * @return array{0: ?Promotion, 1: int}
     *
     * @throws ValidationException
     */
    public function resolve(?string $code, User $passenger, int $grossFare): array
    {
        if (blank($code)) {
            return [null, 0];
        }

        $promotion = Promotion::where('code', strtoupper(trim($code)))->first();

        if (! $promotion || ! $promotion->is_active || ! $this->isWithinWindow($promotion)) {
            throw ValidationException::withMessages([
                'promo_code' => 'Kode promo tidak valid atau sudah tidak berlaku.',
            ]);
        }

        $alreadyUsed = PromotionUsage::where('promotion_id', $promotion->id)
            ->where('user_id', $passenger->id)
            ->exists();

        if ($alreadyUsed) {
            throw ValidationException::withMessages([
                'promo_code' => 'Anda sudah pernah menggunakan promo ini.',
            ]);
        }

        $discount = $promotion->discount_type === 'percent'
            ? (int) floor($grossFare * $promotion->discount_value / 100)
            : (int) $promotion->discount_value;

        if ($promotion->max_discount !== null) {
            $discount = min($discount, (int) $promotion->max_discount);
        }

        return [$promotion, min($discount, $grossFare)];
    }

    private function isWithinWindow(Promotion $promotion): bool
    {
        $now = now();

        return ($promotion->valid_from === null || $promotion->valid_from->lte($now))
            && ($promotion->valid_until === null || $promotion->valid_until->gte($now));
    }
}
