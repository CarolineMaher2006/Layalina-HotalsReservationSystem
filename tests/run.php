<?php
declare(strict_types=1);
/**
 * Layalina automated tests (dependency-free runner). Run against a scratch database:
 *   DB_NAME=layalina_test php tests/run.php
 * It reloads schema + seed first, so never point it at data you care about.
 */
use App\DTOs\{BookingRequest, SearchCriteria};
use App\Exceptions\{BookingException, ForbiddenException, NotFoundException, PaymentException, ValidationException};
use App\Services\{AdminService, AuthService, AvailabilityService, BookingExpirationService, BookingService, HotelManagementService, HotelService, PaymentService};

$db = getenv('DB_NAME') ?: 'layalina_test';
putenv("DB_NAME=$db");
$root = dirname(__DIR__);
passthru("mysql -e 'CREATE DATABASE IF NOT EXISTS $db CHARACTER SET utf8mb4' && mysql $db < $root/database/schema.sql && mysql --max_allowed_packet=64M $db < $root/database/seed.sql");
$c = require dirname(__DIR__) . '/app/cli.php';
$pdo = $c->get(PDO::class);

$pass = 0; $fail = 0;
function check(string $name, bool $ok, string $extra = ''): void {
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    printf("  [%s] %s%s\n", $ok ? 'PASS' : 'FAIL', $name, $ok || !$extra ? '' : "  -> $extra");
}
function throws(string $class, callable $fn): bool { try { $fn(); } catch (Throwable $e) { return $e instanceof $class; } return false; }
function d(int $offset): string { return date('Y-m-d', strtotime("$offset days")); }

$auth = $c->get(AuthService::class); $avail = $c->get(AvailabilityService::class); $book = $c->get(BookingService::class);
$pay = $c->get(PaymentService::class); $exp = $c->get(BookingExpirationService::class); $hotels = $c->get(HotelService::class);
$mgmt = $c->get(HotelManagementService::class); $admin = $c->get(AdminService::class);
$rooms = $c->get(App\Repositories\Interfaces\RoomRepositoryInterface::class);

echo "\nAuthentication\n";
$u = $auth->register(['full_name' => 'Test User', 'email' => 'T1@Example.com', 'phone' => null, 'password' => 'Secret123']);
check('registration stores a hashed password', str_starts_with($u->passwordHash, '$2y$') && $u->passwordHash !== 'Secret123');
check('duplicate email (case-insensitive) rejected', throws(ValidationException::class, fn() => $auth->register(['full_name' => 'X', 'email' => 't1@example.com', 'phone' => null, 'password' => 'Secret123'])));
check('correct credentials log in', $auth->attempt('t1@example.com', 'Secret123')->id === $u->id);
check('wrong password rejected', throws(ValidationException::class, fn() => $auth->attempt('t1@example.com', 'bad')));
check('unknown email rejected (same error)', throws(ValidationException::class, fn() => $auth->attempt('nobody@example.com', 'x')));
$admin->setActive(1, $u->id, false);
check('deactivated account cannot log in', throws(ValidationException::class, fn() => $auth->attempt('t1@example.com', 'Secret123')));
$admin->setActive(1, $u->id, true);

echo "\nAvailability (per-night, quantity based)\n";
$room = $rooms->findModel(31); // hotel 11, Deluxe, qty 8
$pdo->exec("UPDATE rooms SET quantity = 1 WHERE id = 31");
$room = $rooms->findModel(31);
$b1 = $book->createTemporary(new BookingRequest($u->id, 31, d(60), d(63), 2));
check('first reservation succeeds and is PENDING_PAYMENT', $b1->status->value === 'PENDING_PAYMENT');
check('same dates now sold out', $avail->unitsForRoom($room, d(60), d(63)) === 0);
check('overlapping dates rejected (BookingException)', throws(BookingException::class, fn() => $book->createTemporary(new BookingRequest($u->id, 31, d(62), d(65), 2))));
check('check-in on the other guest\'s check-out day is free (no overlap)', $avail->unitsForRoom($room, d(63), d(66)) === 1);
check('check-out on the other guest\'s check-in day is free', $avail->unitsForRoom($room, d(57), d(60)) === 1);
$b2 = $book->createTemporary(new BookingRequest($u->id, 31, d(63), d(65), 2));
check('back-to-back stay can be booked', $b2->id > $b1->id);
check('price = nights x price per night, frozen on booking', abs($b1->totalPrice - 3 * $room->pricePerNight) < 0.01);
check('guests above capacity rejected', throws(ValidationException::class, fn() => $book->createTemporary(new BookingRequest($u->id, 31, d(80), d(81), 9))));
$pdo->exec("UPDATE rooms SET quantity = 8 WHERE id = 31");

