<?php

class Vehicle
{
    // protected: accessible by this base class and all child classes
    protected int $id;
    protected string $code;
    protected string $name;
    protected string $type;
    protected string $licensePlate;
    protected int $year;
    protected int $dailyRate;
    protected int $capacity;
    protected string $status;
    protected string $notes;
    protected array $images = [];

    public function __construct(array $row)
    {
        $this->id = (int) $row['id'];
        $this->code = (string) $row['code'];
        $this->name = (string) $row['name'];
        $this->type = (string) ($row['type'] ?? 'vehicle');
        $this->licensePlate = (string) $row['license_plate'];
        $this->year = (int) $row['year'];
        $this->dailyRate = (int) $row['daily_rate'];
        $this->capacity = (int) $row['capacity'];
        $this->status = (string) ($row['status'] ?? 'available');
        $this->notes = (string) ($row['notes'] ?? '');
    }

    // ---------- Getters ----------
    public function getId(): int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function getName(): string { return $this->name; }
    public function getType(): string { return $this->type; }
    public function getLicensePlate(): string { return $this->licensePlate; }
    public function getYear(): int { return $this->year; }
    public function getDailyRate(): int { return $this->dailyRate; }
    public function getCapacity(): int { return $this->capacity; }
    public function getStatus(): string { return $this->status; }
    public function getNotes(): string { return $this->notes; }

    // ---------- Multi-Image Gallery ----------
    public function setImages(array $images): void
    {
        $this->images = $images;
    }

    public function getImages(): array
    {
        return $this->images;
    }

    public function getImageCount(): int
    {
        return count($this->images);
    }

    public function getPrimaryImage(): ?array
    {
        foreach ($this->images as $img) {
            if (!empty($img['is_primary'])) {
                return $img;
            }
        }

        return $this->images[0] ?? null;
    }

    public function getPrimaryImagePath(): ?string
    {
        $primary = $this->getPrimaryImage();
        return $primary ? (string) $primary['image_path'] : null;
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }

    public function isRented(): bool
    {
        return $this->status === 'rented';
    }

    public function isUnderMaintenance(): bool
    {
        return $this->status === 'maintenance';
    }

    // ---------- Polymorphic methods (overridden by child classes) ----------
    public function getTypeKey(): string
    {
        return 'vehicle';
    }

    public function getTypeLabel(): string
    {
        return __('vehicle.type.' . $this->getTypeKey());
    }

    public function getClassName(): string
    {
        return static::class;
    }

    public function getIcon(): string
    {
        return 'truck';
    }

    public function getDescription(): string
    {
        return __('vehicle.desc.base', [
            'name' => $this->name,
            'plate' => $this->licensePlate,
            'year' => $this->year,
            'capacity' => $this->capacity,
        ]);
    }

    public function getTerms(): string
    {
        return __('vehicle.terms.base');
    }

    public function getRuleSummary(): string
    {
        return __('vehicle.rule.base');
    }

    public function calculateBaseCost(int $days): int
    {
        return $this->dailyRate * $days;
    }

    // Parent pricing rule: daily rate multiplied by number of days
    public function calculateCost(int $days): int
    {
        return $this->calculateBaseCost($days);
    }

    public function calculateAdjustment(int $days): int
    {
        return $this->calculateCost($days) - $this->calculateBaseCost($days);
    }

    // Parent late fee rule: 50% of daily rate per late day
    public function calculateLateFee(int $lateDays): int
    {
        return (int) round($this->dailyRate * 0.5 * $lateDays);
    }
}
