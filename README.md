# Enterprise Purchase Request System (TA-PRS)

A Laravel-based Purchase Request System implementing a strict server-side approval workflow (`Draft -> Submitted -> Approved / Rejected`), atomic audit history, server-side total calculation, and role-based authorisation.

## Setup Instructions

### Option 1: Docker (Recommended — Complete Package with MySQL)

1. **Prerequisites**: Docker & Docker Compose.
2. **Start the application & database**:
   ```bash
   docker compose up --build
   ```
   This automatically builds the Laravel container, starts MySQL 8.0, waits for the database, runs migrations + seeders, and serves the app at `http://localhost:8000`.
3. **Run automated tests inside Docker**:
   ```bash
   docker compose exec app php artisan test --filter=PurchaseRequestTest
   ```

### Option 2: Local PHP (SQLite)

1. **Prerequisites**: PHP 8.3+ (with `openssl`, `pdo_sqlite`, `mbstring`, `fileinfo`, `curl`, `zip` extensions) and Composer.
2. **Install dependencies**:
   ```bash
   composer install
   ```
3. **Environment & Database**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   php artisan migrate --seed
   ```
   The project uses SQLite (`database/database.sqlite`) by default for zero-config local setup.
4. **Run the application**:
   ```bash
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` in your browser.
5. **Run automated tests**:
   ```bash
   php artisan test --filter=PurchaseRequestTest
   ```

## Architecture Overview

```mermaid
flowchart LR
    UI["Web UI (Blade + Tailwind + Fetch)"] -->|JSON + X-User-Id| Ctrl["PurchaseRequestController"]
    Ctrl -->|Validated DTO| Svc["PurchaseRequestService"]
    Svc -->|DB::transaction + lockForUpdate| DB[("SQLite / Relational DB")]
```

- **Controller** (`app/Http/Controllers/Api/PurchaseRequestController.php`): Validates request payloads, resolves the acting user (`auth()->user()` or `X-User-Id` header for the demo UI), and maps domain/validation exceptions to HTTP status codes (`401`, `403`, `422`, `500`).
- **Service** (`app/Services/PurchaseRequestService.php`): Enforces all workflow transitions, server-side total calculations, pessimistic row locking (`lockForUpdate()`), and atomic status + `ApprovalHistory` writes inside `DB::transaction()`.
- **Models**: `PurchaseRequest`, `PurchaseRequestItem`, `ApprovalHistory`, and `User` (`employee` | `manager`).

## API Endpoints

| Method | Endpoint | Description | Auth / Role |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/users` | List seeded users for demo role switching | Public |
| `GET` | `/api/purchase-requests` | List all purchase requests | Authenticated |
| `POST` | `/api/purchase-requests` | Create a new draft purchase request | Employee / Owner |
| `GET` | `/api/purchase-requests/{id}` | View purchase request details, items, and history | Authenticated |
| `PUT` | `/api/purchase-requests/{id}` | Update a draft purchase request | Owner (Draft only) |
| `POST` | `/api/purchase-requests/{id}/submit` | Submit a draft for approval | Owner (Draft, >= 1 item) |
| `POST` | `/api/purchase-requests/{id}/approve` | Approve a submitted request | Manager |
| `POST` | `/api/purchase-requests/{id}/reject` | Reject a submitted request (requires `comment`) | Manager |

## Edge Cases Handled (E1–E6)

- **E1 (Empty Submit)**: `submit()` rejects requests with 0 items (`422 Unprocessable Entity`).
- **E2 (Unauthorised Actions)**: Employees cannot approve/reject (`403 Forbidden`); non-owners cannot edit/submit (`403 Forbidden`).
- **E3 (Duplicate / Final Status)**: Requests in `approved` or `rejected` status cannot be modified (`422 Unprocessable Entity`).
- **E4 (Server-Side Totals)**: `line_total` and `grand_total` are always computed on the server; client-supplied totals are ignored.
- **E5 (Concurrent Approvals)**: `lockForUpdate()` inside `DB::transaction()` serializes concurrent state transitions on the same row.
- **E6 (Atomic History)**: Status updates and `ApprovalHistory` inserts share a single `DB::transaction()`, rolling back together if any step fails.

## Assumptions, Limitations & Future Improvements

- **Authentication**: Uses `auth()->user()` in tests/session and `X-User-Id` header in the interactive demo UI. For production, replace with Laravel Sanctum or session login.
- **Resubmission**: Rejected requests are final (`Approved` / `Rejected` cannot change). A future improvement could allow cloning a rejected request into a new `Draft`.
- **Currency**: Amounts are stored as unsigned integers in IDR (`Rp`) to avoid floating-point rounding issues.
