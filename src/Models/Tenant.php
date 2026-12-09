<?php

namespace App\Models;

class Tenant
{
    private int $id;
    private string $name;
    private string $nik;
    private string $phone;
    private string $checkInDate;
    private string $status;
    private ?int $roomId;

    public function __construct(int $id, string $name, string $nik,
                                string $phone, string $checkInDate,
                                string $status = 'Aktif', ?int $roomId = null)
    {
        $this->setId($id);
        $this->setName($name);
        $this->setNik($nik);
        $this->setPhone($phone);
        $this->setCheckInDate($checkInDate);
        $this->setStatus($status);
        $this->roomId = $roomId;
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): void
    {
        if (trim($name) === '') throw new \InvalidArgumentException('Nama tidak boleh kosong.');
        $this->name = trim($name);
    }

    public function getNik(): string { return $this->nik; }
    public function setNik(string $nik): void
    {
        if (!preg_match('/^[0-9]{16}$/', trim($nik))) {
            throw new \InvalidArgumentException('NIK harus 16 digit angka.');
        }
        $this->nik = trim($nik);
    }

    public function getPhone(): string { return $this->phone; }
    public function setPhone(string $phone): void
    {
        if (trim($phone) === '') throw new \InvalidArgumentException('Nomor HP tidak boleh kosong.');
        $this->phone = trim($phone);
    }

    public function getCheckInDate(): string { return $this->checkInDate; }
    public function setCheckInDate(string $checkInDate): void
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkInDate)) {
            throw new \InvalidArgumentException('Tanggal masuk tidak valid.');
        }
        $this->checkInDate = $checkInDate;
    }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void
    {
        if (!in_array($status, ['Aktif', 'Tidak Aktif'], true)) {
            throw new \InvalidArgumentException('Status penghuni tidak valid.');
        }
        $this->status = $status;
    }

    public function getRoomId(): ?int { return $this->roomId; }
    public function setRoomId(?int $roomId): void { $this->roomId = $roomId; }
}
