# Architecture

## Layers (strict, one-directional dependencies)

```mermaid
flowchart TD
    Browser["Browser<br/>HTML · CSS · vanilla JS"] -->|HTTP| FC["Front Controller<br/>public/index.php"]
    FC --> MW["Middleware<br/>CSRF · Auth · Role"]
    MW --> R[Router]
    R --> C["Controllers<br/>HTTP in / HTTP out"]
    C --> V[Validators]
    C --> S["Services<br/>business rules"]
    S --> RI["Repository interfaces"]
    RI --> RP["PDO repositories<br/>only place with SQL"]
    RP --> DB[(MySQL)]
    C --> VW["Views (PHP templates)"]
    FC -. any exception .-> EH["ExceptionHandler<br/>central · logs · JSON or redirect"]
```

## Folder map

| Path | Responsibility |
|---|---|
| `public/` | Web root: `index.php`, `assets/` (CSS, JS, SVG) |
| `app/Core` | Router, Container (DI), Request/Response, Session, CSRF, Flash, i18n, ExceptionHandler, UnitOfWork |
| `app/Controllers` | Translate HTTP ↔ services. No SQL, no business rules, no `try/catch`. |
| `app/Services` | Availability, Booking, Payment, Expiration, Auth, HotelManagement, Admin, Notification… |
| `app/Repositories` | `Interfaces/` contracts + `Implementations/Pdo*` |
| `app/Payment` | Gateway strategies + factory |
| `app/Validators`, `app/DTOs`, `app/Models` | Input rules · typed data carriers · enums/value objects |
| `resources/views`, `resources/lang` | Templates and Arabic dictionary |
| `bin/` | Cron script, test-DB helper |
| `storage/logs` | Logs, **outside** the web root |

## Booking a room — sequence

```mermaid
sequenceDiagram
    actor C as Customer
    participant BC as BookingController
    participant BS as BookingService
    participant AV as AvailabilityService
    participant DB as MySQL
    C->>BC: POST /booking (room, dates, guests, CSRF)
    BC->>BC: BookingValidator
    BC->>BS: createTemporary()
    BS->>DB: BEGIN
    BS->>DB: SELECT room … FOR UPDATE (lock)
    BS->>AV: free units for every night?
    AV->>DB: overlapping bookings + blocks
    alt no room left
        BS-->>C: BookingException → warning toast
    else available
        BS->>DB: INSERT booking PENDING_PAYMENT, expires_at = NOW()+10 min
        BS->>DB: COMMIT
        BS-->>C: redirect to /payment/{id}
    end
```

## Booking state machine

```mermaid
stateDiagram-v2
    [*] --> PENDING_PAYMENT: reserve (room held)
    PENDING_PAYMENT --> CONFIRMED: simulated payment succeeds
    PENDING_PAYMENT --> PENDING_PAYMENT: payment fails (retry allowed)
    PENDING_PAYMENT --> EXPIRED: 10 min elapsed (cron / lazy sweep / late pay)
    PENDING_PAYMENT --> CANCELLED: customer cancels
    CONFIRMED --> COMPLETED: check-out date passed
    EXPIRED --> [*]
    CANCELLED --> [*]
    COMPLETED --> [*]
```

## Simulated payment

```mermaid
flowchart TD
    A[POST /payment/id] --> B{Booking belongs<br/>to this customer?}
    B -- no --> X1[404]
    B -- yes --> C{Still PENDING and<br/>DB clock before expires_at?}
    C -- expired --> X2[Mark EXPIRED, release room, reject payment]
    C -- already paid --> X3[Reject]
    C -- yes --> D[PaymentGatewayFactory picks strategy]
    D --> E{Gateway result}
    E -- success --> F[payment SUCCESSFUL → booking CONFIRMED → notification]
    E -- failure --> G[payment FAILED → stays PENDING → retry until expiry]
```

All steps run in **one transaction with the booking row locked**, so a late or duplicate payment can never confirm the wrong booking.

## Centralised error handling

```mermaid
flowchart LR
    T["throw ValidationException / NotFound / Forbidden /<br/>Booking / Payment / Database / any Throwable"] --> H[ExceptionHandler]
    H --> L{AJAX / JSON?}
    L -- yes --> J["{success:false, message, errors, data}<br/>+ proper HTTP status"]
    L -- no --> K{Type}
    K -- Validation --> F1["flash + old input + field errors → redirect back"]
    K -- Unauthorized --> F2[flash → login]
    K -- Forbidden/404 --> F3[styled error page]
    K -- Booking/Payment --> F4[flash toast → redirect back]
    K -- unexpected --> F5["log details to storage/logs<br/>friendly message only"]
```

The browser shows messages with `Notify.success / error / warning / info / confirm` (toasts and modal dialogs, gold-on-dark, accessible).
