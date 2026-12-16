<?php

namespace App\Services;

use App\Core\Database;
use App\Models\AcRoom;
use App\Models\BoardingRoom;
use App\Models\NonAcRoom;

class RoomService
{
    private Database $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    public function all(string $keyword = '', string $type = '', string $status = '',
                        string $roomAudience = '', int $page = 1, int $perPage = 10): array
    {
        $where = [];
        $params = [];
        if ($keyword !== '') {
            $where[] = 'room_number LIKE :keyword';
            $params['keyword'] = '%' . $keyword . '%';
        }
        if ($type !== '') {
            $where[] = 'room_type = :type';
            $params['type'] = $type;
        }
        if ($status !== '') {
            $where[] = 'status = :status';
            $params['status'] = $status;
        }
        if ($roomAudience !== '') {
            if (!in_array($roomAudience, ['Keluarga', 'Mahasiswa'], true)) {
                throw new \InvalidArgumentException('Peruntukan kamar tidak valid.');
            }
            $where[] = 'room_audience = :room_audience';
            $params['room_audience'] = $roomAudience;
        }
        $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $count = $this->database->fetchOne('SELECT COUNT(*) AS total FROM rooms' . $sqlWhere, $params);
        $total = (int) $count['total'];
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $rows = $this->database->fetchAll(
            'SELECT * FROM rooms' . $sqlWhere . ' ORDER BY room_number ASC LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );
        $rooms = array_map(fn(array $row) => $this->hydrateRoom($row), $rows);

        return ['items' => $rooms, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public function find(int $id): ?BoardingRoom
    {
        $row = $this->database->fetchOne('SELECT * FROM rooms WHERE id = :id', ['id' => $id]);
        return $row ? $this->hydrateRoom($row) : null;
    }

    public function create(array $data): bool
    {
        if (!in_array($data['room_audience'] ?? null, ['Keluarga', 'Mahasiswa'], true)) {
            throw new \InvalidArgumentException('Peruntukan kamar tidak valid.');
        }

        $exists = $this->database->fetchOne(
            'SELECT id FROM rooms WHERE room_number = :room_number',
            ['room_number' => $data['room_number']]
        );
        if ($exists) throw new \InvalidArgumentException('Nomor kamar sudah digunakan.');

        return $this->database->execute(
            'INSERT INTO rooms (room_number, floor, room_type, room_audience, base_price, ac_brand,
             maintenance_fee, fan_included, ventilation_type, status)
             VALUES (:room_number, :floor, :room_type, :room_audience, :base_price, :ac_brand,
             :maintenance_fee, :fan_included, :ventilation_type, :status)',
            $data
        ) === 1;
    }

    public function update(int $id, array $data): bool
    {
        if (!in_array($data['room_audience'] ?? null, ['Keluarga', 'Mahasiswa'], true)) {
            throw new \InvalidArgumentException('Peruntukan kamar tidak valid.');
        }

        $exists = $this->database->fetchOne(
            'SELECT id FROM rooms WHERE room_number = :room_number AND id <> :id',
            ['room_number' => $data['room_number'], 'id' => $id]
        );
        if ($exists) throw new \InvalidArgumentException('Nomor kamar sudah digunakan.');

        $data['id'] = $id;
        return $this->database->execute(
            'UPDATE rooms SET room_number = :room_number, floor = :floor,
             room_type = :room_type, room_audience = :room_audience, base_price = :base_price, ac_brand = :ac_brand,
             maintenance_fee = :maintenance_fee, fan_included = :fan_included,
             ventilation_type = :ventilation_type, status = :status
             WHERE id = :id',
            $data
        ) >= 0;
    }

    public function delete(int $id): bool
    {
        $room = $this->find($id);
        if ($room && $room->getStatus() === 'Terisi') {
            throw new \InvalidArgumentException('Kamar terisi tidak dapat dihapus.');
        }
        return $this->database->execute('DELETE FROM rooms WHERE id = :id', ['id' => $id]) === 1;
    }

    private function hydrateRoom(array $row): BoardingRoom
    {
        if ($row['room_type'] === 'AC') {
            return new AcRoom(
                (int) $row['id'], $row['room_number'], (int) $row['floor'],
                (float) $row['base_price'], $row['status'],
                $row['ac_brand'] ?? 'AC', (float) ($row['maintenance_fee'] ?? 0),
                $row['room_audience'] ?? 'Mahasiswa'
            );
        }

        return new NonAcRoom(
            (int) $row['id'], $row['room_number'], (int) $row['floor'],
            (float) $row['base_price'], $row['status'],
            (bool) ($row['fan_included'] ?? 1), $row['ventilation_type'] ?? 'Jendela',
            $row['room_audience'] ?? 'Mahasiswa'
        );
    }
}
