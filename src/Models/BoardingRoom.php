<?php

namespace App\Models;

abstract class BoardingRoom
{
    protected int $id;
    protected string $roomNumber;
    protected int $floor;
    protected float $basePrice;
    protected string $status;
    protected string $roomAudience;
    protected ?Tenant $tenant = null;

    public function __construct(int $id, string $roomNumber, int $floor,
                                float $basePrice, string $status = 'Tersedia',
                                string $roomAudience = 'Mahasiswa')
    {
        $this->setId($id);
        $this->setRoomNumber($roomNumber);
        $this->setFloor($floor);
        $this->setBasePrice($basePrice);
        $this->setStatus($status);
        $this->setRoomAudience($roomAudience);
    }

    abstract public function calculateMonthlyRate(): float;
    abstract public function getRoomFacilities(): array;

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getRoomNumber(): string { return $this->roomNumber; }
    public function setRoomNumber(string $roomNumber): void
    {
        if (trim($roomNumber) === '') {
            throw new \InvalidArgumentException('Nomor kamar tidak boleh kosong.');
        }
        $this->roomNumber = trim($roomNumber);
    }

    public function getFloor(): int { return $this->floor; }
    public function setFloor(int $floor): void
    {
        if ($floor < 1) {
            throw new \InvalidArgumentException('Lantai harus bernilai positif.');
        }
        $this->floor = $floor;
    }

    public function getBasePrice(): float { return $this->basePrice; }
    public function setBasePrice(float $basePrice): void
    {
        if ($basePrice < 0) {
            throw new \InvalidArgumentException('Harga sewa tidak boleh negatif.');
        }
        $this->basePrice = $basePrice;
    }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void
    {
        if (!in_array($status, ['Tersedia', 'Terisi'], true)) {
            throw new \InvalidArgumentException('Status kamar tidak valid.');
        }
        $this->status = $status;
    }

    public function getRoomAudience(): string { return $this->roomAudience; }
    public function setRoomAudience(string $roomAudience): void
    {
        if (!in_array($roomAudience, ['Keluarga', 'Mahasiswa'], true)) {
            throw new \InvalidArgumentException('Peruntukan kamar tidak valid.');
        }
        $this->roomAudience = $roomAudience;
    }

    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
        $this->status = $tenant === null ? 'Tersedia' : 'Terisi';
    }
}
