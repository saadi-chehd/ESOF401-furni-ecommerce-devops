# ESOF401 Final Assignment Report: Deploy and Observe

**Course:** ESOF401 — Software Engineering  
**Student Name:** Chehd Lina Saadi  
**Student ID:** 20232022840  
**Project Title:** Containerization, Continuous Integration, and Full-Stack Observability for a Laravel 13 E-Commerce Platform  
**Date:** December 14, 2026  

---

## Executive Summary

Modern software engineering extends well beyond feature implementation. Production readiness requires reproducible builds, automated quality gates, dependency-aware health probes, privacy-preserving structured logs, and real-time operational telemetry. This report documents the end-to-end engineering transformation of an existing Laravel 13 furniture e-commerce web application (**Furni**) from a local development skeleton into a containerized, testable, and observable multi-service system.

Prior to modification, a comprehensive repository audit identified eleven concrete technical, security, and deployment defects—including a PSR-4 class naming mismatch in `AdminController`, an undefined `dashboard` route referenced by Breeze authentication controllers, an unguarded database query inside a global view composer, an Insecure Direct Object Reference (IDOR) vulnerability in shopping cart updates, unvalidated checkout inputs, and a failing baseline test suite (`12 failed, 12 warnings, 1 passed`). Every defect was resolved without altering the core storefront or administrative workflows.

To support programmatic verification and external observability, shared business services (`ProductService` and `OrderService`) were extracted and exposed through five RESTful API routes under `/api/products` and `/api/orders`, alongside unauthenticated observability endpoints (`/health` and `/metrics`). The application was packaged into a multi-stage, non-root (`www-data`) PHP 8.4 + Apache Docker image and orchestrated via `docker-compose.yml` alongside MySQL 8.4, Prometheus `v2.55.1`, and Grafana `11.3.0`. Automated testing (`43 passed, 161 assertions` in isolated in-memory SQLite), live HTTP failure simulations (`200`, `201`, `401`, `403`, `404`, `422`, `500`, `503`), Prometheus target scraping (`health=up`), and Grafana dashboard queries were executed and verified against the running stack. A GitHub Actions CI workflow (`.github/workflows/ci.yml`) was authored and syntax-validated locally; remote cloud execution on GitHub remains pending repository push because the project directory is a local archive without a configured git remote.

---

## Table of Contents

