# ESOF401 Final Assignment Report: Deploy and Observe

**Course:** ESOF401 — Software Deployment & Maintenance  
**Student Name:** Chehd Lina Saadi  
**Student ID:** 20232022840  
**Department:** Software Engineering  
**Project Title:** From Code to Production — Package, Deploy and Observe a Laravel 13 Application  
**Repository:** https://github.com/saadi-chehd/ESOF401-furni-ecommerce-devops (`main`, commit `3094019`)  
**Date:** December 14, 2026  

---

## Executive Summary

Modern software engineering extends well beyond feature implementation. Production readiness requires reproducible builds, automated quality gates, dependency-aware health probes, privacy-preserving structured logs, and real-time operational telemetry. This report documents the end-to-end engineering transformation of an existing Laravel 13 furniture e-commerce web application (**Furni**) from a local development skeleton into a containerized, testable, and observable multi-service system.

Prior to modification, a comprehensive repository audit identified eleven concrete technical, security, and deployment defects—including a PSR-4 class naming mismatch in `AdminController`, an undefined `dashboard` route referenced by Breeze authentication controllers, an unguarded database query inside a global view composer, an Insecure Direct Object Reference (IDOR) vulnerability in shopping cart updates, unvalidated checkout inputs, and a failing baseline test suite (`12 failed, 12 warnings, 1 passed`). Every defect was resolved without altering the core storefront or administrative workflows.

