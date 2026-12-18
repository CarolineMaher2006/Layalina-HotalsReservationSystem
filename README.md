
<div align="center">

# 🏨 Layalina

### Online Hotel Reservation System for Egypt

*Discover Egypt. Experience Exceptional Stays.*

[Live Demo !](https://layalina.site.je/Layalina/public/)

`PHP 8.2+` · `MySQL 8 / MariaDB` · `Vanilla JS` · `MVC` · `English + Arabic (RTL)`

</div>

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

Layalina lets travellers search, compare, and reserve hotels across Egypt, including Cairo, Alexandria, Luxor, Aswan, Hurghada, Sharm El Sheikh, El Gouna, and Marsa Alam.

A reservation is held for 10 minutes while the customer completes payment through a simulated payment gateway. Unpaid reservations expire automatically, releasing the reserved room inventory.

Hotel administrators manage their assigned properties, while a system administrator governs the entire platform.

The project was developed from a Software Requirements Specification (SRS) for a university Software Engineering course. It is intentionally framework-free so that every architectural decision is visible in the source code.

| Actor | Permissions |
| :--- | :--- |
| Guest | Search hotels, view details, compare hotels, switch languages, and register. |
| Customer | Reserve rooms, make simulated payments, track reservations, edit profiles, and receive notifications. |
| Hotel Administrator | Manage assigned hotels, including information, photos, facilities, room types, prices, quantities, and per-date availability. View assigned hotel reservations (read-only). |
| System Administrator | Create hotels, manage hotel administrators and customer accounts, activate/deactivate accounts, assign administrators to hotels, and monitor bookings and payments. |

## 2. Feature tour

| Area | Highlights |
| :--- | :--- |
| Search | Search by city, dates, guests, and price range. Only hotels with rooms available for every night are displayed. Filter by rating and facilities, sort results, and paginate. |
| Exploration | Browse hotel photo galleries, facilities, room types, live availability, and total prices. Compare up to three hotels side by side. |
| Booking | Transactional reservations with database row locking. The last available room cannot be sold twice. Includes a 10-minute countdown. |
| Payment (simulated) | Choose Card or Mobile Wallet and simulate payment success or failure. Retry while the reservation hold is valid. Late payments are rejected. No real card information is collected. |
| Tracking | Reservation statuses: `PENDING_PAYMENT`, `CONFIRMED`, `COMPLETED`, `EXPIRED`, and `CANCELLED`. Includes a complete status timeline and in-app notifications. |
| Hotel administration | KPI dashboard, hotel and room CRUD, photo uploads, availability blocking, and reservation lists. |
| System administration | Platform KPIs, account management, hotel assignments, booking monitoring, and payment monitoring. |
| User experience | Luxury dark/gold design system using CSS variables, responsive layouts, toast notifications, confirmation dialogs, and English/Arabic support with RTL layout. |

## 3. Quick start

### Requirements

- PHP 8.2 or newer.
- PHP extensions:
  - `pdo_mysql`
  - `mbstring`
  - `fileinfo`
- MySQL 8 or MariaDB 10.5+.
- Apache with `mod_rewrite`, or PHP's built-in development server.

XAMPP is also supported.

### Installation

```bash
# 1. Extract the project
unzip Layalina.zip
cd Layalina

# 2. Create the database
mysql -u root -e "CREATE DATABASE layalina CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

# 3. Import the database schema
mysql -u root layalina < database/schema.sql

# 4. Import seed data
# The seed file is approximately 3 MB because it contains hotel photos.
mysql -u root --max_allowed_packet=64M layalina < database/seed.sql

# 5. Configure the application
cp .env.example .env

# Edit .env and configure DB_USER / DB_PASS if necessary.

# 6. Start the application
php -S localhost:8000 -t public public/index.php

```

Open the application:

```text
http://localhost:8000

```

### Alternative: XAMPP

1. Copy the project folder into your XAMPP `htdocs` directory.
2. Make sure Apache and MySQL are running.
3. Create the `layalina` database using phpMyAdmin.
4. Import `database/schema.sql`.
5. Import `database/seed.sql`.
6. Configure the `.env` file.

Open:

```text
http://localhost/Layalina/

```

> **Important:** Importing a 3 MB SQL file through phpMyAdmin may exceed PHP upload limits. If this happens, increase `upload_max_filesize` and `post_max_size` in `php.ini`, or import the file using the MySQL command line.

### Automatic reservation expiry (recommended)

The application can expire reservations lazily when users interact with it. However, configuring a cron job is recommended.

On Linux, add the following cron entry:

```cron
* * * * * php /path/to/Layalina/bin/expire-bookings.php >> /path/to/Layalina/storage/logs/cron.log 2>&1

```

On Windows, use Task Scheduler to execute the same PHP script every minute.

> **Note:** Google Fonts and Font Awesome are loaded through CDNs, so an internet connection is required for their fonts and icons.

## 4. Demo accounts

All demo accounts use the following password:

* **Password:** `Layalina@123`

| Role | Email | Notes |
| --- | --- | --- |
| System Administrator | `admin@layalina.test` | System administration access (`/admin`). |
| Hotel Administrator | `hotel1@layalina.test` | Manages hotels 1–4. |
| Hotel Administrator | `hotel2@layalina.test` | Manages hotels 5–8. |
| Hotel Administrator | `hotel3@layalina.test` | Manages hotels 9–12. |
| Hotel Administrator | `hotel4@layalina.test` | Manages hotels 13–16. |
| Customer | `customer@layalina.test` | Has confirmed, completed, and expired demo bookings. |
| Customer | `nour@layalina.test` | Demo customer account. |
| Customer | `ahmed@layalina.test` | Demo customer account. |
| Customer | `hana@layalina.test` | Demo customer account. |

### Try it in two minutes

1. Open the application.
2. Search for hotels in Hurghada using dates next month.
3. Compare two hotels.
4. Open a hotel and select a room.
5. Log in using the customer demo account.
6. Make a reservation.
7. Observe the 10-minute countdown.
8. Simulate a failed payment.
9. Retry and simulate a successful payment.
10. Check the reservation details and notifications.

## 5. How it works

### 5.1 Booking lifecycle

The booking lifecycle is represented using a state machine.

```mermaid
stateDiagram-v2
    [*] --> PENDING_PAYMENT: Reserve (10-minute hold)

    PENDING_PAYMENT --> CONFIRMED: Payment succeeds
    PENDING_PAYMENT --> PENDING_PAYMENT: Payment fails (retry)
    PENDING_PAYMENT --> EXPIRED: Hold expires
    PENDING_PAYMENT --> CANCELLED: Customer cancels

    CONFIRMED --> COMPLETED: Check-out passed

```

### 5.2 Availability calculation

Rooms are managed as inventory by room type and quantity, rather than as individually tracked physical rooms.

For a requested stay:

```text
Free units = Room quantity - Maximum occupied units across all nights

```

Two reservations overlap only when:

```text
existing_check_in < requested_check_out
AND
existing_check_out > requested_check_in

```

This means consecutive stays are allowed.

A reservation consumes inventory when its status is:

* `CONFIRMED`
* `COMPLETED`
* `PENDING_PAYMENT`, provided that `expires_at > NOW()`.

Expired pending reservations do not consume inventory.

### 5.3 Preventing double bookings

The system uses database transactions and row-level locking to prevent two customers from reserving the last available room simultaneously.

```mermaid
sequenceDiagram
    participant A as Customer A
    participant B as Customer B
    participant DB as MySQL

    A->>DB: BEGIN transaction
    A->>DB: SELECT room FOR UPDATE

    B->>DB: BEGIN transaction
    B->>DB: SELECT room FOR UPDATE (waits)

    A->>DB: Recompute availability (1 unit)
    A->>DB: INSERT booking
    A->>DB: COMMIT

    DB-->>B: Lock released

    B->>DB: Recompute availability (0 units)
    B->>DB: ROLLBACK

    B-->>B: Room temporarily reserved by another customer

```

The implementation is tested using eight simultaneous requests against a room type with a quantity of one.

**Expected result:** Exactly one reservation succeeds.

### 5.4 Reservation expiry

The database clock is authoritative. Reservation validity is determined by comparing `expires_at` against `NOW()`.

The browser countdown is only a visual representation and does not determine whether a reservation is valid.

Three expiry mechanisms are implemented:

1. **Availability queries:** Automatically ignore expired pending reservations.
2. **Lazy expiration:** A cleanup process runs during search, booking, payment, and dashboard operations.
3. **Cron job:** `bin/expire-bookings.php` periodically expires outstanding reservations.

If a customer attempts to pay after expiration:

* The payment is rejected.
* The reservation is marked `EXPIRED`.
* The reservation history is updated.
* A notification is generated.

### 5.5 Images stored in the database

Hotel photos are stored as `LONGBLOB` values in the `images` table.

Images are served through:

```text
/media/{id}

```

The media endpoint supports:

* `ETag` headers.
* Long-term caching.
* Database-backed image storage.

The `database/seed.sql` file embeds images as Base64 data and decodes them using MySQL's `FROM_BASE64()` function.

Administrator uploads support:

* JPG
* PNG
* WebP
* Maximum file size: 3 MB.

Uploaded images are MIME-checked and stored in the same database table.

## 6. Architecture

Layalina follows an MVC architecture with additional service and repository layers.

```mermaid
flowchart TD
    Browser --> FC["Front Controller (public/index.php)"]

    FC --> MW["Middleware: CSRF, Authentication, Roles"]

    MW --> R["Router"]

    R --> C["Controllers"]

    C --> V["Validators"]
    C --> S["Services"]

    S --> I["Repository Interfaces"]

    I --> P["PDO Repositories"]

    P --> DB[("MySQL Database")]

    FC -.-> EH["Central Exception Handler"]

```

### Architectural responsibilities

| Component | Responsibility |
| --- | --- |
| Controllers | Handle HTTP requests and responses. |
| Services | Implement business rules and application workflows. |
| Repositories | Handle database queries and persistence. |
| Validators | Validate incoming user input. |
| Models / DTOs | Represent application data and typed objects. |
| Middleware | Handle authentication, authorization, and CSRF protection. |
| Views | Render the user interface without containing business logic. |
| Exception Handler | Centralize error handling and response generation. |

The architecture ensures separation of concerns and makes the application easier to maintain, test, and extend.

More details and diagrams are available in [`docs/ARCHITECTURE.md`](https://www.google.com/search?q=docs/ARCHITECTURE.md).

## 7. Software-engineering concepts used

The project demonstrates several important software engineering concepts and design principles.

| Concept | Implementation |
| --- | --- |
| SRS-driven development | Requirements analysis and full requirements traceability matrix. |
| MVC architecture | Separation of controllers, models, and views. |
| Layered architecture | Controllers, services, repositories, and validators. |
| SOLID principles | Single Responsibility, Open/Closed, Liskov Substitution, Interface Segregation, and Dependency Inversion. |
| Design patterns | Front Controller, Repository, Service Layer, Dependency Injection, Strategy, Factory, Unit of Work, Middleware Chain, and State Machine. |
| ACID transactions | Database transactions and row-level locking. |
| Centralized exception handling | Custom exception hierarchy and centralized exception processing. |
| Defensive security | CSRF protection, prepared statements, password hashing, RBAC, and ownership checks. |
| Audit trail | `booking_status_history` and payment records for individual attempts. |
| Internationalization | English and Arabic translations with RTL support. |
| Automated testing | 46 service/database tests and 35 HTTP security tests. |
| Environment configuration | Environment variables through `.env`, keeping configuration separate from application code. |

### SOLID principles

* **Single Responsibility Principle (SRP):** Each class has a clearly defined responsibility.
* **Open/Closed Principle (OCP):** Payment strategies allow new gateway implementations without modifying the core payment workflow.
* **Liskov Substitution Principle (LSP):** Different payment gateways and repositories can be substituted through their interfaces.
* **Interface Segregation Principle (ISP):** Interfaces are kept small and focused on specific responsibilities.
* **Dependency Inversion Principle (DIP):** Services depend on abstractions rather than concrete database implementations.

Full explanations are available in [`docs/DESIGN_PATTERNS.md`](https://www.google.com/search?q=docs/DESIGN_PATTERNS.md).

## 8. Security

Security is implemented throughout the application using multiple defensive measures.

| Security Measure | Implementation |
| --- | --- |
| CSRF protection | CSRF tokens are required for POST requests. |
| SQL injection prevention | PDO prepared statements are used for database queries. |
| Password security | `password_hash()` and `password_verify()`. |
| Session security | Session ID regeneration after login. |
| Cookie security | `HttpOnly`, `SameSite=Lax`, and `Secure` over HTTPS. |
| Session timeout | Configurable idle session timeout. |
| Role-based access control | Server-side authentication and authorization checks. |
| Ownership validation | Hotel administrators can only manage assigned hotels. |
| IDOR protection | Unauthorized access to another customer's reservations returns `404`. |
| Output escaping | User-generated content is escaped before rendering. |
| File upload validation | File size restrictions, MIME validation, `getimagesize()`, and extension allow-list. |
| SVG protection | SVG uploads are rejected. |
| File storage | Uploaded images are stored in the database instead of executable files on disk. |
| Error handling | SQL errors and stack traces are not exposed to users. |
| Logging | Application logs are stored in `storage/logs`, outside the public web root. |
| HTTPS support | Optional `FORCE_HTTPS` configuration. |

Security checks are performed on the server side. Hiding interface elements is never considered sufficient authorization.

## 9. Project structure

```text
Layalina/
│
├── app/
│   ├── Controllers/        HTTP request and response handling
│   ├── Core/               Router, Container, Request, Response,
│   │                       Session, CSRF, i18n, ExceptionHandler
│   ├── DTOs/               Typed data transfer objects
│   ├── Models/             Application models and enums
│   ├── Exceptions/         Custom exception classes
│   ├── Middleware/         CSRF, Authentication, Role
│   ├── Payment/            Payment gateway strategies and factory
│   ├── Repositories/
│   │   ├── Interfaces/     Repository contracts
│   │   └── Implementations/ PDO repositories
│   ├── Services/           Application business logic
│   └── Validators/         Reusable input validation
│
├── bin/
│   ├── expire-bookings.php Cron reservation expiry
│   └── start-test-db.sh    Test database startup script
│
├── config/
│   ├── app.php             Application configuration
│   ├── database.php        Database configuration
│   └── container.php       Dependency injection configuration
│
├── database/
│   ├── schema.sql          Database schema
│   ├── seed.sql            Sample data and images
│   └── tools/
│       └── build_seed.py   Seed generation tool
│
├── docs/
│   ├── REQUIREMENTS_ANALYSIS.md
│   ├── REQUIREMENTS_TRACEABILITY.md
│   ├── ARCHITECTURE.md
│   ├── DATABASE_DESIGN.md
│   ├── DESIGN_PATTERNS.md
│   └── TESTING.md
│
├── public/
│   ├── index.php           Application entry point
│   └── assets/
│       ├── css/
│       ├── js/
│       └── images/
│
├── resources/
│   ├── views/              Application views
│   └── lang/
│       └── ar.php          Arabic translations
│
├── routes/
│   └── web.php             Application routes
│
├── storage/
│   └── logs/               Application logs
│
└── tests/
    ├── run.php             Service and database tests
    ├── worker.php          Concurrent booking test worker
    └── http_smoke.sh       HTTP security tests

```

## 10. Configuration

Application configuration is managed through the `.env` file.

| Key | Default | Description |
| --- | --- | --- |
| `APP_ENV` | `development` | Application environment. |
| `APP_DEBUG` | `true` | Enables technical error logging. Details are never displayed to users. |
| `HOLD_MINUTES` | `10` | Reservation payment window. |
| `SESSION_IDLE_MINUTES` | `120` | Session inactivity timeout. |
| `FORCE_HTTPS` | `false` | Enables HTTPS redirection and secure cookies. |
| `APP_TIMEZONE` | `Africa/Cairo` | Application and database session timezone. |
| `DB_HOST` | `127.0.0.1` | Database server hostname. |
| `DB_PORT` | `3306` | Database server port. |
| `DB_NAME` | `layalina` | Database name. |
| `DB_USER` | `root` | Database username. |
| `DB_PASS` | *(empty)* | Database password. |

> **Important:** Update the database credentials according to your local MySQL configuration. For production environments, disable debug mode and configure HTTPS.

## 11. Testing

The project includes automated service/database tests and HTTP security tests.

### Service and database tests

```bash
DB_NAME=layalina_test php tests/run.php

```

Expected result:

```text
46 checks

```

> **Warning:** The test runner reloads the specified test database. Never use your production database or a database containing real user data.

### HTTP security tests

First, start the application:

```bash
php -S 127.0.0.1:8080 -t public public/index.php

```

Then run:

```bash
./tests/http_smoke.sh [http://127.0.0.1:8080](http://127.0.0.1:8080)

```

Expected result:

```text
35 checks

```

The HTTP tests cover:

* Role-based access control (RBAC).
* CSRF protection.
* IDOR protection.
* File upload validation.
* JSON responses.
* Arabic and RTL support.

### Testing documentation

The project documentation distinguishes between verified tests and features that have not been fully tested.

Visual QA, Apache compatibility, and MySQL 8 testing are documented in [`docs/TESTING.md`](https://www.google.com/search?q=docs/TESTING.md). The document also includes a manual testing checklist.

## 12. Documentation index

The `docs/` directory contains the project's software engineering documentation.

| Document | Description |
| --- | --- |
| [`REQUIREMENTS_ANALYSIS.md`](https://www.google.com/search?q=docs/REQUIREMENTS_ANALYSIS.md) | Actors, business rules, workflows, and SRS-versus-brief decisions. |
| [`REQUIREMENTS_TRACEABILITY.md`](https://www.google.com/search?q=docs/REQUIREMENTS_TRACEABILITY.md) | Requirement-to-page, service, database table, and implementation status mapping. |
| [`ARCHITECTURE.md`](https://www.google.com/search?q=docs/ARCHITECTURE.md) | Application layers, sequence diagrams, state machine, and error handling. |
| [`DATABASE_DESIGN.md`](https://www.google.com/search?q=docs/DATABASE_DESIGN.md) | Entity Relationship Diagram (ERD), database constraints, and indexes. |
| [`DESIGN_PATTERNS.md`](https://www.google.com/search?q=docs/DESIGN_PATTERNS.md) | Design patterns, SOLID principles, and class diagrams. |
| [`TESTING.md`](https://www.google.com/search?q=docs/TESTING.md) | Automated test results, testing gaps, and manual testing checklist. |

## 13. Decisions that differ from the brief

Some implementation decisions were made based on the SRS, security considerations, and practical project requirements.

| Topic | Decision |
| --- | --- |
| Reservation hold time | 10 minutes according to the SRS instead of 30 minutes. Can be changed using `HOLD_MINUTES=30`. |
| Languages | English and Arabic are supported, including RTL layout. |
| Payment information | Only payment method and simulated outcome are collected. No real card information is requested. |
| Hotel creation | System administrators can create and assign hotels. Hotel administrators may also create hotels that are automatically assigned to them. |
| Hotel administrator bookings | Reservation information is read-only for hotel administrators, according to the SRS. |
| Failed payments | Failed payments keep the reservation in `PENDING_PAYMENT` while the hold remains valid. There is no separate `PAYMENT_FAILED` booking status. |
| Completed reservations | A `COMPLETED` status is included. |
| Newsletter | Omitted because it would otherwise be a non-functional form. |
| Branded photos | Two supplied images displaying real brands (Hilton and Bellagio) are not used. |

## 14. Known limitations

The following limitations are known:

* No real payment gateway integration.
* No email or SMS notification integration.
* Search and availability are recalculated on each request.
* The application has not undergone formal load testing.
* Visual QA in real browsers was not performed in the build sandbox.
* Apache and MySQL 8 compatibility were not verified in the build sandbox.
* Supplied hotel photos are generic and may not represent the actual named hotels.

These limitations are documented to distinguish implemented and tested functionality from future improvements.

## 15. Troubleshooting

| Problem | Possible solution |
| --- | --- |
| Blank page or HTTP 500 error | Check `storage/logs/app-*.log` and enable `APP_DEBUG=true` during development. |
| Access denied for database user | Verify `DB_USER` and `DB_PASS` in `.env`. |
| Seed import fails with packet too large | Use `--max_allowed_packet=64M` when importing the seed file. |
| Apache links return 404 | Enable `mod_rewrite` and `AllowOverride All`. |
| Hotel images are missing | Verify that `seed.sql` was imported successfully. |
| Fonts or icons are missing | Check your internet connection because external CDNs are used. |
| Reservation expires unexpectedly | Verify the database timezone and `HOLD_MINUTES` configuration. |
| Database connection fails | Ensure MySQL is running and the database exists. |

---

🏨 **Layalina** · Thebes Academy-CS Software Engineering Project
