<?php
declare(strict_types=1);
namespace App\Repositories\Implementations;

/** Read-only aggregate queries for dashboards. */
final class PdoStatsRepository extends PdoRepository
{
    public function platform(): array
    {
        return $this->one("SELECT
            (SELECT COUNT(*) FROM users WHERE role='CUSTOMER') AS customers,
            (SELECT COUNT(*) FROM users WHERE role='HOTEL_ADMIN') AS hotel_admins,
            (SELECT COUNT(*) FROM hotels) AS hotels,
            (SELECT COUNT(*) FROM rooms) AS rooms,
            (SELECT COUNT(*) FROM bookings) AS bookings,
            (SELECT COUNT(*) FROM bookings WHERE status IN ('CONFIRMED','COMPLETED')) AS confirmed,
            (SELECT COUNT(*) FROM bookings WHERE status='PENDING_PAYMENT' AND expires_at > NOW()) AS pending,
            (SELECT COUNT(*) FROM bookings WHERE status='EXPIRED') AS expired,
            (SELECT COUNT(*) FROM payments WHERE status='SUCCESSFUL') AS payments_ok,
            (SELECT COUNT(*) FROM payments WHERE status='FAILED') AS payments_failed,
            (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='SUCCESSFUL') AS revenue") ?? [];
    }

    public function forHotels(array $hotelIds): array
    {
        if (!$hotelIds) {
            return ['hotels' => 0, 'rooms' => 0, 'current' => 0, 'pending' => 0, 'confirmed' => 0, 'revenue' => 0];
        }
        $in = implode(',', array_map('intval', $hotelIds));
        return $this->one("SELECT
            (SELECT COUNT(*) FROM hotels WHERE id IN ($in)) AS hotels,
            (SELECT COUNT(*) FROM rooms WHERE hotel_id IN ($in)) AS rooms,
            (SELECT COUNT(*) FROM bookings WHERE hotel_id IN ($in) AND (status='CONFIRMED' OR (status='PENDING_PAYMENT' AND expires_at > NOW()))) AS current,
            (SELECT COUNT(*) FROM bookings WHERE hotel_id IN ($in) AND status='PENDING_PAYMENT' AND expires_at > NOW()) AS pending,
            (SELECT COUNT(*) FROM bookings WHERE hotel_id IN ($in) AND status IN ('CONFIRMED','COMPLETED')) AS confirmed,
            (SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE b.hotel_id IN ($in) AND p.status='SUCCESSFUL') AS revenue") ?? [];
    }

    public function revenueByHotel(array $hotelIds): array
    {
        if (!$hotelIds) {
            return [];
        }
        $in = implode(',', array_map('intval', $hotelIds));
        return $this->all("SELECT h.id, h.name, COALESCE(SUM(CASE WHEN p.status='SUCCESSFUL' THEN p.amount END),0) AS revenue,
                COUNT(DISTINCT CASE WHEN b.status IN ('CONFIRMED','COMPLETED') THEN b.id END) AS confirmed
            FROM hotels h LEFT JOIN bookings b ON b.hotel_id = h.id LEFT JOIN payments p ON p.booking_id = b.id
            WHERE h.id IN ($in) GROUP BY h.id, h.name ORDER BY revenue DESC");
    }

    public function recentActivity(int $limit = 10): array
    {
        return $this->all("SELECT s.*, b.reference, h.name AS hotel_name FROM booking_status_history s
            JOIN bookings b ON b.id = s.booking_id JOIN hotels h ON h.id = b.hotel_id ORDER BY s.id DESC LIMIT $limit");
    }
}
