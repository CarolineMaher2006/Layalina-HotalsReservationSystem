<?php
/** Dependency-injection wiring: abstractions -> concrete implementations. */
use App\Core\{Config, Container, Database};
use App\Repositories\Implementations as Impl;
use App\Repositories\Interfaces as Contracts;

return static function (Container $c): void {
    $c->bind(\PDO::class, static fn() => Database::connect(Config::get('database')));
    $c->bind(Contracts\UserRepositoryInterface::class, Impl\PdoUserRepository::class);
    $c->bind(Contracts\HotelRepositoryInterface::class, Impl\PdoHotelRepository::class);
    $c->bind(Contracts\RoomRepositoryInterface::class, Impl\PdoRoomRepository::class);
    $c->bind(Contracts\BookingRepositoryInterface::class, Impl\PdoBookingRepository::class);
    $c->bind(Contracts\PaymentRepositoryInterface::class, Impl\PdoPaymentRepository::class);
    $c->bind(\App\Services\BookingService::class, static fn(Container $c) => new \App\Services\BookingService(
        $c->get(Contracts\BookingRepositoryInterface::class), $c->get(Contracts\RoomRepositoryInterface::class),
        $c->get(Contracts\HotelRepositoryInterface::class), $c->get(\App\Services\AvailabilityService::class),
        $c->get(\App\Services\BookingExpirationService::class), $c->get(\App\Services\NotificationService::class),
        $c->get(\App\Core\UnitOfWork::class), $c->get(Contracts\PaymentRepositoryInterface::class), (int)Config::get('app.hold_minutes')));
    $c->bind(\App\Services\ImageService::class, static fn(Container $c) => new \App\Services\ImageService(
        $c->get(Impl\PdoImageRepository::class), Config::get('app.upload_mimes'), (int)Config::get('app.upload_max_bytes')));
    $c->bind(\App\Services\ComparisonService::class, static fn() => new \App\Services\ComparisonService((int)Config::get('app.max_compare')));
};
