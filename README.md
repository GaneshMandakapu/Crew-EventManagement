# Event & Shift Manager

A production-style Contao 5 extension demonstrating clean domain logic, business rule enforcement, and maintainable architecture for managing events, shifts, and crew assignments.

## 📋 What This Project Does

This bundle provides a backend management system for event planning and crew scheduling. It enables:

- **Event Management**: Create and manage events with draft, active, and archived states
- **Shift Planning**: Define shifts within events with specific time ranges and crew requirements
- **Crew Assignment**: Assign crew members to shifts with capacity constraints and status tracking
- **Business Rule Enforcement**: Validates time ranges, capacity limits, and immutability of archived events
- **Webhook Integration**: Sends notifications when assignments are created

## 🎯 Why This Architecture?

This project follows **clean architecture principles** with clear separation of concerns:

### Domain Layer (`src/Domain/`)
- **Entities**: Core business objects (`Event`, `Shift`, `Assignment`) with behavior and relationships
- **Value Objects**: Immutable domain concepts (`TimeRange`) with validation
- **Services**: Business rule enforcement (`ShiftValidator`, `AssignmentCapacityChecker`, `EventGuard`)

**Why?** Domain logic is isolated from infrastructure concerns, making it testable and reusable.

### Application Layer (`src/Application/UseCase/`)
- Orchestrates domain services and infrastructure
- Encapsulates specific business operations (`CreateShift`, `CreateAssignment`)

**Why?** Clear entry points for business operations with transaction boundaries.

### Infrastructure Layer (`src/Infrastructure/`)
- **Persistence**: Custom repositories for complex queries
- **Webhook**: External integration with failure handling

**Why?** Technical details don't pollute domain logic; easy to swap implementations.

### Contao Integration (`contao/`)
- **DCA**: Backend UI configuration with custom labels
- **Config**: Module registration
- **Languages**: Translatable labels

**Why?** Leverages Contao's strengths while keeping business logic independent.

## 🧠 Business Rules Implemented

1. **Shift Time Validation**: End time must be after start time
2. **Event Date Range**: Shifts must fall within event boundaries
3. **Capacity Enforcement**: Shifts cannot exceed required crew count
4. **Archived Events**: Read-only, cannot be modified
5. **Assignment Notifications**: Webhook sent on assignment creation (with graceful failure handling)

## 🛠 Installation

### Requirements
- PHP 8.2+
- Contao 5
- Symfony 6+
- MySQL/MariaDB

### Steps

1. **Install via Composer** (in production Contao installation):
```bash
composer require crew/event-shift-manager
```

2. **Update database**:
```bash
php vendor/bin/contao-console doctrine:schema:update --force
```

3. **Clear cache**:
```bash
php vendor/bin/contao-console cache:clear
```

### Development Setup

1. Clone this repository
2. Install dependencies:
```bash
composer install
```

3. Run tests:
```bash
php vendor/bin/phpunit
```

## 📁 Project Structure

```
src/
├── Domain/
│   ├── Entity/              # Core business entities
│   │   ├── Event.php
│   │   ├── Shift.php
│   │   └── Assignment.php
│   ├── ValueObject/         # Immutable domain concepts
│   │   └── TimeRange.php
│   └── Service/             # Business rule enforcers
│       ├── ShiftValidator.php
│       ├── AssignmentCapacityChecker.php
│       └── EventGuard.php
├── Application/
│   └── UseCase/             # Application orchestration
│       ├── CreateShift.php
│       └── CreateAssignment.php
├── Infrastructure/
│   ├── Persistence/         # Database repositories
│   │   └── EventRepository.php
│   └── Webhook/             # External integrations
│       └── AssignmentWebhookNotifier.php
└── ContaoManager/           # Contao bundle registration
    └── Plugin.php

contao/
├── dca/                     # Data Container Arrays (UI)
│   ├── tl_event.php
│   ├── tl_shift.php
│   └── tl_assignment.php
├── languages/               # Translations
│   └── en/
└── config/                  # Module configuration
    └── config.php

tests/
└── Domain/                  # Unit tests for business logic
    ├── Service/
    └── ValueObject/
```

## 🧪 Testing

The project includes PHPUnit tests for critical business rules:

