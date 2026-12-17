<?php
declare(strict_types=1);
/**
 * Cron entry point: expires unpaid reservations whose hold window ended and completes finished stays.
 *   * * * * *  php /path/to/Layalina/bin/expire-bookings.php >> /path/to/Layalina/storage/logs/cron.log 2>&1
 * (Windows/XAMPP: Task Scheduler, every minute.)  The app also sweeps lazily, so this is belt-and-braces.
 */
$c = require dirname(__DIR__) . '/app/cli.php';
$svc = $c->get(App\Services\BookingExpirationService::class);
printf("[%s] expired=%d completed=%d\n", date('c'), $svc->expireDue(), $svc->completeFinished());
