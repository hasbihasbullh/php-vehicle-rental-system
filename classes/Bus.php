<?php

require_once __DIR__ . '/Vehicle.php';

class Bus extends Vehicle
{
    public const DRIVER_FEE = 350000; // per day, mandatory for buses

    public function getTypeKey(): string
    {
        return 'bus';
    }

    public function getIcon(): string
    {
        return 'bus';
    }

    public function getDescription(): string
    {
        return parent::getDescription() . ' ' . __('vehicle.desc.bus_extra');
    }

    // Full override: bus rental requirements differ completely
    public function getTerms(): string
    {
        return __('vehicle.terms.bus_full');
    }

    public function getRuleSummary(): string
    {
        return __('vehicle.rule.bus');
    }

    // Extending parent method: base cost + mandatory daily driver fee
    public function calculateCost(int $days): int
    {
        return parent::calculateCost($days) + (self::DRIVER_FEE * $days);
    }

    // Extending parent method: base late fee (50%/day) + daily driver fee
    public function calculateLateFee(int $lateDays): int
    {
        return parent::calculateLateFee($lateDays) + (self::DRIVER_FEE * $lateDays);
    }
}
