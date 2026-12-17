<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\UnitOfWork;
use App\Models\BookingStatus;
use App\Repositories\Interfaces\BookingRepositoryInterface;

/**
 * Releases inventory when the payment window ends. The DB clock (expires_at vs NOW()) is the single authority.
 * Run by cron (bin/expire-bookings.php) AND lazily on booking/search/payment operations as a fallback.
 * Note: availability queries already ignore expired holds, so even a missed run never blocks inventory.
 */
final class BookingExpirationService
{
    public function __construct(private BookingRepositoryInterface $bookings, private UnitOfWork $uow, private NotificationService $notifications) {}

    /** @return int number of bookings expired */
    public function expireDue(): int
    {
        $count = 0;
        foreach ($this->bookings->dueForExpiry() as $id) {
            $count += (int)$this->expireOne($id);
        }
        return $count;
    }

    public function expireOne(int $bookingId, string $note = 'Payment window expired — room released'): bool
    {
        return (bool)$this->uow->run(function () use ($bookingId, $note): bool {
            $b = $this->bookings->lockForUpdate($bookingId);
            if (!$b || $b->status !== BookingStatus::PendingPayment || $b->secondsLeft > 0) {
                return false;
            }
            if ($this->bookings->setStatus($b->id, BookingStatus::PendingPayment, BookingStatus::Expired, $note)) {
                $this->notifications->bookingExpired($b->userId, $b->id, $b->reference);
                return true;
            }
            return false;
        });
    }

    /** Confirmed stays whose check-out date has passed become COMPLETED (SRS status "Completed"). */
    public function completeFinished(): int
    {
        $n = 0;
        foreach ($this->bookings->dueForCompletion() as $id) {
            $n += (int)$this->bookings->setStatus($id, BookingStatus::Confirmed, BookingStatus::Completed, 'Stay finished');
        }
        return $n;
    }

    public function sweep(): void
    {
        $this->expireDue();
        $this->completeFinished();
    }
}
