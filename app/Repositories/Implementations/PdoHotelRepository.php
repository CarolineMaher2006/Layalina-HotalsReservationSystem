<?php
declare(strict_types=1);
namespace App\Repositories\Implementations;

use App\DTOs\SearchCriteria;
use App\Repositories\Interfaces\HotelRepositoryInterface;

final class PdoHotelRepository extends PdoRepository implements HotelRepositoryInterface
{
    private const COVER = '(SELECT hi.image_id FROM hotel_images hi WHERE hi.hotel_id = h.id ORDER BY hi.sort_order, hi.id LIMIT 1)';

    /** Rooms (of active hotels) that satisfy every non-date criterion. Availability is applied by the service. */
    public function candidateRooms(SearchCriteria $c): array
    {
        $w = ['h.is_active = 1', 'r.capacity >= ?'];
        $p = [$c->guests];
        if ($c->cityId) {
            $w[] = 'h.city_id = ?';
            $p[] = $c->cityId;
        }
        if ($c->minRating > 0) {
            $w[] = 'h.star_rating >= ?';
            $p[] = $c->minRating;
        }
        if ($c->minPrice !== null) {
            $w[] = 'r.price_per_night >= ?';
            $p[] = $c->minPrice;
        }
        if ($c->maxPrice !== null) {
            $w[] = 'r.price_per_night <= ?';
            $p[] = $c->maxPrice;
        }
        foreach ($c->facilityIds as $fid) { // hotel must offer ALL selected facilities
            $w[] = 'EXISTS (SELECT 1 FROM hotel_facilities hf WHERE hf.hotel_id = h.id AND hf.facility_id = ?)';
            $p[] = $fid;
        }
        return $this->all('SELECT h.id AS hotel_id, r.id AS room_id, r.price_per_night, r.quantity, r.capacity
            FROM hotels h JOIN rooms r ON r.hotel_id = h.id AND r.is_active = 1 AND r.quantity > 0
            WHERE ' . implode(' AND ', $w), $p);
    }

    public function summaries(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->all('SELECT h.*, c.name AS city_name, c.name_ar AS city_name_ar, ' . self::COVER . " AS cover_image_id
            FROM hotels h JOIN cities c ON c.id = h.city_id WHERE h.id IN ($in)", array_values($ids));
        return array_column($rows, null, 'id');
    }

    public function findById(int $id): ?array
    {
        return $this->one('SELECT h.*, c.name AS city_name, c.name_ar AS city_name_ar, ' . self::COVER . ' AS cover_image_id
            FROM hotels h JOIN cities c ON c.id = h.city_id WHERE h.id = ?', [$id]);
    }

    public function facilitiesFor(array $hotelIds): array
    {
        if (!$hotelIds) {
            return [];
        }
        $in = implode(',', array_fill(0, count($hotelIds), '?'));
        $rows = $this->all("SELECT hf.hotel_id, f.* FROM hotel_facilities hf JOIN facilities f ON f.id = hf.facility_id WHERE hf.hotel_id IN ($in) ORDER BY f.id", array_values($hotelIds));
        $out = [];
        foreach ($rows as $r) {
            $out[$r['hotel_id']][] = $r;
        }
        return $out;
    }

    public function allFacilities(): array
    {
        return $this->all('SELECT * FROM facilities ORDER BY name');
    }

    public function hotelFacilityIds(int $hotelId): array
    {
        return array_map('intval', array_column($this->all('SELECT facility_id FROM hotel_facilities WHERE hotel_id = ?', [$hotelId]), 'facility_id'));
    }

    public function cities(): array
    {
        return $this->all('SELECT c.*, (SELECT COUNT(*) FROM hotels h WHERE h.city_id = c.id AND h.is_active = 1) AS hotels_count FROM cities c ORDER BY c.name');
    }

    public function featured(int $limit): array
    {
        $ids = array_column($this->all('SELECT id FROM hotels WHERE is_active = 1 AND is_featured = 1 ORDER BY star_rating DESC, id LIMIT ' . $limit), 'id');
        return $ids;
    }

    public function images(int $hotelId): array
    {
        return $this->all('SELECT * FROM hotel_images WHERE hotel_id = ? ORDER BY sort_order, id', [$hotelId]);
    }

    public function create(array $d): int
    {
        $this->exec('INSERT INTO hotels (city_id, name, name_ar, address, address_ar, short_description, description, description_ar, star_rating, is_featured, is_active)
            VALUES (?,?,?,?,?,?,?,?,?,?,1)', [$d['city_id'], $d['name'], $d['name_ar'] ?: null, $d['address'], $d['address_ar'] ?: null,
            $d['short_description'], $d['description'], $d['description_ar'] ?: null, $d['star_rating'], $d['is_featured'] ?? 0]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        [$set, $p] = $this->setClause($data, ['city_id', 'name', 'name_ar', 'address', 'address_ar', 'short_description', 'description', 'description_ar', 'star_rating', 'is_featured']);
        if ($set !== '') {
            $this->exec("UPDATE hotels SET $set WHERE id = :id", $p + ['id' => $id]);
        }
    }

    public function setActive(int $id, bool $active): void
    {
        $this->exec('UPDATE hotels SET is_active = ? WHERE id = ?', [$active ? 1 : 0, $id]);
    }

    public function syncFacilities(int $hotelId, array $facilityIds): void
    {
        $this->exec('DELETE FROM hotel_facilities WHERE hotel_id = ?', [$hotelId]);
        foreach (array_unique($facilityIds) as $fid) {
            $this->exec('INSERT INTO hotel_facilities (hotel_id, facility_id) VALUES (?, ?)', [$hotelId, (int)$fid]);
        }
    }

    public function addImage(int $hotelId, int $imageId): void
    {
        $next = (int)$this->scalar('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM hotel_images WHERE hotel_id = ?', [$hotelId]);
        $this->exec('INSERT INTO hotel_images (hotel_id, image_id, sort_order) VALUES (?,?,?)', [$hotelId, $imageId, $next]);
    }

    public function removeImage(int $hotelId, int $hotelImageId): ?int
    {
        $row = $this->one('SELECT image_id FROM hotel_images WHERE id = ? AND hotel_id = ?', [$hotelImageId, $hotelId]);
        if (!$row) {
            return null;
        }
        $this->exec('DELETE FROM hotel_images WHERE id = ?', [$hotelImageId]);
        return (int)$row['image_id'];
    }

    public function makeCover(int $hotelId, int $hotelImageId): void
    {
        $min = (int)$this->scalar('SELECT COALESCE(MIN(sort_order), 0) FROM hotel_images WHERE hotel_id = ?', [$hotelId]);
        $this->exec('UPDATE hotel_images SET sort_order = ? WHERE id = ? AND hotel_id = ?', [$min - 1, $hotelImageId, $hotelId]);
    }

    public function listForAdmin(?int $adminUserId): array
    {
        $where = $adminUserId ? 'WHERE h.id IN (SELECT hotel_id FROM hotel_admin_assignments WHERE user_id = ?)' : '';
        return $this->all("SELECT h.*, c.name AS city_name, c.name_ar AS city_name_ar, " . self::COVER . " AS cover_image_id,
                (SELECT COUNT(*) FROM rooms r WHERE r.hotel_id = h.id) AS rooms_count,
                (SELECT COUNT(*) FROM bookings b WHERE b.hotel_id = h.id) AS bookings_count,
                (SELECT GROUP_CONCAT(u.full_name SEPARATOR ', ') FROM hotel_admin_assignments a JOIN users u ON u.id = a.user_id WHERE a.hotel_id = h.id) AS admins
            FROM hotels h JOIN cities c ON c.id = h.city_id $where ORDER BY h.name", $adminUserId ? [$adminUserId] : []);
    }

    public function isAssigned(int $userId, int $hotelId): bool
    {
        return (bool)$this->scalar('SELECT COUNT(*) FROM hotel_admin_assignments WHERE user_id = ? AND hotel_id = ?', [$userId, $hotelId]);
    }

    public function assign(int $userId, int $hotelId): bool
    {
        return $this->exec('INSERT IGNORE INTO hotel_admin_assignments (user_id, hotel_id) VALUES (?, ?)', [$userId, $hotelId]) > 0;
    }

    public function unassign(int $userId, int $hotelId): void
    {
        $this->exec('DELETE FROM hotel_admin_assignments WHERE user_id = ? AND hotel_id = ?', [$userId, $hotelId]);
    }

    public function assignments(): array
    {
        return $this->all('SELECT a.user_id, a.hotel_id, a.assigned_at, u.full_name, u.email, u.is_active, h.name AS hotel_name, c.name AS city_name
            FROM hotel_admin_assignments a JOIN users u ON u.id = a.user_id JOIN hotels h ON h.id = a.hotel_id JOIN cities c ON c.id = h.city_id
            ORDER BY u.full_name, h.name');
    }

    public function assignedHotelIds(int $userId): array
    {
        return array_map('intval', array_column($this->all('SELECT hotel_id FROM hotel_admin_assignments WHERE user_id = ?', [$userId]), 'hotel_id'));
    }
}
