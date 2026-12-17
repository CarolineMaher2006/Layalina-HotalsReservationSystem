<?php
declare(strict_types=1);
namespace App\Repositories\Implementations;

use App\Models\{Booking, BookingStatus};
use App\Repositories\Interfaces\BookingRepositoryInterface;

final class PdoBookingRepository extends PdoRepository implements BookingRepositoryInterface
{
    private const SECONDS_LEFT = 'GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), b.expires_at)) AS seconds_left';
    /** Inventory-consuming bookings: confirmed/completed, or pending with a still-valid hold (DB clock). */
    private const CONSUMING = "(b.status IN ('CONFIRMED','COMPLETED') OR (b.status = 'PENDING_PAYMENT' AND b.expires_at > NOW()))";

    public function create(array $d): int
    {
        $this->exec("INSERT INTO bookings (reference, user_id, hotel_id, room_id, check_in, check_out, nights, guests, price_per_night, total_price, status, expires_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,'PENDING_PAYMENT', DATE_ADD(NOW(), INTERVAL ? MINUTE))",
            [$d['reference'], $d['user_id'], $d['hotel_id'], $d['room_id'], $d['check_in'], $d['check_out'], $d['nights'], $d['guests'],
                $d['price_per_night'], $d['total_price'], $d['hold_minutes']]);
        $id = (int)$this->pdo->lastInsertId();
        $this->exec('INSERT INTO booking_status_history (booking_id, from_status, to_status, note) VALUES (?, NULL, ?, ?)', [$id, 'PENDING_PAYMENT', 'Temporary reservation created']);
        return $id;
    }

    public function find(int $id): ?Booking
    {
        $r = $this->one('SELECT b.*, ' . self::SECONDS_LEFT . ' FROM bookings b WHERE b.id = ?', [$id]);
        return $r ? Booking::fromRow($r) : null;
    }

    public function lockForUpdate(int $id): ?Booking
    {
        $r = $this->one('SELECT b.*, ' . self::SECONDS_LEFT . ' FROM bookings b WHERE b.id = ? FOR UPDATE', [$id]);
        return $r ? Booking::fromRow($r) : null;
    }

    public function findDetailed(int $id): ?array
    {
        return $this->one('SELECT b.*, ' . self::SECONDS_LEFT . ', h.name AS hotel_name, h.name_ar AS hotel_name_ar, h.address, h.address_ar, h.star_rating,
                c.name AS city_name, c.name_ar AS city_name_ar, r.name AS room_name, r.name_ar AS room_name_ar, r.bed_type, r.capacity,
                u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                (SELECT hi.image_id FROM hotel_images hi WHERE hi.hotel_id = h.id ORDER BY hi.sort_order, hi.id LIMIT 1) AS cover_image_id
            FROM bookings b JOIN hotels h ON h.id = b.hotel_id JOIN cities c ON c.id = h.city_id
            JOIN rooms r ON r.id = b.room_id JOIN users u ON u.id = b.user_id WHERE b.id = ?', [$id]);
    }

    public function setStatus(int $id, BookingStatus $from, BookingStatus $to, string $note, bool $confirmed = false): bool
    {
        $n = $this->exec('UPDATE bookings SET status = ?' . ($confirmed ? ', confirmed_at = NOW()' : '') . ' WHERE id = ? AND status = ?', [$to->value, $id, $from->value]);
        if ($n === 1) {
            $this->exec('INSERT INTO booking_status_history (booking_id, from_status, to_status, note) VALUES (?,?,?,?)', [$id, $from->value, $to->value, $note]);
        }
        return $n === 1;
    }

    public function history(int $id): array
    {
        return $this->all('SELECT * FROM booking_status_history WHERE booking_id = ? ORDER BY id', [$id]);
    }

    public function consumingOverlapping(array $roomIds, string $in, string $out): array
    {
        if (!$roomIds) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($roomIds), '?'));
        // overlap rule: existing_check_in < requested_check_out AND existing_check_out > requested_check_in
        return $this->all("SELECT b.room_id, b.check_in, b.check_out FROM bookings b
            WHERE b.room_id IN ($ph) AND b.check_in < ? AND b.check_out > ? AND " . self::CONSUMING,
            [...array_values($roomIds), $out, $in]);
    }

    public function dueForExpiry(): array
    {
        return array_map('intval', array_column($this->all("SELECT id FROM bookings WHERE status = 'PENDING_PAYMENT' AND expires_at <= NOW()"), 'id'));
    }

    public function dueForCompletion(): array
    {
        return array_map('intval', array_column($this->all("SELECT id FROM bookings WHERE status = 'CONFIRMED' AND check_out <= CURDATE()"), 'id'));
    }

    /** filters: user_id, hotel_ids[], hotel_id, status, q, scope(current|past) */
    public function paginate(array $f, int $page, int $perPage): array
    {
        $w = ['1=1'];
        $p = [];
        if (!empty($f['user_id'])) {
            $w[] = 'b.user_id = ?';
            $p[] = $f['user_id'];
        }
        if (isset($f['hotel_ids'])) {
            if (!$f['hotel_ids']) {
                return [[], 0];
            }
            $w[] = 'b.hotel_id IN (' . implode(',', array_map('intval', $f['hotel_ids'])) . ')';
        }
        if (!empty($f['hotel_id'])) {
            $w[] = 'b.hotel_id = ?';
            $p[] = $f['hotel_id'];
        }
        if (!empty($f['status'])) {
            $w[] = 'b.status = ?';
            $p[] = $f['status'];
        }
        if (($f['scope'] ?? '') === 'current') {
            $w[] = "(b.status = 'PENDING_PAYMENT' AND b.expires_at > NOW() OR b.status = 'CONFIRMED')";
        } elseif (($f['scope'] ?? '') === 'past') {
            $w[] = "NOT (b.status = 'PENDING_PAYMENT' AND b.expires_at > NOW() OR b.status = 'CONFIRMED')";
        }
        if (!empty($f['q'])) {
            $w[] = '(b.reference LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR h.name LIKE ?)';
            array_push($p, ...array_fill(0, 4, '%' . $f['q'] . '%'));
        }
        $where = implode(' AND ', $w);
        $from = 'FROM bookings b JOIN hotels h ON h.id = b.hotel_id JOIN rooms r ON r.id = b.room_id JOIN users u ON u.id = b.user_id';
        $total = (int)$this->scalar("SELECT COUNT(*) $from WHERE $where", $p);
        $off = max(0, ($page - 1) * $perPage);
        $rows = $this->all('SELECT b.*, ' . self::SECONDS_LEFT . ", h.name AS hotel_name, h.name_ar AS hotel_name_ar, r.name AS room_name, r.name_ar AS room_name_ar,
                u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                (SELECT p.status FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS payment_status,
                (SELECT hi.image_id FROM hotel_images hi WHERE hi.hotel_id = h.id ORDER BY hi.sort_order, hi.id LIMIT 1) AS cover_image_id
            $from WHERE $where ORDER BY b.created_at DESC, b.id DESC LIMIT $perPage OFFSET $off", $p);
        return [$rows, $total];
    }

    public function hasActiveForRoom(int $roomId): bool
    {
        return (bool)$this->scalar('SELECT COUNT(*) FROM bookings b WHERE b.room_id = ? AND b.check_out > CURDATE() AND ' . self::CONSUMING, [$roomId]);
    }
}
