# Verification Evidence — ESOF401 Deployment & Observability

All results recorded in this file were obtained by executing the corresponding commands against the actual codebase and running Docker Compose stack. Baseline verification ran on **2026-12-14**; final post-redesign and post-audit verification ran on **2026-12-21**.

---

## 1. Automated Test Suite Results

### 1.1 Baseline Execution (Before Fixes)
Running `APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan test` right after installing dependencies revealed **12 failed, 12 warnings, 1 passed (53 assertions)**:
- `ViteManifestNotFoundException` across Blade/Breeze views (`public/build/manifest.json` absent).
- `Route [dashboard] not defined` across Breeze authentication tests.
- `file_get_contents(.../.env)` warnings when `.env` did not exist.
- `tests/Feature/ExampleTest.php` failed on `:`memory`:` SQLite due to missing `RefreshDatabase`.
- `composer install` emitted PSR-4 warning: `Class App\Http\Controllers\admin\adminController located in ./app/Http/Controllers/admin/AdminController.php does not comply with psr-4 autoloading standard`.

### 1.2 Final Test Execution (After All Fixes & New Tests)
Command:
```bash
php artisan test
```
Environment (`phpunit.xml`): `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `CACHE_STORE=array`, `SESSION_DRIVER=array`, isolated per-process temporary metrics file (`tests/TestCase.php`).

Actual output:
```text
   PASS  Tests\Unit\ExampleTest
  ✓ that true is true

   PASS  Tests\Feature\Api\AuthAndAuthorizationTest
  ✓ unauthenticated requests to orders api return 401
  ✓ orders api supports http basic authentication and rejects bad password
  ✓ customer cannot view another customers order
  ✓ admin routes enforce admin role
  ✓ user cannot update or remove another users cart item

   PASS  Tests\Feature\Api\OrderApiTest
  ✓ authenticated user can create order and decrement stock
  ✓ invalid order requests fail validation with 422
  ✓ customers list only own orders while admins list all orders
  ✓ web checkout reuses order service and clears cart

   PASS  Tests\Feature\Api\ProductApiTest
  ✓ api lists products with pagination and filters
  ✓ api returns product details
  ✓ api returns 404 when product does not exist
  ✓ storefront product listing and detail pages still work

   PASS  Tests\Feature\AuditComplianceTest
  ✓ admin user update validates fields and syncs roles
  ✓ admin cannot delete own account but can delete other user
  ✓ cart add and update reject quantity exceeding available stock
  ✓ checkout and cart reflect live effective discounted price matching order service
  ✓ health failure logs error and records 503 metric
  ✓ order api failure logs error and records 500 metric
  ✓ logging channels are configured for json output

   PASS  Tests\Feature\Auth\AuthenticationTest
  ✓ login screen can be rendered
  ✓ users can authenticate using the login screen
  ✓ users can not authenticate with invalid password
  ✓ users can logout

   PASS  Tests\Feature\Auth\EmailVerificationTest
  ✓ email verification screen can be rendered
  ✓ email can be verified
  ✓ email is not verified with invalid hash

   PASS  Tests\Feature\Auth\PasswordConfirmationTest
  ✓ confirm password screen can be rendered
  ✓ password can be confirmed
  ✓ password is not confirmed with invalid password

   PASS  Tests\Feature\Auth\PasswordResetTest
  ✓ reset password link screen can be rendered
  ✓ reset password link can be requested
  ✓ reset password screen can be rendered
  ✓ password can be reset with valid token

   PASS  Tests\Feature\Auth\PasswordUpdateTest
  ✓ password can be updated
  ✓ correct password must be provided to update password

   PASS  Tests\Feature\Auth\RegistrationTest
  ✓ registration screen can be rendered
  ✓ new users can register

   PASS  Tests\Feature\ExampleTest
  ✓ the application returns a successful response

   PASS  Tests\Feature\Observability\HealthEndpointTest
  ✓ health endpoint returns 200 when dependencies are available
  ✓ health endpoint returns 503 when database is unavailable

   PASS  Tests\Feature\Observability\LoggingTest
  ✓ order creation logs info without sensitive customer fields
  ✓ unauthorized api and insufficient stock log warnings

   PASS  Tests\Feature\Observability\MetricsEndpointTest
  ✓ metrics endpoint exposes prometheus format and bounded labels

   PASS  Tests\Feature\ProfileTest
  ✓ profile page is displayed
  ✓ profile information can be updated
  ✓ email verification status is unchanged when the email address is unchanged
  ✓ user can delete their account
  ✓ correct password must be provided to delete account

   PASS  Tests\Feature\StorefrontRedesignTest
  ✓ catalog seeder is idempotent and assets exist
  ✓ homepage renders editorial sections without slider or backticks
  ✓ catalogue supports search sale filter sorting and category routes
  ✓ product detail page renders info stock form and related products
  ✓ newsletter subscription validates and confirms
  ✓ cart uses effective discounted price and checkout renders

  Tests:    56 passed (346 assertions)
  Duration: 2.72s
