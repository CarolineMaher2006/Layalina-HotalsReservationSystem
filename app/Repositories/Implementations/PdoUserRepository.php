<?php
declare(strict_types=1);
namespace App\Repositories\Implementations;

use App\Models\User;
use App\Repositories\Interfaces\UserRepositoryInterface;

final class PdoUserRepository extends PdoRepository implements UserRepositoryInterface
{
    public function findById(int $id): ?User
    {
        $r = $this->findRow($id);
        return $r ? User::fromRow($r) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $r = $this->one('SELECT * FROM users WHERE email = ?', [mb_strtolower($email)]);
        return $r ? User::fromRow($r) : null;
    }

    public function findRow(int $id): ?array
    {
        return $this->one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        return (bool)$this->scalar('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [mb_strtolower($email), $exceptId ?? 0]);
    }

    public function create(array $d): int
    {
        $this->exec('INSERT INTO users (full_name, email, phone, password_hash, role, is_active) VALUES (?,?,?,?,?,?)',
            [$d['full_name'], mb_strtolower($d['email']), $d['phone'] ?: null, $d['password_hash'], $d['role'], $d['is_active'] ?? 1]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        if (isset($data['email'])) {
            $data['email'] = mb_strtolower($data['email']);
        }
        [$set, $p] = $this->setClause($data, ['full_name', 'email', 'phone', 'role']);
        if ($set !== '') {
            $this->exec("UPDATE users SET $set WHERE id = :id", $p + ['id' => $id]);
        }
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->exec('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $id]);
    }

    public function setActive(int $id, bool $active): void
    {
        $this->exec('UPDATE users SET is_active = ? WHERE id = ?', [$active ? 1 : 0, $id]);
    }

    public function touchLogin(int $id): void
    {
        $this->exec('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    public function paginate(?string $role, string $search, int $page, int $perPage): array
    {
        $where = ['1=1'];
        $p = [];
        if ($role) {
            $where[] = 'u.role = ?';
            $p[] = $role;
        }
        if ($search !== '') {
            $where[] = '(u.full_name LIKE ? OR u.email LIKE ?)';
            $p[] = "%$search%";
            $p[] = "%$search%";
        }
        $w = implode(' AND ', $where);
        $total = (int)$this->scalar("SELECT COUNT(*) FROM users u WHERE $w", $p);
        $off = max(0, ($page - 1) * $perPage);
        $rows = $this->all("SELECT u.*, (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id) AS bookings_count,
                (SELECT GROUP_CONCAT(h.name SEPARATOR ', ') FROM hotel_admin_assignments a JOIN hotels h ON h.id = a.hotel_id WHERE a.user_id = u.id) AS hotels
            FROM users u WHERE $w ORDER BY u.created_at DESC, u.id DESC LIMIT $perPage OFFSET $off", $p);
        return [$rows, $total];
    }

    public function adminsWithHotels(): array
    {
        return $this->all("SELECT u.id, u.full_name, u.email, u.is_active FROM users u WHERE u.role = 'HOTEL_ADMIN' ORDER BY u.full_name");
    }

    public function activeHotelAdmins(): array
    {
        return $this->all("SELECT id, full_name, email FROM users WHERE role = 'HOTEL_ADMIN' AND is_active = 1 ORDER BY full_name");
    }
}
