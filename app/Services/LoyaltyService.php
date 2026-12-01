<?php

namespace App\Services;

use InvalidArgumentException;

class LoyaltyService
{
    public const POINTS_PER_BLOCK = 100;

    public const RM_PER_BLOCK = 10.00;

    /**
     * Award 1 Loyalty Point for every RM 10.00 spent on order subtotal.
     */
    public function calculateEarnedPoints(float $subtotal): int
    {
        return (int) floor(max(0, $subtotal) / 10);
    }

    /**
     * Validate and calculate points redemption (100 points = RM 10.00 discount).
     *
     * @return array{points_redeemed: int, discount_amount: float}
     */
    public function calculateRedemption(int $requestedPoints, int $availablePoints, float $subtotal): array
    {
        if ($requestedPoints < 0) {
            throw new InvalidArgumentException('Loyalty points to redeem cannot be negative.');
        }

        if ($requestedPoints === 0) {
            return [
                'points_redeemed' => 0,
                'discount_amount' => 0.00,
            ];
        }

        if ($requestedPoints % self::POINTS_PER_BLOCK !== 0) {
            throw new InvalidArgumentException('Loyalty points must be redeemed in multiples of 100 (100 pts = RM 10.00).');
        }

        if ($requestedPoints > $availablePoints) {
            throw new InvalidArgumentException("Insufficient loyalty points: requested {$requestedPoints} pts, available {$availablePoints} pts.");
        }

        $maxBlocksByAvailable = (int) floor(max(0, $availablePoints) / self::POINTS_PER_BLOCK);
        $maxBlocksBySubtotal = (int) floor(max(0, $subtotal) / self::RM_PER_BLOCK);
        $requestedBlocks = (int) ($requestedPoints / self::POINTS_PER_BLOCK);

        $usableBlocks = min($requestedBlocks, $maxBlocksByAvailable, $maxBlocksBySubtotal);
        $pointsRedeemed = $usableBlocks * self::POINTS_PER_BLOCK;
        $discountAmount = round($usableBlocks * self::RM_PER_BLOCK, 2);

        return [
            'points_redeemed' => $pointsRedeemed,
            'discount_amount' => $discountAmount,
        ];
    }
}
