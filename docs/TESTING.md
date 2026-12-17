# Testing

## What was actually run (sandbox: PHP 8.3, MariaDB 10.11)

| Suite | Command | Result |
|---|---|---|
| Service/DB tests (46 checks) | `DB_NAME=layalina_test php tests/run.php` | 46 passed, 0 failed |
| HTTP/security tests (35 checks) | start app, then `./tests/http_smoke.sh http://127.0.0.1:8080` | 35 passed, 0 failed |
| Cron expiry | `php bin/expire-bookings.php` on an overdue booking | booking → EXPIRED, history + notification written |
| PHP lint | `php -l` on every file | clean |

`tests/run.php` **drops and reloads the target database** (schema + seed). It is a dependency-free runner, not PHPUnit.

Covered: registration/login/deactivation, per-night availability incl. back-to-back stays, sold-out, capacity, price snapshot,
search by city/price/availability/sort/pagination, failed-then-retried payment, double payment, **late payment rejection**,
expiry + inventory release + history + notification, cancel, booking ownership (IDOR), hotel-admin ownership, admin blocks vs. existing bookings,
quantity-reduction guard, **8 simultaneous requests for the last room → exactly 1 succeeds**, BLOB image decoding;
HTTP: role redirects/403, CSRF rejection, AJAX JSON envelope (success/failure/validation), no SQL/stack leakage, Arabic/RTL switch,
fake-JPG and SVG upload rejection, valid upload stored as binary, every admin page returns 200.

## NOT verified (be honest in your report)
* **Visual design / responsiveness / toasts animation / countdown in a real browser** — the sandbox could not download a browser, so no screenshots were taken. Use the checklist below.
* Apache + `.htaccess` rewriting (tests used PHP's built-in server), HTTPS enforcement, MySQL 8 specifically (tested on MariaDB 10.11), real-time browser JS behaviour.
* Performance/load.

## Manual checklist (≈15 min)
1. Home hero, search panel, destination cards, featured cards, testimonials; resize to 1280 / 768 / 375 px.
2. Switch EN ⇄ عربي on home, search, hotel, payment: layout mirrors, text is Arabic.
3. Search `Hurghada`, dates +30→+33 days, 2 guests: results appear; filter by 5★ and Spa; sort by price; click compare on 3 hotels → `/compare`.
4. Hotel page: gallery thumbnails switch, room cards show "n room(s) left". Log in as `customer@layalina.test` and reserve → payment page with live countdown.
5. Pay with "Payment fails" → red toast, stays pending; pay again with "Payment succeeds" → green toast, booking CONFIRMED, bell notification.
6. Reserve another room, wait for/force expiry (`UPDATE bookings SET expires_at = NOW() - INTERVAL 1 MINUTE`) → page redirects, status EXPIRED.
7. Two browsers, room with quantity 1: reserve at the same time → second gets a warning toast.
8. `hotel1@layalina.test`: edit hotel 1, upload photo, add room, block dates; open `/hotel-admin/hotels/5/edit` → 403 page.
9. `admin@layalina.test`: dashboard numbers, create hotel admin, assign to hotel, deactivate a customer (they can no longer log in).
