# ESOF401 Final Assignment Report: Deploy and Observe

**Course:** ESOF401 — Software Deployment & Maintenance  
**Student Name:** Chehd Lina Saadi  
**Student ID:** 20232022840  
**Department:** Software Engineering  
**Project Title:** From Code to Production — Package, Deploy and Observe a Laravel 13 Application  
**Repository:** https://github.com/saadi-chehd/ESOF401-furni-ecommerce-devops (default branch `main`, PR #1 merge `4ef3c36`, latest synced commit `49eaa56`)
**Date:** December 21, 2026  

---

## Executive Summary

Modern software engineering extends well beyond feature implementation. Production readiness requires reproducible builds, automated quality gates, dependency-aware health probes, privacy-preserving structured JSON logs, and real-time operational telemetry. This report documents the end-to-end engineering transformation of an existing Laravel 13 furniture e-commerce web application (**Furni**) into a containerized, testable, and observable multi-service system.

Prior to modification, a repository audit identified eleven technical, security, and deployment defects—including a PSR-4 class naming mismatch in `AdminController`, an undefined `dashboard` route referenced by Breeze controllers, an unguarded database query inside a global view composer, an Insecure Direct Object Reference (IDOR) vulnerability in shopping cart updates, unvalidated checkout inputs, and a failing baseline test suite (`12 failed, 12 warnings, 1 passed`). A subsequent end-to-end compliance audit also resolved admin user update validation, administrator self-deletion protection, cumulative cart stock enforcement, live discounted checkout price consistency, admin table responsiveness, structured JSON log formatting (`Monolog\Formatter\JsonFormatter`), and student identity visibility directly inside Grafana.

Shared business services (`ProductService` and `OrderService`) back **four primary REST API operations** under `/api/products` and `/api/orders` plus **one supporting authorization/detail route** (`GET /api/orders/{order}`), alongside unauthenticated `/health` and `/metrics` endpoints. The storefront was redesigned with a cohesive Scandinavian layout serving **24 idempotently seeded products across 7 categories** with search, category/sale filters, sorting, pagination, and a validated newsletter form (`POST /newsletter`). Packaged in a multi-stage, non-root (`www-data`) PHP 8.4 + Apache Docker image and orchestrated alongside MySQL 8.4, Prometheus `v2.55.1`, and Grafana `11.3.0`, the system passed **56 automated tests (346 assertions, 0 warnings)**, a clean `--no-cache` Docker image build (`120.4s`, `32/32` steps), database persistence checks across restarts, live Prometheus scraping (`UP`), structured JSON log verification, and live queries across all 8 Grafana panels (`ESOF401 — Furni Observability | Chehd Lina Saadi — 20232022840`). All final changes were merged into `main` via PR `#1` (`4ef3c36`, CI Run `50804749100`), and the latest synced `main` commit (`49eaa56`) passed GitHub Actions CI Run `50816330177` across both `Laravel Test Suite` (`56 passed, 346 assertions`) and `Docker Image Build`.

---

## Table of Contents

