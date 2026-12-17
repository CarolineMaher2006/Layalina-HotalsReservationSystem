# Database Design

MySQL 8 / MariaDB 10.5+ · InnoDB · utf8mb4 · created by `database/schema.sql`, populated by `database/seed.sql`.

## Entity-relationship diagram

```mermaid
erDiagram
    USERS ||--o{ BOOKINGS : makes
    USERS ||--o{ HOTEL_ADMIN_ASSIGNMENTS : "is assigned"
    USERS ||--o{ NOTIFICATIONS : receives
    CITIES ||--o{ HOTELS : contains
    HOTELS ||--o{ HOTEL_ADMIN_ASSIGNMENTS : "managed through"
    HOTELS ||--o{ ROOMS : offers
    HOTELS ||--o{ HOTEL_IMAGES : has
    HOTELS ||--o{ HOTEL_FACILITIES : provides
    FACILITIES ||--o{ HOTEL_FACILITIES : "listed in"
    ROOMS ||--o{ ROOM_IMAGES : has
    ROOMS ||--o{ ROOM_AVAILABILITY_BLOCKS : "blocked by"
    ROOMS ||--o{ BOOKINGS : "reserved as"
    HOTELS ||--o{ BOOKINGS : receives
    BOOKINGS ||--o{ PAYMENTS : "paid by"
    BOOKINGS ||--o{ BOOKING_STATUS_HISTORY : audited
    BOOKINGS ||--o{ NOTIFICATIONS : triggers
    IMAGES ||--o{ HOTEL_IMAGES : "binary of"
    IMAGES ||--o{ ROOM_IMAGES : "binary of"
    IMAGES ||--o{ CITIES : "cover of"

    USERS { int id PK
            string email UK
            string password_hash
            enum role "CUSTOMER|HOTEL_ADMIN|SYSTEM_ADMIN"
            bool is_active }
    HOTELS { int id PK
             int city_id FK
             string name
             tinyint star_rating "CHECK 1-5"
             bool is_featured
             bool is_active }
    ROOMS { int id PK
            int hotel_id FK
            string bed_type
            tinyint capacity
            decimal price_per_night "CHECK >= 0"
            smallint quantity "units of this type" }
    BOOKINGS { int id PK
               string reference UK
               int user_id FK
               int room_id FK
               date check_in
               date check_out "CHECK > check_in"
               decimal total_price "price snapshot"
               enum status
               datetime expires_at "authoritative deadline" }
    PAYMENTS { int id PK
               int booking_id FK
               enum method "CARD|WALLET"
               enum status "SUCCESSFUL|FAILED"
               string gateway_ref }
    IMAGES { int id PK
             string mime_type
             longblob data }
    ROOM_AVAILABILITY_BLOCKS { int id PK
                               int room_id FK
                               date start_date
                               date end_date
                               int units }
```

## Table guide

| Table | Purpose | Notes |
|---|---|---|
| `users` | All accounts | Role is an `ENUM` (3 fixed roles, no extra join). `password_hash` = bcrypt. |
| `cities` | Destinations | Bilingual name + tagline, cover image. |
| `hotels` | Properties | `is_active` = soft delete; bilingual name/address/description. |
| `hotel_admin_assignments` | Which Hotel Admin manages which hotel | `UNIQUE(user_id, hotel_id)`; basis of server-side ownership checks. |
| `rooms` | Room **types** | `quantity` = how many physical rooms of this type exist. |
| `room_availability_blocks` | Admin-set unavailability | `units` rooms blocked for `[start, end)`. |
| `bookings` | Reservations | Price snapshot, `expires_at`, `status`. |
| `payments` | Every simulated attempt | Failed attempts are rows, not a booking status. |
| `booking_status_history` | Audit trail | One row per transition. |
| `notifications` | In-app messages | EN + AR text stored together. |
| `images` | **Photos as binary** | `LONGBLOB`, served by `/media/{id}`. |
| `facilities`, `hotel_facilities` | Many-to-many amenities | |
| `testimonials` | Home-page quotes | |

## How availability is computed

```mermaid
flowchart LR
    A[Room type quantity] --> M{{"free units on night N =<br/>quantity − bookings − blocks"}}
    B["Consuming bookings<br/>CONFIRMED / COMPLETED<br/>or PENDING with expires_at &gt; NOW()"] --> M
    C[Admin blocks] --> M
    M --> R["Stay is bookable if the<br/>MINIMUM free units over all nights ≥ 1"]
```

Overlap rule used everywhere: `existing_check_in < requested_check_out AND existing_check_out > requested_check_in`
(so one guest's check-out day is another's check-in day).

## Integrity & performance

* **Constraints**: FKs on every relation; `UNIQUE` (email, booking reference, assignment); `CHECK` (stars, price ≥ 0, capacity ≥ 1, `check_out > check_in`, block end > start).
* **Indexes**: `bookings(room_id, check_in, check_out)` → overlap queries · `bookings(status, expires_at)` → expiry job · `bookings(user_id, created_at)` → customer lists · `rooms(price_per_night)` · `hotels(city_id, is_active)`.
* **Concurrency**: `SELECT … FROM rooms WHERE id = ? FOR UPDATE` inside a transaction serialises reservations of one room type.
* **Authoritative clock**: `expires_at = DATE_ADD(NOW(), INTERVAL n MINUTE)`; comparisons use `NOW()`; PHP and the DB session share one time zone.
* **Images**: `seed.sql` stores each photo as base64 and decodes it with `FROM_BASE64()` into `images.data` (36 photos, ≈2.4 MB). A photo is deleted only when no hotel/room/city references it.
