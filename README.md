# Customer Inquiry Management

A Laravel backend API for logging customer inquiries submitted through the Stock Exchange website. Designed for reliable capture of inquiries used for compliance, auditing, and support follow-up.

---

## Stack

- **Laravel** 13 (PHP 8.2+)
- **MySQL** (configurable — PostgreSQL also supported out of the box)
- **Monolog** daily-rotated logs for compliance/audit trail

---

## Requirements

- PHP >= 8.2
- Composer
- MySQL 8+ (or PostgreSQL 13+)

---

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create the database, then update credentials in `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=customer_inquiry_management
DB_USERNAME=root
DB_PASSWORD=
```

Run migrations and start the dev server:

```bash
php artisan migrate
php artisan serve
```

The API is now available at `http://127.0.0.1:8000/api`.

---

## API

Base URL: `http://127.0.0.1:8000/api`

```
POST  /inquiries        submit a new inquiry
GET   /inquiries        list inquiries (paginated)
GET   /inquiries/{id}   get a single inquiry
```

---

**POST /api/inquiries**

```json
{
    "name": "Jane Doe",
    "email": "jane@example.com",
    "category": "trading",
    "subject": "Order execution delay",
    "message": "My market order took over 30 seconds to fill."
}
```

Fields:

- `name` — string, required, max 255
- `email` — string, required, valid email, max 255
- `category` — string, required, one of: `trading`, `market_data`, `technical_issues`, `general_questions`
- `subject` — string, optional, free text
- `message` — string, required, free text

**201 Created**

```json
{
    "data": {
        "id": 1,
        "reference_number": "b1e4d3c2-8f61-4a9c-9c1e-f4f12b0a3e91",
        "name": "Jane Doe",
        "email": "jane@example.com",
        "category": "trading",
        "subject": "Order execution delay",
        "message": "My market order took over 30 seconds to fill.",
        "status": "pending",
        "created_at": "2026-05-03T00:00:00.000000Z",
        "updated_at": "2026-05-03T00:00:00.000000Z"
    }
}
```

**422 Unprocessable Entity**

```json
{
    "message": "The category field is required.",
    "errors": {
        "category": ["Category is required."]
    }
}
```

**500 Internal Server Error**

```json
{
    "message": "Failed to submit inquiry. Please try again later."
}
```

---

**GET /api/inquiries**

Returns inquiries newest first, paginated.

Query params:

- `per_page` — int, default 15, clamped between 1–100
- `page` — int, default 1

```json
{
    "data": [
        /* InquiryResource[] */
    ],
    "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
    "meta": { "current_page": 1, "per_page": 15, "total": 42 }
}
```

---

**GET /api/inquiries/{id}**

Returns a single inquiry. Same shape as the `data` object from the store response.

**404 Not Found**

```json
{ "message": "Inquiry not found." }
```

---

## Project Structure

```
app/
  Http/
    Controllers/InquiryController.php   — thin transport layer
    Requests/InquiryStoreRequest.php    — validation + messages
    Resources/InquiryResource.php       — response shape
  Models/Inquiry.php                    — Eloquent model
  Services/InquiryService.php           — business logic + transactions
bootstrap/app.php                       — global JSON error renderers for API
database/migrations/...create_inquiries_table.php
routes/api.php                          — apiResource registration
```

---

## Design Decisions

**Separation of concerns** — the controller never touches the database directly. All persistence goes through `InquiryService`.

**Transactions** — `InquiryService::createInquiry()` wraps the `Inquiry::create()` call and the audit log inside `DB::transaction()` so a failure in either step rolls back atomically.

**Safe failure** — the service catches any throwable, writes a rollback notice to the daily log, and rethrows. The controller returns a sanitized JSON 500 with no internal details leaked.

**Reference numbers** — every inquiry gets a UUID `reference_number` at creation time for use in external correspondence.

**Audit logging** — every successful and failed submission writes an entry to the `daily` Monolog channel (`storage/logs/laravel-YYYY-MM-DD.log`), giving a compliance-ready trail independent of the database.

---

## Data Model

```
id                bigint, PK
reference_number  string, unique — UUID, generated server-side
name              string
email             string
category          enum (trading | market_data | technical_issues | general_questions)
subject           text, nullable
message           text
status            enum (pending | resolved | closed) — default pending
created_at        timestamp
updated_at        timestamp
```

---

## Logging

- Channel: `daily` (via `Log::channel('daily')`)
- Location: `storage/logs/laravel-YYYY-MM-DD.log`
- Retention: 14 days (configurable via `LOG_DAILY_DAYS`)

Each successful submission logs `inquiry_id`, `reference_number`, `name`, `email`, `category`, `status`, and `submitted_at`. Failed submissions log the error message and rollback notice.

---

## Quick Test

```bash
# Submit an inquiry
curl -X POST http://127.0.0.1:8000/api/inquiries \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Jane Doe",
    "email": "jane@example.com",
    "category": "trading",
    "subject": "Order delay",
    "message": "My market order took 30 seconds."
  }'

# List inquiries
curl http://127.0.0.1:8000/api/inquiries

# Get one
curl http://127.0.0.1:8000/api/inquiries/1
```
