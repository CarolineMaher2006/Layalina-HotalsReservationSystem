<?php
declare(strict_types=1);
/** Concurrency worker: waits for a shared start time, then tries to reserve one room. Prints OK or the error class. */
[, $roomId, $in, $out, $userId, $startAt] = $argv;
$c = require dirname(__DIR__) . '/app/cli.php';
while (microtime(true) < (float)$startAt) { usleep(200); }
try {
    $c->get(App\Services\BookingService::class)->createTemporary(new App\DTOs\BookingRequest((int)$userId, (int)$roomId, $in, $out, 2));
    echo "OK";
} catch (Throwable $e) { echo (new ReflectionClass($e))->getShortName(); }
