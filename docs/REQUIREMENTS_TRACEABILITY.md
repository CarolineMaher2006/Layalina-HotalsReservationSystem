# Requirements Traceability

Status legend: **Done + tested** = covered by `tests/run.php` and/or `tests/http_smoke.sh` (see TESTING.md);
**Done** = implemented and exercised by page-load smoke tests only; nothing is marked done unless the code exists.

| Req. | Requirement | Page / interface | Controller → Service | Tables | Status |
|---|---|---|---|---|---|
| FR-1.1 | Register account | `/register` | AuthController → AuthService | users | Done + tested |
| FR-1.2 | Log in | `/login` | AuthController → AuthService | users | Done + tested |
| FR-1.3 | Log out | navbar / sidebar button | AuthController → AuthService | session | Done |
| FR-1.4 | Role-based access | all protected routes | RoleMiddleware / HotelManagementService policy | users, hotel_admin_assignments | Done + tested |
| FR-1.5 | Edit own profile | `/account/profile` | CustomerController → AuthService | users | Done |
| FR-1.6 | Admin manages Hotel Admins | `/admin/users?role=HOTEL_ADMIN`, create/edit | AdminController → AdminService | users | Done + tested |
| FR-1.7 | Admin manages customers | `/admin/users?role=CUSTOMER`, activate/deactivate | AdminController → AdminService | users | Done + tested |
| FR-2.1 | Search by city | home + `/hotels` search panel | HotelController → HotelService, SearchValidator | hotels, cities | Done + tested |
| FR-2.2 | Search by dates | same | same + AvailabilityService | bookings, room_availability_blocks | Done + tested |
| FR-2.3 | Search by guests | same | same | rooms | Done + tested |
| FR-2.4 | Price range | same | same | rooms | Done + tested |
| FR-2.5 | Show only available hotels | `/hotels` | HotelService::search | rooms, bookings, blocks | Done + tested |
| FR-3.1/3.2 | Hotel info + images | `/hotels/{id}` gallery | HotelController::show → HotelService | hotels, hotel_images, images | Done |
| FR-3.3 | Facilities | hotel page, filters, compare | HotelService | facilities, hotel_facilities | Done |
| FR-3.4 | Room types | hotel page room cards | HotelService::details | rooms, room_images | Done |
| FR-3.5 | Prices | room cards, cards "From …" | HotelService | rooms | Done |
| FR-3.6 | Availability for chosen dates | room cards + `/api/rooms/{id}/quote` | HotelService, AvailabilityService | bookings, blocks | Done + tested |
| (Exploration) | Compare hotels | `/compare` | HotelController → HotelService::compare, ComparisonService | hotels, rooms, facilities | Done |
| FR-4.1 | Edit hotel info | `/hotel-admin/hotels/{id}/edit` | HotelAdminController → HotelManagementService | hotels | Done + tested (auth) |
| FR-4.2 | Hotel images | same, upload/cover/delete | HotelManagementService, ImageService | hotel_images, images | Done + tested |
| FR-4.3 | Facilities | same | HotelManagementService | hotel_facilities | Done |
| FR-4.4 | Room types / quantity | `/hotel-admin/hotels/{id}/rooms`, room form | HotelManagementService | rooms | Done + tested (quantity guard) |
| FR-4.5 | Prices | room form | HotelManagementService | rooms | Done |
| FR-4.6 | Per-date availability | `/hotel-admin/rooms/{id}/availability` | HotelManagementService::addBlock | room_availability_blocks | Done + tested |
| FR-4.7 | Only assigned hotels | every hotel-admin route | HotelManagementService::authorizeHotel | hotel_admin_assignments | Done + tested |
| FR-5.1/5.2 | Reserve; capture data | "Reserve this room" | BookingController → BookingService | bookings | Done + tested |
| FR-5.3 | Unique booking ID | reference `LYL-XXXXXXXX` | BookingService | bookings (unique) | Done |
| FR-5.4 | Status PENDING_PAYMENT | payment page | BookingService | bookings, booking_status_history | Done + tested |
| FR-5.5 | No double booking | transaction + `SELECT … FOR UPDATE` | BookingService, AvailabilityService | rooms, bookings | Done + tested (8 parallel requests) |
| FR-5.6 | Price frozen | booking summary | BookingService | bookings.price_per_night/total_price | Done + tested |
| FR-5.7 | Admin views reservations (read-only) | `/hotel-admin/bookings` | HotelAdminController → BookingService | bookings, users | Done + tested (scoping) |
| FR-5.8 | Auto status update | cron + lazy sweep | BookingExpirationService | bookings | Done + tested |
| FR-5.9 | Customer views reservations | `/account`, `/account/bookings`, detail | CustomerController → BookingService | bookings | Done + tested (IDOR) |
| FR-5.10/5.11 | Hold room 10 min (configurable) | countdown on payment page | BookingService, `HOLD_MINUTES` | bookings.expires_at | Done + tested |
| FR-5.12 | Expire & release inventory | cron `bin/expire-bookings.php` | BookingExpirationService | bookings, history | Done + tested |
| FR-5.13 | Notify customer of status change | bell count, `/account/notifications`, toasts | NotificationService | notifications | Done + tested (expiry) |
| FR-6.1–6.3 | Payment page, Card/Wallet, simulated gateway | `/payment/{id}` | PaymentController → PaymentService → PaymentGatewayFactory | payments | Done + tested |
| FR-6.4/6.5 | Result → CONFIRMED | toast + booking detail | PaymentService | bookings, payments | Done + tested |
| FR-6.6 | Payment record | booking detail, admin payments | PaymentService | payments | Done + tested |
| FR-6.7 | Retry after failure while window valid | payment page | PaymentService | payments | Done + tested |
| FR-7.1 | Reservation history/status | `/account/bookings?scope=past`, timeline | CustomerController → BookingService | bookings, booking_status_history | Done |
| FR-8.1–8.3 | Admin accounts, activate/deactivate | `/admin/users` | AdminController → AdminService | users | Done + tested |
| FR-8.4 | Assign hotel admins | `/admin/assignments` | AdminService | hotel_admin_assignments | Done |
| FR-8.5 | Monitor bookings/payments | `/admin/bookings`, `/admin/payments`, `/admin` | AdminController | bookings, payments, history | Done |
| FR-8.6 | Create hotels | `/hotel-admin/hotels/create` (sysadmin: + assign) | HotelAdminController → HotelManagementService | hotels | Done |
| PR-4.1 | Performance | indexes, batched availability queries | — | — | Designed; **no load testing done** |
| SR-4.2.1/2 | Passwords / validation | bcrypt (`password_hash`), validators | AuthService, Validators | users | Done + tested |
| SR-4.2.3/4 | RBAC / ownership | middleware + policy | RoleMiddleware | — | Done + tested |
| SR-4.2.5 | HTTPS | `FORCE_HTTPS` + secure cookies | front controller | — | Code done; TLS is a web-server setting, **not tested** |
| SR-4.2.6/7 | Sessions / CSRF | secure cookies, regeneration, idle timeout | Session, CsrfMiddleware | — | Done + tested (CSRF) |
| SQ-4.3 | Maintainability / reliability | layered MVC, transactions | — | — | Done |
| OR-5.1 | Arabic + English | language switch, RTL | LangController, `resources/lang/ar.php` | — | Done + tested (rtl + text); **visual RTL check pending** |
| (Prompt §11) | Central error handling + toasts | `ExceptionHandler`, `Notify` JS, Flash | core | — | Done + tested |
| (Prompt §12) | Images stored as BLOB, decoded from seed | `/media/{id}` | MediaController | images | Done + tested |
| Not implemented | Newsletter section | — | — | — | Deliberately omitted (prompt: "if implemented"; it would be a non-functional button) |
