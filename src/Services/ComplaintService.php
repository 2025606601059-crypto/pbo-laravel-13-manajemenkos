<?php

namespace App\Services;

use App\Core\Database;
use App\Models\Complaint;

class ComplaintService
{
    private Database $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    public function all(string $keyword = '', string $status = '',
                        int $page = 1, int $perPage = 10): array
    {
        $where = [];
        $params = [];
        if ($keyword !== '') {
            $where[] = '(t.name LIKE :keyword OR r.room_number LIKE :keyword)';
            $params['keyword'] = '%' . $keyword . '%';
        }
        if ($status !== '') {
            $where[] = 'c.status = :status';
            $params['status'] = $status;
        }
        $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $count = $this->database->fetchOne(
            'SELECT COUNT(*) AS total FROM complaints c
             JOIN tenants t ON t.id = c.tenant_id JOIN rooms r ON r.id = c.room_id' . $sqlWhere,
            $params
        );
        $total = (int) $count['total'];
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;
        $rows = $this->database->fetchAll(
            'SELECT c.*, t.name AS tenant_name, r.room_number
             FROM complaints c JOIN tenants t ON t.id = c.tenant_id
             JOIN rooms r ON r.id = c.room_id' . $sqlWhere
            . ' ORDER BY c.created_at DESC LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );
        return ['items' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public function create(array $data): bool
    {
        $complaint = new Complaint(
            0, (int) $data['tenant_id'], (int) $data['room_id'],
            $data['description'], $data['priority'], 'Pending'
        );
        return $this->database->execute(
            'INSERT INTO complaints (tenant_id, room_id, description, priority, status)
             VALUES (:tenant_id, :room_id, :description, :priority, :status)',
            [
                'tenant_id' => $complaint->getTenantId(),
                'room_id' => $complaint->getRoomId(),
                'description' => $complaint->getDescription(),
                'priority' => $complaint->getPriority(),
                'status' => $complaint->getStatus(),
            ]
        ) === 1;
    }

    public function updateStatus(int $id, string $status): bool
    {
        $complaint = new Complaint(0, 1, 1, 'Validasi status', 'Sedang', 'Pending');
        $complaint->setStatus($status);
        return $this->database->execute(
            'UPDATE complaints SET status = :status WHERE id = :id',
            ['status' => $complaint->getStatus(), 'id' => $id]
        ) === 1;
    }

    public function delete(int $id): bool
    {
        return $this->database->execute(
            'DELETE FROM complaints WHERE id = :id',
            ['id' => $id]
        ) === 1;
    }
}
