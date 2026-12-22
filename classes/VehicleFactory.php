<?php

require_once __DIR__ . '/Vehicle.php';
require_once __DIR__ . '/Car.php';
require_once __DIR__ . '/Motorcycle.php';
require_once __DIR__ . '/Bus.php';

class VehicleFactory
{
    // Converts a database row into the appropriate polymorphic Vehicle object
    public static function create(array $row): Vehicle
    {
        return match (strtolower((string) ($row['type'] ?? ''))) {
            'car' => new Car($row),
            'motorcycle' => new Motorcycle($row),
            'bus' => new Bus($row),
            default => new Vehicle($row),
        };
    }
}
