# Design Patterns & SOLID

| Pattern | Where | Why |
|---|---|---|
| Front Controller | `public/index.php` → `Router::dispatch` | One entry point: session, language, CSRF, errors, routing. |
| Repository | `Repositories/Interfaces/*` + `Implementations/Pdo*` | All SQL lives here; services never see PDO. |
| Service Layer | `Services/*` | Business rules (availability, booking, payment, authorization). |
| Dependency Injection | `Core/Container` (constructor autowiring) + `config/container.php` | Controllers/services receive abstractions; wiring in one file. |
| Strategy | `Payment/SuccessfulPaymentGateway`, `FailedPaymentGateway` behind `PaymentGatewayInterface` | Each simulated outcome is a swappable strategy. |
| Factory | `Payment/PaymentGatewayFactory` | Chooses the strategy; `register()` adds a new one without editing `PaymentService` (Open/Closed). |
| Unit of Work (light) | `Core/UnitOfWork::run()` | Transaction boundaries without PDO in services. |
| State machine | `Models/BookingStatus::canMoveTo` + repository `setStatus(from,to)` with `WHERE status = from` | Illegal/duplicate transitions are impossible, even under races. |
| Middleware / Chain of Responsibility | `Middleware/*` | CSRF, authentication, roles. |
| Singleton | **Not used.** The container shares instances per request instead. |

SOLID: **S** controllers = HTTP only, services = rules, repositories = SQL, validators = input. **O** payment strategies/factory;
validators are rule-driven. **L** every `Pdo*Repository` honours its interface; both gateways return `GatewayResult`.
**I** small, per-aggregate repository interfaces (user, hotel, room, booking, payment). **D** services depend on interfaces,
bound in `config/container.php`. Image/notification/stats/content repositories are concrete on purpose (no second implementation → no interface).

## Class diagram — payment (Strategy + Factory) and repositories (DIP)

```mermaid
classDiagram
    class PaymentService {
      +checkout(id, user)
      +pay(id, user, method, outcome) GatewayResult
    }
    class PaymentGatewayFactory {
      +make(outcome) PaymentGatewayInterface
      +register(outcome, class)
    }
    class PaymentGatewayInterface {
      <<interface>>
      +charge(amount, method, ref) GatewayResult
    }
    class SuccessfulPaymentGateway
    class FailedPaymentGateway
    PaymentService --> PaymentGatewayFactory
    PaymentGatewayFactory ..> PaymentGatewayInterface : creates
    PaymentGatewayInterface <|.. SuccessfulPaymentGateway
    PaymentGatewayInterface <|.. FailedPaymentGateway

    class BookingService
    class BookingRepositoryInterface {
      <<interface>>
      +create() +lockForUpdate() +setStatus()
    }
    class PdoBookingRepository
    BookingService --> BookingRepositoryInterface : depends on abstraction
    BookingRepositoryInterface <|.. PdoBookingRepository
```
