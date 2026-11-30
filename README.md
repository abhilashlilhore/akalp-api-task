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
   DB_DATABASE=akalp_api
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

   Import `postman_collection.json` from the root directory into Postman and run the full collection automatically.

   ### How to Import & Run in Postman

   **Step 1 — Import the Collection:**
   - Open Postman → Click **Import** (top left) or press `Ctrl+O`
   - Select `postman_collection.json` from the project root
   - Click **Import**

   **Step 2 — Verify Collection Variables:**
   The collection comes pre-configured with these variables (no manual setup needed):
   | Variable | Default Value | Description |
   |---|---|---|
   | `base_url` | `http://127.0.0.1:8000` | Laravel dev server URL |
   | `token` | *(auto-filled)* | Auth token — saved automatically after Login |
   | `product_id` | *(auto-filled)* | Saved automatically after Create Product |
   | `product_id_1` | *(auto-filled)* | Saved automatically after List Products |
   | `product_id_2` | *(auto-filled)* | Saved automatically after List Products |
   | `order_id` | *(auto-filled)* | Saved automatically after Place Order |

   > ⚠️ If your server runs on a different port, update `base_url` in the collection variables.

   **Step 3 — Run the Full Collection:**
   - Right-click the collection → **Run collection**
   - Click **Run Laravel 11 Order Management API**
   - All 11 requests will run in order — tokens and IDs are chained automatically

   ### How Scripts Work (Auto-chaining)
   | Request | What it saves |
   |---|---|
   | Login (Admin / Customer) | `{{token}}` → used in all authenticated requests |
   | List Products | `{{product_id_1}}`, `{{product_id_2}}` → used in Place Order |
   | Create Product (Admin) | `{{product_id}}` → used in Update & Soft Delete |
   | Place Order (Customer) | `{{order_id}}` → used in View Single Order & Payment Webhook |

   ### Expected Results After Full Run
   | Request | Expected Status |
   |---|---|
   | Register Customer | 201 Created |
   | Login (Admin / Customer) | 200 OK |
   | List Products | 200 OK |
   | Create Product | 201 Created |
   | Update Product | 200 OK |
   | Soft Delete Product | 200 OK |
   | Place Order | 201 Created |
   | List My Orders | 200 OK |
   | View Single Order | 200 OK |
   | Payment Webhook | 200 OK |
   | Top 5 Selling Products Report | 200 OK |

---

## Design Note (Architecture, Trade-offs & AI Usage)

### 1. Design Choices
- **Service Layer & Thin Controllers:** Controllers handle HTTP requests/responses only, delegating core business logic (`OrderService`, `ProductService`, `PaymentWebhookService`, `ReportService`) to dedicated classes for maintainability and testability.
- **Concurrency & Data Integrity:** `OrderService::placeOrder()` wraps stock checks and decrements inside `DB::transaction()` using pessimistic row locking (`lockForUpdate()`) sorted by `product_id`. This prevents race conditions on the last stock unit and avoids deadlocks. Historical prices are snapshotted in `order_items.unit_price`.
- **Idempotent & Secure Webhooks:** The payment webhook verifies raw payload integrity using `hash_hmac('sha256', ...)` and constant-time `hash_equals()`. Idempotency is enforced at both the application level and database level via a unique `transaction_id` column.
- **Query Optimization:** The top-products report uses a single grouped SQL join query (`SUM` + `GROUP BY`) with composite indexes on `(status, created_at)` to eliminate N+1 queries.
- **Consistent Error Format:** Global exception rendering in `bootstrap/app.php` standardizes all API errors (`401`, `403`, `404`, `422`) into a predictable JSON schema.

### 2. What I Would Improve With More Time

* **Webhook Replay Protection:** Add a `timestamp` header check (e.g., rejecting payloads older than 5 minutes) alongside HMAC verification to prevent replay attacks.
* **Dedicated `webhook_events` Audit Table:** Log every incoming webhook payload, header, and processing status for easier debugging and reconciliation.
* **API Rate Limiting & Caching:** Apply stricter rate limits on auth, order, and webhook endpoints, and cache the top-products report using a tagged Redis cache that invalidates upon order payment.
* **Automated Testing & Code Quality:** Add PHPUnit feature and unit tests, and run Laravel Pint and PHPStan for consistent code style and static analysis.
* **API & Reporting Enhancements:** Use API Resources for standardized JSON responses, and add pagination and status filters to the reporting endpoints.
* **Queue & Mail Scalability:** Set up queue worker monitoring with a failed-job retry UI, and switch to a production mail driver utilizing queue batching for scale.

### 3. AI Tools Used

* **Google Gemini:** Used for code generation and implementation.
* **Postman AI:** Used for generating and validating API collections.
* **Kilo Code:** Used for debugging and resolving issues.
