<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\UnitOfWork;
use App\DTOs\BookingRequest;
use App\Exceptions\{BookingException, NotFoundException, ValidationException};
use App\Helpers\DateRange;
use App\Models\{Booking, BookingStatus};
use App\Repositories\Interfaces\{BookingRepositoryInterface, HotelRepositoryInterface, PaymentRepositoryInterface, RoomRepositoryInterface};

final class BookingService
{
    public function __construct(
        private BookingRepositoryInterface $bookings,
        private RoomRepositoryInterface $rooms,
        private HotelRepositoryInterface $hotels,
        private AvailabilityService $availability,
        private BookingExpirationService $expiration,
        private NotificationService $notifications,
        private UnitOfWork $uow,
        private PaymentRepositoryInterface $payments,
        private int $holdMinutes,
    ) {}

    /**
     * Temporary reservation (FR-5.1…5.6, 5.11):
     * transaction → lock room-type row → recompute availability → insert PENDING_PAYMENT with DB-clock expiry → commit.
     * The row lock serialises concurrent customers, so the last free room can never be sold twice.
     */
    public function createTemporary(BookingRequest $req): Booking
    {
        $this->expiration->sweep(); // fallback expiry check

        $id = $this->uow->run(function () use ($req): int {
            $room = $this->rooms->lockForUpdate($req->roomId);
            $hotel = $room ? $this->hotels->findById($room->hotelId) : null;
            if (!$room || !$room->isActive || !$hotel || !$hotel['is_active']) {
                throw new BookingException('This room is not available for booking.');
            }
            if ($req->guests > $room->capacity) {
                throw new ValidationException(['guests' => "This room sleeps at most {$room->capacity} guests."]);
            }
            if ($this->availability->unitsForRoom($room, $req->checkIn, $req->checkOut) < 1) {
                throw new BookingException('This room is temporarily reserved by another customer or sold out for your dates. Please choose other dates or another room.');
            }
            $nights = DateRange::count($req->checkIn, $req->checkOut);
            return $this->bookings->create([
                'reference' => 'LYL-' . strtoupper(bin2hex(random_bytes(4))),
                'user_id' => $req->userId, 'hotel_id' => $room->hotelId, 'room_id' => $room->id,
                'check_in' => $req->checkIn, 'check_out' => $req->checkOut, 'nights' => $nights, 'guests' => $req->guests,
                'price_per_night' => $room->pricePerNight,                  // price snapshot (FR-5.6)
                'total_price' => round($room->pricePerNight * $nights, 2),
                'hold_minutes' => $this->holdMinutes,
            ]);
        });
        return $this->bookings->find($id) ?? throw new BookingException();
    }

    /** Booking detail for its owner. Other users get 404 (no information leak / IDOR protection). */
    public function detailForCustomer(int $bookingId, int $userId): array
    {
        $this->expiration->sweep();
        $row = $this->bookings->findDetailed($bookingId);
        if (!$row || (int)$row['user_id'] !== $userId) {
            throw new NotFoundException();
        }
        $row['history'] = $this->bookings->history($bookingId);
        $row['payments'] = $this->payments->forBooking($bookingId);
        return $row;
    }

    public function cancelPending(int $bookingId, int $userId): void
    {
        $this->uow->run(function () use ($bookingId, $userId): void {
            $b = $this->bookings->lockForUpdate($bookingId);
            if (!$b || $b->userId !== $userId) {
                throw new NotFoundException();
            }
            if ($b->status !== BookingStatus::PendingPayment) {
                throw new BookingException('Only reservations awaiting payment can be cancelled.');
            }
            $this->bookings->setStatus($b->id, BookingStatus::PendingPayment, BookingStatus::Cancelled, 'Cancelled by customer — room released');
            $this->notifications->bookingCancelled($userId, $b->id, $b->reference);
        });
    }

    public function listForCustomer(int $userId, string $scope, int $page, int $perPage = 6): array
    {
        $this->expiration->sweep();
        return $this->bookings->paginate(['user_id' => $userId, 'scope' => $scope], $page, $perPage);
    }

    /** Hotel-admin view: ONLY bookings of the given (already authorised) hotels. */
    public function listForHotels(array $hotelIds, array $filters, int $page, int $perPage = 10): array
    {
        $this->expiration->sweep();
        return $this->bookings->paginate(['hotel_ids' => $hotelIds] + $filters, $page, $perPage);
    }

    public function listAll(array $filters, int $page, int $perPage = 12): array
    {
        $this->expiration->sweep();
        return $this->bookings->paginate($filters, $page, $perPage);
    }
}
