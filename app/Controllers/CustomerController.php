<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Flash, Request, Response, View};
use App\Services\{AuthService, BookingService, NotificationService};
use App\Validators\ProfileValidator;

final class CustomerController extends BaseController
{
    public function __construct(View $view, private BookingService $bookings, private AuthService $auth, private NotificationService $notifications)
    {
        parent::__construct($view);
    }

    public function dashboard(Request $r): Response
    {
        $uid = $this->user()['id'];
        [$current] = $this->bookings->listForCustomer($uid, 'current', 1, 4);
        [$past, $pastTotal] = $this->bookings->listForCustomer($uid, 'past', 1, 4);
        return $this->render('customer/dashboard', [
            'profile' => $this->auth->profile($uid), 'current' => $current, 'past' => $past, 'pastTotal' => $pastTotal,
            'notifications' => $this->notifications->recent($uid, 5),
        ]);
    }

    public function bookings(Request $r): Response
    {
        $scope = in_array($r->query('scope'), ['current', 'past'], true) ? $r->query('scope') : 'current';
        $page = max(1, (int)$r->query('page', 1));
        [$rows, $total] = $this->bookings->listForCustomer($this->user()['id'], $scope, $page);
        return $this->render('customer/bookings', ['rows' => $rows, 'total' => $total, 'page' => $page, 'perPage' => 6, 'scope' => $scope]);
    }

    public function show(Request $r): Response
    {
        return $this->render('customer/booking', ['b' => $this->bookings->detailForCustomer($this->id($r), $this->user()['id'])]);
    }

    public function cancel(Request $r): Response
    {
        $this->bookings->cancelPending($this->id($r), $this->user()['id']);
        return $this->done($r, 'Your reservation was cancelled and the room has been released.', '/account/bookings?scope=past', 'info');
    }

    public function profile(Request $r): Response
    {
        return $this->render('customer/profile', ['profile' => $this->auth->profile($this->user()['id'])]);
    }

    public function updateProfile(Request $r): Response
    {
        $d = (new ProfileValidator())->validate($r->allPost());
        $this->auth->updateProfile($this->user()['id'], $d);
        return $this->done($r, 'Your profile has been updated.', '/account/profile');
    }

    public function notifications(Request $r): Response
    {
        $uid = $this->user()['id'];
        $list = $this->notifications->recent($uid, 50);
        $this->notifications->markAllRead($uid);
        return $this->render('customer/notifications', ['list' => $list]);
    }
}
