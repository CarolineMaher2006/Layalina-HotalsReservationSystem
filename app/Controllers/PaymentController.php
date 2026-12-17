<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Flash, Request, Response, View};
use App\Services\PaymentService;
use App\Validators\PaymentValidator;

final class PaymentController extends BaseController
{
    public function __construct(View $view, private PaymentService $payments) { parent::__construct($view); }

    public function show(Request $r): Response
    {
        return $this->render('payment/pay', ['b' => $this->payments->checkout($this->id($r), $this->user()['id'])]);
    }

    public function pay(Request $r): Response
    {
        $id = $this->id($r);
        $d = (new PaymentValidator())->validate($r->allPost());
        $res = $this->payments->pay($id, $this->user()['id'], $d['method'], $d['outcome']);
        if ($res->success) {
            return $this->done($r, 'Payment successful. Your reservation has been successfully confirmed!', '/account/bookings/' . $id, 'success');
        }
        $msg = 'The simulated payment failed. You can try again before the timer ends.';
        if ($r->wantsJson()) {
            return Response::json(false, $msg, ['retry' => true], [], 200);
        }
        Flash::error($msg);
        return $this->redirect('/payment/' . $id);
    }
}
