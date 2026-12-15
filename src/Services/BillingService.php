<?php

namespace App\Services;

use App\Core\Database;
use App\Models\AcRoom;
use App\Models\Billing;
use App\Models\NonAcRoom;
use DateTimeImmutable;

class BillingService
{
    private Database $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    public function all(string $keyword = '', string $month = '',
                        string $year = '', string $status = '',
                        int $page = 1, int $perPage = 10): array
    {
        $where = [];
        $params = [];
        if ($keyword !== '') {
            $where[] = '(t.name LIKE :keyword OR r.room_number LIKE :keyword OR b.invoice_number LIKE :keyword)';
            $params['keyword'] = '%' . $keyword . '%';
        }
        if ($month !== '') {
            $where[] = 'b.billing_month = :month';
            $params['month'] = (int) $month;
        }
        if ($year !== '') {
            $where[] = 'b.billing_year = :year';
            $params['year'] = (int) $year;
        }
        if ($status !== '') {
            $where[] = 'b.payment_status = :status';
            $params['status'] = $status;
        }
        $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $count = $this->database->fetchOne(
            'SELECT COUNT(*) AS total FROM billings b
             JOIN tenants t ON t.id = b.tenant_id JOIN rooms r ON r.id = b.room_id' . $sqlWhere,
            $params
        );
        $total = (int) $count['total'];
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $rows = $this->database->fetchAll(
            'SELECT b.*, t.name AS tenant_name, r.room_number, r.room_type
             FROM billings b JOIN tenants t ON t.id = b.tenant_id
             JOIN rooms r ON r.id = b.room_id' . $sqlWhere
            . ' ORDER BY b.billing_year DESC, b.billing_month DESC, b.id DESC'
            . ' LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );
        return ['items' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public function find(int $id): ?array
    {
        return $this->database->fetchOne(
            'SELECT b.*, t.name AS tenant_name, t.nik, r.room_number, r.room_type
             FROM billings b JOIN tenants t ON t.id = b.tenant_id
             JOIN rooms r ON r.id = b.room_id WHERE b.id = :id',
            ['id' => $id]
        ) ?: null;
    }

    public function dueReminders(int $daysAhead = 7): array
    {
        if ($daysAhead < 0) {
            throw new \InvalidArgumentException('Rentang pengingat tidak boleh negatif.');
        }

        $today = new DateTimeImmutable('today');
        return $this->database->fetchAll(
            'SELECT b.id, b.invoice_number, b.due_date, b.total_bill,
             t.name AS tenant_name, r.room_number,
             DATEDIFF(b.due_date, :today) AS days_until_due
             FROM billings b
             JOIN tenants t ON t.id = b.tenant_id
             JOIN rooms r ON r.id = b.room_id
             WHERE b.payment_status = \'Belum Lunas\'
             AND b.due_date <= :reminder_end
             ORDER BY b.due_date ASC, r.room_number ASC',
            [
                'today' => $today->format('Y-m-d'),
                'reminder_end' => $today->modify('+' . $daysAhead . ' days')->format('Y-m-d'),
            ]
        );
    }

    public function activeTenants(): array
    {
        return $this->database->fetchAll(
            'SELECT t.id, t.name, r.id AS room_id, r.room_number, r.room_type,
             r.base_price, r.ac_brand, r.maintenance_fee, r.fan_included,
             r.ventilation_type
             FROM tenants t JOIN rooms r ON r.id = t.room_id
             WHERE t.status = \'Aktif\' ORDER BY r.room_number'
        );
    }

    public function create(array $data): bool
    {
        $month = (int) $data['billing_month'];
        $year = (int) $data['billing_year'];
        $tenantId = (int) $data['tenant_id'];
        $dueDate = (string) ($data['due_date'] ?? '');
        $parsedDueDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
        if (!$parsedDueDate || $parsedDueDate->format('Y-m-d') !== $dueDate) {
            throw new \InvalidArgumentException('Tanggal jatuh tempo tidak valid.');
        }

        $exists = $this->database->fetchOne(
            'SELECT id FROM billings WHERE tenant_id = :tenant_id
             AND billing_month = :month AND billing_year = :year',
            ['tenant_id' => $tenantId, 'month' => $month, 'year' => $year]
        );
        if ($exists) throw new \InvalidArgumentException('Tagihan bulan tersebut sudah ada.');

        $tenantRoom = $this->database->fetchOne(
            'SELECT t.room_id, r.* FROM tenants t
             JOIN rooms r ON r.id = t.room_id
             WHERE t.id = :tenant_id AND t.status = \'Aktif\'',
            ['tenant_id' => $tenantId]
        );
        if (!$tenantRoom) throw new \InvalidArgumentException('Penghuni atau kamar tidak aktif.');

        $room = $tenantRoom['room_type'] === 'AC'
            ? new AcRoom(
                (int) $tenantRoom['room_id'], $tenantRoom['room_number'],
                (int) $tenantRoom['floor'], (float) $tenantRoom['base_price'],
                $tenantRoom['status'], $tenantRoom['ac_brand'],
                (float) $tenantRoom['maintenance_fee']
            )
            : new NonAcRoom(
                (int) $tenantRoom['room_id'], $tenantRoom['room_number'],
                (int) $tenantRoom['floor'], (float) $tenantRoom['base_price'],
                $tenantRoom['status'], (bool) $tenantRoom['fan_included'],
                $tenantRoom['ventilation_type']
            );

        $roomRate = $room->calculateMonthlyRate();
        $invoiceNumber = 'INV-' . $year . str_pad((string) $month, 2, '0', STR_PAD_LEFT)
            . '-' . str_pad((string) $tenantRoom['room_id'], 4, '0', STR_PAD_LEFT);

        $billing = new Billing(
            0, $tenantId, (int) $tenantRoom['room_id'], $invoiceNumber,
            $month, $year, $roomRate,
            (float) $data['electricity_token_cost'],
            (float) $data['water_fee']
        );

        $billingId = $this->database->prepare(
            'INSERT INTO billings (tenant_id, room_id, invoice_number, billing_month,
             billing_year, due_date, room_rate, electricity_token_cost, water_fee,
             total_bill, payment_status)
             VALUES (:tenant_id, :room_id, :invoice_number, :billing_month,
             :billing_year, :due_date, :room_rate, :electricity_token_cost, :water_fee,
             :total_bill, \'Belum Lunas\')'
        );
        $billingId->execute([
            'tenant_id' => $tenantId,
            'room_id' => $tenantRoom['room_id'],
            'invoice_number' => $billing->generateInvoiceNumber(),
            'billing_month' => $month,
            'billing_year' => $year,
            'due_date' => $dueDate,
            'room_rate' => $billing->getRoomRate(),
            'electricity_token_cost' => $billing->getElectricityTokenCost(),
            'water_fee' => $billing->getWaterFee(),
            'total_bill' => $billing->calculateTotalBill(),
        ]);
        return $billingId->rowCount() === 1;
    }

    public function markPaid(int $id): bool
    {
        $row = $this->database->fetchOne(
            'SELECT * FROM billings WHERE id = :id',
            ['id' => $id]
        );
        if (!$row) return false;

        $billing = new Billing(
            (int) $row['id'], (int) $row['tenant_id'], (int) $row['room_id'],
            $row['invoice_number'], (int) $row['billing_month'],
            (int) $row['billing_year'], (float) $row['room_rate'],
            (float) $row['electricity_token_cost'], (float) $row['water_fee'],
            $row['payment_status'], $row['payment_date']
        );
        $billing->markAsPaid();

        return $this->database->execute(
            'UPDATE billings SET payment_status = :status,
             payment_date = :payment_date WHERE id = :id',
            [
                'status' => $billing->getPaymentStatus(),
                'payment_date' => $billing->getPaymentDate(),
                'id' => $id,
            ]
        ) === 1;
    }

    public function report(int $month, int $year): array
    {
        $summary = $this->database->fetchOne(
            'SELECT COALESCE(SUM(room_rate),0) AS room_income,
             COALESCE(SUM(electricity_token_cost),0) AS electricity,
             COALESCE(SUM(water_fee),0) AS water,
             COALESCE(SUM(total_bill),0) AS total_bill,
             COALESCE(SUM(CASE WHEN payment_status = \'Lunas\' THEN total_bill ELSE 0 END),0) AS paid,
             COALESCE(SUM(CASE WHEN payment_status = \'Belum Lunas\' THEN total_bill ELSE 0 END),0) AS unpaid,
             SUM(CASE WHEN payment_status = \'Lunas\' THEN 1 ELSE 0 END) AS paid_count,
             SUM(CASE WHEN payment_status = \'Belum Lunas\' THEN 1 ELSE 0 END) AS unpaid_count
             FROM billings WHERE billing_month = :month AND billing_year = :year',
            ['month' => $month, 'year' => $year]
        );
        $list = $this->database->fetchAll(
            'SELECT b.*, t.name AS tenant_name, r.room_number
             FROM billings b JOIN tenants t ON t.id = b.tenant_id
             JOIN rooms r ON r.id = b.room_id
             WHERE b.billing_month = :month AND b.billing_year = :year
             ORDER BY r.room_number',
            ['month' => $month, 'year' => $year]
        );
        $roomStats = $this->database->fetchOne(
            'SELECT COUNT(*) AS total_rooms,
             SUM(CASE WHEN status = \'Terisi\' THEN 1 ELSE 0 END) AS occupied
             FROM rooms'
        );
        $summary['occupancy'] = $roomStats['total_rooms'] > 0
            ? round(((int) $roomStats['occupied'] / (int) $roomStats['total_rooms']) * 100, 2)
            : 0;
        $summary['total_rooms'] = (int) $roomStats['total_rooms'];
        $summary['occupied'] = (int) $roomStats['occupied'];
        return ['summary' => $summary, 'list' => $list];
    }
}
