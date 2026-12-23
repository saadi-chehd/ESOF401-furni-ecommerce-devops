CHEHD LINA SAADI  
20232022840  
SOFTWARE ENGINEERING

# ESOF401: Deploy and Observe

Final assignment repository for **ESOF401 — Software Engineering (Deploy and Observe)**. This project demonstrates end-to-end DevOps delivery and observability for a containerized Laravel 13 web application and REST API, including multi-stage non-root Docker packaging, GitHub Actions CI/CD, dependency health checks (`/health`), privacy-safe structured logging, Prometheus telemetry (`/metrics`), and pre-provisioned Grafana dashboards.

---

## 1. Project Overview

The system under deployment is a Laravel 13 e-commerce application preserved and instrumented for production-style operations, exposing:
- **Public Storefront (`routes/web.php`):** Redesigned Scandinavian editorial storefront (`public/assets/css/furni.css`, `public/assets/js/furni.js`) featuring **24 seeded products across 7 categories**, room/category browsing, search, category and sale filters, sorting (`Featured`, `Newest`, `Price: Low/High`), pagination, product detail galleries with related items, and a validated newsletter signup (`POST /newsletter`).
- **Customer Cart & Checkout (`routes/web.php`):** Authenticated shopping cart management with stock validation, live discounted pricing, and transactional order placement (`OrderService`).
- **Admin Panel (`routes/web.php`):** Role-protected (`role:admin`) CRUD management for categories, products, orders, and users (including validated user updates and self-deletion protection).
- **REST API (`routes/api.php`):** Four primary business operations plus one supporting authorization/detail route:
  - `GET /api/products` — *(Primary)* Paginated product listing with `category_id`, `search`, `status`, and `per_page` filters.
  - `GET /api/products/{product}` — *(Primary)* Single product details with category metadata.
  - `POST /api/orders` — *(Primary)* Authenticated transactional order creation with stock validation and inventory decrement.
  - `GET /api/orders` — *(Primary)* Authenticated order listing (customers see their own orders; admins see all orders).
  - `GET /api/orders/{order}` — *(Supporting)* Authenticated single-order inspection enforcing owner-or-admin authorization (`403` for other customers).
- **Observability Endpoints (`routes/observability.php`):**
  - `GET /health` — Readiness/liveness check verifying database, cache, and writable storage.
  - `GET /metrics` — Prometheus text exposition (`text/plain; version=0.0.4; charset=utf-8`).

---

## 2. Architecture

```text
                        ┌─────────────────────────────────────────┐
                        │        Docker Bridge Network (furni-net) │
                        │                                         │
  Client / Browser ────▶│  furni-app (:8080)                      │
                        │  PHP 8.4 + Apache (www-data, non-root)  │
                        │   ├── Web Routes (Blade + Breeze)       │
                        │   ├── REST API (/api/products, /orders) │
                        │   ├── /health  (DB + Cache + Storage)   │
                        │   └── /metrics (PrometheusMetricsMiddleware)
                        │         │                   ▲           │
                        │         ▼                   │ scrapes   │
                        │  furni-db (:3306)    furni-prometheus   │
                        │  MySQL 8.4           (:9090, 10s job)   │
                        │                             ▲           │
                        │                             │ queries   │
  Operator Browser ────▶│                      furni-grafana      │
                        │                      (:3000)            │
                        └─────────────────────────────────────────┘
```

- **Shared Business Logic:** `App\Services\ProductService` and `App\Services\OrderService` encapsulate catalog queries and atomic order creation/stock updates so web controllers and API controllers share one implementation.
- **Bounded Telemetry:** `App\Http\Middleware\PrometheusMetricsMiddleware` records request count, error count, and latency histogram using Laravel route templates (e.g., `/api/products/{product}`) rather than raw IDs or user attributes.

---

## 3. Technology Stack

- **Backend:** PHP 8.4, Laravel 13 (`^13.0`), Laravel Breeze (`^2.4`)
- **Frontend:** Blade templates, custom Scandinavian design system (`public/assets/css/furni.css`, `public/assets/js/furni.js`), Tailwind CSS, Alpine.js, Vite 8
- **Database:** MySQL 8.4 (Docker Compose, idempotently seeded with 24 products across 7 categories) / SQLite `:memory:` (automated tests)
- **Web Server & Runtime:** Apache 2.4 (`php:8.4-apache`) running as non-root `www-data` on port `8080`
- **Testing:** PHPUnit 12 (`php artisan test` — **56 passing tests**)
- **CI/CD:** GitHub Actions (`.github/workflows/ci.yml`)
- **Observability:** Monolog structured JSON logging (`JsonFormatter` on `single`, `daily`, and `stderr`), Prometheus `v2.55.1`, Grafana `11.3.0`

