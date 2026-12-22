<?php

require_once __DIR__ . '/Vehicle.php';

class Car extends Vehicle
{
    public const MIN_DISCOUNT_DAYS = 7;
    public const DISCOUNT_RATE = 0.10; // 10%

    public function getTypeKey(): string
    {
        return 'car';
    }

    public function getIcon(): string
    {
        return 'car';
    }

    // Extending parent method: base terms + car-specific terms
    public function getTerms(): string
    {
        return parent::getTerms() . ', ' . __('vehicle.terms.car_extra');
    }

    public function getRuleSummary(): string
    {
        return __('vehicle.rule.car');
    }

    // Extending parent method: apply 10% discount when renting >= 7 days
    public function calculateCost(int $days): int
    {
        $total = parent::calculateCost($days);

        if ($days >= self::MIN_DISCOUNT_DAYS) {
            $total = (int) round($total * (1 - self::DISCOUNT_RATE));
        }

        return $total;
    }

    // calculateLateFee() is NOT overridden: inherits Vehicle's 50%/day rule
}
