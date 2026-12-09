<?php

namespace App\Interfaces;

interface MonthlyBillingInterface
{
    public function calculateTotalBill(): float;

    public function generateInvoiceNumber(): string;

    public function markAsPaid(): bool;
}
