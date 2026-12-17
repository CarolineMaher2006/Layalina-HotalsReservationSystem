<?php
declare(strict_types=1);
namespace App\Repositories\Implementations;

final class PdoNotificationRepository extends PdoRepository
{
    public function create(int $userId, ?int $bookingId, string $type, string $message, string $messageAr): void
    {
        $this->exec('INSERT INTO notifications (user_id, booking_id, type, message, message_ar) VALUES (?,?,?,?,?)', [$userId, $bookingId, $type, $message, $messageAr]);
    }

    public function recent(int $userId, int $limit = 20): array
    {
        return $this->all("SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT $limit", [$userId]);
    }

    public function unreadCount(int $userId): int
    {
        return (int)$this->scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    public function markAllRead(int $userId): void
    {
        $this->exec('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$userId]);
    }
}