To support programmatic verification and external observability, shared business services (`ProductService` and `OrderService`) were extracted and exposed through five RESTful API routes under `/api/products` and `/api/orders`, alongside unauthenticated observability endpoints (`/health` and `/metrics`). The application was packaged into a multi-stage, non-root (`www-data`) PHP 8.4 + Apache Docker image and orchestrated via `docker-compose.yml` alongside MySQL 8.4, Prometheus `v2.55.1`, and Grafana `11.3.0`. Automated testing (`43 passed, 161 assertions` in isolated in-memory SQLite), live HTTP failure simulations (`200`, `201`, `401`, `403`, `404`, `422`, `500`, `503`), Prometheus target scraping (`UP`), Grafana dashboard visualization (`201` tracked requests), and the remote GitHub Actions CI pipeline (`.github/workflows/ci.yml`, Run `#1` / `49285243359`: `Laravel Test Suite` passed in `19s`, `Docker Image Build` passed in `3m 09s`, total `3m 33s`) were all executed and verified. Production deployment was intentionally omitted in accordance with assignment rules.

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
    - [13.1 AI Assistance Disclosure](#131-ai-assistance-disclosure)  
- [References](#references)  

### List of Figures
- **Figure 1:** Docker Compose stack status (`docker compose ps`) showing four healthy containers.  
- **Figure 2:** GitHub Actions CI workflow Run `#1` passing `Laravel Test Suite` and `Docker Image Build`.  
- **Figure 3:** Live `/health` JSON response reporting healthy database, cache, and storage checks.  
- **Figure 4:** Live `/metrics` Prometheus exposition output with bounded route labels.  
- **Figure 5:** Prometheus Targets UI confirming `laravel-app` and `prometheus` scrape targets are `UP`.  
- **Figure 6:** Prometheus Graph UI plotting `sum(http_requests_total)` growth over time.  
- **Figure 7:** Provisioned Grafana dashboard displaying live request rate, total requests, error rate, and latency.  
- **Figure 8:** Automated PHPUnit test suite execution (`43 passed, 161 assertions`).  
- **Figure 9:** Live `GET /api/products` JSON response with decremented post-order inventory.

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

Following the assignment's tool selection rule (**3 tools from 3 different phases**, where Prometheus and Grafana together count as one tool for the monitoring phase), this project implements the recommended starter combination—**Docker (Engine and Compose)**, **GitHub Actions**, and **Prometheus + Grafana**:

| Phase & Selection | Selected Tool / Version | Engineering Rationale & Comparison with Alternatives |
| --- | --- | --- |
| Phase 1 — Packaging (Tool 1) | Docker (multi-stage `php:8.4-apache` + `node:22-bookworm-slim` + `composer:2.8`) & Docker Compose | Packages the Laravel application, MySQL 8.4 database, Prometheus, and Grafana into a single reproducible command (`docker compose up --build -d`) without host PHP/extension drift. Chosen over bare-metal setups (fragile across machines) and Podman/Kubernetes (unnecessary complexity for a single-host 4-container stack). |
| Phase 2 — Deployment / CI-CD (Tool 2) | GitHub Actions (`ubuntu-latest`) | Native GitHub integration using declarative `.github/workflows/ci.yml` with Composer caching and Docker Buildx layer caching, requiring zero separate server maintenance. Chosen over self-hosted Jenkins or GitLab CI/CD because the project is hosted directly on GitHub. |
| Phase 3 — Monitoring (Tool 3) | Prometheus `v2.55.1` + Grafana `11.3.0` (combined monitoring phase) | Prometheus performs lightweight pull-based scraping of `/metrics` over `furni-net` with native histogram quantiles (`p95`), while declaratively provisioned Grafana dashboards turn those time series into clear visual KPIs, error-rate charts, and latency graphs beyond Prometheus's raw query UI. |
| Application Storage & Testing | MySQL `8.4` (runtime) / SQLite `:memory:` (tests) | ACID transactions with row locking (`SELECT ... FOR UPDATE`) for order stock integrity in Compose; fast, isolated in-memory database execution in PHPUnit and CI. |

An optional fourth-phase centralized logging server (Grafana Loki, ELK Stack, or Graylog) or distributed tracing tool (Jaeger with OpenTelemetry) was not added; instead, structured `INFO`, `WARNING`, and `ERROR` logs are written directly by Laravel's Monolog stack (`daily` + `stderr`).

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

![Docker Compose Running Containers](screenshots/01-docker-containers.png)  
*Figure 1: Output of `docker compose up -d` and `docker compose ps` verifying that `furni-app`, `furni-db`, `furni-grafana`, and `furni-prometheus` are running in `healthy` status with ports `8080`, `3000`, and `9090` mapped cleanly.*

Figure 1 demonstrates that the multi-container stack starts cleanly with `docker compose up -d`, satisfies every container health probe (`furni-app` on `/health`, `furni-db` via `mysqladmin ping`, `furni-prometheus` on `/-/healthy`, and `furni-grafana` on `/api/health`), and keeps MySQL port `3306` internal to the `furni-net` bridge network.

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

![GitHub Actions CI Workflow Execution](screenshots/09-github-actions.png)  
*Figure 2: GitHub Actions CI Run `#1` (`49285243359`) triggered on push of commit `3094019` to `main` (captured under the prior repository slug before renaming to `saadi-chehd/ESOF401-furni-ecommerce-devops`; accessible at `https://github.com/saadi-chehd/ESOF401-furni-ecommerce-devops/actions/runs/49285243359`), completing in `3m 33s` with `Laravel Test Suite` (`19s`) and `Docker Image Build` (`3m 09s`) both green.*

Figure 2 confirms that the remote GitHub Actions pipeline executes both stages automatically upon pushing to `main`, enforcing automated test verification before allowing the Docker image build job to proceed.

---

## 7. Health Checks and Logging

### 7.1 Dependency Health Endpoint (`GET /health`)
`App\Http\Controllers\HealthController` is mounted in `routes/observability.php` without session or CSRF middleware so Docker `HEALTHCHECK` probes and external monitors never generate orphaned session files. It verifies three dependencies:
- **Database:** Executes `DB::select('SELECT 1')` and records query latency (`latency_ms`).
- **Cache:** Writes and reads back `health_probe_check` via Laravel's `Cache` facade (`file` store in Docker).
- **Storage:** Verifies `is_writable()` on `storage/logs` and `storage/framework/cache`.

When all checks pass, `/health` returns **HTTP 200 OK** with `"status": "ok"`. If any dependency fails, it returns **HTTP 503 Service Unavailable** with `"status": "unhealthy"` and logs an `ERROR` event (`health.check_failed`) listing only the failed subsystem names—never database passwords, host credentials, or connection strings.

![Live Health Check Endpoint Response](screenshots/03-health-check.png)  
*Figure 3: Browser inspection of `http://localhost:8080/health` returning `"status":"ok"` with active `database` (`up`, `latency_ms: 5.45`), `cache` (`up`), and `storage` (`up`) checks.*

Figure 3 shows the structured readiness payload exposed by `HealthController`, confirming live MySQL connectivity and latency measurement alongside cache and filesystem writability checks without leaking connection credentials.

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

![Application Prometheus Metrics Endpoint](screenshots/05-prometheus-metrics.png)  
*Figure 4: Live `http://localhost:8080/metrics` exposition showing `app_up`, `app_info` (`php_version="8.4.28"`, `laravel_version="13.5.0"`), `http_requests_total`, `http_request_errors_total`, and `http_request_duration_seconds_bucket` series.*

Figure 4 verifies valid Prometheus `0.0.4` text formatting across `2xx`, `4xx`, and `5xx` responses (`200`, `201`, `401`, `403`, `404`, `422`, `500`, `503`) and confirms that dynamic route parameters remain collapsed into bounded template labels (`{product}`, `{order}`, and `unmatched`).

![Prometheus Scrape Targets Status](screenshots/06-prometheus-targets.png)  
*Figure 5: Prometheus Targets UI (`http://localhost:9090/targets`) confirming both `laravel-app` (`http://app:8080/metrics`, `17.031ms` scrape duration) and `prometheus` (`14.121ms`) are `UP` with zero scrape errors.*

Figure 5 demonstrates healthy internal Docker DNS discovery and continuous scraping from the Prometheus container to the Laravel application over `furni-net`.

![Prometheus Graph Total HTTP Requests](screenshots/07-prometheus-graph.png)  
*Figure 6: Prometheus Graph UI (`http://localhost:9090/graph`) executing `sum(http_requests_total)` over a 1-hour window, showing monotonic counter growth from roughly `62` to `172` requests.*

Figure 6 confirms that Prometheus persists scraped counter increments in its local TSDB (`prometheus_data` volume) as application traffic and health checks occur.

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

![Grafana Observability Dashboard](screenshots/08-grafana-dashboard.png)  
*Figure 7: Provisioned Grafana dashboard (`ESOF401 — Furni E-Commerce Observability` at `http://localhost:3000`) displaying `Total HTTP Requests` (`201`), `Total Orders Created` (`2`), `Current Error Rate` (`0.00%` after the earlier ~`16%` error spike), `Application Scrape Target` (`UP`), `Request Rate`, `Response Time (p95 & p50)`, `HTTP Error Rate`, and `Total Requests by Route and Status`.*

Figure 7 validates that Grafana automatically loads both the Prometheus data source and the 8-panel dashboard from provisioning files, visualizing live throughput, error spikes during negative testing, and tail latency (`p95`) without manual UI configuration.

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

![Automated PHPUnit Test Suite Results](screenshots/02-test-results.png)  
*Figure 8: Execution of `php artisan test --compact` against isolated in-memory SQLite confirming all `43` tests (`161 assertions`) pass in `2.31s` with zero warnings or failures.*

Figure 8 provides direct evidence of full regression and feature test coverage across storefront routes, API endpoints, authentication/RBAC rules, `/health`, `/metrics`, and log sanitization.

---

## 11. Verification and Results

### 11.1 Verified Scope Summary
All assignment implementation, containerization, observability, and CI/CD requirements have been executed and verified:
- **Local & Containerized Verification:** PHPUnit test suite (`43 passed, 161 assertions, 0 warnings`), `docker compose up --build -d` (all 4 containers `healthy`), non-root `www-data` execution, MySQL 8.4 migrations & idempotent seeding, live HTTP traffic (`200`, `201`, `401`, `403`, `404`, `422`, `500`, `503`), database outage & recovery, real `INFO`/`WARNING`/`ERROR` log output, Prometheus `laravel-app` target `UP`, live PromQL queries, and Grafana dashboard rendering.
- **Remote CI/CD Verification:** Pushed to `https://github.com/saadi-chehd/ESOF401-furni-ecommerce-devops` on `main` (commit `3094019`); GitHub Actions workflow Run `#1` (`49285243359`) completed with `Success` (`Laravel Test Suite` `19s`, `Docker Image Build` `3m 09s`). No production deployment was performed.

### 11.2 Observed Quantitative Results and Live API Evidence
During live Docker Compose verification on December 14, 2026:
- **Container Health:** `furni-app`, `furni-db`, `furni-prometheus`, and `furni-grafana` all reported `healthy` (Figure 1).
- **Order Stock Integrity:** Creating Order `#1` (quantity `1` of Product `#1`, initial stock `25`) and Order `#2` (quantity `1` of Product `#2`, initial stock `25`) decremented stock to `24` on both products; a subsequent request for quantity `99` returned `422` (`"Product 1 has only 24 units in stock."`).
- **Database Fault Injection:** Stopping `furni-db` transitioned `GET /health` from `200 OK` to `503 Service Unavailable` (`database: down`, `cache: up`, `storage: up`) and caused `GET /api/products` to return `500`. Restarting `furni-db` restored `GET /health` to `200 OK` (`latency_ms: 1.92`, and `5.45` in Figure 3).
- **Prometheus & Grafana Progression:** Prometheus `sum(http_requests_total)` progressed from `45` to `64` and later `172` (Figure 6) and `201` in Grafana (Figure 7), with `sum(http_request_errors_total)` capturing `401`, `403`, `404`, `422`, `500`, and `503` responses, `app_orders_created_total` equal to `2`, and `p95` latency around `46ms`–`49ms` under steady load.

![Live Products API Response](screenshots/04-products-api.png)  
*Figure 9: Browser response from `http://localhost:8080/api/products` showing paginated JSON (`total: 4`, `per_page: 15`) with embedded category relationships and updated stock (`24`) after live API orders.*

Figure 9 confirms that the refactored REST API returns clean relational JSON directly from the seeded MySQL 8.4 database and reflects transactional stock decrements persisted by `OrderService`.

### 11.3 Reproducibility and Repository Quick-Start
Any evaluator can reproduce the complete stack from the public GitHub repository with three commands (no manual database setup or secret injection required beyond local development defaults):

```bash
git clone https://github.com/saadi-chehd/ESOF401-furni-ecommerce-devops.git
cd ESOF401-furni-ecommerce-devops
docker compose up --build -d
```

Once `docker compose ps` reports all four containers healthy, `http://localhost:8080/health`, `http://localhost:8080/api/products`, `http://localhost:8080/metrics`, `http://localhost:9090` (Prometheus), and `http://localhost:3000` (Grafana, `admin` / `admin123`) are immediately accessible. Automated tests run independently via `php artisan test`.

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

Running the complete stack via `docker compose up --build -d` verified that the non-root PHP 8.4 + Apache application, MySQL 8.4 database, Prometheus scraper, and pre-provisioned Grafana dashboard operate seamlessly together under both normal traffic and simulated database failure. All 43 automated tests (`161 assertions`) pass in isolated in-memory SQLite, and the remote GitHub Actions CI workflow (`.github/workflows/ci.yml`, Run `#1` on `main`) passed both automated testing and Docker image build verification.

### 13.1 AI Assistance Disclosure
In accordance with the assignment guidelines, AI coding and documentation assistants were used to help audit the existing Laravel codebase, troubleshoot Docker Compose environment interpolation and PHP extension packaging issues, draft unit/feature tests, and structure technical documentation. All source code, Docker and CI/CD configurations, Prometheus/Grafana provisioning files, automated tests, live container verification commands, and screenshots were executed, inspected, and verified against the running system.

---

## References

1. Laravel Framework 13.x Documentation — Routing, Middleware, Logging, and Testing: https://laravel.com/docs/13.x
2. Docker Documentation — Multi-Stage Builds, Compose File Specification, and Healthcheck: https://docs.docker.com/
3. GitHub Actions Documentation — Workflow Syntax and Docker Buildx Integration: https://docs.github.com/en/actions
4. Prometheus Documentation — Exposition Formats (`0.0.4`), Scraping Configuration, and PromQL Histograms: https://prometheus.io/docs/
5. Grafana Documentation — Provisioning Data Sources and Dashboards: https://grafana.com/docs/grafana/latest/administration/provisioning/
