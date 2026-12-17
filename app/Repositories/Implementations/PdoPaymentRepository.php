<?php
declare(strict_types=1);
namespace App\Repositories\Implementations;

use App\Repositories\Interfaces\PaymentRepositoryInterface;

final class PdoPaymentRepository extends PdoRepository implements PaymentRepositoryInterface
{
    public function create(int $bookingId, string $method, float $amount, string $status, string $ref, string $message): int
    {
        $this->exec('INSERT INTO payments (booking_id, method, amount, status, gateway_ref, message) VALUES (?,?,?,?,?,?)', [$bookingId, $method, $amount, $status, $ref, $message]);
        return (int)$this->pdo->lastInsertId();
    }

    public function forBooking(int $bookingId): array
    {
        return $this->all('SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC', [$bookingId]);
    }

    public function paginate(array $f, int $page, int $perPage): array
    {
        $w = ['1=1'];
        $p = [];
        if (!empty($f['status'])) {
            $w[] = 'p.status = ?';
            $p[] = $f['status'];
        }
        if (!empty($f['q'])) {
            $w[] = '(b.reference LIKE ? OR p.gateway_ref LIKE ? OR u.full_name LIKE ?)';
            array_push($p, ...array_fill(0, 3, '%' . $f['q'] . '%'));
        }
        $where = implode(' AND ', $w);
        $from = 'FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN users u ON u.id = b.user_id JOIN hotels h ON h.id = b.hotel_id';
        $total = (int)$this->scalar("SELECT COUNT(*) $from WHERE $where", $p);
        $off = max(0, ($page - 1) * $perPage);
        $rows = $this->all("SELECT p.*, b.reference, b.status AS booking_status, u.full_name AS customer_name, h.name AS hotel_name
            $from WHERE $where ORDER BY p.id DESC LIMIT $perPage OFFSET $off", $p);
        return [$rows, $total];
    }
}