```bash
# Run all tests
php vendor/bin/phpunit

# Run with coverage (requires Xdebug)
php vendor/bin/phpunit --coverage-html coverage/
```

**Test Coverage:**
- ✅ Shift time validation
- ✅ Assignment capacity rules
- ✅ Archived event immutability
- ✅ TimeRange value object

## 🚀 Usage

### Backend Access

1. Log into Contao backend
2. Navigate to "Event & Shift Manager" → "Events"
3. Create an event (set name, start/end dates, status)
4. Add shifts to the event (define time ranges and required crew)
5. Assign crew members to shifts

### Programmatic Usage

```php
use Crew\EventShiftManager\Application\UseCase\CreateShift;
use Crew\EventShiftManager\Domain\Entity\Event;

// Inject via dependency injection
public function __construct(
    private readonly CreateShift $createShift
) {}

// Create a shift
$event = /* ... load event ... */;
$shift = $this->createShift->execute(
    event: $event,
    startTime: new \DateTime('2025-12-20 10:00:00'),
    endTime: new \DateTime('2025-12-20 18:00:00'),
    requiredCrew: 5
);
```

## 📊 Database Schema

### Events (`tl_event`)
- `id`, `name`, `startDate`, `endDate`, `status`

### Shifts (`tl_shift`)
- `id`, `event` (FK), `startTime`, `endTime`, `requiredCrew`

### Assignments (`tl_assignment`)
- `id`, `shift` (FK), `crewMemberName`, `status`

## 🔌 Webhook Integration

When an assignment is created, a webhook is sent to the configured endpoint:

```json
{
  "event": "assignment.created",
  "timestamp": "2025-12-14T10:30:00+00:00",
  "data": {
    "assignment_id": 123,
    "crew_member_name": "John Doe",
    "status": "planned",
    "shift": {
      "id": 45,
      "start_time": "2025-12-20T10:00:00+00:00",
      "end_time": "2025-12-20T18:00:00+00:00",
      "required_crew": 5
    },
    "event": {
      "id": 10,
      "name": "Summer Festival"
    }
  }
}
```

**Configuration**: Update `WEBHOOK_URL` in `AssignmentWebhookNotifier` or inject via environment variable.

## ✅ What This Project Demonstrates

- ✅ **Clean PHP 8.2 code** with strict types and modern syntax
- ✅ **Domain-driven design** principles at appropriate scale
- ✅ **Business rules** enforced in domain services, not controllers
- ✅ **Doctrine ORM** with entities and custom repositories
- ✅ **Contao DCA integration** with custom label callbacks
- ✅ **Dependency injection** and service configuration
- ✅ **Unit testing** with PHPUnit
- ✅ **Webhook integration** with Symfony HttpClient
- ✅ **PSR-12** code style
- ✅ **Maintainable architecture** without overengineering

## 🔮 Future Improvements

If this were to be extended, I would add:

1. **Frontend Module**: Public shift calendar/crew availability view
2. **Email Notifications**: Send emails to crew members on assignment
3. **Shift Templates**: Reusable shift patterns for recurring events
4. **Crew Member Entity**: Full profile management vs. just names
5. **Conflict Detection**: Prevent double-booking of crew members
6. **Audit Log**: Track all modifications to events/shifts
7. **API Endpoint**: RESTful API for external integrations
8. **Advanced Reporting**: Export schedules, crew utilization stats
9. **Permission System**: Role-based access control per event
10. **Webhook Retry Logic**: Queue-based retry for failed webhooks

## 📝 Code Quality

- **PSR-12**: Follows PHP-FIG coding standards
- **Strict Types**: All files use `declare(strict_types=1)` 
- **Type Hints**: Full parameter and return type declarations
- **DocBlocks**: Comprehensive documentation for complex methods
- **No Mixed Types**: Explicit types throughout

## 📄 License

MIT License - feel free to use this as a reference or starting point.

## 👤 Author

**Ganesh**  
Senior PHP/Symfony Developer with Contao experience

---

**CV/GitHub Description:**

> Event & Shift Manager (Contao / Symfony)  
> Production-style backend project demonstrating clean domain logic, Contao DCA integration, Doctrine ORM, and business rule enforcement in PHP 8. Features event management, shift planning, crew assignment with capacity rules, webhook notifications, and comprehensive test coverage.

