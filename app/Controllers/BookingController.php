<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Request, Response, View};
use App\DTOs\BookingRequest;
use App\Services\BookingService;
use App\Validators\BookingValidator;

final class BookingController extends BaseController
{
    public function __construct(View $view, private BookingService $bookings) { parent::__construct($view); }

    public function store(Request $r): Response
    {
        $d = (new BookingValidator())->validate($r->allPost());
        $booking = $this->bookings->createTemporary(new BookingRequest($this->user()['id'], (int)$d['room_id'], $d['check_in'], $d['check_out'], (int)$d['guests']));
        return $this->done($r, 'Room reserved for you! Complete the payment before the timer ends.', '/payment/' . $booking->id, 'success', ['booking_id' => $booking->id]);
    }
}