---

## 4. Prerequisites

- **For Docker Deployment (Recommended):**
  - Docker Engine & Docker Compose v2+ (`docker compose version`)
- **For Local Development / Testing without Docker:**
  - PHP `>= 8.3` (with `pdo_sqlite`, `mbstring`, `gd`, `zip`, `bcmath`, `intl`, `xml`)
  - Composer `>= 2.7`
  - Node.js `>= 20` & npm (for frontend asset compilation via `npm run build`)

---

## 5. Local Installation (Without Docker)

```bash
composer install --no-interaction --prefer-dist
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install --ignore-scripts
npm run build
php artisan serve
```

Default seeded accounts (configured in `AdminUserSeeder` and `DatabaseSeeder`, customizable via environment variables; development-only defaults are listed in `.env.docker.example`):
- **Admin:** `ADMIN_SEED_EMAIL` / `ADMIN_SEED_PASSWORD`
- **Customer:** `DEMO_USER_EMAIL` / `DEMO_USER_PASSWORD`

---

## 6. Docker Instructions

All containers use `DOCKER_*` environment variables (see `.env.docker.example`) so a local `.env` file configured for SQLite/debug never overrides container settings.

### Start the Full Stack (App + MySQL + Prometheus + Grafana)
```bash
docker compose up --build -d
```

### Check Container Health and Status
```bash
docker compose ps
```

### Reload Grafana Provisioning (After Dashboard JSON Changes)
```bash
docker compose restart grafana
```

### View Application Logs (Structured JSON)
Structured JSON application logs (`Monolog\Formatter\JsonFormatter`) are reliably written to `storage/logs/laravel-YYYY-MM-DD.log` inside the `app` container (persisted on the `app_logs` volume):
```bash
docker compose exec app sh -c 'tail -f storage/logs/laravel-*.log'
```
*(Note: `docker compose logs -f app` outputs Apache HTTP access logs and container startup messages, not the structured JSON Laravel application records.)*

### Stop the Stack (Preserving Persistent Volumes)
```bash
docker compose stop
```

### Stop and Remove Containers (Preserving Persistent Volumes)
```bash
docker compose down
```

### Full Reset (Removes Containers and Persistent Volumes)
```bash
docker compose down -v
```

### Exposed Local Service URLs
| Service | URL | Notes |
| --- | --- | --- |
| Laravel Storefront & API | http://localhost:8080 | Non-root Apache on container port `8080` |
| Health Probe | http://localhost:8080/health | JSON dependency status (`200` / `503`) |
| Prometheus Metrics | http://localhost:8080/metrics | Prometheus text exposition format |
| Prometheus UI | http://localhost:9090 | Targets & PromQL console |
| Grafana UI | http://localhost:3000 | Pre-provisioned dashboard (credentials from local environment) |

---

## 7. Testing Instructions

