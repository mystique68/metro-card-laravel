# Metro Card API

A simple Laravel project for issuing metro cards, recharging balance and managing passenger travel through check-in and check-out operations.

This project is designed as a small backend service with a focus on:

- clean API boundaries
- Eloquent ORM persistence
- service-oriented business logic
- SOLID principles
- testability through contracts and repository abstractions

## Features

- Issue a new metro card with a unique `card_id`
- Recharge an existing card
- Check in at a valid station
- Check out at a different valid station
- Fare calculation at `1 rupee per minute`
- Negative balance allowed after checkout
- Check-in blocked when balance is already negative
- Duplicate check-in prevention
- Station validation against a predefined station list

## Tech Stack

- PHP
- Laravel
- Eloquent ORM
- SQLite for local/testing setup
- PHPUnit / Laravel testing

## Requirements

- PHP 8.2+ recommended
- Composer
- Laravel application bootstrap
- SQLite or any Laravel-supported relational database

## Project Structure

Key files in this codebase:

- routes/api.php
- app/Http/Controllers/MetroCardController.php
- app/Http/Requests
- app/Services/MetroCardService.php
- app/Contracts
- app/Repositories
- app/Models
- app/Exceptions
- app/Providers/AppServiceProvider.php
- database/migrations
- config/metro.php
- tests/Feature/MetroCardTest.php
- tests/Unit/Services/MetroCardServiceTest.php

## API Endpoints

### Issue Card

`POST /api/cards`

Example request:

```json
{
  "card_id": "CARD1001",
  "balance": 100
}
```

### Recharge Card

`POST /api/cards/{cardId}/recharge`

Example request:

```json
{
  "amount": 50
}
```

### Check In

`POST /api/cards/{cardId}/check-in`

Example request:

```json
{
  "station": "Central",
  "timestamp": "2026-04-24 10:00:00"
}
```

### Check Out

`POST /api/cards/{cardId}/check-out`

Example request:

```json
{
  "station": "Airport",
  "timestamp": "2026-04-24 10:20:00"
}
```

## Fare Rules

- Fare is `1 rupee per minute`
- Fare is calculated at checkout
- Balance is deducted only at checkout
- Balance is allowed to become negative after checkout

Example:

- Check-in at `10:00`
- Check-out at `10:20`
- Fare = `20`

## Business Rules and Assumptions

- `card_id` is a business identifier and must be unique
- Initial balance is optional and defaults to `0`
- Recharge amount must be greater than `0`
- Stations are predefined in configuration and must match exactly
- A card can have only one open trip at a time
- Duplicate check-in is rejected
- Check-in is rejected if the card balance is negative
- Check-out is rejected if no active trip exists
- Check-out station must be different from check-in station
- Checkout time cannot be earlier than check-in time
- Negative balance after checkout is allowed
- Requests are API-first and expected to return JSON

## Architecture

The application follows a layered structure:

### 1. Controller Layer

Controllers handle HTTP requests and responses only.

Responsibility:

- receive validated input
- call application services
- return JSON responses

### 2. Service Layer

The service layer contains business rules and orchestration.

In this application:

- `MetroCardService` handles issue, recharge, check-in, and check-out flows

Responsibility:

- enforce business rules
- coordinate repositories
- trigger fare calculation
- wrap multi-step updates in a transaction

### 3. Repository Layer

Repositories abstract persistence details away from the service layer.

Responsibility:

- fetch cards
- fetch and update trips
- isolate Eloquent-specific query logic

### 4. Domain/Contract Layer

Contracts define stable interfaces for dependencies.

Responsibility:

- reduce coupling
- improve testability
- make service logic depend on abstractions instead of concrete classes

### 5. Persistence Layer

Eloquent models and migrations manage database persistence.

Responsibility:

- object-relational mapping
- schema evolution
- relationships between `Card` and `Trip`

## Design Patterns Used

### Service Layer Pattern

Business logic is centralized in `MetroCardService` instead of being spread across controllers or models.

### Repository Pattern

Repositories isolate data access and make the service easier to unit test.

### Dependency Injection

Dependencies are injected through the constructor, which improves flexibility and testability.

### Strategy Pattern

Fare calculation is delegated through `FareCalculatorInterface`, which allows different fare strategies in the future.

Example future extensions:

- peak-hour pricing
- station-based pricing
- promotional fare calculation

## SOLID Principles Applied

### Single Responsibility Principle

Each class has one primary reason to change.

- controller handles HTTP
- service handles business logic
- repository handles persistence
- fare calculator handles pricing logic

### Open/Closed Principle

Fare calculation can be extended by adding a new implementation of `FareCalculatorInterface` without changing the service.

### Liskov Substitution Principle

Any implementation of the repository or fare calculator contracts should work wherever the interface is expected.

### Interface Segregation Principle

Small, focused contracts are used instead of one large dependency.

### Dependency Inversion Principle

The service depends on interfaces such as:

- `CardRepositoryInterface`
- `TripRepositoryInterface`
- `StationRepositoryInterface`
- `FareCalculatorInterface`

instead of depending directly on Eloquent queries.

## Database Design

### cards

- `id`
- `card_id`
- `balance`
- timestamps

### trips

- `id`
- `card_id_ref`
- `check_in_station`
- `check_in_time`
- `check_out_station`
- `check_out_time`
- `fare`
- timestamps

## Error Handling

The application uses domain-specific exceptions for business errors, for example:

- `CardNotFoundException`
- `DuplicateCheckInException`
- `TripNotOpenException`
- `SameStationException`

These should be mapped to JSON error responses in the application's exception rendering layer.

For Laravel 11-style apps, exception rendering is commonly configured in `bootstrap/app.php`.

Recommended mapping:

- `404` for card not found
- `422` for business rule violations

## Testing

Two kinds of tests are expected:

### Feature Tests

Used to validate API behavior end to end.

Examples:

- issue card
- recharge card
- duplicate check-in rejection
- negative balance check-in rejection
- same-station checkout rejection

### Unit Tests

Used to validate service-layer business logic in isolation by mocking repositories and contracts.

## Setup

Typical Laravel setup steps:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

If using SQLite, ensure your `.env` includes:

```env
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database/database.sqlite
```

## Running Tests

```bash
php artisan test
```

Or:

```bash
php artisan test --filter=MetroCardTest
```

## Future Improvements

- add authentication/authorization
- add request DTOs or action classes
- add station-to-station fare rules
- add audit logs for recharges and travel history
- add pessimistic locking or stronger concurrency handling for simultaneous requests