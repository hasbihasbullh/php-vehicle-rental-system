<?php

require_once __DIR__ . '/Vehicle.php';

class Motorcycle extends Vehicle
{
    public const MIN_DISCOUNT_DAYS = 3;
    public const DISCOUNT_RATE = 0.15; // 15%

    public function getTypeKey(): string
    {
        return 'motorcycle';
    }

    public function getIcon(): string
    {
        return 'bike';
    }

    public function getTerms(): string
    {
        return parent::getTerms() . ', ' . __('vehicle.terms.motorcycle_extra');
    }

    public function getRuleSummary(): string
    {
        return __('vehicle.rule.motorcycle');
    }

    // Full override: 15% discount when renting >= 3 days
    public function calculateCost(int $days): int
    {
        $total = $this->dailyRate * $days;

        if ($days >= self::MIN_DISCOUNT_DAYS) {
            $total = (int) round($total * (1 - self::DISCOUNT_RATE));
        }

        return $total;
    }

    // Full override: motorcycle late fee is 100% of daily rate per late day
    public function calculateLateFee(int $lateDays): int
    {
        return $this->dailyRate * $lateDays;
    }
}
