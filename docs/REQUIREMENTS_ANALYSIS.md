# Layalina — Requirements Analysis

Sources: `SRS_V2_2_.docx` (primary, v1.0, 18/12/2026) and the Master Prompt (secondary).
Where they disagree, **the SRS wins** and the decision is recorded in §7.

## 1. Actors and permissions

| Actor | Can do | Cannot do |
|---|---|---|
| Guest | Search hotels, view hotel/room details, compare hotels, switch language, register, log in | Reserve, pay, see dashboards |
| Customer | Everything a guest can + reserve, pay (simulated), track *own* reservations, edit *own* profile, receive notifications | See other customers' data, any admin page |
| Hotel Administrator | Edit **only assigned** hotels: info, images, facilities, room types, prices, quantities, date availability; **view-only** list of reservations of assigned hotels | Touch other hotels / their bookings, edit bookings, manage accounts |
| System Administrator | Create hotels, create/manage Hotel-Admin + Customer accounts, activate/deactivate, assign admins to hotels, monitor bookings/payments/platform, platform-wide hotel edits | Book/pay as a customer |

### Use-case overview

```mermaid
flowchart LR
    G([Guest]) --> UC1(Search hotels) & UC2(View details) & UC3(Compare hotels) & UC4(Register / Log in)
    C([Customer]) --> UC5(Reserve a room) & UC6(Pay - simulated) & UC7(Track reservations) & UC8(Edit profile)
    H([Hotel Admin]) --> UC9(Manage own hotels & rooms) & UC10(Set availability) & UC11(View reservations)
    S([System Admin]) --> UC12(Manage accounts) & UC13(Create hotels & assign admins) & UC14(Monitor bookings & payments)
    C -.is a.-> G
```

## 2. Functional requirements (SRS §3.2) → checklist

Feature 1 Account management: FR-1.1 … FR-1.7 (register, login, logout, RBAC, profile, admin manages hotel-admins and customers).
Feature 2 Hotel search: FR-2.1 … FR-2.5 (city, dates, guests, price range, **only hotels with real availability**).
Feature 3 Hotel information: FR-3.1 … FR-3.6 (info, images, facilities, room types, prices, date-aware availability).
Feature 4 Hotel management: FR-4.1 … FR-4.7 (info, images, facilities, rooms, prices, per-date availability, ownership restriction).
Feature 5 Booking management: FR-5.1 … FR-5.13 (reserve, record data, unique ID, PENDING_PAYMENT, no double booking, price snapshot, admin view, auto status update, customer view, hold, **expire + release**, notify).
Feature 6 Payment: FR-6.1 … FR-6.7 (pay page, Card / Mobile Wallet, simulated gateway, result, CONFIRMED, payment record, retry while window valid).
Feature 7 Tracking: FR-7.1 (history: confirmed, expired, completed).
Feature 8 System administration: FR-8.1 … FR-8.6.
Non-functional: PR-4.1.1–4.1.5, SR-4.2.1–4.2.7, SQ-4.3.1–4.3.4, OR-5.1 (Arabic + English), DC1–DC12.

## 3. Entities and relationships

users 1—N bookings; hotels 1—N rooms; rooms 1—N bookings; bookings 1—N payments; bookings 1—N booking_status_history;
users N—M hotels via hotel_admin_assignments; hotels N—M facilities via hotel_facilities; cities 1—N hotels;
hotels/rooms N—M images via hotel_images/room_images; rooms 1—N room_availability_blocks; users 1—N notifications.

## 4. Business rules

1. Reservation hold = `HOLD_MINUTES` (10 per SRS) measured by the **database clock** (`expires_at`).
2. A booking consumes inventory when `CONFIRMED`, or `PENDING_PAYMENT` and `expires_at > NOW()`.
3. Availability is **per night**: units free = room quantity − max over the nights of (consuming bookings + admin blocks). Check-out day is free (`existing_in < req_out AND existing_out > req_in`).
4. Total price = nights × room price at creation; frozen on the booking (FR-5.6).
5. Failed payment keeps the booking `PENDING_PAYMENT` (SRS U6) and may be retried until expiry; every attempt is a `payments` row.
6. Expired / cancelled / late payment can never confirm a booking.
7. Admin may not block units that are in use by consuming bookings (SRS U12).
8. Deactivated accounts cannot log in. Hotel admins only reach hotels in `hotel_admin_assignments`.
9. `CONFIRMED` bookings whose check-out date has passed become `COMPLETED`.
10. Guests can browse; booking/payment require login (SRS key feature 8).

## 5. Workflows

Search → hotel details (dates carried) → Reserve → (lock room row, recompute availability, insert PENDING_PAYMENT with expiry) → Pay page with countdown → simulated gateway → CONFIRMED + notification, or FAILED payment + retry, or EXPIRED by cron / lazy sweep + notification.

## 6. Implicit requirements added

Image storage (BLOB, served by `/media/{id}`), notifications table (FR-5.13), status history (audit), CSRF, secure uploads, central exception handler + toasts + flash, i18n/RTL, pagination, session idle timeout, seed data, cron script, local run docs.

## 7. Ambiguities and decisions

| # | Conflict / ambiguity | Decision |
|---|---|---|
| D1 | Hold time: SRS 10 min vs prompt 30 min | **10 minutes** (SRS primary). One value: `HOLD_MINUTES` in `.env`. |
| D2 | SRS requires Arabic + English (DC9, OR-5.1); prompt silent | Implemented: language switcher, `lang/ar.php`, RTL layout. |
| D3 | SRS payment: card or wallet "enters payment information" vs prompt "never collect payment info" | Method selector + **outcome selector** only. No card number is requested, sent, or stored. |
| D4 | SRS A6: hotels created by System Admin; prompt: hotel admin "create hotel" | Both allowed. System Admin creates and assigns; a Hotel Admin may also create a hotel, which is auto-assigned to them. |
| D5 | SRS U13: hotel admin bookings **view-only** | View-only. |
| D6 | Prompt `PAYMENT_FAILED` status vs SRS "stays Pending Payment" | Not a booking status; failure is a `payments.status = FAILED` row. |
| D7 | SRS status `Completed` missing from prompt | Added (`COMPLETED`). `CANCELLED` kept for customer cancellation of a pending booking. |
| D8 | SRS: one room per reservation | One room unit per booking; multiple guests up to capacity. |
| D9 | Comparison persistence | Session-only list (max 3 hotels); no table needed. |
| D10 | Images: new requirement — store as binary in DB, seed decodes them | `images.data LONGBLOB`; `seed.sql` uses `FROM_BASE64()`; uploads also go to the DB. Served with cache headers by `MediaController`. |
| D11 | HTTPS (DC4/SR-4.2.5) | App sets Secure cookies + redirects when `FORCE_HTTPS=true`; TLS itself is a web-server setting. |
| D12 | COMET/UML (DC10/11) | Documentation-process constraints; not code. Out of scope of this deliverable. |
| D13 | Real hotel photos | Photos supplied by the team are used; two branded ones (Hilton, Bellagio) are *not* used. |