```

---

## 2. Docker Compose Stack & Runtime Verification

Command: `docker compose up --build -d` (exited `0`), followed by `docker compose ps` and `docker compose exec -T app id`:
```text
NAME               IMAGE                     SERVICE      STATUS                   PORTS
furni-app          laravelproject-main-app   app          Up 3 minutes (healthy)   0.0.0.0:8080->8080/tcp
furni-db           mysql:8.4                 db           Up 2 minutes (healthy)   3306/tcp, 33060/tcp
furni-grafana      grafana/grafana:11.3.0    grafana      Up 2 minutes (healthy)   0.0.0.0:3000->3000/tcp
furni-prometheus   prom/prometheus:v2.55.1   prometheus   Up 3 minutes (healthy)   0.0.0.0:9090->9090/tcp

Container runtime user: uid=33(www-data) gid=33(www-data) groups=33(www-data)
Container Laravel env:  env=production debug=false driver=mysql log_stack=daily,stderr
```

---

## 3. Live HTTP Endpoint & Failure Verification

### 3.1 Successful Responses (`200` / `201`)
- `GET http://localhost:8080/` -> `200`
- `GET http://localhost:8080/products` -> `200`
- `GET http://localhost:8080/health` -> `200`:
  ```json
  {"status":"ok","timestamp":"2026-12-14T10:54:17+00:00","checks":{"database":{"status":"up","latency_ms":1.92},"cache":{"status":"up"},"storage":{"status":"up"}}}
  ```
- `GET http://localhost:8080/api/products` -> `200` (24 seeded products across 7 categories; paginated 15 per page by default)
- `GET http://localhost:8080/api/products/1` -> `200` (`Nordic Oak Lounge Chair`, category `Living Room`)
- `POST http://localhost:8080/api/orders` (authenticated as `customer@furni.com`) -> `201` (order `id: 1`, `total: 249`)
- `POST http://localhost:8080/api/orders` (authenticated as `admin@furni.com`) -> `201` (order `id: 2`, `total: 288`, 10% discount applied)
- `GET http://localhost:8080/api/orders` (as customer and as admin) -> `200`

