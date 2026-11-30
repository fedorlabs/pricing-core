# pricing-core

Backend service responsible for price calculation, pricing rules management, price versioning and audit history in a B2B environment.

## Architecture

Modular Monolith with DDD-inspired structure. Each module has clear boundaries and communicates through domain events.

```
src/
 ├── Pricing/          # Core: price calculation, versioning
 │   ├── Domain/       # Entities, Value Objects, Repository interfaces, Events
 │   ├── Application/  # Use-cases, DTOs, Services
 │   ├── Infrastructure/ # Doctrine repositories
 │   └── Api/          # REST controllers
 │
 ├── Rule/             # Pricing rules engine
 │   ├── Domain/       # PricingRule entity, conflict detection
 │   ├── Application/  # Rule management service
 │   ├── Infrastructure/
 │   └── Api/
 │
 ├── Product/          # Minimal product context
 ├── Customer/         # Minimal customer context (with tiers)
 ├── Audit/            # Audit trail for all price changes
 ├── Notification/     # Async event handlers (recalculation)
 └── Shared/           # Common Value Objects (Money, Uuid, DateRange)
```

## Key Business Cases

### Price Calculation
- Base price from product catalog
- Rules applied in priority order (lower number = higher priority)
- Supports: percentage discount, fixed discount, percentage surcharge, fixed surcharge, price override
- Override rules stop further rule processing
- Deterministic conflict resolution (same priority → creation order)

### Versioning
- Prices are never modified in place
- Each change creates a new version with `valid_from` / `valid_to`
- Previous version is expired automatically
- Full version history is preserved

### Conflict Handling
- ConflictDetector validates new rules against existing ones
- Same priority + same type + overlapping date range + same scope = conflict
- Conflicts are rejected at creation time with detailed error messages

### Audit Trail
- Every price calculation and version publish is recorded
- Tracks: who, what, when, why
- Async processing via Symfony Messenger

## Tech Stack

| Component | Technology |
|-----------|-----------|
| Framework | Symfony 7.2 |
| Language | PHP 8.4 |
| ORM | Doctrine ORM 3 |
| Database | PostgreSQL 16 |
| Message Queue | RabbitMQ (AMQP) |
| Async Processing | Symfony Messenger |
| Testing | PHPUnit 12 |
| Static Analysis | PHPStan (level 6) |
| Code Style | PHP-CS-Fixer |

## API Endpoints

```
POST   /api/prices/calculate              # Calculate price for product/customer
POST   /api/prices/rules                  # Create pricing rule
GET    /api/prices/{productId}/{customerId?} # Get current active price
GET    /api/prices/history?product_id=...  # Price version history
GET    /api/audit/{entityType}/{entityId}  # Audit trail for entity
```

## Getting Started

### With Docker

```bash
make build
make up
make migrate
```

### Local Development

```bash
composer install
# Configure DATABASE_URL and MESSENGER_TRANSPORT_DSN in .env.local
php bin/console doctrine:migrations:migrate
php -S localhost:8080 -t public
```

### Running Tests

```bash
make test          # Run all tests
make analyze       # PHPStan static analysis
make lint          # Check code style
make lint-fix      # Fix code style
```

### Messenger Worker

```bash
make worker        # Process async messages
```

## Design Decisions

### Why Modular Monolith
- Clear module boundaries without network overhead
- Each module can be extracted to a microservice later
- Shared database with isolated entity mappings

### Why no DSL / Expression Language for rules
- Explicit PHP classes are easier to test and debug
- Strategy pattern provides enough flexibility
- Predictability over cleverness

### Idempotency
- Price recalculation can be safely retried
- Messenger retry strategy with exponential backoff
- Duplicate events produce the same result

### Concurrency
- Doctrine optimistic locking on price versions
- Active price is expired before new one is published
- Rule conflicts detected before persistence

## Project Structure Rationale

Each module follows the same layered structure:

- **Domain** — Entities, Value Objects, Repository interfaces, Domain Events. No framework dependencies.
- **Application** — Use-cases, DTOs, Service orchestration. Depends on Domain only.
- **Infrastructure** — Doctrine repositories, external service adapters. Implements Domain interfaces.
- **Api** — HTTP controllers. Thin layer that delegates to Application services.
