<?php

namespace App\Models;

class NonAcRoom extends BoardingRoom
{
    private bool $fanIncluded;
    private string $ventilationType;

    public function __construct(int $id, string $roomNumber, int $floor,
                                float $basePrice, string $status,
                                bool $fanIncluded = true, string $ventilationType = 'Jendela',
                                string $roomAudience = 'Mahasiswa')
    {
        parent::__construct($id, $roomNumber, $floor, $basePrice, $status, $roomAudience);
        $this->setFanIncluded($fanIncluded);
        $this->setVentilationType($ventilationType);
    }

    public function isFanIncluded(): bool { return $this->fanIncluded; }
    public function setFanIncluded(bool $fanIncluded): void { $this->fanIncluded = $fanIncluded; }

    public function getVentilationType(): string { return $this->ventilationType; }
    public function setVentilationType(string $ventilationType): void
    {
        $this->ventilationType = trim($ventilationType) !== ''
            ? trim($ventilationType)
            : 'Jendela';
    }

    public function calculateMonthlyRate(): float
    {
        return $this->basePrice;
    }

    public function getRoomFacilities(): array
    {
        $facilities = ['Ventilasi ' . $this->ventilationType, 'Kamar mandi luar'];
        if ($this->fanIncluded) {
            $facilities[] = 'Kipas angin';
        }
        return $facilities;
    }
}