### 3.2 Client Error Responses (`4xx`)
- `GET http://localhost:8080/api/orders` (unauthenticated) -> `401`
- `GET http://localhost:8080/api/orders` (invalid Basic password) -> `401`
- `GET http://localhost:8080/api/orders/2` (customer requesting admin's order) -> `403`
- `GET http://localhost:8080/api/products/99999` -> `404`
- `POST http://localhost:8080/api/orders` (quantity `99` exceeding stock `24`) -> `422`:
  ```json
  {"message":"Insufficient stock for one or more requested products.","errors":{"items":["Product 1 has only 24 units in stock."]}}
  ```

### 3.3 Safe `5xx` / `503` Outage & Recovery Test
1. Stopped MySQL container: `docker compose stop db`
2. `GET http://localhost:8080/health` -> `503`:
   ```json
   {"status":"unhealthy","timestamp":"2026-12-14T10:54:14+00:00","checks":{"database":{"status":"down"},"cache":{"status":"up"},"storage":{"status":"up"}}}
   ```
3. `GET http://localhost:8080/api/products` -> `500`
4. Restarted MySQL container: `docker compose start db`
5. `GET http://localhost:8080/health` recovered to `200 OK` (`database.status: "up"`, `latency_ms: 1.92`).

---

## 4. Captured Structured JSON Application Logs (`storage/logs/laravel-2026-12-21.log`)

Observed directly inside `furni-app` after configuring `Monolog\Formatter\JsonFormatter` on `single`, `daily`, and `stderr`. Structured JSON application logs are reliably written to `storage/logs/laravel-YYYY-MM-DD.log` (persisted on `app_logs`) and inspected with `docker compose exec app sh -c 'tail -f storage/logs/laravel-*.log'` (under Apache `mod_php`, `php://stderr` does not reliably forward Monolog JSON records to `docker compose logs -f app`):
```json
{"message":"api.auth.failed","context":{"method":"GET","path":"api/orders","ip":"172.19.0.1"},"level":300,"level_name":"WARNING","channel":"production","datetime":"2026-12-21T12:23:50.857125+00:00","extra":{}}
{"message":"api.orders.validation_failed","context":{"user_id":2,"failed_fields":["name","email","address","items"]},"level":300,"level_name":"WARNING","channel":"production","datetime":"2026-12-21T12:23:51.284136+00:00","extra":{}}
{"message":"api.products.listed","context":{"count":24,"page":1,"has_search":false,"has_category_filter":false},"level":200,"level_name":"INFO","channel":"production","datetime":"2026-12-21T12:24:20.220717+00:00","extra":{}}
{"message":"SQLSTATE[HY000] [2002] Connection refused (Connection: mysql, Host: db, Port: 3306, Database: furni_db, SQL: select exists (select 1 from information_schema.tables where table_schema = schema() and table_name = 'migrations' and table_type in ('BASE TABLE', 'SYSTEM VERSIONED')) as `exists`)","context":{"exception":{"class":"Illuminate\\Database\\QueryException","message":"SQLSTATE[HY000] [2002] Connection refused (Connection: mysql, Host: db, Port: 3306, Database: furni_db, SQL: select exists (select 1 from information_schema.tables where table_schema = schema() and table_name = 'migrations' and table_type in ('BASE TABLE', 'SYSTEM VERSIONED')) as `exists`)","code":2002,"file":"/var/www/html/vendor/laravel/framework/src/Illuminate/Database/Connection.php:841","previous":{"class":"PDOException","message":"SQLSTATE[HY000] [2002] Connection refused","code":2002,"file":"/var/www/html/vendor/laravel/framework/src/Illuminate/Database/Connectors/Connector.php:67"}}},"level":400,"level_name":"ERROR","channel":"production","datetime":"2026-12-21T12:25:27.414761+00:00","extra":{}}
```
Earlier outage verification on `2026-12-14` also captured `ERROR` entries (`health.check_failed` and database connection failure during `docker compose stop db`), and `AuditComplianceTest` verifies both `503`/`500` `ERROR` logs and `5xx` metrics. No passwords, Basic auth credentials, emails, phone numbers, or customer addresses appear in the application log entries.

---

## 5. Prometheus Verification (`http://localhost:9090`)

### 5.1 Active Scrape Targets (`/api/v1/targets`)
- `laravel-app` | `http://app:8080/metrics` | `health=up` | `lastError=`
- `prometheus` | `http://localhost:9090/metrics` | `health=up` | `lastError=`

### 5.2 `/metrics` Exposition Highlights
- `app_up 1`
- `app_info{app="furni-ecommerce",php_version="8.4.29",laravel_version="13.5.0"} 1`
- `http_requests_total` tracked `200`, `201`, `401`, `403`, `404`, `422`, `500`, and `503` responses with route template labels (`/`, `/products`, `/api/products`, `/api/products/{product}`, `/api/orders`, `/api/orders/{order}`, `/health`).
- `http_request_errors_total` recorded `401`, `403`, `404`, `422` (`client_error`) and `500`, `503` (`server_error`).
- `app_orders_created_total 3`
- `app_order_failures_total{reason="insufficient_stock"} 1`
- `app_order_failures_total{reason="validation_error"} 1`

### 5.3 Live PromQL API Query Results (`/api/v1/query`)
- `sum(http_requests_total)` -> `45` (subsequently rose to `64` during follow-up traffic)
- `sum(rate(http_requests_total[1m]))` -> `0.2599792016638669` req/s
- `sum(http_request_errors_total)` -> `8`
- `histogram_quantile(0.95, sum by (le) (rate(http_request_duration_seconds_bucket[5m])))` -> `0.04629948900817892` s (~46.3 ms)
- `app_orders_created_total` -> `2`

---

## 6. Grafana Verification (`http://localhost:3000`)

- `/api/health`: `{"database": "ok", "version": "11.3.0"}`
- `/api/datasources`: `uid=prometheus`, `name=Prometheus`, `type=prometheus`, `url=http://prometheus:9090`
- `/api/search`: `uid=esof401-furni-observability`, `title=ESOF401 — Furni Observability | Chehd Lina Saadi — 20232022840`
- Live `/api/ds/query` verification (`2026-12-21`): all 8 provisioned dashboard panels returned HTTP `200` with empty error lists and non-empty data frames.
- `/api/ds/query` (range query across `now-15m`..`now` for the 4 core dashboard expressions):
  - **Total (`sum(http_requests_total)`):** `status=200`, `points=3`, `sample=[62, 63, 64]`
  - **Rate (`sum(rate(http_requests_total[1m]))`):** `status=200`, `points=2`, `sample=[0.0364, 0.0531]` req/s
  - **ErrPct (`100 * ...`):** `status=200`, `points=2`, `sample=[0, 0]` (after traffic burst; `8` total errors recorded earlier)
  - **P95 (`histogram_quantile(0.95, ...)`):** `status=200`, `points=2`, `sample=[0.04875, 0.0475]` s (~47.5–48.8 ms)

---

## 7. CI/CD Status

- Repository: `https://github.com/saadi-chehd/ESOF401-furni-ecommerce-devops` (public, default branch `main`)
- `.github/workflows/ci.yml` runs `Laravel Test Suite` (PHP 8.4, SQLite `:memory:`) followed by `Docker Image Build` (`needs: test`, `push: false`).
- PR `#1` (`esof401-deployment-observability`, commit `0cb5edf`) passed Run `50803488273` (`SUCCESS`) and was merged into `main` at commit `4ef3c36fc302ccb4902e26e84b81ebff392dd0fe`.
- Post-merge `main` push Run `50804749100` (`https://github.com/saadi-chehd/ESOF401-furni-ecommerce-devops/actions/runs/50804749100`, merge commit `4ef3c36fc302ccb4902e26e84b81ebff392dd0fe`) passed both `Laravel Test Suite` (`56 passed, 346 assertions` in `2.09s`) and `Docker Image Build` (`3m 10s`).
- Latest `main` push Run `50816330177` (`https://github.com/saadi-chehd/ESOF401-furni-ecommerce-devops/actions/runs/50816330177`, commit `49eaa56d02a25dd4ade85a0110aac9e0ddac806e`) also passed both `Laravel Test Suite` (`18s`, `56 passed, 346 assertions`) and `Docker Image Build` (`21s` cached). Local and remote `main` are synchronized.
