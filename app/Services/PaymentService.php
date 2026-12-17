<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\UnitOfWork;
use App\DTOs\GatewayResult;
use App\Exceptions\{NotFoundException, PaymentException};
use App\Models\{BookingStatus, PaymentMethod};
use App\Payment\PaymentGatewayFactory;
use App\Repositories\Interfaces\{BookingRepositoryInterface, PaymentRepositoryInterface};

final class PaymentService
{
    public function __construct(
        private BookingRepositoryInterface $bookings,
        private PaymentRepositoryInterface $payments,
        private PaymentGatewayFactory $gateways,
        private BookingExpirationService $expiration,
        private NotificationService $notifications,
        private UnitOfWork $uow,
    ) {}

    /** Data for the payment page; enforces ownership + state. */
    public function checkout(int $bookingId, int $userId): array
    {
        $this->expiration->sweep();
        $row = $this->bookings->findDetailed($bookingId);
        if (!$row || (int)$row['user_id'] !== $userId) {
            throw new NotFoundException();
        }
        $row['payments'] = $this->payments->forBooking($bookingId);
        return $row;
    }

    /**
     * Simulated payment. Everything happens in one transaction with the booking row locked, so a late or
     * duplicate payment can never confirm an expired / already-confirmed booking.
     */
    public function pay(int $bookingId, int $userId, string $method, string $outcome): GatewayResult
    {
        $result = $this->uow->run(function () use ($bookingId, $userId, $method, $outcome): array {
            $b = $this->bookings->lockForUpdate($bookingId);
            if (!$b || $b->userId !== $userId) {
                throw new NotFoundException();                                  // ownership
            }
            if ($b->status === BookingStatus::Confirmed || $b->status === BookingStatus::Completed) {
                return ['error' => 'This reservation is already confirmed.'];
            }
            if ($b->status !== BookingStatus::PendingPayment) {
                return ['error' => 'This reservation can no longer be paid.'];
            }
            if ($b->secondsLeft <= 0) {                                         // DB clock is authoritative
                $this->bookings->setStatus($b->id, BookingStatus::PendingPayment, BookingStatus::Expired, 'Payment attempted after the payment window — room released');
                $this->notifications->bookingExpired($b->userId, $b->id, $b->reference);
                return ['error' => 'Your reservation has expired. Please start a new booking.'];
            }

            $gateway = $this->gateways->make($outcome);
            $res = $gateway->charge($b->totalPrice, PaymentMethod::from($method), $b->reference);
            $this->payments->create($b->id, $method, $b->totalPrice, $res->success ? 'SUCCESSFUL' : 'FAILED', $res->reference, $res->message);

            if ($res->success) {
                $this->bookings->setStatus($b->id, BookingStatus::PendingPayment, BookingStatus::Confirmed, 'Simulated payment successful', true);
                $this->notifications->bookingConfirmed($b->userId, $b->id, $b->reference);
            }
            // failure: booking stays PENDING_PAYMENT; customer may retry until expires_at (SRS FR-6.7)
            return ['result' => $res];
        });

        if (isset($result['error'])) {
            throw new PaymentException($result['error']); // thrown AFTER commit so an expiry is persisted
        }
        return $result['result'];
    }
}
