<?php
declare(strict_types=1);
namespace App\Repositories\Implementations;

use App\Models\Room;
use App\Repositories\Interfaces\RoomRepositoryInterface;

final class PdoRoomRepository extends PdoRepository implements RoomRepositoryInterface
{
    public function find(int $id): ?array
    {
        return $this->one('SELECT r.*, h.name AS hotel_name, h.name_ar AS hotel_name_ar FROM rooms r JOIN hotels h ON h.id = r.hotel_id WHERE r.id = ?', [$id]);
    }

    public function findModel(int $id): ?Room
    {
        $r = $this->one('SELECT * FROM rooms WHERE id = ?', [$id]);
        return $r ? Room::fromRow($r) : null;
    }

    public function lockForUpdate(int $id): ?Room
    {
        $r = $this->one('SELECT * FROM rooms WHERE id = ? FOR UPDATE', [$id]);
        return $r ? Room::fromRow($r) : null;
    }

    public function forHotel(int $hotelId, bool $onlyActive): array
    {
        return $this->all('SELECT * FROM rooms WHERE hotel_id = ?' . ($onlyActive ? ' AND is_active = 1' : '') . ' ORDER BY price_per_night, id', [$hotelId]);
    }

    public function forHotels(array $hotelIds): array
    {
        if (!$hotelIds) {
            return [];
        }
        $in = implode(',', array_fill(0, count($hotelIds), '?'));
        return $this->all("SELECT * FROM rooms WHERE hotel_id IN ($in) AND is_active = 1 ORDER BY price_per_night", array_values($hotelIds));
    }

    public function create(array $d): int
    {
        $this->exec('INSERT INTO rooms (hotel_id, name, name_ar, description, description_ar, bed_type, capacity, price_per_night, quantity, is_active)
            VALUES (?,?,?,?,?,?,?,?,?,1)', [$d['hotel_id'], $d['name'], $d['name_ar'] ?: null, $d['description'], $d['description_ar'] ?: null,
            $d['bed_type'], $d['capacity'], $d['price_per_night'], $d['quantity']]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        [$set, $p] = $this->setClause($data, ['name', 'name_ar', 'description', 'description_ar', 'bed_type', 'capacity', 'price_per_night', 'quantity']);
        if ($set !== '') {
            $this->exec("UPDATE rooms SET $set WHERE id = :id", $p + ['id' => $id]);
        }
    }

    public function setActive(int $id, bool $active): void
    {
        $this->exec('UPDATE rooms SET is_active = ? WHERE id = ?', [$active ? 1 : 0, $id]);
    }

    public function delete(int $id): void
    {
        $this->exec('DELETE FROM rooms WHERE id = ?', [$id]);
    }

    public function imagesFor(array $roomIds): array
    {
        if (!$roomIds) {
            return [];
        }
        $in = implode(',', array_fill(0, count($roomIds), '?'));
        $out = [];
        foreach ($this->all("SELECT * FROM room_images WHERE room_id IN ($in) ORDER BY sort_order, id", array_values($roomIds)) as $r) {
            $out[$r['room_id']][] = $r;
        }
        return $out;
    }

    public function addImage(int $roomId, int $imageId): void
    {
        $next = (int)$this->scalar('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM room_images WHERE room_id = ?', [$roomId]);
        $this->exec('INSERT INTO room_images (room_id, image_id, sort_order) VALUES (?,?,?)', [$roomId, $imageId, $next]);
    }

    public function removeImage(int $roomId, int $roomImageId): ?int
    {
        $row = $this->one('SELECT image_id FROM room_images WHERE id = ? AND room_id = ?', [$roomImageId, $roomId]);
        if (!$row) {
            return null;
        }
        $this->exec('DELETE FROM room_images WHERE id = ?', [$roomImageId]);
        return (int)$row['image_id'];
    }

    public function blocksOverlapping(array $roomIds, string $in, string $out): array
    {
        if (!$roomIds) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($roomIds), '?'));
        return $this->all("SELECT room_id, start_date, end_date, units FROM room_availability_blocks
            WHERE room_id IN ($ph) AND start_date < ? AND end_date > ?", [...array_values($roomIds), $out, $in]);
    }

    public function blocks(int $roomId): array
    {
        return $this->all('SELECT * FROM room_availability_blocks WHERE room_id = ? ORDER BY start_date', [$roomId]);
    }

    public function addBlock(int $roomId, string $start, string $end, int $units, string $reason): void
    {
        $this->exec('INSERT INTO room_availability_blocks (room_id, start_date, end_date, units, reason) VALUES (?,?,?,?,?)', [$roomId, $start, $end, $units, $reason]);
    }

    public function findBlock(int $blockId): ?array
    {
        return $this->one('SELECT * FROM room_availability_blocks WHERE id = ?', [$blockId]);
    }

    public function deleteBlock(int $blockId): void
    {
        $this->exec('DELETE FROM room_availability_blocks WHERE id = ?', [$blockId]);
    }
}
