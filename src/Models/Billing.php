<?php

namespace App\Models;

use App\Interfaces\MonthlyBillingInterface;

class Billing implements MonthlyBillingInterface
{
    private int $id;
    private int $tenantId;
    private int $roomId;
    private string $invoiceNumber;
    private int $billingMonth;
    private int $billingYear;
    private float $roomRate;
    private float $electricityTokenCost;
    private float $waterFee;
    private string $paymentStatus;
    private ?string $paymentDate;
    private ?Tenant $tenant = null;
    private ?BoardingRoom $room = null;

    public function __construct(int $id, int $tenantId, int $roomId,
                                string $invoiceNumber, int $billingMonth,
                                int $billingYear, float $roomRate,
                                float $electricityTokenCost = 0,
                                float $waterFee = 0,
                                string $paymentStatus = 'Belum Lunas',
                                ?string $paymentDate = null)
    {
        $this->setId($id);
        $this->setTenantId($tenantId);
        $this->setRoomId($roomId);
        $this->setInvoiceNumber($invoiceNumber);
        $this->setBillingMonth($billingMonth);
        $this->setBillingYear($billingYear);
        $this->setRoomRate($roomRate);
        $this->setElectricityTokenCost($electricityTokenCost);
        $this->setWaterFee($waterFee);
        $this->setPaymentStatus($paymentStatus);
        $this->paymentDate = $paymentDate;
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getTenantId(): int { return $this->tenantId; }
    public function setTenantId(int $tenantId): void { $this->tenantId = $tenantId; }
    public function getRoomId(): int { return $this->roomId; }
    public function setRoomId(int $roomId): void { $this->roomId = $roomId; }
    public function getInvoiceNumber(): string { return $this->invoiceNumber; }
    public function setInvoiceNumber(string $invoiceNumber): void
    {
        if (trim($invoiceNumber) === '') throw new \InvalidArgumentException('Nomor invoice tidak boleh kosong.');
        $this->invoiceNumber = trim($invoiceNumber);
    }
    public function getBillingMonth(): int { return $this->billingMonth; }
    public function setBillingMonth(int $month): void
    {
        if ($month < 1 || $month > 12) throw new \InvalidArgumentException('Bulan tidak valid.');
        $this->billingMonth = $month;
    }
    public function getBillingYear(): int { return $this->billingYear; }
    public function setBillingYear(int $year): void
    {
        if ($year < 2000) throw new \InvalidArgumentException('Tahun tidak valid.');
        $this->billingYear = $year;
    }
    public function getRoomRate(): float { return $this->roomRate; }
    public function setRoomRate(float $roomRate): void
    {
        if ($roomRate < 0) throw new \InvalidArgumentException('Tarif kamar tidak boleh negatif.');
        $this->roomRate = $roomRate;
    }
    public function getElectricityTokenCost(): float { return $this->electricityTokenCost; }
    public function setElectricityTokenCost(float $value): void
    {
        if ($value < 0) throw new \InvalidArgumentException('Biaya token listrik tidak boleh negatif.');
        $this->electricityTokenCost = $value;
    }
    public function getWaterFee(): float { return $this->waterFee; }
    public function setWaterFee(float $value): void
    {
        if ($value < 0) throw new \InvalidArgumentException('Iuran air tidak boleh negatif.');
        $this->waterFee = $value;
    }
    public function getPaymentStatus(): string { return $this->paymentStatus; }
    public function setPaymentStatus(string $status): void
    {
        if (!in_array($status, ['Belum Lunas', 'Lunas'], true)) throw new \InvalidArgumentException('Status tagihan tidak valid.');
        $this->paymentStatus = $status;
    }
    public function getPaymentDate(): ?string { return $this->paymentDate; }

    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $tenant): void { $this->tenant = $tenant; }
    public function getRoom(): ?BoardingRoom { return $this->room; }
    public function setRoom(?BoardingRoom $room): void { $this->room = $room; }

    public function calculateTotalBill(): float
    {
        return $this->roomRate + $this->electricityTokenCost + $this->waterFee;
    }

    public function generateInvoiceNumber(): string
    {
        if ($this->invoiceNumber === '') {
            $this->invoiceNumber = 'INV-' . date('Ymd') . '-' . str_pad((string) $this->roomId, 4, '0', STR_PAD_LEFT);
        }
        return $this->invoiceNumber;
    }

    public function markAsPaid(): bool
    {
        $this->paymentStatus = 'Lunas';
        $this->paymentDate = date('Y-m-d');
        return true;
    }
}
