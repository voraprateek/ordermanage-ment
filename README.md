
# Order Management API

A RESTful Order Management API built using Laravel 11, PHP 8.2+, MySQL and Laravel Sanctum.

## Requirements

- PHP 8.2+
- Composer
- MySQL

## Installation

1. Clone the repository.
2. Install dependencies:

   composer install

3. Copy environment file:

   cp .env.example .env

4. Generate application key:

   php artisan key:generate

5. Configure database credentials in .env.

6. Run migrations and seeders:

   php artisan migrate --seed

7. Start the application:

   php artisan serve

## Authentication

Authentication uses Laravel Sanctum API tokens.

Default seeded accounts:

Admin:
- Email: admin@example.com
- Password: Admin@123456

Customer:
- Email: customer@example.com
- Password: Customer@123456

Change these credentials before deploying.

## API Endpoints

### Authentication

POST /api/v1/register

POST /api/v1/login

### Products

GET /api/v1/products

GET /api/v1/products/{id}

POST /api/v1/products

PUT /api/v1/products/{id}

DELETE /api/v1/products/{id}

### Orders

POST /api/v1/orders

GET /api/v1/orders

GET /api/v1/orders/{id}

### Payment Webhook

POST /api/webhooks/payment

Header: X-Signature

Signature algorithm: HMAC-SHA256.

### Reports

GET /api/v1/reports/top-products?date_from=2026-01-01&date_to=2026-12-31

Admin access required.

## Queue

Run the queue worker:

php artisan queue:work

## Scheduler

Run the scheduler locally:

php artisan schedule:work

The scheduler cancels pending orders older than 30 minutes and restores product stock.

## Tests

Run all automated tests:

php artisan test

## Architecture

- Form Requests for validation.
- API Resources for consistent responses.
- Services for business logic.
- Policies and middleware for authorization.
- Database transactions and row locking for stock management.
- Laravel Jobs for queued email notifications.
- HMAC-SHA256 verification for payment webhooks.
- PHP Enums for order statuses.
