<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Lang;
use App\Repositories\Implementations\PdoNotificationRepository;

/** In-app notifications for booking status changes (FR-5.13 / U8). Bilingual text is stored with the record. */
final class NotificationService
{
    public function __construct(private PdoNotificationRepository $repo) {}

    public function bookingConfirmed(int $userId, int $bookingId, string $ref): void
    {
        $this->repo->create($userId, $bookingId, 'BOOKING_CONFIRMED',
            "Your reservation $ref has been successfully confirmed!", "تم تأكيد حجزك $ref بنجاح!");
    }

    public function bookingExpired(int $userId, int $bookingId, string $ref): void
    {
        $this->repo->create($userId, $bookingId, 'BOOKING_EXPIRED',
            "Your reservation $ref has expired because payment was not completed in time. The room has been released.",
            "انتهت مهلة حجزك $ref لعدم إتمام الدفع في الوقت المحدد، وتم إلغاء حجز الغرفة.");
    }

    public function bookingCancelled(int $userId, int $bookingId, string $ref): void
    {
        $this->repo->create($userId, $bookingId, 'BOOKING_CANCELLED', "Your reservation $ref was cancelled.", "تم إلغاء حجزك $ref.");
    }

    public function recent(int $userId, int $limit = 20): array
    {
        return array_map(static function (array $n): array {
            $n['text'] = Lang::isRtl() && $n['message_ar'] !== '' ? $n['message_ar'] : $n['message'];
            return $n;
        }, $this->repo->recent($userId, $limit));
    }

    public function unreadCount(int $userId): int { return $this->repo->unreadCount($userId); }
    public function markAllRead(int $userId): void { $this->repo->markAllRead($userId); }
}
