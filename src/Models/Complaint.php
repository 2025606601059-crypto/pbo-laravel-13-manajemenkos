<?php

namespace App\Models;

class Complaint
{
    private int $id;
    private int $tenantId;
    private int $roomId;
    private string $description;
    private string $priority;
    private string $status;
    private ?Tenant $tenant = null;
    private ?BoardingRoom $room = null;

    public function __construct(int $id, int $tenantId, int $roomId,
                                string $description, string $priority = 'Sedang',
                                string $status = 'Pending')
    {
        $this->setId($id);
        $this->setTenantId($tenantId);
        $this->setRoomId($roomId);
        $this->setDescription($description);
        $this->setPriority($priority);
        $this->setStatus($status);
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getTenantId(): int { return $this->tenantId; }
    public function setTenantId(int $tenantId): void { $this->tenantId = $tenantId; }
    public function getRoomId(): int { return $this->roomId; }
    public function setRoomId(int $roomId): void { $this->roomId = $roomId; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void
    {
        if (trim($description) === '') throw new \InvalidArgumentException('Deskripsi komplain tidak boleh kosong.');
        $this->description = trim($description);
    }
    public function getPriority(): string { return $this->priority; }
    public function setPriority(string $priority): void
    {
        if (!in_array($priority, ['Rendah', 'Sedang', 'Tinggi'], true)) throw new \InvalidArgumentException('Prioritas tidak valid.');
        $this->priority = $priority;
    }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void
    {
        if (!in_array($status, ['Pending', 'Diproses', 'Selesai'], true)) throw new \InvalidArgumentException('Status komplain tidak valid.');
        $this->status = $status;
    }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $tenant): void { $this->tenant = $tenant; }
    public function getRoom(): ?BoardingRoom { return $this->room; }
    public function setRoom(?BoardingRoom $room): void { $this->room = $room; }
}
