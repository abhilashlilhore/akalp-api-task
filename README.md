# Order Management API (Laravel 11)

A RESTful Order Management API built with Laravel 11, PHP 8.2+, MySQL, and Laravel Sanctum.

## Setup Instructions

1. **Clone & Install Dependencies:**
   ```bash
   git clone <your-repo-url>
   cd order-management-api
   composer install
   ```

2. **Environment Configuration:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update database credentials and `PAYMENT_WEBHOOK_SECRET` in `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_DATABASE=order_management
   DB_USERNAME=root
   DB_PASSWORD=

   QUEUE_CONNECTION=database
   MAIL_MAILER=log
   PAYMENT_WEBHOOK_SECRET=your_super_secret_key
   ```

3. **Run Migrations & Seeders:**
   ```bash
   php artisan migrate --seed
   ```
   *Seeded Accounts:*
   - **Admin:** `admin@example.com` / `password`
   - **Customer:** `customer@example.com` / `password`

4. **Start Server, Queue Worker & Scheduler:**
   ```bash
   php artisan serve
   php artisan queue:work --tries=3
   php artisan schedule:work
   ```

5. **Run Automated Tests:**
   ```bash
   php artisan test
   ```

6. **Postman Collection:**
   Import `postman_collection.json` from the root directory into Postman.

---

## Design Note (Architecture, Trade-offs & AI Usage)

### 1. Design Choices
- **Service Layer & Thin Controllers:** Controllers handle HTTP requests/responses only, delegating core business logic (`OrderService`, `ProductService`, `PaymentWebhookService`, `ReportService`) to dedicated classes for maintainability and testability.
- **Concurrency & Data Integrity:** `OrderService::placeOrder()` wraps stock checks and decrements inside `DB::transaction()` using pessimistic row locking (`lockForUpdate()`) sorted by `product_id`. This prevents race conditions on the last stock unit and avoids deadlocks. Historical prices are snapshotted in `order_items.unit_price`.
- **Idempotent & Secure Webhooks:** The payment webhook verifies raw payload integrity using `hash_hmac('sha256', ...)` and constant-time `hash_equals()`. Idempotency is enforced at both the application level and database level via a unique `transaction_id` column.
- **Query Optimization:** The top-products report uses a single grouped SQL join query (`SUM` + `GROUP BY`) with composite indexes on `(status, created_at)` to eliminate N+1 queries.
- **Consistent Error Format:** Global exception rendering in `bootstrap/app.php` standardizes all API errors (`401`, `403`, `404`, `422`) into a predictable JSON schema.

### 2. What I Would Improve With More Time
- **Webhook Replay Protection:** Add a `timestamp` header check (e.g., rejecting payloads older than 5 minutes) alongside HMAC verification to prevent replay attacks.
- **Dedicated `webhook_events` Audit Table:** Log every incoming webhook payload, headers, and processing status for easier debugging and reconciliation.
- **API Rate Limiting & Caching:** Apply stricter rate limits on auth/order endpoints and cache the top-products report using tagged Redis cache invalidated on order payment.
- **Order Cancellation & Refund Flow:** Support customer-initiated cancellations before shipment and partial/full refunds.

### 3. AI Tools Used
- Used AI assistance as a productivity pair-programmer for boilerplate scaffolding (Form Requests, API Resources, Postman collection structure) and reviewing edge cases around pessimistic locking and PHPUnit test setup. All architecture decisions, service logic, migrations, and tests were reviewed, verified, and tested locally.
