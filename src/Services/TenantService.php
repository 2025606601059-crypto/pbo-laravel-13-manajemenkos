<?php

namespace App\Services;

use App\Core\Database;
use App\Models\Tenant;

class TenantService
{
    private Database $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    public function all(string $keyword = '', int $page = 1, int $perPage = 10): array
    {
        $params = [];
        $where = '';
        if ($keyword !== '') {
            $where = ' WHERE t.name LIKE :keyword OR t.nik LIKE :keyword OR r.room_number LIKE :keyword';
            $params['keyword'] = '%' . $keyword . '%';
        }

        $count = $this->database->fetchOne(
            'SELECT COUNT(*) AS total FROM tenants t LEFT JOIN rooms r ON r.id = t.room_id' . $where,
            $params
        );
        $total = (int) $count['total'];
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;
        $rows = $this->database->fetchAll(
            'SELECT t.*, r.room_number FROM tenants t LEFT JOIN rooms r ON r.id = t.room_id'
            . $where . ' ORDER BY t.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );

        return ['items' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public function find(int $id): ?Tenant
    {
        $row = $this->database->fetchOne('SELECT * FROM tenants WHERE id = :id', ['id' => $id]);
        if (!$row) return null;
        return new Tenant(
            (int) $row['id'], $row['name'], $row['nik'], $row['phone'],
            $row['check_in_date'], $row['status'], $row['room_id'] ? (int) $row['room_id'] : null
        );
    }

    public function create(array $data): bool
    {
        $nikExists = $this->database->fetchOne(
            'SELECT id FROM tenants WHERE nik = :nik',
            ['nik' => $data['nik']]
        );
        if ($nikExists) throw new \InvalidArgumentException('NIK sudah terdaftar.');

        $this->database->beginTransaction();
        try {
            $ok = $this->database->execute(
                'INSERT INTO tenants (name, nik, phone, check_in_date, status, room_id)
                 VALUES (:name, :nik, :phone, :check_in_date, :status, :room_id)',
                $data
            ) === 1;

            if ($ok && $data['room_id'] !== null) {
                $this->database->execute(
                    'UPDATE rooms SET status = \'Terisi\' WHERE id = :room_id',
                    ['room_id' => $data['room_id']]
                );
            }
            $this->database->commit();
            return $ok;
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    public function update(int $id, array $data): bool
    {
        $nikExists = $this->database->fetchOne(
            'SELECT id FROM tenants WHERE nik = :nik AND id <> :id',
            ['nik' => $data['nik'], 'id' => $id]
        );
        if ($nikExists) throw new \InvalidArgumentException('NIK sudah terdaftar.');

        $data['id'] = $id;
        return $this->database->execute(
            'UPDATE tenants SET name = :name, nik = :nik, phone = :phone,
             check_in_date = :check_in_date, status = :status, room_id = :room_id
             WHERE id = :id',
            $data
        ) >= 0;
    }

    public function delete(int $id): bool
    {
        $tenant = $this->database->fetchOne('SELECT room_id FROM tenants WHERE id = :id', ['id' => $id]);
        if (!$tenant) return false;

        $this->database->beginTransaction();
        try {
            if ($tenant['room_id']) {
                $this->database->execute(
                    'UPDATE rooms SET status = \'Tersedia\' WHERE id = :room_id',
                    ['room_id' => $tenant['room_id']]
                );
            }
            $ok = $this->database->execute('DELETE FROM tenants WHERE id = :id', ['id' => $id]) === 1;
            $this->database->commit();
            return $ok;
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    public function checkOut(int $tenantId): bool
    {
        $tenant = $this->database->fetchOne(
            'SELECT room_id FROM tenants WHERE id = :id',
            ['id' => $tenantId]
        );
        if (!$tenant) throw new \InvalidArgumentException('Penghuni tidak ditemukan.');

        $this->database->beginTransaction();
        try {
            if ($tenant['room_id']) {
                $this->database->execute(
                    'UPDATE rooms SET status = \'Tersedia\' WHERE id = :room_id',
                    ['room_id' => $tenant['room_id']]
                );
            }
            $this->database->execute(
                'UPDATE tenants SET status = \'Tidak Aktif\', room_id = NULL WHERE id = :id',
                ['id' => $tenantId]
            );
            $this->database->commit();
            return true;
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    public function availableRooms(): array
    {
        return $this->database->fetchAll(
            'SELECT id, room_number FROM rooms WHERE status = \'Tersedia\' ORDER BY room_number'
        );
    }
}