Automated tests run in complete isolation using SQLite in memory (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` in `phpunit.xml`) and an isolated temporary metrics file per worker process in `tests/TestCase.php`. The suite currently contains **56 tests** covering storefront redesign/seeding, REST APIs, authentication/authorization, admin user validation & self-delete protection, cart stock checks, discounted checkout consistency, `/health`, `/metrics` (including `5xx` counters), and structured JSON `INFO`/`WARNING`/`ERROR` logging.

```bash
php artisan test
```

Run a specific test file:
```bash
php artisan test tests/Feature/Api/OrderApiTest.php
```

---

## 8. CI/CD Explanation

The workflow in `.github/workflows/ci.yml` runs on every `push` and `pull_request` targeting `main`:
1. **`test` job (`ubuntu-latest`):**
   - Checks out code (`actions/checkout@v4`).
   - Installs PHP 8.4 and required extensions (`shivammathur/setup-php@v2`).
   - Restores Composer cache (`actions/cache@v4`) and installs dependencies (`composer install`).
   - Copies `.env.example` to `.env` and generates a test `APP_KEY`.
   - Executes `php artisan test --compact` against SQLite `:memory:`.
2. **`docker-build` job (`needs: test`):**
   - Runs only if all automated tests pass.
   - Builds the multi-stage `Dockerfile` using Docker Buildx (`docker/build-push-action@v6`, `push: false`) to ensure the production image always builds cleanly.
   - No automatic production deployment step is included.

---

## 9. Health Endpoint (`/health`)

`GET /health` (`App\Http\Controllers\HealthController`) runs without session/CSRF middleware and verifies:
- **Database:** `DB::select('SELECT 1')` with measured latency (`latency_ms`).
- **Cache:** Write and read-back probe (`health_probe_check`).
- **Storage:** Writability of `storage/logs` and `storage/framework/cache`.

Responses:
- **HTTP `200 OK`:** All checks report `"up"`.
- **HTTP `503 Service Unavailable`:** One or more checks fail (`"status": "unhealthy"`), emitting an `ERROR` log (`health.check_failed`) without exposing credentials.

---

## 10. Metrics Endpoint (`/metrics`)

`GET /metrics` (`App\Http\Controllers\MetricsController`) exposes Prometheus 0.0.4 metrics backed by `App\Services\MetricsService` (using `flock()` atomic file storage so metrics persist cleanly across Apache worker processes):
- `app_up` (gauge) — Application availability (`1`).
- `app_info{app,php_version,laravel_version}` (gauge) — Static runtime metadata.
- `http_requests_total{method,route,status,status_class}` (counter) — Total handled HTTP requests.
- `http_request_errors_total{method,route,status,error_type}` (counter) — HTTP `4xx` (`client_error`) and `5xx` (`server_error`) responses.
- `http_request_duration_seconds_bucket|sum|count{method,route,le}` (histogram) — Request latency distribution.
- `app_orders_created_total` (counter) — Successfully created orders.
- `app_order_failures_total{reason}` (counter) — Failed orders (`insufficient_stock`, `validation_error`, `server_error`).

All metric labels are strictly bounded; user IDs, emails, tokens, and raw entity IDs are never used as labels.

---

## 11. Prometheus Configuration

`docker/prometheus/prometheus.yml` configures two scrape jobs:
- `prometheus`: scrapes `localhost:9090` every `15s`.
- `laravel-app`: scrapes `http://app:8080/metrics` every `10s`.

Verify target health at http://localhost:9090/targets.

---

## 12. Grafana Access

- **URL:** http://localhost:3000
- **Credentials:** Configured via `DOCKER_GRAFANA_ADMIN_USER` and `DOCKER_GRAFANA_ADMIN_PASSWORD` in your local environment (see `.env.docker.example` for local development defaults).

Both the Prometheus data source (`docker/grafana/provisioning/datasources/prometheus.yml`) and the dashboard (`docker/grafana/dashboards/laravel-observability.json`) are provisioned automatically on container startup.

---

## 13. Dashboard Explanation

The provisioned dashboard **ESOF401 — Furni Observability | Chehd Lina Saadi — 20232022840** (`ESOF401` folder) includes:
1. **Total HTTP Requests:** `sum(http_requests_total)`
2. **Total Orders Created:** `app_orders_created_total`
3. **Current Error Rate (%):** Percentage of `4xx`/`5xx` responses over the last 5 minutes.
4. **Application Scrape Target:** `up{job="laravel-app"}` (`UP` / `DOWN` status).
5. **Request Rate (req/s):** `sum(rate(http_requests_total[1m]))` and per-route request rates.
6. **Response Time (p95 & p50):** `histogram_quantile(0.95, sum by (le) (rate(http_request_duration_seconds_bucket[5m])))` and p50 latency.
7. **HTTP Error Rate (%):** Time-series comparison of total error rate and `5xx` server error rate.
8. **Total Requests by Route and Status:** Breakdown of `sum by (route, status) (http_requests_total)`.

---

## 14. Troubleshooting

- **Ports `8080`, `9090`, or `3000` already in use:** Override `DOCKER_APP_PORT`, `DOCKER_PROMETHEUS_PORT`, or `DOCKER_GRAFANA_PORT` in `.env.docker` and run `docker compose --env-file .env.docker up -d`.
- **Rate/p95 panels initially show no line:** `rate(...[1m])` and `rate(...[5m])` require at least two Prometheus scrapes (20–30 seconds of traffic). Send a few API requests and wait 15–20 seconds.
- **Database connection failure simulation:** Running `docker compose stop db` intentionally triggers HTTP `503` on `/health` and HTTP `500` on DB-backed routes; run `docker compose start db` to restore service.
- **Permission errors on `storage/`:** Ensure `storage/` and `bootstrap/cache/` are owned by `www-data` inside the container, or recreate volumes with `docker compose down -v && docker compose up -d`.