1. [Introduction and Objectives](#1-introduction-and-objectives)  
2. [Existing Application Overview](#2-existing-application-overview)  
3. [Architecture](#3-architecture)  
4. [Software Delivery Lifecycle and Selected Tools](#4-software-delivery-lifecycle-and-selected-tools)  
5. [Docker Implementation](#5-docker-implementation)  
6. [GitHub Actions Pipeline](#6-github-actions-pipeline)  
7. [Health Checks and Logging](#7-health-checks-and-logging)  
8. [Prometheus Metrics](#8-prometheus-metrics)  
9. [Grafana Dashboards](#9-grafana-dashboards)  
10. [Automated Testing](#10-automated-testing)  
11. [Verification and Results](#11-verification-and-results)  
12. [Challenges and Solutions](#12-challenges-and-solutions)  
13. [Conclusion](#13-conclusion)  

---

## 1. Introduction and Objectives

### 1.1 Background and Motivation
Web applications built during academic or early prototype phases frequently run exclusively on a developer's workstation using ad-hoc PHP servers, local SQLite databases, and manual browser testing. While sufficient for functional demonstration, such setups fail under deployment conditions: missing build reproducibility, environment drift between developer machines and Linux containers, silent runtime failures, and lack of visibility into latency or error rates.

In **ESOF401 (Deploy and Observe)**, the objective is to bridge the gap between application development and DevOps operations by taking an existing Laravel e-commerce codebase and delivering a production-structured deployment pipeline and observability stack.

### 1.2 Project Objectives
The specific engineering objectives established for this assignment were:
1. **Audit and Preserve Existing Functionality:** Inspect the entire Laravel codebase (`docs/PROJECT_AUDIT.md`), identify bugs or deployment blockers, and preserve existing storefront, cart, checkout, and admin panel workflows.
2. **Expose Clean Business API Endpoints:** Provide validated, service-backed REST endpoints for product discovery and order management (`GET /api/products`, `GET /api/products/{product}`, `POST /api/orders`, `GET /api/orders`, `GET /api/orders/{order}`) without duplicating domain logic.
3. **Implement Health and Telemetry Endpoints:** Build `GET /health` to verify critical runtime dependencies and `GET /metrics` to expose Prometheus-compatible application metrics using strictly bounded labels.
4. **Enforce Structured, Privacy-Safe Logging:** Emit contextual `INFO`, `WARNING`, and `ERROR` logs with timestamps while excluding passwords, tokens, customer contact details, and duplicate exception traces.
5. **Establish Isolated Automated Testing:** Expand PHPUnit coverage to API endpoints, authorization boundaries, health probes, metrics cardinality, and logging sanitization using an isolated in-memory SQLite database.
6. **Containerize with Docker and Docker Compose:** Build a secure, non-root multi-stage container image and compose the Laravel app with MySQL, Prometheus, and Grafana using persistent volumes and environment-based configuration.
7. **Automate CI Verification:** Create a GitHub Actions workflow (`.github/workflows/ci.yml`) that runs automated tests and validates Docker image builds on every push or pull request to `main`.
8. **Verify Against Live Traffic:** Exercise success paths, `4xx` client errors, and safe `5xx` outages against the live running stack, confirming Prometheus scraping and Grafana visualization with real observed evidence.

---

## 2. Existing Application Overview

### 2.1 Codebase Baseline and Domain Model
The base application is built on **Laravel 13** (`laravel/framework: ^13.0`), targeting **PHP ^8.3**, and uses **Laravel Breeze (`^2.4`)** for authentication scaffolding alongside Blade templates, Tailwind CSS, Alpine.js, and Vite 8. At the start of the project, neither `vendor/` nor `node_modules/` was installed, and no `.env`, `Dockerfile`, `.github/workflows/`, or observability components existed.

Seven Eloquent models represent the e-commerce domain (`app/Models/`):
- **`User`:** Standard authenticatable user with many-to-many `Role` relationships (`roles()`, `hasRole()`, `hasAnyRole()`) and `products()`.
- **`Role`:** Role definitions (`admin`, `user`) stored in `roles` and linked via `role_user`.
- **`Category`:** Hierarchical product categories (`parent_id` self-reference, `title`, `keywords`, `description`, `image`, `status`).
- **`Product`:** Store items linked to `Category` and `User` with `price`, `stock`, `minstock`, `discount`, and `status`.
- **`Cart`:** Per-user shopping cart line items constrained by a unique `(user_id, product_id)` index.
- **`Order`:** Customer orders recording shipping contact fields, `subtotal`, `shipping_price`, `total`, `shipping_method`, `payment_method`, and lifecycle `status` (`New`, `Accepted`, `Cancelled`, `Onshipping`, `Completed`).
- **`OrderItem`:** Line-item snapshots preserving `product_title`, unit `price`, `quantity`, and line `total` even if catalog items change later.

### 2.2 Existing Workflows and Audit Findings
Before modifying code, all routes (`routes/web.php`, `routes/auth.php`), controllers, middleware, migrations, views, and tests were audited. Three core user workflows existed:
1. **Public Storefront:** Visitors browse categories (`/` and `/category/{category}` via `HomeController`) and view products (`/products` and `/product/{product}` via `front\ProductController`).
2. **Authenticated Shopping Cart & Checkout:** Logged-in customers add, update, and remove cart items (`front\CartController`) and place orders (`front\OrderController@checkout` and `@placeOrder`).
3. **Admin Management Panel:** Users with the `admin` role (`middleware(['auth', 'role:admin'])`) manage categories, products, orders, and user roles under `/admin/*`.

However, the audit uncovered eleven critical defects (detailed in `docs/PROJECT_AUDIT.md`):
- **PSR-4 Autoloading Defect:** `app/Http/Controllers/admin/AdminController.php` declared `class adminController` (lowercase `a`), causing Composer to emit a PSR-4 autoload warning and risking class resolution failures on case-sensitive Linux containers.
- **Undefined `dashboard` Route:** `resources/views/layouts/navigation.blade.php`, four Breeze email/password confirmation controllers, and three Breeze tests referenced `route('dashboard')`, which had been removed from `routes/web.php`.
- **Fragile Global View Composer:** `App\Providers\AppServiceProvider::boot()` executed `Category::...->get()` unconditionally inside `View::composer('*')`, causing error pages or database-down states to throw secondary SQL exceptions during view rendering.
- **Broken and Insecure Seeders:** `AdminUserSeeder` queried `Role::where('name', 'admin')->first()` without creating `roles` rows first (crashing on a clean database) and hardcoded a weak default password.
- **Cart IDOR and Missing Validation:** `CartController::update()` and `remove()` did not verify `$cart->user_id === Auth::id()`, allowing any authenticated user to tamper with another user's cart, and neither `add()` nor `update()` validated positive quantities.
- **Checkout Gaps:** `front\OrderController::placeOrder()` performed no input validation, did not check or decrement `Product::stock`, and flashed raw `$e->getMessage()` exceptions to the UI.
- **Admin Controller Issues:** `admin\ProductController::store()` hardcoded `user_id = 1`; `admin\OrderController::updateStatus()` lacked enum validation; `admin\CategoryController` validated `title` as `nullable` despite a `NOT NULL` column.
- **Baseline Test Failures:** Running `php artisan test` immediately after installing dependencies produced **12 failures and 12 warnings** due to missing Vite manifests, missing `RefreshDatabase` in `ExampleTest`, missing `dashboard` route, and missing `.env`.

---

## 3. Architecture

### 3.1 Layered Application Architecture
To eliminate business logic duplication between the traditional Blade storefront and the new REST API, domain logic was extracted into dedicated service classes under `app/Services/`:

```text
  ┌───────────────────────────┐       ┌───────────────────────────┐
  │   Web Controllers         │       │   REST API Controllers    │
  │  - front\ProductController│       │  - Api\ProductController  │
  │  - front\OrderController  │       │  - Api\OrderController    │
  └─────────────┬─────────────┘       └─────────────┬─────────────┘
                │                                   │
                └───────────────┬───────────────────┘
                                ▼
             ┌─────────────────────────────────────┐
             │        Shared Domain Services       │
             │  - App\Services\ProductService      │
             │  - App\Services\OrderService        │
             └──────────┬──────────────┬───────────┘
                        │              │
                        ▼              ▼
             ┌────────────────┐  ┌─────────────────────────┐
             │ Eloquent / DB  │  │ MetricsService & Log    │
             │ (MySQL/SQLite) │  │ (flock JSON + Monolog)  │
             └────────────────┘  └─────────────────────────┘
```

- **`App\Services\ProductService`:** Centralizes product listing (`listProducts()` with bounded pagination `1..50`, `category_id`, `status`, and `search` filters; `listAllProducts()` for Blade views) and relationship loading (`findProduct()`).
- **`App\Services\OrderService`:** Executes order placement inside `DB::transaction()`, acquires pessimistic row locks (`lockForUpdate()`) on ordered products, validates stock availability (throwing `App\Exceptions\InsufficientStockException` on shortage), applies product percentage discounts, calculates line totals and order totals, decrements product stock, optionally clears the user's cart (`clearCart: true` for web checkout), increments `app_orders_created_total`, and emits an `INFO` log.

### 3.2 REST API Endpoints & Authentication
Five business API routes are registered in `routes/api.php` (wired in `bootstrap/app.php` under `/api`):

| Method & Path | Controller Action | Middleware | Purpose |
| --- | --- | --- | --- |
| `GET /api/products` | `Api\ProductController@index` | None (Public) | Paginated product listing with search & category filters |
| `GET /api/products/{product}` | `Api\ProductController@show` | None (Public) | Single product details with category metadata |
| `POST /api/orders` | `Api\OrderController@store` | `api.auth` | Validated transactional order creation (`StoreOrderRequest`) |
| `GET /api/orders` | `Api\OrderController@index` | `api.auth` | List orders (own orders for customers, all for admins) |
| `GET /api/orders/{order}` | `Api\OrderController@show` | `api.auth` | Single order details (owner or admin authorization check) |

**Authentication (`App\Http\Middleware\ApiAuthenticate`):**  
Because the existing codebase uses Laravel's session guard (`web`) without Sanctum/Passport packages, `api.auth` supports both authenticated browser sessions (`Auth::guard('web')->check()`) and stateless **HTTP Basic Authentication** (`Auth::guard('web')->once([...])`). Using `once()` authenticates the request in memory without creating persistent server-side sessions or CSRF coupling, making the API cleanly testable via `curl -u email:password` and automated PHPUnit tests while keeping `composer.lock` minimal.

### 3.3 Containerized Deployment & Observability Topology
The production-style Docker Compose topology isolates four containers on a dedicated bridge network (`furni-net`):
- **`furni-app` (`0.0.0.0:8080 -> 8080`):** Non-root Apache 2.4 + PHP 8.4 container serving web routes, `/api/*`, `/health`, and `/metrics`.
- **`furni-db` (internal `3306`):** MySQL 8.4 database server initialized with `furni_db` and persisted via `mysql_data`.
- **`furni-prometheus` (`0.0.0.0:9090 -> 9090`):** Scrapes `http://app:8080/metrics` every 10 seconds and stores time-series blocks in `prometheus_data` with 15-day retention.
- **`furni-grafana` (`0.0.0.0:3000 -> 3000`):** Visualizes Prometheus metrics via a provisioned data source (`uid: prometheus`) and provisioned dashboard (`ESOF401 — Furni E-Commerce Observability`), persisted in `grafana_data`.

---

## 4. Software Delivery Lifecycle and Selected Tools

The project follows an iterative DevOps Software Delivery Lifecycle (SDLC):
1. **Plan & Audit:** Static inspection of source files and dependency manifests (`docs/PROJECT_AUDIT.md`) to prevent regressions before writing code.
2. **Develop & Refactor:** Incremental refactoring of controllers into shared services, input validation (`StoreOrderRequest`), and security hardening (cart IDOR fix, RBAC logging).
3. **Automated Verification:** Local execution of PHPUnit (`php artisan test`) using SQLite `:memory:` to catch regressions in under 3 seconds.
4. **Continuous Integration:** Automated test and container image build verification on GitHub Actions (`.github/workflows/ci.yml`) before merging changes to `main`.
5. **Containerized Packaging & Runtime Verification:** Multi-stage Docker build, Compose orchestration, synthetic traffic testing (including fault injection by stopping the database container), and observability validation in Prometheus and Grafana.

| Capability | Selected Tool / Version | Engineering Rationale |
| --- | --- | --- |
| Application Runtime | PHP `8.4` + Apache `2.4` (`php:8.4-apache`) | Meets Laravel 13 `^8.3` requirement; single-container WSGI/HTTP simplicity via `mod_rewrite`. |
| Frontend Build | Node `22-bookworm-slim` + Vite `8` | Compiles Tailwind CSS and JS assets in a separate build stage without bloating the runtime image. |
| Dependency Management | Composer `2.8` | Installs `--no-dev --optimize-autoloader` vendor packages deterministically from `composer.lock`. |
| Relational Database | MySQL `8.4` (runtime) / SQLite `:memory:` (tests) | Production-grade ACID transactions with row locking (`SELECT ... FOR UPDATE`) in Compose; zero-setup speed in CI/tests. |
| CI/CD | GitHub Actions (`ubuntu-latest`) | Native GitHub integration with maintained v4/v6 actions and Docker Buildx layer caching. |
| Metrics & Monitoring | Prometheus `v2.55.1` + Grafana `11.3.0` | Industry-standard pull-based time-series telemetry and declarative provisioning-as-code dashboards. |

---

## 5. Docker Implementation

### 5.1 Multi-Stage `Dockerfile` Design
The `Dockerfile` separates build concerns across three stages:
1. **`assets` (`node:22-bookworm-slim`):** Copies `package.json` and `package-lock.json`, runs `npm ci --ignore-scripts`, copies Vite/Tailwind configs and `resources/`, and executes `npm run build` to produce `public/build`. Debian slim (`bookworm-slim`) was chosen over Alpine to avoid musl compatibility issues with native Vite/Rollup binaries.
2. **`vendor` (`composer:2.8`):** Copies `composer.json` and `composer.lock` and installs production packages (`--no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts`).
3. **`runtime` (`php:8.4-apache`):**
   - Installs system libraries and compiles PHP extensions: `bcmath`, `exif`, `gd`, `intl`, `mbstring`, `opcache`, `pcntl`, `pdo_mysql`, `pdo_sqlite`, and `zip`, along with `curl` for the container `HEALTHCHECK`.
   - Reconfigures Apache to bind to unprivileged port `8080` (`/etc/apache2/ports.conf` and `docker/apache/000-default.conf`) and routes Apache run/PID/lock/log paths to `/tmp/apache2-*` and `/proc/self/fd/1`–`2`.
   - Copies application code, `vendor/`, `public/build/`, and `docker/entrypoint.sh`, removes stale host `bootstrap/cache/*.php` files, pre-creates `storage/` subdirectories, sets ownership to `www-data:www-data`, and drops privileges with `USER www-data`.

### 5.2 `.dockerignore` and Security Hygiene
`.dockerignore` excludes `.git`, `.github`, `.env`, `.env.*` (except `.env.example` and `.env.docker.example`), `vendor/`, `node_modules/`, `tests/`, `docs/`, local SQLite files, and runtime logs/cache artifacts. This prevents host secrets or local development files from leaking into the image context and accelerates Docker layer caching.

### 5.3 Container Entrypoint (`docker/entrypoint.sh`) & Compose Configuration (`docker-compose.yml`)
At runtime, `docker/entrypoint.sh` executes as `www-data`:
1. Ensures `storage/` subdirectories and the `public/storage` symlink exist.
2. Runs `php artisan package:discover` and, when `DB_CONNECTION=mysql`, waits up to 60 seconds for MySQL readiness using a PHP PDO connection probe.
3. Executes `php artisan migrate --force` and idempotent seeders (`php artisan db:seed --force` when `RUN_SEEDERS=true`).
4. Caches configuration, routes, and Blade views before replacing the shell process with `apache2-foreground`.

All credentials and environment overrides in `docker-compose.yml` use `${DOCKER_*}` variables (documented in `.env.docker.example`) rather than hardcoded production secrets. Three application volumes (`app_storage`, `app_logs`, `app_metrics`) plus `mysql_data`, `prometheus_data`, and `grafana_data` preserve uploaded files, logs, metrics counters, database records, and telemetry across container restarts.

---

## 6. GitHub Actions Pipeline

The CI workflow is defined in `.github/workflows/ci.yml` and triggers on `push` and `pull_request` events targeting the `main` branch. It consists of two dependent jobs:

1. **`test` (`Laravel Test Suite`):**
   - Checks out the repository (`actions/checkout@v4`).
   - Provisions PHP `8.4` with required extensions (`shivammathur/setup-php@v2`).
   - Restores/saves the Composer cache (`actions/cache@v4`) keyed by `composer.lock`.
   - Installs dependencies (`composer install --no-interaction --prefer-dist --no-progress`).
   - Copies `.env.example` to `.env` and runs `php artisan key:generate`.
   - Runs `php artisan test --compact` using `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`. If any test fails, the pipeline halts immediately.
2. **`docker-build` (`Docker Image Build`, `needs: test`):**
   - Executes only after `test` succeeds.
   - Configures Docker Buildx (`docker/setup-buildx-action@v3`) and builds the multi-stage `Dockerfile` (`docker/build-push-action@v6`) with `push: false` and GitHub Actions cache (`type=gha`).

In strict compliance with assignment rules, no automated deployment to any production server is configured.

---

## 7. Health Checks and Logging

### 7.1 Dependency Health Endpoint (`GET /health`)
`App\Http\Controllers\HealthController` is mounted in `routes/observability.php` without session or CSRF middleware so Docker `HEALTHCHECK` probes and external monitors never generate orphaned session files. It verifies three dependencies:
- **Database:** Executes `DB::select('SELECT 1')` and records query latency (`latency_ms`).
- **Cache:** Writes and reads back `health_probe_check` via Laravel's `Cache` facade (`file` store in Docker).
- **Storage:** Verifies `is_writable()` on `storage/logs` and `storage/framework/cache`.

When all checks pass, `/health` returns **HTTP 200 OK** with `"status": "ok"`. If any dependency fails, it returns **HTTP 503 Service Unavailable** with `"status": "unhealthy"` and logs an `ERROR` event (`health.check_failed`) listing only the failed subsystem names—never database passwords, host credentials, or connection strings.

### 7.2 Structured Logging Architecture and Examples
In Docker, `LOG_CHANNEL=stack` with `LOG_STACK=daily,stderr` writes logs simultaneously to rotating daily files (`storage/logs/laravel-YYYY-MM-DD.log`) and container `stderr`. All application log calls follow a consistent `event.name` + structured JSON context convention while scrubbing sensitive attributes:

- **INFO Level (Important Successful Operations):**
  ```text
  [2026-12-14 10:54:01] production.INFO: api.products.listed {"count":4,"page":1,"has_search":false,"has_category_filter":false}
  [2026-12-14 10:54:01] production.INFO: api.products.viewed {"product_id":1}
  [2026-12-14 10:54:02] production.INFO: order.created {"order_id":1,"user_id":2,"item_count":1,"total":249.0,"source":"api"}
  [2026-12-14 10:54:03] production.INFO: api.orders.listed {"user_id":2,"is_admin":false,"count":1}
  ```
  Notice that `order.created` logs only `order_id`, `user_id`, `item_count`, `total`, and `source`—omitting customer email, phone, street address, and payment method.

- **WARNING Level (Suspicious, Unauthorized, or Invalid Operations):**
  ```text
  [2026-12-14 10:54:03] production.WARNING: api.auth.missing {"method":"GET","path":"api/orders","ip":"172.19.0.1"}
  [2026-12-14 10:54:04] production.WARNING: api.auth.failed {"method":"GET","path":"api/orders","ip":"172.19.0.1"}
  [2026-12-14 10:54:04] production.WARNING: api.orders.forbidden {"user_id":2,"order_id":2}
  [2026-12-14 10:54:04] production.WARNING: api.resource.not_found {"method":"GET","path":"api/products/99999"}
  [2026-12-14 10:54:04] production.WARNING: api.orders.insufficient_stock {"user_id":2,"product_id":1,"requested_quantity":99,"available_stock":24}
  ```

- **ERROR Level (Unexpected Failures & Outages):**
  ```text
  [2026-12-14 10:54:14] production.ERROR: health.check_failed {"failed_checks":["database"]}
  [2026-12-14 10:54:15] production.ERROR: SQLSTATE[HY000] [2002] php_network_getaddresses: getaddrinfo for db failed: Name or service not known ...
  ```
  In `Api\OrderController::store()` and `front\OrderController::placeOrder()`, caught unexpected exceptions are logged once (`api.orders.failed` / `web.order.failed`) without rethrowing, preventing duplicate exception entries in Laravel's log stream.

---

## 8. Prometheus Metrics

### 8.1 Instrumentation Architecture (`MetricsService` & `PrometheusMetricsMiddleware`)
Because Apache runs multiple PHP worker processes, storing Prometheus counters solely in PHP process memory (`OPcache`/RAM) would lose state across workers and produce inconsistent scrapes. To solve this cleanly without requiring an external Redis sidecar, `App\Services\MetricsService` persists aggregated telemetry in a shared JSON file (`storage/framework/metrics/prometheus.json`, mounted on the `app_metrics` Docker volume) protected by advisory exclusive file locks (`flock($fp, LOCK_EX)`) for read-modify-write updates and shared locks (`LOCK_SH`) for scrapes.

`App\Http\Middleware\PrometheusMetricsMiddleware` wraps every HTTP request globally (registered in `bootstrap/app.php`), skips self-observation on `/metrics`, records elapsed time via `microtime(true)`, and classifies status codes even when exceptions occur.

### 8.2 Exposed Metrics and Cardinality Protection
`GET /metrics` returns `Content-Type: text/plain; version=0.0.4; charset=utf-8` with the following metrics:

| Metric Name | Type | Labels | Description |
| --- | --- | --- | --- |
| `app_up` | Gauge | None | Application liveness indicator (`1`). |
| `app_info` | Gauge | `app`, `php_version`, `laravel_version` | Static build/runtime metadata. |
| `http_requests_total` | Counter | `method`, `route`, `status`, `status_class` | Total HTTP requests by normalized method, route template, status, and class (`2xx`–`5xx`). |
| `http_request_errors_total` | Counter | `method`, `route`, `status`, `error_type` | HTTP `4xx` (`client_error`) and `5xx` (`server_error`) responses. |
| `http_request_duration_seconds` | Histogram | `method`, `route`, `le` | Cumulative latency distribution (`0.005s` to `5s` + `+Inf`), `_sum`, and `_count`. |
| `app_orders_created_total` | Counter | None | Total successful e-commerce orders created. |
| `app_order_failures_total` | Counter | `reason` | Failed order attempts (`insufficient_stock`, `validation_error`, `server_error`). |

**Bounded Cardinality Guarantees:**
- `route` uses the matched Laravel route URI template (e.g., `/api/products/{product}`, `/api/orders/{order}`) rather than raw request URLs. Unmatched paths and raw numeric path segments fall back to `unmatched`.
- `method` is constrained to standard HTTP verbs (`GET`, `POST`, `PUT`, `PATCH`, `DELETE`, `HEAD`, `OPTIONS`, `OTHER`).
- User IDs, email addresses, IP addresses, and tokens are **never** emitted as Prometheus labels.

---

## 9. Grafana Dashboards

Grafana `11.3.0` is provisioned declaratively via mounted files under `docker/grafana/provisioning/` and `docker/grafana/dashboards/`:
- **Datasource (`datasources/prometheus.yml`):** Automatically configures Prometheus at `http://prometheus:9090` (`uid: prometheus`, `isDefault: true`).
- **Dashboard (`dashboards/laravel-observability.json`):** Loads **ESOF401 — Furni E-Commerce Observability** into the `ESOF401` folder with a 10-second auto-refresh interval and eight panels:

| Panel | Type | PromQL Query | Purpose |
| --- | --- | --- | --- |
| 1. Total HTTP Requests | Stat | `sum(http_requests_total)` | Cumulative handled HTTP requests. |
| 2. Total Orders Created | Stat | `app_orders_created_total` | Business throughput KPI. |
| 3. Current Error Rate (%) | Stat | `100 * ((sum(rate(http_request_errors_total[5m])) or vector(0)) / clamp_min(sum(rate(http_requests_total[5m])), 0.0001))` | Real-time percentage of `4xx`/`5xx` responses. |
| 4. Application Scrape Target | Stat | `up{job="laravel-app"}` | Binary `UP` / `DOWN` Prometheus scrape state. |
| 5. Request Rate (req/s) | Time series | `sum(rate(http_requests_total[1m]))` and `sum by (route) (rate(http_requests_total[1m]))` | Overall and per-route request throughput. |
| 6. Response Time (p95 & p50) | Time series | `histogram_quantile(0.95, sum by (le) (rate(http_request_duration_seconds_bucket[5m])))` | Tail (`p95`) and median (`p50`) latency in seconds. |
| 7. HTTP Error Rate (%) | Time series | Total error % and `5xx` server error % over `[5m]` | Distinguishes client errors from server outages. |
| 8. Total Requests by Route and Status | Time series | `sum by (route, status) (http_requests_total)` | Endpoint-level traffic and HTTP status breakdown. |

---

## 10. Automated Testing

### 10.1 Test Isolation Strategy
All automated tests execute using `phpunit.xml` configured for complete isolation from development or production state:
- `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:` (each test class using `RefreshDatabase` runs migrations in a clean in-memory SQLite database).
- `CACHE_STORE=array` and `SESSION_DRIVER=array`.
- `tests/TestCase.php` calls `$this->withoutVite()` and points `config('metrics.storage_path')` to a per-process temporary file (`/tmp/furni_metrics_test_<pid>.json`), resetting it in `setUp()` and `tearDown()` so test runs never pollute Docker or local metrics.

### 10.2 Test Coverage Summary
Six new feature test suites were added alongside repaired Breeze/example tests, totaling **43 tests (161 assertions)**:
- `tests/Feature/Api/ProductApiTest.php` (4 tests): Paginated listing, category/search filtering, product detail JSON, 404 on unknown product, and Blade storefront regression checks.
- `tests/Feature/Api/OrderApiTest.php` (4 tests): Order creation with discount calculation and stock decrement, 422 validation failures (missing fields, invalid items, zero quantity, insufficient stock), role-scoped order listing, and web checkout cart clearing.
- `tests/Feature/Api/AuthAndAuthorizationTest.php` (5 tests): 401 on unauthenticated `/api/orders`, HTTP Basic authentication success and failure, 403 when viewing another customer's order, admin RBAC on `/admin`, and cart IDOR protection.
- `tests/Feature/Observability/HealthEndpointTest.php` (2 tests): HTTP 200 healthy response and HTTP 503 degraded response when DB fails.
- `tests/Feature/Observability/MetricsEndpointTest.php` (1 test): Prometheus text format validation, counter/error/histogram increments across 200/401/404/422 responses, and verification that user emails, raw numeric IDs, and `/metrics` self-requests are absent.
- `tests/Feature/Observability/LoggingTest.php` (2 tests): `Log::spy()` verification of `INFO` (`order.created`) without PII/sensitive fields and `WARNING` (`api.auth.missing`, `api.orders.insufficient_stock`).
- Existing Breeze & Example suites (`ExampleTest`, `ProfileTest`, `Auth/*`): 25 tests verifying login, registration, password reset/confirmation/update, email verification, and profile management.

---

## 11. Verification and Results

### 11.1 Verified vs. Unverified Scope
In keeping with engineering honesty:
- **Fully Verified Locally and in Live Containers:** PHPUnit test suite (`43 passed, 161 assertions, 0 warnings` in `2.38s`), `docker compose up --build -d` (all 4 containers `Up (healthy)`), non-root `www-data` execution, MySQL 8.4 migrations & idempotent seeding, live HTTP traffic (`200`, `201`, `401`, `403`, `404`, `422`, `500`, `503`), database outage & recovery, real `INFO`/`WARNING`/`ERROR` log output, Prometheus `laravel-app` target `UP`, live PromQL queries, and Grafana API datasource/dashboard/range queries.
- **Syntax-Validated Only (Pending Remote Push):** `.github/workflows/ci.yml` passed local YAML syntax validation (`OK YAML: .github/workflows/ci.yml`), but remote GitHub Actions cloud execution has **not** been executed because the workspace is a local archive without a `.git` repository or GitHub remote.

### 11.2 Observed Quantitative Results
During live Docker Compose verification on December 14, 2026:
- **Container Health:** `furni-app`, `furni-db`, `furni-prometheus`, and `furni-grafana` all reported `healthy`.
- **Order Stock Integrity:** Creating Order `#1` (quantity `1` of Product `#1`, initial stock `25`) decremented stock to `24`; a subsequent request for quantity `99` returned `422` (`"Product 1 has only 24 units in stock."`).
- **Database Fault Injection:** Stopping `furni-db` transitioned `GET /health` from `200 OK` to `503 Service Unavailable` (`database: down`, `cache: up`, `storage: up`) and caused `GET /api/products` to return `500`. Restarting `furni-db` restored `GET /health` to `200 OK` (`latency_ms: 1.92`).
- **Prometheus Metrics Progression:** `sum(http_requests_total)` progressed from `45` (after initial functional & fault tests) to `64` (after follow-up burst traffic); `sum(http_request_errors_total)` recorded `8` total errors (`401` x2, `403` x1, `404` x1, `422` x1, `503` x2, `500` x1); `app_orders_created_total` recorded `2`; `p95` latency measured `0.0463s`–`0.0488s`.
- **Grafana Range Queries (`/api/ds/query`):** All four core dashboard queries returned HTTP `200` with non-empty time-series values (`Total: [62, 63, 64]`, `Rate: [0.0364, 0.0531] req/s`, `ErrPct: [0, 0]`, `P95: [0.04875, 0.0475] s`).

### 11.3 Required Screenshots to Capture from the Running Environment
Because screenshots cannot be fabricated and must be taken from the live UI, capture the following screenshots directly from the running containers before final submission:

1. `[SCREENSHOT PLACEHOLDER 1 — Docker Compose Status & Containers]`: Terminal output of `docker compose ps` showing all four containers (`furni-app`, `furni-db`, `furni-prometheus`, `furni-grafana`) in `healthy` state.
2. `[SCREENSHOT PLACEHOLDER 2 — Automated Test Suite]`: Terminal output of `php artisan test` showing `43 passed (161 assertions)`.
3. `[SCREENSHOT PLACEHOLDER 3 — Live /health and /api/products Responses]`: Browser or terminal (`curl`) showing `GET http://localhost:8080/health` (HTTP `200`) and `GET http://localhost:8080/api/products`.
4. `[SCREENSHOT PLACEHOLDER 4 — /metrics Endpoint Output]`: Browser showing `http://localhost:8080/metrics` displaying `http_requests_total`, `http_request_errors_total`, and `http_request_duration_seconds_bucket`.
5. `[SCREENSHOT PLACEHOLDER 5 — Prometheus Targets Page]`: Browser at `http://localhost:9090/targets` showing `laravel-app` (`http://app:8080/metrics`) with State **UP**.
6. `[SCREENSHOT PLACEHOLDER 6 — Prometheus Graph / Query View]`: Browser at `http://localhost:9090/graph` plotting `sum(rate(http_requests_total[1m]))` or `http_requests_total`.
7. `[SCREENSHOT PLACEHOLDER 7 — Grafana Dashboard Overview]`: Browser at `http://localhost:3000/d/esof401-furni-observability` showing all populated panels (Request Rate, Total HTTP Requests, Current Error Rate, p95/p50 Response Time, Scrape Target UP, Requests by Route and Status).
8. `[SCREENSHOT PLACEHOLDER 8 — GitHub Actions CI Run (after pushing to GitHub)]`: GitHub repository **Actions** tab showing both `Laravel Test Suite` and `Docker Image Build` jobs passing green.

---

## 12. Challenges and Solutions

1. **Docker Compose `.env` Variable Collision (`DB_CONNECTION=sqlite` Overriding MySQL):**  
   *Problem:* After creating a local `.env` file (copied from `.env.example` with `DB_CONNECTION=sqlite` and `LOG_STACK=single`) for host PHPUnit runs, `docker compose` automatically read `.env` for `${VAR:-default}` interpolation. As a result, the first container run unexpectedly booted with SQLite instead of MySQL 8.4, which was discovered during the `docker compose stop db` outage test when `/health` continued returning `200`.  
   *Solution:* All Compose interpolation keys were namespaced with a `DOCKER_` prefix (`DOCKER_DB_CONNECTION`, `DOCKER_APP_ENV`, `DOCKER_LOG_STACK`, etc., documented in `.env.docker.example`). Recreating the stack confirmed `env=production`, `driver=mysql`, `log_stack=daily,stderr`, and `GET /health -> 503` when MySQL was stopped.

2. **Multi-Worker PHP Metrics Persistence:**  
   *Problem:* Apache `mod_php` runs multiple worker processes, making in-memory PHP counters unreliable across requests and Prometheus scrapes.  
   *Solution:* `MetricsService` stores aggregated counter and histogram state in a shared file (`prometheus.json` on a named Docker volume) synchronized via `flock(LOCK_EX)` / `flock(LOCK_SH)`, avoiding external Redis dependencies while ensuring accurate cross-worker metrics.

3. **PSR-4 Class Naming Mismatch on Linux Containers:**  
   *Problem:* `AdminController.php` originally declared `class adminController`, which Composer flagged as a PSR-4 violation and which breaks on case-sensitive Linux filesystems.  
   *Solution:* Renamed the class to `AdminController` and rebuilt the optimized Composer autoloader (`Generated optimized autoload files containing 6627 classes`).

4. **Baseline Test Suite Failures (`ViteManifestNotFoundException` & Missing `dashboard` Route):**  
   *Problem:* Stock Breeze tests failed because `public/build/manifest.json` does not exist in clean test environments, `dashboard` was undefined, and `ExampleTest` hit `/` without `RefreshDatabase`.  
   *Solution:* Added `$this->withoutVite()` in `tests/TestCase.php`, restored a role-aware `/dashboard` redirect route in `routes/web.php`, added `RefreshDatabase` to `ExampleTest`, and aligned login/registration redirect assertions with the application's actual storefront redirect (`front.home`).

---

## 13. Conclusion

The Furni Laravel 13 e-commerce application has been successfully refactored, tested, containerized, and instrumented for production-style observability. All existing storefront, cart, checkout, and admin capabilities were preserved while resolving eleven structural and security issues uncovered during the initial audit. Five REST API endpoints reuse shared domain services (`ProductService` and `OrderService`), `/health` probes live database/cache/storage readiness, `/metrics` exports bounded-cardinality Prometheus telemetry, and sanitized `INFO`/`WARNING`/`ERROR` logs provide clear operational traceability.

Running the complete stack via `docker compose up --build -d` verified that the non-root PHP 8.4 + Apache application, MySQL 8.4 database, Prometheus scraper, and pre-provisioned Grafana dashboard operate seamlessly together under both normal traffic and simulated database failure. All 43 automated tests (`161 assertions`) pass in isolated in-memory SQLite. Once the project is pushed to a GitHub repository on `main`, the included `.github/workflows/ci.yml` pipeline will execute the exact same test suite and container build automatically in GitHub Actions.
