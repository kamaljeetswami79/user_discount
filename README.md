# Laravel User Discount System

A robust and reusable user-level discount system built with Laravel. This project was developed as part of a technical assessment to demonstrate advanced Laravel concepts, including service layers, concurrency handling, and automated testing.

## Table of Contents
- [Features](#features)
- [Technical Architecture](#technical-architecture)
- [Installation](#installation)
- [Usage](#usage)
- [Configuration](#configuration)
- [Automated Testing](#automated-testing)

---

## Features

- **User-Specific Discounts**: Assign or revoke discounts for specific users.
- **Deterministic Stacking**: Discounts are applied in a predictable order based on priority or value.
- **Usage Caps**: Enforce per-user and global usage limits.
- **Audit Trails**: Full history of applied discounts for every transaction.
- **Concurrency Safe**: Uses database transactions and row-level locking to prevent double-incrementing usage during race conditions.
- **Event-Driven**: Dispatches events for assignment, revocation, and application.

## Technical Architecture

### 1. Database Schema
- `discounts`: Stores master discount data (fixed/percentage, values, global limits, validity dates).
- `user_discounts`: Pivot table linking users and discounts with specific usage limits and revocation status.
- `discount_audits`: Comprehensive logs of every discount applied, original vs. final amounts, and order references.

### 2. Core Logic (`DiscountService`)
The system logic is encapsulated in a dedicated service layer (`App\Services\DiscountService`), keeping models and controllers lean. Core functions include:
- `assign(User $user, Discount $discount, int $limit)`: Links a discount to a user.
- `eligibleFor(User $user, float $amount)`: Filters valid, active, and non-expired discounts.
- `apply(User $user, float $amount)`: Calculates and applies discounts, updates usage counts, and creates audit logs within a safe DB transaction.

### 3. Concurrency Handling
To ensure the system is **idempotent and safe** under high load, the `apply` method uses `lockForUpdate()` on the `user_discounts` pivot record. This ensures that two simultaneous requests cannot bypass the usage cap.

---

## Installation

### Prerequisites
- PHP 8.2+
- Composer
- Local Database (MySQL/SQLite)

### Steps
1. **Clone the repository:**
   ```bash
   git clone https://github.com/kamaljeetswami79/user_discount.git
   cd user_discount
   ```

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Environment Setup:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Run Migrations:**
   ```bash
   php artisan migrate
   ```

---

## Usage

### Assigning a Discount
```php
use App\Services\DiscountService;
use App\Models\User;
use App\Models\Discount;

$service = new DiscountService();
$user = User::find(1);
$discount = Discount::where('name', 'WELCOME10')->first();

$service->assign($user, $discount, $usageLimit = 1);
```

### Applying Discounts to an Order
```php
$result = $service->apply($user, 500.00);

// Result includes:
// - original_amount
// - discount_amount
// - final_amount
// - applied_discounts (array of IDs and names)
```

---

## Configuration

Settings can be customized in `config/discounts.php`:
- `stacking_order`: Change between `priority`, `value_desc`, or `value_asc`.
- `rounding`: Define decimal precision for calculations.
- `max_percentage_cap`: Global limit on total percentage discounts.

---

## Automated Testing

The project includes a full suite of unit tests to validate the discount logic.

**Run tests:**
```bash
php artisan test tests/Unit/DiscountTest.php
```

**Test Cases Covered:**
- Correct calculation of fixed and percentage discounts.
- Enforcement of user-level usage caps.
- Exclusion of expired or inactive discounts.
- Deterministic application based on stacking priority.
- Audit log generation.
