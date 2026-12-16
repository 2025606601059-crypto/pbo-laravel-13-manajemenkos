<?php

namespace App\Models;

class AcRoom extends BoardingRoom
{
    private string $acBrand;
    private float $maintenanceFee;

    public function __construct(int $id, string $roomNumber, int $floor,
                                float $basePrice, string $status,
                                string $acBrand = 'AC', float $maintenanceFee = 0,
                                string $roomAudience = 'Mahasiswa')
    {
        parent::__construct($id, $roomNumber, $floor, $basePrice, $status, $roomAudience);
        $this->setAcBrand($acBrand);
        $this->setMaintenanceFee($maintenanceFee);
    }

    public function getAcBrand(): string { return $this->acBrand; }
    public function setAcBrand(string $acBrand): void
    {
        $this->acBrand = trim($acBrand) !== '' ? trim($acBrand) : 'AC';
    }

    public function getMaintenanceFee(): float { return $this->maintenanceFee; }
    public function setMaintenanceFee(float $maintenanceFee): void
    {
        if ($maintenanceFee < 0) {
            throw new \InvalidArgumentException('Biaya perawatan AC tidak boleh negatif.');
        }
        $this->maintenanceFee = $maintenanceFee;
    }

    public function calculateMonthlyRate(): float
    {
        return $this->basePrice + $this->maintenanceFee;
    }

    public function getRoomFacilities(): array
    {
        return ['AC ' . $this->acBrand, 'Kamar mandi dalam', 'Wi-Fi'];
    }
}
