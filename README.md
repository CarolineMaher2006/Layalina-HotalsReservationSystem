<div align="center">

# 🏨 Layalina

### Online Hotel Reservation System for Egypt

*Discover Egypt. Experience Exceptional Stays.*

`PHP 8.2+` · `MySQL 8 / MariaDB` · `Vanilla JS` · `MVC` · `English + Arabic (RTL)`

</div>

---

## 📑 Contents
1. [What is Layalina?](#1-what-is-layalina)
2. [Feature tour](#2-feature-tour)
3. [Quick start](#3-quick-start)
4. [Demo accounts](#4-demo-accounts)
5. [How it works](#5-how-it-works)
6. [Architecture](#6-architecture)
7. [Software-engineering concepts used](#7-software-engineering-concepts-used)
8. [Security](#8-security)
9. [Project structure](#9-project-structure)
10. [Configuration](#10-configuration)
11. [Testing](#11-testing)
12. [Documentation index](#12-documentation-index)
13. [Decisions that differ from the brief](#13-decisions-that-differ-from-the-brief)
14. [Known limitations](#14-known-limitations)
15. [Troubleshooting](#15-troubleshooting)

---

## 1. What is Layalina?
Layalina lets travellers **search, compare and reserve hotels across Egypt** (Cairo, Alexandria, Luxor, Aswan, Hurghada, Sharm El Sheikh, El Gouna, Marsa Alam). A reservation is **held for 10 minutes** while the customer pays through a **simulated gateway**; unpaid holds expire automatically and release the room. Hotel administrators manage their own properties, and a system administrator governs the platform.

It was built from an SRS (Software Requirements Specification) for a university Software Engineering course and is intentionally framework-free so every architectural decision is visible in the code.

| Actor | Can |
|---|---|
| **Guest** | Search, view hotels, compare, switch language, register |
| **Customer** | Reserve, pay (simulated), track reservations, edit profile, get notifications |
| **Hotel Administrator** | Edit *only assigned* hotels: info, photos, facilities, room types, prices, quantities, per-date availability; view (read-only) their reservations |
| **System Administrator** | Create hotels, manage hotel-admin/customer accounts, activate/deactivate, assign admins to hotels, monitor bookings and payments |

## 2. Feature tour

| Area | Highlights |
|---|---|
| **Search** | City, dates, guests, price range → only hotels with a room *really free on every night*. Filter by rating & facilities, sort, paginate. |
| **Exploration** | Photo gallery, facilities, room types with live availability and total price. Compare up to 3 hotels side by side. |
| **Booking** | Transactional reservation with row locking – the last room can never be sold twice. 10-minute countdown. |
| **Payment (simulated)** | Card / Mobile Wallet, choose *success* or *failure*; retry while the hold is valid; late payments rejected. **No card data is ever collected.** |
| **Tracking** | Statuses `PENDING_PAYMENT → CONFIRMED → COMPLETED` (or `EXPIRED` / `CANCELLED`), full status timeline, in-app notifications. |
| **Hotel admin** | KPI dashboard, hotel & room CRUD, photo upload, availability blocking, reservation list. |
| **System admin** | Platform KPIs, account management, assignments, bookings & payments monitor. |
| **UX** | Luxury dark/gold design system (CSS variables), responsive, toasts + confirmation dialogs, **EN ⇄ عربي with RTL layout**. |

## 3. Quick start

**Requirements:** PHP ≥ 8.2 (`pdo_mysql`, `mbstring`, `fileinfo`), MySQL 8 or MariaDB 10.5+, Apache with `mod_rewrite` *or* PHP's built-in server. XAMPP works out of the box.

```bash
# 1. Get the code
unzip Layalina.zip && cd Layalina

# 2. Create the database and load schema + seed data (seed is ~3 MB: it contains the photos)
mysql -u root -e "CREATE DATABASE layalina CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root layalina < database/schema.sql
mysql -u root --max_allowed_packet=64M layalina < database/seed.sql

# 3. Configure
cp .env.example .env        # then edit DB_USER / DB_PASS if needed

# 4a. Run with PHP's built-in server ...
php -S localhost:8000 -t public public/index.php      # → http://localhost:8000

# 4b. ... or with XAMPP: copy the folder to htdocs/Layalina → http://localhost/Layalina/
```

**XAMPP + phpMyAdmin users:** importing a 3 MB file may hit PHP limits – raise `upload_max_filesize` and `post_max_size` in `php.ini`, or use the CLI above.

**Optional but recommended – expiry cron** (the app also expires lazily, so it works without it):
```cron
* * * * * php /path/to/Layalina/bin/expire-bookings.php >> /path/to/Layalina/storage/logs/cron.log 2>&1
```
On Windows use *Task Scheduler* to run the same command every minute.

> Fonts (Google Fonts) and icons (Font Awesome) load from CDNs, so the browser needs internet access for them.

## 4. Demo accounts
All passwords: **`Layalina@123`**

| Role | Email | Notes |
|---|---|---|
| System Administrator | `admin@layalina.test` | `/admin` |
| Hotel Administrator | `hotel1@layalina.test` | manages hotels 1-4 (`hotel2`/`hotel3`/`hotel4` manage 5-8 / 9-12 / 13-16) |
| Customer | `customer@layalina.test` | has confirmed, completed and expired demo bookings |
| Customers | `nour@`, `ahmed@`, `hana@layalina.test` | |

**Try this in 2 minutes:** Search *Hurghada* with dates next month → compare two hotels → open one, **Reserve** (log in as the customer) → watch the countdown → pay with *Payment fails*, then *Payment succeeds* → see the booking and notification.

## 5. How it works

### 5.1 Booking lifecycle
```mermaid
stateDiagram-v2
    [*] --> PENDING_PAYMENT: reserve (room held 10 min)
    PENDING_PAYMENT --> CONFIRMED: payment succeeds
    PENDING_PAYMENT --> PENDING_PAYMENT: payment fails → retry
    PENDING_PAYMENT --> EXPIRED: hold ended
    PENDING_PAYMENT --> CANCELLED: customer cancels
    CONFIRMED --> COMPLETED: check-out passed
```

### 5.2 Availability (the heart of the system)
Rooms are inventory **by type and quantity**, not single rooms. For a stay, free units = `quantity − max over nights (overlapping bookings + admin blocks)`. Two stays overlap only when `existing_in < requested_out AND existing_out > requested_in`, so back-to-back stays are fine.
A booking *consumes* inventory when it is `CONFIRMED`/`COMPLETED`, or `PENDING_PAYMENT` with `expires_at > NOW()`.

### 5.3 No double booking
```mermaid
sequenceDiagram
    participant A as Customer A
    participant B as Customer B
    participant DB as MySQL
    A->>DB: BEGIN; SELECT room FOR UPDATE (lock)
    B->>DB: BEGIN; SELECT room FOR UPDATE (waits…)
    A->>DB: recompute free units = 1 → INSERT booking → COMMIT
    DB-->>B: lock released
    B->>DB: recompute free units = 0 → ROLLBACK
    B-->>B: "temporarily reserved by another customer"
```
Verified by a test that fires 8 simultaneous requests at a room with quantity 1: exactly one wins.

### 5.4 Expiry
The **database clock is authoritative** (`expires_at` vs `NOW()`); the browser countdown is cosmetic. Three layers: (1) availability queries already ignore expired holds, (2) a lazy sweep runs on search/booking/payment/dashboards, (3) a cron job `bin/expire-bookings.php`. Paying after expiry is rejected, the booking is marked `EXPIRED`, history and a notification are written.

### 5.5 Images in the database
Photos are stored as `LONGBLOB` in `images` and streamed by `/media/{id}` (ETag + long cache). `database/seed.sql` embeds each photo as **base64** and decodes it in MySQL with `FROM_BASE64()`. Admin uploads (JPG/PNG/WebP ≤ 3 MB, MIME-sniffed) go to the same table.

## 6. Architecture

```mermaid
flowchart TD
    Browser --> FC["Front Controller (public/index.php)"]
    FC --> MW["Middleware: CSRF · Auth · Role"]
    MW --> R[Router] --> C[Controllers]
    C --> V[Validators]
    C --> S[Services]
    S --> I["Repository interfaces"] --> P["PDO repositories"] --> DB[(MySQL)]
    FC -. exceptions .-> EH[Central ExceptionHandler]
```

Rules: **controllers** do HTTP only · **services** hold business rules · **repositories** hold SQL · **validators** check input · **views** contain no logic beyond display. Details and more diagrams: [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md).

## 7. Software-engineering concepts used

| Concept | Where |
|---|---|
| **SRS-driven development** | Requirements analysis + full traceability matrix (`docs/`) |
| **MVC + layered architecture** | Controllers / Services / Repositories / Views |
| **SOLID** | S: layer split · O: payment strategies & factory · L: interchangeable gateways/repositories · I: small per-aggregate interfaces · D: services depend on interfaces, wired in `config/container.php` |
| **Design patterns** | Front Controller, Repository, Service Layer, Dependency Injection, Strategy, Factory, Unit of Work, Middleware chain, State machine |
| **ACID transactions & locking** | `UnitOfWork`, `SELECT … FOR UPDATE` |
| **Centralised exception handling** | Custom exception hierarchy → one handler → JSON or flash/redirect |
| **Defensive security** | CSRF, prepared statements, bcrypt, RBAC, ownership checks, safe uploads |
| **Audit trail** | `booking_status_history`, `payments` per attempt |
| **Internationalisation** | EN/AR dictionary + RTL CSS using logical properties |
| **Automated testing** | 46 service/DB tests + 35 HTTP security tests |
| **Configuration via environment** | `.env`, no secrets in code |

Full explanations: [`docs/DESIGN_PATTERNS.md`](docs/DESIGN_PATTERNS.md).

## 8. Security
CSRF token on every POST · PDO prepared statements only · `password_hash`/`password_verify` · session ID regenerated on login, `HttpOnly` + `SameSite=Lax` (+`Secure` over HTTPS), idle timeout · server-side RBAC and hotel-ownership checks (hiding buttons is never the only defence) · IDOR-safe lookups (other users' bookings return 404) · output escaping everywhere · uploads: size cap, `finfo` MIME check, `getimagesize`, extension allow-list, SVG refused, stored in DB (nothing executable on disk) · errors never leak SQL/stack traces; logs live in `storage/logs` outside the web root · optional `FORCE_HTTPS`.

## 9. Project structure
```
Layalina/
├── app/
│   ├── Controllers/        HTTP in/out only
│   ├── Core/               Router, Container (DI), Request/Response, Session, CSRF, i18n, ExceptionHandler
│   ├── DTOs/ Models/       typed data carriers, enums
│   ├── Exceptions/         ValidationException, NotFound, Forbidden, Booking, Payment, Database…
│   ├── Middleware/         Csrf, Auth, Role
│   ├── Payment/            gateway strategies + factory
│   ├── Repositories/       Interfaces/ + Implementations/ (PDO)
│   ├── Services/           business logic
│   └── Validators/         reusable input rules
├── bin/                    expire-bookings.php (cron), start-test-db.sh
├── config/                 app, database, DI wiring
├── database/               schema.sql, seed.sql, tools/build_seed.py
├── docs/                   analysis, traceability, architecture, DB, patterns, testing
├── public/                 index.php + assets (css, js, images)
├── resources/              views/ and lang/ar.php
├── routes/web.php
├── storage/logs/           outside web root
└── tests/                  run.php, worker.php, http_smoke.sh
```

## 10. Configuration (`.env`)
| Key | Default | Meaning |
|---|---|---|
| `APP_ENV` / `APP_DEBUG` | `development` / `true` | `true` logs technical details to `storage/logs` (never shown to users) |
| `HOLD_MINUTES` | `10` | Payment window (SRS) |
| `SESSION_IDLE_MINUTES` | `120` | Idle timeout |
| `FORCE_HTTPS` | `false` | Redirect to HTTPS + secure cookies |
| `APP_TIMEZONE` | `Africa/Cairo` | PHP and DB session time zone |
| `DB_HOST/PORT/NAME/USER/PASS` | `127.0.0.1/3306/layalina/root/` | Database |

## 11. Testing
```bash
DB_NAME=layalina_test php tests/run.php          # 46 checks – reloads that DB (never use real data!)
php -S 127.0.0.1:8080 -t public public/index.php &
./tests/http_smoke.sh http://127.0.0.1:8080       # 35 checks – RBAC, CSRF, IDOR, uploads, JSON, RTL
```
What is and is **not** verified (visual QA, Apache, MySQL 8) is listed honestly in [`docs/TESTING.md`](docs/TESTING.md), with a manual checklist.

## 12. Documentation index
| Document | Content |
|---|---|
| [REQUIREMENTS_ANALYSIS](docs/REQUIREMENTS_ANALYSIS.md) | Actors, rules, workflows, SRS-vs-brief decisions |
| [REQUIREMENTS_TRACEABILITY](docs/REQUIREMENTS_TRACEABILITY.md) | Requirement → page → service → tables → status |
| [ARCHITECTURE](docs/ARCHITECTURE.md) | Layers, sequences, state machine, error flow |
| [DATABASE_DESIGN](docs/DATABASE_DESIGN.md) | ER diagram, constraints, indexes |
| [DESIGN_PATTERNS](docs/DESIGN_PATTERNS.md) | Patterns, SOLID, class diagram |
| [TESTING](docs/TESTING.md) | Results, gaps, manual checklist |

## 13. Decisions that differ from the brief
| Topic | Decision |
|---|---|
| Hold time | **10 min** (SRS) instead of 30 – set `HOLD_MINUTES=30` if preferred |
| Languages | Arabic + English added (SRS requires it) |
| Payment data | Method + outcome selector only – no card fields (safer, matches "never collect real payment info") |
| Hotel creation | System Admin creates/assigns; a Hotel Admin may also create (auto-assigned) |
| Hotel-admin bookings | Read-only (SRS) |
| Failed payment | Stays `PENDING_PAYMENT`; no `PAYMENT_FAILED` booking status |
| `COMPLETED` status | Added (SRS) |
| Newsletter | Omitted (would be a non-functional form) |
| Branded photos | Two supplied images showing real brands (Hilton, Bellagio) are not used |

## 14. Known limitations
No real payment, email or SMS. Search/availability recomputed per request (fine for demo scale; no load tests). Visual QA in real browsers and Apache/MySQL 8 runs were not performed in the build sandbox. The supplied photos are generic and not literally of the named hotels.

## 15. Troubleshooting
| Symptom | Fix |
|---|---|
| Blank/500 page | See `storage/logs/app-*.log` (set `APP_DEBUG=true`) |
| "Access denied for user" | Fix `DB_USER`/`DB_PASS` in `.env` |
| Seed import fails with *packet too large* | `--max_allowed_packet=64M` |
| Links 404 on Apache | Enable `mod_rewrite` and `AllowOverride All` |
| No images | Seed not loaded fully – reload `seed.sql` |
| Icons/fonts missing | Browser is offline (CDN) |

<div align="center"><sub>Layalina · University Software Engineering project</sub></div>
