<?php
declare(strict_types=1);
namespace App\Interfaces;

use App\DTOs\GatewayResult;
use App\Models\PaymentMethod;

/** Contract of the internal SIMULATED gateway. No real money, no card data. */
interface PaymentGatewayInterface
{
    public function charge(float $amount, PaymentMethod $method, string $bookingReference): GatewayResult;
}
