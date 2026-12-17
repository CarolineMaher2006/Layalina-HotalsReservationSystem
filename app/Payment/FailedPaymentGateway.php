<?php
declare(strict_types=1);
namespace App\Payment;

use App\DTOs\GatewayResult;
use App\Interfaces\PaymentGatewayInterface;
use App\Models\PaymentMethod;

/** Strategy: the simulated bank declines the payment. */
final class FailedPaymentGateway implements PaymentGatewayInterface
{
    public function charge(float $amount, PaymentMethod $method, string $bookingReference): GatewayResult
    {
        $why = $method === PaymentMethod::Card ? 'Simulated card declined.' : 'Simulated wallet balance too low.';
        return new GatewayResult(false, 'SIM-' . strtoupper(bin2hex(random_bytes(5))), $why);
    }
}
