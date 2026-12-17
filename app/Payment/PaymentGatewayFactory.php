<?php
declare(strict_types=1);
namespace App\Payment;

use App\Exceptions\PaymentException;
use App\Interfaces\PaymentGatewayInterface;

/**
 * Factory + Strategy: maps the chosen simulation outcome to a gateway strategy.
 * Open/Closed: new strategies (e.g. "timeout") are added by registering a class, with no change to PaymentService.
 */
final class PaymentGatewayFactory
{
    /** @var array<string, class-string<PaymentGatewayInterface>> */
    private array $strategies = [
        'success' => SuccessfulPaymentGateway::class,
        'failure' => FailedPaymentGateway::class,
    ];

    public function register(string $outcome, string $class): void
    {
        $this->strategies[$outcome] = $class;
    }

    public function make(string $outcome): PaymentGatewayInterface
    {
        $class = $this->strategies[$outcome] ?? throw new PaymentException('Unknown payment simulation option.');
        return new $class();
    }
}
