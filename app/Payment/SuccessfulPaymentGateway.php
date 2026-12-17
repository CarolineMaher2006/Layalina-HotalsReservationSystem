<?php
declare(strict_types=1);
namespace App\Payment;

use App\DTOs\GatewayResult;
use App\Interfaces\PaymentGatewayInterface;
use App\Models\PaymentMethod;

/** Strategy: the simulated bank approves the payment. */
final class SuccessfulPaymentGateway implements PaymentGatewayInterface
{
    public function charge(float $amount, PaymentMethod $method, string $bookingReference): GatewayResult
    {
        return new GatewayResult(true, 'SIM-' . strtoupper(bin2hex(random_bytes(5))), 'Simulated payment approved.');
    }
}