echo "\nSearch (FR-2.5: only hotels with real availability)\n";
$pdo->exec("UPDATE rooms SET quantity = 1 WHERE hotel_id = 12"); // make hotel 12 tiny
$full = $book->createTemporary(new BookingRequest($u->id, 34, d(100), d(102), 2));
$crit = new SearchCriteria(cityId: 6, checkIn: d(100), checkOut: d(102), guests: 2);
$ids = array_column($hotels->search($crit)['items'], 'id');
check('city filter returns Sharm hotels', in_array(11, $ids, true));
$r34 = $rooms->findModel(34);
check('sold-out room type excluded from availability', $avail->unitsForRoom($r34, d(100), d(102)) === 0);
$cheap = $hotels->search(new SearchCriteria(maxPrice: 1000));
check('price filter: nothing under 1,000 EGP', $cheap['total'] === 0);
check('sort price_asc works', (function () use ($hotels) { $r = $hotels->search(new SearchCriteria(sort: 'price_asc', perPage: 20))['items']; $p = array_column($r, 'min_price'); $s = $p; sort($s); return $p === $s; })());
check('pagination limits page size', count($hotels->search(new SearchCriteria(perPage: 5))['items']) === 5);

echo "\nPayment + expiry\n";
check('customer cannot pay for another customer\'s booking', throws(NotFoundException::class, fn() => $pay->pay($b1->id, 7, 'CARD', 'success')));
$r = $pay->pay($b1->id, $u->id, 'CARD', 'failure');
check('failed payment recorded, booking stays PENDING_PAYMENT', !$r->success && $book->detailForCustomer($b1->id, $u->id)['status'] === 'PENDING_PAYMENT');
$r = $pay->pay($b1->id, $u->id, 'WALLET', 'success');
check('retry after failure succeeds -> CONFIRMED', $r->success && $book->detailForCustomer($b1->id, $u->id)['status'] === 'CONFIRMED');
check('payments table has FAILED + SUCCESSFUL rows', (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE booking_id = {$b1->id}")->fetchColumn() === 2);
check('already-confirmed booking cannot be paid twice', throws(PaymentException::class, fn() => $pay->pay($b1->id, $u->id, 'CARD', 'success')));
$pdo->exec("UPDATE bookings SET expires_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE id = {$b2->id}");
check('LATE payment is rejected', throws(PaymentException::class, fn() => $pay->pay($b2->id, $u->id, 'CARD', 'success')));
check('late payment left booking EXPIRED (not confirmed)', $book->detailForCustomer($b2->id, $u->id)['status'] === 'EXPIRED');
check('expiry recorded in booking_status_history', (int)$pdo->query("SELECT COUNT(*) FROM booking_status_history WHERE booking_id = {$b2->id} AND to_status='EXPIRED'")->fetchColumn() === 1);
check('expiry created a notification', (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE booking_id = {$b2->id} AND type='BOOKING_EXPIRED'")->fetchColumn() === 1);
check('expired inventory is released', $avail->unitsForRoom($rooms->findModel(31), d(63), d(65)) === 8);
$b3 = $book->createTemporary(new BookingRequest($u->id, 34, d(120), d(121), 2));
$pdo->exec("UPDATE bookings SET expires_at = DATE_SUB(NOW(), INTERVAL 5 SECOND) WHERE id = {$b3->id}");
check('cron sweep expires due bookings', $exp->expireDue() >= 1 && $book->detailForCustomer($b3->id, $u->id)['status'] === 'EXPIRED');
$b4 = $book->createTemporary(new BookingRequest($u->id, 34, d(130), d(131), 2));
check('hold window follows HOLD_MINUTES (DB clock)', $b4->secondsLeft > 0 && $b4->secondsLeft <= \App\Core\Config::get('app.hold_minutes') * 60);
$book->cancelPending($b4->id, $u->id);
check('customer can cancel a pending booking (inventory freed)', $book->detailForCustomer($b4->id, $u->id)['status'] === 'CANCELLED');
check('customer cannot read another customer\'s booking (404)', throws(NotFoundException::class, fn() => $book->detailForCustomer($b1->id, 7)));

echo "\nAuthorization (hotel administrators)\n";
$ha = ['id' => 2, 'role' => 'HOTEL_ADMIN']; // owns hotels 1-4
check('hotel admin may edit own hotel', !throws(Throwable::class, fn() => $mgmt->authorizeHotel($ha, 1)));
check('hotel admin may NOT edit another admin\'s hotel', throws(ForbiddenException::class, fn() => $mgmt->updateHotel($ha, 5, ['name' => 'Hacked'], [])));
check('hotel admin may NOT touch another admin\'s room', throws(ForbiddenException::class, fn() => $mgmt->updateRoom($ha, 13, ['quantity' => 1] + ['name'=>'x'])));
check('customer role is not a hotel manager', throws(ForbiddenException::class, fn() => $mgmt->authorizeHotel(['id' => 6, 'role' => 'CUSTOMER'], 1)));
check('system admin may edit any hotel', !throws(Throwable::class, fn() => $mgmt->authorizeHotel(['id' => 1, 'role' => 'SYSTEM_ADMIN'], 16)));
check('hotel admin sees only their hotels', count($mgmt->managedHotels($ha)) === 4);
check('hotel admin booking list is scoped to own hotels', (function () use ($book, $mgmt, $ha) { [$rows] = $book->listForHotels($mgmt->managedHotelIds($ha), [], 1, 100); foreach ($rows as $r) { if ($r['hotel_id'] > 4) return false; } return true; })());
check('cannot block rooms already reserved by customers', throws(BookingException::class, fn() => $mgmt->addBlock(['id' => 4, 'role' => 'HOTEL_ADMIN'], 31, ['start_date' => d(60), 'end_date' => d(63), 'units' => 8, 'reason' => ''])));
$mgmt->addBlock(['id' => 4, 'role' => 'HOTEL_ADMIN'], 31, ['start_date' => d(200), 'end_date' => d(205), 'units' => 8, 'reason' => 'Renovation']);
check('admin block makes the room unavailable for those dates', $avail->unitsForRoom($rooms->findModel(31), d(201), d(203)) === 0);
check('cannot reduce quantity below committed bookings', throws(ValidationException::class, fn() => $mgmt->updateRoom(['id' => 4, 'role' => 'HOTEL_ADMIN'], 31, ['name'=>'Deluxe Room','description'=>'x','bed_type'=>'King','capacity'=>2,'price_per_night'=>1,'quantity'=>1])));

echo "\nConcurrency: last room must not be sold twice\n";
$pdo->exec("UPDATE rooms SET quantity = 1 WHERE id = 40"); $pdo->exec("DELETE FROM bookings WHERE room_id = 40");
$startAt = microtime(true) + 1.5; $procs = [];
foreach ([6, 7, 8, 9, 6, 7, 8, 9] as $uid) {
    $procs[] = proc_open([PHP_BINARY, __DIR__ . '/worker.php', '40', d(300), d(302), (string)$uid, (string)$startAt], [1 => ['pipe', 'w']], $pipes);
    $pipesAll[] = $pipes;
}
$out = [];
foreach ($pipesAll as $i => $p) { $out[] = stream_get_contents($p[1]); proc_close($procs[$i]); }
$ok = count(array_filter($out, fn($x) => $x === 'OK'));
check("8 simultaneous requests -> exactly 1 reservation (results: " . implode(',', $out) . ")", $ok === 1);
check('database holds exactly one active booking for that room', (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE room_id = 40 AND status = 'PENDING_PAYMENT'")->fetchColumn() === 1);

echo "\nImage storage (binary in DB)\n";
$img = $pdo->query("SELECT mime_type, LENGTH(data) len, HEX(SUBSTRING(data,1,3)) magic FROM images WHERE id = 1")->fetch();
check('seed images decoded from base64 into LONGBLOB (JPEG magic bytes)', $img['magic'] === 'FFD8FF' && (int)$img['len'] > 1000);

printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