1. [Introduction and Objectives](#1-introduction-and-objectives)
2. [Application Overview & Storefront Redesign](#2-application-overview--storefront-redesign)
3. [Architecture](#3-architecture)
4. [Software Delivery Lifecycle and Selected Tools](#4-software-delivery-lifecycle-and-selected-tools)
5. [Docker Implementation](#5-docker-implementation)
6. [GitHub Actions Pipeline](#6-github-actions-pipeline)
7. [Health Checks and Structured JSON Logging](#7-health-checks-and-structured-json-logging)
8. [Prometheus Metrics](#8-prometheus-metrics)
9. [Grafana Dashboards](#9-grafana-dashboards)
10. [Automated Testing](#10-automated-testing)
11. [Verification and Results](#11-verification-and-results)
12. [Challenges and Solutions](#12-challenges-and-solutions)
13. [Conclusion](#13-conclusion)
    - [13.1 AI Assistance Disclosure](#131-ai-assistance-disclosure)
- [References](#references)

### List of Figures
- **Figure 1:** Redesigned Furni Scandinavian storefront homepage (`http://localhost:8080/`).
- **Figure 2:** Docker Compose stack status (`docker compose ps`) showing four healthy containers.
- **Figure 3:** Post-merge GitHub Actions CI Run `50804749100` on `main` (`4ef3c36`) passing `Laravel Test Suite` and `Docker Image Build`.
- **Figure 4:** Live `/health` JSON response reporting healthy database, cache, and storage checks.
- **Figure 5:** Verbatim structured JSON application logs (`INFO`, `WARNING`, and `ERROR`) from the live container.
- **Figure 6:** Live `/metrics` Prometheus exposition output (`php_version="8.4.29"`) with bounded route labels.
- **Figure 7:** Prometheus Targets UI confirming `laravel-app` and `prometheus` scrape targets are `UP`.
- **Figure 8:** Provisioned Grafana dashboard titled `ESOF401 — Furni Observability | Chehd Lina Saadi — 20232022840` showing all 8 panels live.
- **Figure 9:** Automated PHPUnit test suite execution (`56 passed, 346 assertions`).
- **Figure 10:** Live `GET /api/products?per_page=2` JSON response confirming `total: 24` products and category relationships.

---

## 1. Introduction and Objectives

### 1.1 Background and Motivation
Web applications built during academic prototype phases frequently run only on a developer workstation using ad-hoc PHP servers, local SQLite databases, and manual browser checks. Such setups break under deployment conditions due to missing build reproducibility, environment drift between host OS and Linux containers, silent runtime failures, and lack of visibility into latency or error rates.

In **ESOF401 (Deploy and Observe)**, the goal is to bridge development and operations by packaging an existing Laravel e-commerce application with industry-standard deployment, testing, logging, and monitoring tools.

### 1.2 Project Objectives
1. **Audit, Harden, and Preserve Functionality:** Inspect the Laravel codebase (`docs/PROJECT_AUDIT.md`), resolve security/deployment defects, and preserve storefront, cart, checkout, and admin workflows.
2. **Expose Clean Service-Backed APIs:** Provide validated REST endpoints for product discovery and order management (`GET /api/products`, `GET /api/products/{product}`, `POST /api/orders`, `GET /api/orders`, plus supporting `GET /api/orders/{order}`) reusing shared domain services.
3. **Implement Health and Telemetry Endpoints:** Expose `GET /health` for dependency readiness and `GET /metrics` for bounded-cardinality Prometheus telemetry.
4. **Enforce Structured JSON, Privacy-Safe Logging:** Emit `INFO`, `WARNING`, and `ERROR` logs formatted via `Monolog\Formatter\JsonFormatter` while excluding passwords, tokens, customer contact details, and duplicate exception traces.
5. **Expand Isolated Automated Testing:** Run PHPUnit regression, API, RBAC, security, health, metrics, and logging tests against in-memory SQLite (`56 passed, 346 assertions`).
6. **Containerize with Docker and Compose:** Build a multi-stage, non-root runtime image orchestrated with MySQL 8.4, Prometheus, and Grafana using persistent volumes and `DOCKER_*` environment variables.
7. **Automate CI Verification:** Maintain `.github/workflows/ci.yml` running automated tests and Docker image builds on pushes and pull requests to `main`.
8. **Verify End-to-End with Live Evidence:** Generate normal, `4xx`, and `5xx` traffic against the running stack and verify JSON logs, Prometheus scrapes, and Grafana panels bearing the student's name and ID.

---

## 2. Application Overview & Storefront Redesign

### 2.1 Codebase Baseline and Domain Model
The application uses **Laravel 13** (`laravel/framework: ^13.0`), **PHP 8.4** (`^8.3` requirement), **Laravel Breeze (`^2.4`)**, Blade templates, Tailwind CSS, Alpine.js, and Vite 8. Seven Eloquent models define the e-commerce domain (`app/Models/`):
- **`User`:** Authenticatable user with many-to-many `Role` relations (`roles()`, `hasRole()`, `hasAnyRole()`).
- **`Role`:** Role definitions (`admin`, `user`) linked via `role_user`.
- **`Category`:** Hierarchical categories (`parent_id`, `title`, `keywords`, `description`, `image`, `status`) with an `image_url` accessor.
- **`Product`:** Store items linked to `Category` and `User` with `price`, `stock`, `minstock`, `discount`, `status`, and read-only `image_url`, `has_discount`, and `effective_price` accessors.
- **`Cart`:** Per-user cart line items constrained by a unique `(user_id, product_id)` index.
- **`Order`:** Customer orders storing shipping fields, totals, and status (`New`, `Accepted`, `Cancelled`, `Onshipping`, `Completed`).
- **`OrderItem`:** Line-item snapshots preserving `product_title`, unit `price`, `quantity`, and line `total`.

### 2.2 Storefront Redesign & Seeded Catalogue
The legacy Untree Bootstrap/Tiny Slider storefront was replaced (now merged into `main` at `4ef3c36`) with a lightweight Scandinavian design system (`public/assets/css/furni.css`, `public/assets/js/furni.js`) featuring `Baskervville` display typography and `Jost` sans-serif UI text. The database seeder (`CatalogSeeder.php`) runs idempotently via `updateOrCreate` to populate **24 unique active products across 7 categories** (`Living Room` 5, `Dining Room` 4, `Bedroom` 3, `Tables` 3, `Lighting` 3, `Storage` 3, `Decor` 3) with local images under `public/images/editorial/` and `public/images/catalog/`. Key storefront capabilities include the asymmetric living-room hero (replacing the old carousel), category filtering, full-text search, `On Sale` filtering, sorting (`Featured`, `Newest`, `Price: Low/High`), pagination, sticky product galleries with related items, live shopping-bag count badge, and validated newsletter subscription (`POST /newsletter`).

![Redesigned Furni Scandinavian Storefront Homepage](screenshots/v2/storefront-homepage-v2.png)  
*Figure 1: Live redesigned Furni homepage (`http://localhost:8080/`) showing the editorial hero, navigation with search/bag controls, and trust notes replacing the legacy hero slider.*

### 2.3 Security & Correctness Hardening
Across the initial audit (`docs/PROJECT_AUDIT.md`) and follow-up compliance audit, all key defects were fixed:
- **PSR-4 & Routing Fixes:** Renamed `class adminController` to `AdminController`, restored role-aware `/dashboard` redirect, and guarded `AppServiceProvider`'s global view composer against unmigrated or unavailable databases.
- **Admin User Validation & Self-Deletion Guard:** `admin\UserController::update()` validates `name`, unique `email` (ignoring the target user), and existing `roles.*` IDs; `destroy()` prevents an admin from deleting their own account (emitting `admin.user.self_delete_blocked`).
- **Cart IDOR, Stock Caps & Discount Consistency:** `CartController` verifies `$cart->user_id === Auth::id()`, rejects cumulative `add()` and `update()` quantities exceeding `$product->stock` (logging `cart.insufficient_stock`), and syncs `effective_price`. Checkout (`front\OrderController::checkout()`) and bag views compute totals from live `$item->product->effective_price`, matching `OrderService` atomically.
- **Admin Table Fixes:** Corrected `$product->details` to `Str::limit($product->detail, 80)`, added the missing `Actions` column header, fixed empty-row `colspan`, and wrapped admin product/user tables in `table-responsive`.
- **Checkout & Seeders:** `AdminUserSeeder` creates roles safely via `firstOrCreate`, reads passwords from environment variables, and `placeOrder()` executes inside a validated transaction without leaking raw exceptions.

---

## 3. Architecture

### 3.1 Layered Application Architecture
Domain logic is isolated under `app/Services/` so the Blade storefront and REST API share one implementation:
- **`App\Services\ProductService`:** Centralizes API pagination (`listProducts()`, bounded `1..50`), storefront filtering/sorting (`listStorefrontProducts()`), related-product queries (`relatedProducts()`), and detail loading (`findProduct()`).
- **`App\Services\OrderService`:** Wraps order creation inside `DB::transaction()` with row-level locks (`lockForUpdate()`), checks stock (throwing `InsufficientStockException`), computes live percentage discounts, decrements inventory, clears the cart when `clearCart: true`, increments `app_orders_created_total`, and logs `order.created`.

### 3.2 REST API Endpoints & Authentication
Five REST routes are registered in `routes/api.php` under `/api` (excluding `/health` and `/metrics`): **4 primary business operations** matching the assignment scope plus **1 supporting authorization/detail route** retained to enforce and test object-level isolation (`403`):

| Method & Path | Role | Middleware | Purpose |
| --- | --- | --- | --- |
| `GET /api/products` | Primary (1/4) | Public | Paginated product listing with `category_id`, `search`, `status` filters |
| `GET /api/products/{product}` | Primary (2/4) | Public | Single product details with category metadata |
| `POST /api/orders` | Primary (3/4) | `api.auth` | Validated transactional order creation (`StoreOrderRequest`) |
| `GET /api/orders` | Primary (4/4) | `api.auth` | Role-scoped order listing (own orders for customers; all for admins) |
| `GET /api/orders/{order}` | Supporting | `api.auth` | Single-order inspection enforcing owner-or-admin authorization (`403`) |

`ApiAuthenticate` (`api.auth`) supports active browser sessions (`Auth::guard('web')->check()`) and stateless **HTTP Basic Authentication** (`Auth::guard('web')->once([...])`), avoiding extra token packages while staying cleanly testable via `curl` and PHPUnit.

### 3.3 Containerized Deployment & Observability Topology
Four containers run on an isolated Docker bridge network (`furni-net`):
- **`furni-app` (`0.0.0.0:8080 -> 8080`):** Non-root Apache 2.4 + PHP 8.4 container serving Blade routes, `/api/*`, `/health`, and `/metrics`.
- **`furni-db` (internal `3306`):** MySQL 8.4 persisting `furni_db` on `mysql_data`.
- **`furni-prometheus` (`0.0.0.0:9090 -> 9090`):** Scrapes `http://app:8080/metrics` every `10s`, persisted on `prometheus_data` (`15d` retention).
- **`furni-grafana` (`0.0.0.0:3000 -> 3000`):** Visualizes Prometheus data via provisioned datasource `prometheus` and dashboard `ESOF401 — Furni Observability | Chehd Lina Saadi — 20232022840`, persisted on `grafana_data`.

---

## 4. Software Delivery Lifecycle and Selected Tools

The project follows an iterative DevOps SDLC: **Plan & Audit → Develop & Refactor → Automated Verification → Continuous Integration → Containerized Packaging & Live Observability Verification**.

Following the assignment's selection rule (**3 tools from 3 different phases**, where Prometheus and Grafana together count as one monitoring tool), the stack uses:

| Phase & Selection | Selected Tool / Version | Rationale & Comparison with Alternatives |
| --- | --- | --- |
| Phase 1 — Packaging (Tool 1) | Docker (multi-stage `php:8.4-apache`, `node:22-bookworm-slim`, `composer:2.8`) & Compose | Reproducible 4-container stack via one command (`docker compose up --build -d`) with zero host PHP drift. Simpler than Kubernetes/Podman orchestration for a single-host academic deployment. |
| Phase 2 — Deployment / CI-CD (Tool 2) | GitHub Actions (`ubuntu-latest`) | Declarative `.github/workflows/ci.yml` integrated directly with GitHub, featuring Composer and Docker Buildx caches with zero separate server maintenance (preferred over self-hosted Jenkins or GitLab CI). |
| Phase 3 — Monitoring (Tool 3) | Prometheus `v2.55.1` + Grafana `11.3.0` | Lightweight pull-based scraping over `furni-net` with PromQL histograms (`p95`/`p50`), paired with declaratively provisioned Grafana dashboards (preferred over raw Prometheus UI alone). |
| Storage & Testing | MySQL `8.4` / SQLite `:memory:` | ACID row-locked transactions for live order stock integrity; fast isolated in-memory runs in PHPUnit and CI. |

### Tool Choice Justification (Comparison with Alternatives)
- **Packaging — Docker & Compose vs. Podman:** Multi-stage `Dockerfile` + `docker-compose.yml` build assets, Composer dependencies, and non-root PHP 8.4/Apache alongside MySQL, Prometheus, and Grafana via a single `docker compose up --build -d` command. Docker was chosen over Podman because Compose healthcheck dependencies (`condition: service_healthy`) and Buildx GitHub Actions caching work consistently across macOS, Linux, and GitHub-hosted runners with minimal friction.
- **Deployment / CI-CD — GitHub Actions vs. Jenkins:** `.github/workflows/ci.yml` executes tests and Docker builds directly on GitHub-hosted `ubuntu-latest` runners for every push and pull request to `main`. GitHub Actions was chosen over self-hosted Jenkins because it requires zero additional container RAM, plugin upgrades, or server maintenance while providing native PR status checks and built-in Composer/Buildx caching.
- **Monitoring — Prometheus + Grafana vs. Prometheus UI / ELK & Graylog:** Prometheus scrapes `/metrics` over `furni-net` with low memory overhead and supports PromQL quantile histograms (`p95`/`p50`), while Grafana turns those series into persistent, declaratively provisioned dashboards (far clearer than Prometheus's expression browser alone). This lightweight pair runs comfortably on an 8 GB workstation without the 16 GB RAM requirement of ELK Stack or Graylog.

No optional fourth-phase centralized log server (Loki/ELK/Graylog) or distributed tracing server (Jaeger) was deployed; structured JSON logs are written reliably by Monolog (`JsonFormatter`) to rotating daily files at `storage/logs/laravel-YYYY-MM-DD.log` inside `furni-app` (persisted on `app_logs`), inspected with `docker compose exec app sh -c 'tail -f storage/logs/laravel-*.log'` (under Apache `mod_php`, `php://stderr` does not reliably forward Monolog JSON records to `docker compose logs -f app`).

---

## 5. Docker Implementation

### 5.1 Multi-Stage `Dockerfile` & `.dockerignore`
1. **`assets` (`node:22-bookworm-slim`):** Runs `npm ci --ignore-scripts` and `npm run build` to compile Vite assets into `public/build`.
2. **`vendor` (`composer:2.8`):** Installs production Composer packages (`--no-dev --optimize-autoloader --no-scripts`).
3. **`runtime` (`php:8.4-apache`):** Compiles `bcmath`, `exif`, `gd`, `intl`, `mbstring`, `opcache`, `pcntl`, `pdo_mysql`, `pdo_sqlite`, and `zip`; reconfigures Apache onto unprivileged port `8080` with writable `/tmp/apache2-*` directories; removes stale host `bootstrap/cache/*.php`; assigns `www-data:www-data` ownership; and drops privileges via `USER www-data`.

`.dockerignore` excludes `.git`, `.github`, `.env*` (except examples), `vendor/`, `node_modules/`, `tests/`, `docs/`, SQLite files, and runtime logs so no host secrets enter the image.

### 5.2 Entrypoint & Compose Persistence
`docker/entrypoint.sh` creates required `storage/` subdirectories and `public/storage`, waits up to 60s for MySQL readiness via PDO, runs `php artisan migrate --force` and idempotent `php artisan db:seed --force` (when `RUN_SEEDERS=true`), caches config/routes/views, and executes `apache2-foreground`. All credentials in `docker-compose.yml` use `DOCKER_*` environment variables (`.env.docker.example`). Six named volumes (`mysql_data`, `app_storage`, `app_logs`, `app_metrics`, `prometheus_data`, `grafana_data`) persist state across restarts.

A clean **`docker compose build --no-cache app`** succeeded (`32/32` steps in `120.4s`, final image ~`1.0 GB`). Both recreating `furni-app` and restarting `furni-db` preserved all MySQL records verbatim (`users=3`, `categories=7`, `products=24`, `orders=3`).

![Docker Compose Running Containers](screenshots/01-docker-containers.png)  
*Figure 2: Output of `docker compose up -d` and `docker compose ps` verifying `furni-app`, `furni-db`, `furni-grafana`, and `furni-prometheus` run in `healthy` status with MySQL port `3306` kept internal to `furni-net`.*

---

## 6. GitHub Actions Pipeline

`.github/workflows/ci.yml` triggers on `push` and `pull_request` to `main` with two sequential jobs:
1. **`test` (`Laravel Test Suite`):** Checks out code (`actions/checkout@v4`), provisions PHP `8.4` (`shivammathur/setup-php@v2`), restores Composer cache (`actions/cache@v4`), installs dependencies, configures `.env`, and executes `php artisan test --compact` against SQLite `:memory:`.
2. **`docker-build` (`needs: test`):** Runs only after tests pass, builds the multi-stage `Dockerfile` via Buildx (`docker/build-push-action@v6`, `push: false`, `type=gha` cache). No automatic production deployment is configured.

![Post-Merge GitHub Actions CI Run 50804749100](screenshots/v2/github-actions-v2.png)
*Figure 3: Post-merge GitHub Actions CI Run `50804749100` on `saadi-chehd/ESOF401-furni-ecommerce-devops` (`main`, merge commit `4ef3c36`), confirming both `Laravel Test Suite` (`18s`, `56 passed / 346 assertions`) and `Docker Image Build` (`3m 10s`) completed with `SUCCESS`.*

---

## 7. Health Checks and Structured JSON Logging

### 7.1 Dependency Health Endpoint (`GET /health`)
`HealthController` runs without session/CSRF middleware and probes **database** (`SELECT 1` with `latency_ms`), **cache** (write/read-back probe), and **storage** (writability of `storage/logs` and `storage/framework/cache`). It returns **HTTP `200 OK`** (`"status":"ok"`) when healthy, or **HTTP `503 Service Unavailable`** (`"status":"unhealthy"`) while logging `health.check_failed` at `ERROR` level without leaking credentials.

![Live Health Check Endpoint Response](screenshots/03-health-check.png)  
*Figure 4: Browser inspection of `http://localhost:8080/health` returning `"status":"ok"` with active `database`, `cache`, and `storage` checks.*

### 7.2 Structured JSON Logging (`Monolog\Formatter\JsonFormatter`)
In `config/logging.php`, `single`, `daily`, and `stderr` (default) use `Monolog\Formatter\JsonFormatter`. Docker sets `LOG_CHANNEL=stack` and `LOG_STACK=daily,stderr`; single-line parseable JSON application records are reliably written to `storage/logs/laravel-YYYY-MM-DD.log` inside `furni-app` (persisted on `app_logs`) and inspected with `docker compose exec app sh -c 'tail -f storage/logs/laravel-*.log'`. Under Apache `mod_php`, `php://stderr` does not reliably forward Monolog JSON records to `docker compose logs -f app` (which shows Apache HTTP access logs and container startup messages). Each JSON record contains `message`, `context`, `level`, `level_name`, `channel`, `datetime`, and `extra`:
- **`INFO`:** `api.products.listed`, `api.products.viewed`, `api.orders.listed`, `api.orders.viewed`, `order.created`, `auth.login.succeeded`, `auth.logout.succeeded`, `admin.product.created`, `admin.user.updated`, `admin.user.deleted`, `admin.order.status_updated`, `newsletter.subscribed` (domain only, no email).
- **`WARNING`:** `api.auth.missing`, `api.auth.failed`, `api.orders.forbidden`, `api.orders.validation_failed`, `api.orders.insufficient_stock`, `api.resource.not_found`, `auth.login.failed`, `auth.unauthorized_role_access`, `admin.user.self_delete_blocked`, `cart.insufficient_stock`, `cart.unauthorized_update`, `cart.unauthorized_remove`.
- **`ERROR`:** `health.check_failed`, `api.orders.failed`, `web.order.failed` (caught once without duplicate traces).

Passwords, tokens, emails, phone numbers, and street addresses are never logged.

![Structured JSON Application Logs](screenshots/v2/json-logs-v3.png)
*Figure 5: Verbatim JSON log lines from `storage/logs/laravel-2026-12-23.log` and `laravel-2026-12-21.log` inside `furni-app`, showing parseable `INFO` (`api.products.listed`), `WARNING` (`api.auth.missing`), and `ERROR` (`SQLSTATE[HY000] [2002] Connection refused` during DB restart) records with UTC timestamps and zero sensitive customer data.*

---

## 8. Prometheus Metrics

Because Apache `mod_php` spawns multiple worker processes, `App\Services\MetricsService` persists counters and histograms in a shared JSON file (`storage/framework/metrics/prometheus.json` on `app_metrics`) guarded by advisory file locks (`flock(LOCK_EX)` / `flock(LOCK_SH)`). `PrometheusMetricsMiddleware` wraps every HTTP request globally, skips self-scraping on `/metrics`, records elapsed time via `microtime(true)`, and maps dynamic paths to bounded Laravel route templates (`/api/products/{product}`, `/api/orders/{order}`, `unmatched`).

| Metric Name | Type | Bounded Labels | Purpose |
| --- | --- | --- | --- |
| `app_up` / `app_info` | Gauge | `app`, `php_version`, `laravel_version` | Availability (`1`) and runtime version metadata (`8.4.29` / `13.5.0`) |
| `http_requests_total` | Counter | `method`, `route`, `status`, `status_class` | Total handled requests across `2xx`–`5xx` |
| `http_request_errors_total` | Counter | `method`, `route`, `status`, `error_type` | `4xx` (`client_error`) and `5xx` (`server_error`) counts |
| `http_request_duration_seconds` | Histogram | `method`, `route`, `le` | Latency buckets (`0.005s`–`5s`, `+Inf`), `_sum`, `_count` |
| `app_orders_created_total` | Counter | None | Total successful orders created |
| `app_order_failures_total` | Counter | `reason` | Failed orders (`insufficient_stock`, `validation_error`, `server_error`) |

User IDs, emails, tokens, and raw entity IDs are never used as metric labels.

In `docker/prometheus/prometheus.yml`, `global.scrape_interval: 15s` and `evaluation_interval: 15s` set the default collection cadence. Under `scrape_configs`, job `prometheus` self-scrapes `localhost:9090`, while job `laravel-app` overrides `scrape_interval: 10s`, sets `metrics_path: '/metrics'`, and targets `['app:8080']` over Docker DNS on `furni-net`.

![Application Prometheus Metrics Endpoint](screenshots/v2/prometheus-metrics-v2.png)  
*Figure 6: Live `http://localhost:8080/metrics` exposition showing `app_up`, `app_info` (`php_version="8.4.29"`, `laravel_version="13.5.0"`), bounded `http_requests_total` (`200`, `201`, `302`, `401`, `403`, `404`, `422`, `500`, `503`), `http_request_errors_total`, and `http_request_duration_seconds_bucket` series.*

![Prometheus Scrape Targets Status](screenshots/v2/prometheus-targets-v2.png)  
*Figure 7: Prometheus Targets UI (`http://localhost:9090/targets`) confirming both `laravel-app` (`http://app:8080/metrics`, `36.604ms`) and `prometheus` (`26.795ms`) are `UP` with zero scrape errors.*

---

## 9. Grafana Dashboards

Grafana `11.3.0` loads its Prometheus datasource (`docker/grafana/provisioning/datasources/prometheus.yml`: `uid: prometheus`, `access: proxy`, `url: http://prometheus:9090`, `isDefault: true`, `jsonData.httpMethod: POST`, `timeInterval: 10s` matching the Prometheus scrape interval) and dashboard provider (`docker/grafana/provisioning/dashboards/dashboards.yml`: `folder: 'ESOF401'`, `type: file`, `updateIntervalSeconds: 15`, `options.path: /var/lib/grafana/dashboards`) declaratively on startup, loading `docker/grafana/dashboards/laravel-observability.json` (`version: 2`). To satisfy the assignment's identity-in-tool evidence requirement, the dashboard title explicitly displays **`ESOF401 — Furni Observability | Chehd Lina Saadi — 20232022840`**.

| Panel | Type | PromQL Query | Purpose |
| --- | --- | --- | --- |
| 1. Total HTTP Requests | Stat | `sum(http_requests_total)` | Cumulative HTTP requests |
| 2. Total Orders Created | Stat | `app_orders_created_total` | Business order throughput |
| 3. Current Error Rate (%) | Stat | `100 * ((sum(rate(http_request_errors_total[5m])) or vector(0)) / clamp_min(sum(rate(http_requests_total[5m])), 0.0001))` | Live `4xx`/`5xx` percentage |
| 4. Application Scrape Target | Stat | `up{job="laravel-app"}` | Binary `UP` / `DOWN` status |
| 5. Request Rate (req/s) | Time series | `sum(rate(http_requests_total[1m]))` & per-route breakdown | Traffic throughput |
| 6. Response Time (p95 & p50) | Time series | `histogram_quantile(0.95 / 0.50, sum by (le) (rate(http_request_duration_seconds_bucket[5m])))` | Tail & median latency |
| 7. HTTP Error Rate (%) | Time series | Total error % and `5xx` server error % over `[5m]` | Client vs server error split |
| 8. Total Requests by Route and Status | Time series | `sum by (route, status) (http_requests_total)` | Per-endpoint status totals |

![Grafana Observability Dashboard with Student ID](screenshots/v2/grafana-dashboard-v2.png)  
*Figure 8: Live Grafana dashboard (`http://localhost:3000/d/esof401-furni-observability`) visibly displaying `ESOF401 — Furni Observability | Chehd Lina Saadi — 20232022840` and all 8 panels populated with live Prometheus data (`7 K` total requests, `3` orders created, `10.00%` error rate during negative-test burst, target `UP`, live rate/p95/p50/error/route graphs).*

---

## 10. Automated Testing

All tests execute in complete isolation via `phpunit.xml` (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `CACHE_STORE=array`, `SESSION_DRIVER=array`). `tests/TestCase.php` calls `$this->withoutVite()` and assigns a per-process temporary metrics file (`/tmp/furni_metrics_test_<pid>.json`) so tests never touch live Docker volumes.

The suite totals **56 tests (346 assertions, 0 warnings, 0 failures)**:
- **`Api/ProductApiTest.php` (4):** Pagination, filtering, product detail JSON, `404` handling, storefront regression.
- **`Api/OrderApiTest.php` (4):** Order creation with discounts & stock decrement, `422` validation, role-scoped listing, web checkout.
- **`Api/AuthAndAuthorizationTest.php` (5):** `401` on `/api/orders`, HTTP Basic auth, `403` order isolation, admin RBAC, cart IDOR protection.
- **`Observability/HealthEndpointTest.php` (2):** `200` healthy and `503` DB-down responses.
- **`Observability/MetricsEndpointTest.php` (1):** Prometheus format, counters/histograms, bounded labels, zero PII/raw IDs.
- **`Observability/LoggingTest.php` (2):** `INFO` sanitization (`order.created`) and `WARNING` logs (`api.auth.missing`, `api.orders.insufficient_stock`).
- **`StorefrontRedesignTest.php` (6):** Idempotent 24-product / 7-category seeder & asset existence, homepage sections without slider/backticks, catalogue search/sale/sort/category routes, product details & related items, newsletter validation, cart discounted price & checkout rendering.
- **`AuditComplianceTest.php` (7):** Admin user validation & role sync, admin self-deletion guard, cumulative cart `add`/`update` stock caps, live discounted checkout consistency, `/health` `503` `ERROR` log + `server_error` metric, `POST /api/orders` `500` `ERROR` log + `server_error` metric, and `JsonFormatter` output validation.
- **Breeze & Example Suites (25):** Login, registration, password reset/update/confirmation, email verification, profile CRUD.

![Automated PHPUnit Test Suite Results](screenshots/v2/test-results-v2.png)  
*Figure 9: Verbatim output of `php artisan test --compact` confirming `56 passed (346 assertions)` with zero warnings or failures.*

---

## 11. Verification and Results

All implementation, security, containerization, and observability checks were verified live on December 21, 2026:
- **Test Suite:** `56 passed (346 assertions)`, `0` failed, `0` skipped, `0` warnings/deprecations.
- **Docker Compose:** Clean `--no-cache` build succeeded (`120.4s`, `32/32` steps). All four containers (`furni-app`, `furni-db`, `furni-prometheus`, `furni-grafana`) report `healthy`. Recreating `furni-app` and restarting `furni-db` preserved MySQL records (`users=3`, `categories=7`, `products=24`, `orders=3`).
- **Live Storefront & API:** Browser verification at `1440x900` and `390x844` confirmed `0` console errors, `0` broken images, and `0` horizontal overflow across Homepage, Catalogue, Product Details, Login/Register, Cart/Checkout, and `/admin/products`.
- **Structured JSON Logs:** Live requests wrote valid single-line JSON records (`json.loads` verified) for `INFO`, `WARNING`, and `ERROR` events without exposing credentials or customer contact details (Figure 5).
- **Prometheus & Grafana:** Both scrape targets `UP` (Figure 7). Live Grafana API `/api/ds/query` returned HTTP `200` with live series for **all 8 panels** (11 queries total). Counter `sum(http_requests_total)` progressed beyond `6,627` (`7 K` in Figure 8), `app_orders_created_total` matched MySQL (`3`), and `p95` latency measured `47.5ms` (`p50`: `8.3ms`) under steady traffic.
- **Remote CI Status:** PR `#1` (`0cb5edf`) passed GitHub Actions Run `50803488273` and merged into `main` at `4ef3c36fc302ccb4902e26e84b81ebff392dd0fe` (Run `50804749100`, Figure 3). Latest synced `main` commit `49eaa56d02a25dd4ade85a0110aac9e0ddac806e` also passed Run `50816330177` across both `Laravel Test Suite` (`18s`, `56 passed / 346 assertions`) and `Docker Image Build` (`21s` cached). Local and remote `main` are synchronized.

![Live Products API JSON Response](screenshots/v2/api-products-v2.png)  
*Figure 10: Live response from `http://localhost:8080/api/products?per_page=2` confirming embedded category metadata and `"meta":{"current_page":1,"per_page":2,"total":24,"last_page":12}`.*

### Quick-Start Reproducibility Commands
```bash
git clone https://github.com/saadi-chehd/ESOF401-furni-ecommerce-devops.git
cd ESOF401-furni-ecommerce-devops
docker compose up --build -d
docker compose ps
docker compose exec app sh -c 'tail -f storage/logs/laravel-*.log'
php artisan test
```
Local URLs: Storefront `http://localhost:8080` · Health `http://localhost:8080/health` · Metrics `http://localhost:8080/metrics` · Prometheus `http://localhost:9090` · Grafana: `http://localhost:3000` (use the credentials configured in your local environment).

---

## 12. Challenges and Solutions

1. **Docker Compose `.env` Variable Collision:** Local `.env` (`DB_CONNECTION=sqlite`) initially overrode Compose interpolation. Prefixing Compose keys with `DOCKER_*` (`.env.docker.example`) isolated container MySQL/logging settings from host PHPUnit runs.
2. **Multi-Worker PHP Metrics Persistence:** Apache spawns multiple PHP workers, making in-memory counters inconsistent. `MetricsService` uses a shared JSON file on `app_metrics` synchronized via `flock(LOCK_EX)` / `flock(LOCK_SH)`.
3. **PSR-4 & Baseline Test Failures:** Renamed `adminController` to `AdminController`, added `$this->withoutVite()` in `tests/TestCase.php`, restored `/dashboard`, and fixed Breeze test redirects.
4. **Live Storefront Image & Quota Handling:** When external AI image generation hit a provider quota limit after creating 14 cohesive editorial/studio images, the remaining 15 product shots were produced cleanly from verified local repository furniture photography (cropped to uniform `720x900` 4:5 portrait framing) to guarantee zero broken images and fast reproducible container builds.
5. **Audit-Driven Security & Observability Hardening:** Added `Monolog\Formatter\JsonFormatter`, admin user validation/self-deletion protection, cart stock caps, live discounted checkout totals, and explicit student name/ID branding inside the Grafana dashboard title.

---

## 13. Conclusion

The Furni Laravel 13 e-commerce application satisfies the ESOF401 Deploy and Observe objectives across packaging (Docker & Compose), continuous integration (GitHub Actions), and monitoring (Prometheus & Grafana), while delivering a cohesive 24-product storefront, 4 primary + 1 supporting REST API routes, `/health` readiness probes, bounded-cardinality `/metrics`, genuine structured JSON logs, and **56 passing automated tests (346 assertions)**. Grafana visibly displays `Chehd Lina Saadi — 20232022840` across all 8 live panels. All final application code, tests, Docker and monitoring configurations, and documentation are merged into the public `main` branch (`4ef3c36`, updated at `49eaa56`), verified end-to-end by post-merge GitHub Actions CI Runs `50804749100` and `50816330177` (`Laravel Test Suite` and `Docker Image Build` passing).

### 13.1 AI Assistance Disclosure
The project was primarily developed and implemented by me. AI-based tools were used as supplementary support for technical research, troubleshooting, and documentation refinement. I made the implementation decisions and personally reviewed and verified the configurations, testing procedures, and final results.

---

## References

1. Laravel Framework 13.x Documentation — Routing, Middleware, Logging, and Testing: https://laravel.com/docs/13.x
2. Docker Documentation — Multi-Stage Builds, Compose Specification, and Healthcheck: https://docs.docker.com/
3. GitHub Actions Documentation — Workflow Syntax and Docker Buildx Integration: https://docs.github.com/en/actions
4. Prometheus Documentation — Exposition Formats (`0.0.4`), Scraping, and PromQL Histograms: https://prometheus.io/docs/
5. Grafana Documentation — Provisioning Data Sources and Dashboards: https://grafana.com/docs/grafana/latest/administration/provisioning/
