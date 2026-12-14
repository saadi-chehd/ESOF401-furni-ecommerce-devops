# Deployment and Observability Architecture

This document explains the complete containerization, CI/CD, logging, health-check, Prometheus, and Grafana setup for the Furni Laravel 13 e-commerce application.

---

## 1. Container Architecture (`Dockerfile` & `docker-compose.yml`)

### 1.1 Multi-Stage Docker Build (`Dockerfile`)
The application image uses three stages to minimize final image size and exclude build-only tooling (`node`, `npm`, `composer`) from the runtime container:
1. **`assets` (`node:22-bookworm-slim`):** Installs npm dependencies via `npm ci --ignore-scripts` and compiles Tailwind CSS and Vite assets into `public/build`.
2. **`vendor` (`composer:2.8`):** Installs production-only Composer dependencies (`--no-dev --optimize-autoloader --no-scripts`).
3. **`runtime` (`php:8.4-apache`):**
   - Installs PHP extensions required by Laravel 13 and image/DB operations (`bcmath`, `exif`, `gd`, `intl`, `mbstring`, `opcache`, `pcntl`, `pdo_mysql`, `pdo_sqlite`, `zip`) plus `curl` for container health checks.
   - Enables Apache `mod_rewrite` and configures `/etc/apache2/ports.conf` and `docker/apache/000-default.conf` to serve `public/` on unprivileged port `8080`.
   - Directs Apache PID, lock, and run files to `/tmp/apache2-*` and Apache access/error logs to `/proc/self/fd/1` and `/proc/self/fd/2`.
   - Sets ownership of `storage/`, `bootstrap/cache/`, and `public/` to `www-data:www-data` and switches execution to `USER www-data` (UID `33`).

### 1.2 Startup Lifecycle (`docker/entrypoint.sh`)
On container start (running as `www-data`):
1. Ensures required directories (`storage/app/public`, `storage/framework/{cache/data,metrics,sessions,views}`, `storage/logs`, `bootstrap/cache`) exist.
2. Creates the `public/storage` symlink if absent and refreshes package discovery (`php artisan package:discover`).
3. When `DB_CONNECTION=mysql`, polls `DB_HOST:DB_PORT` with PDO until MySQL accepts connections (up to 60 seconds).
4. Runs `php artisan migrate --force` and, when `RUN_SEEDERS=true`, executes `php artisan db:seed --force` idempotently.
5. Clears and rebuilds configuration, route, and view caches before handing PID 1 over to `apache2-foreground`.

### 1.3 Docker Compose Services & Persistence (`docker-compose.yml`)
| Service | Image | Ports | Persistent Volumes | Health Check |
| --- | --- | --- | --- | --- |
| `app` | Built from `./Dockerfile` | `8080:8080` | `app_storage`, `app_logs`, `app_metrics` | `curl -fsS http://127.0.0.1:8080/health` |
| `db` | `mysql:8.4` | Internal `3306` | `mysql_data` | `mysqladmin ping` |
| `prometheus` | `prom/prometheus:v2.55.1` | `9090:9090` | `prometheus_data` | `wget -q --spider http://127.0.0.1:9090/-/healthy` |
| `grafana` | `grafana/grafana:11.3.0` | `3000:3000` | `grafana_data` | `wget -q --spider http://127.0.0.1:3000/api/health` |

All interpolation variables in `docker-compose.yml` use the `DOCKER_` prefix (documented in `.env.docker.example`) so a host `.env` file used for local SQLite testing cannot accidentally override container `DB_CONNECTION`, `APP_ENV`, or `LOG_STACK` values.

---

## 2. CI/CD Pipeline (`.github/workflows/ci.yml`)

Triggered on `push` and `pull_request` to `main`:
1. **Stage 1 (`test`):** Runs on `ubuntu-latest` with PHP 8.4 (`shivammathur/setup-php@v2`), caches Composer packages, installs dependencies, copies `.env.example` to `.env`, generates an ephemeral `APP_KEY`, and runs `php artisan test --compact` against isolated SQLite `:memory:`.
2. **Stage 2 (`docker-build`, `needs: test`):** Runs only if all tests pass; sets up Docker Buildx and builds the production `Dockerfile` (`push: false`) with GitHub Actions layer caching (`type=gha`). No production deployment is performed.

---

## 3. Application Logging Policy & Examples

In Docker, `LOG_CHANNEL=stack` and `LOG_STACK=daily,stderr` write timestamped logs to `storage/logs/laravel-YYYY-MM-DD.log` and `php://stderr`.

### 3.1 Sanitization Rules
- Never log passwords, HTTP Basic Authorization headers, session tokens, payment card/account details, customer street addresses, phone numbers, or customer email addresses.
- Log numeric entity IDs (`user_id`, `order_id`, `product_id`), bounded enums/reasons, IP addresses on auth failures, and exception classes without duplicating exception stack traces across controllers and global handlers.

### 3.2 Log Levels Implemented
- **`INFO`:** Successful key business and authentication operations (`order.created`, `api.products.listed`, `api.products.viewed`, `api.orders.listed`, `api.orders.viewed`, `admin.product.created`, `admin.order.status_updated`, `auth.login.succeeded`, `auth.logout.succeeded`).
- **`WARNING`:** Client anomalies, authorization denials, validation failures, and missing resources (`api.auth.missing`, `api.auth.failed`, `api.orders.forbidden`, `api.orders.validation_failed`, `api.orders.insufficient_stock`, `api.resource.not_found`, `auth.unauthorized_role_access`, `auth.login.failed`, `cart.unauthorized_update`, `cart.unauthorized_remove`).
- **`ERROR`:** Dependency outages and unexpected server/runtime errors (`health.check_failed`, `api.orders.failed`, `web.order.failed`, and uncaught 500 database query exceptions handled once by Laravel's exception reporter).

---

## 4. Health Probe (`GET /health`)

Implemented in `App\Http\Controllers\HealthController` and mounted in `routes/observability.php` without session/CSRF middleware:
- Probes **Database** (`DB::select('SELECT 1')`), **Cache** (`Cache::put`/`get`), and **Storage** (`is_writable` on `storage/logs` and `storage/framework/cache`).
- Returns `200 OK` when all checks succeed or `503 Service Unavailable` with `"status": "unhealthy"` when any check fails.

---

## 5. Prometheus Instrumentation (`GET /metrics`)

Implemented via `App\Http\Middleware\PrometheusMetricsMiddleware`, `App\Services\MetricsService`, and `App\Http\Controllers\MetricsController`:
- **Process-Safe Storage:** Apache prefork workers share state through `storage/framework/metrics/prometheus.json` guarded by `flock(LOCK_EX)` read-modify-write locking.
- **Cardinality Protection:**
  - `method` is restricted to `GET|POST|PUT|PATCH|DELETE|HEAD|OPTIONS|OTHER`.
  - `route` uses the matched Laravel route template (e.g., `/api/products/{product}`) or `unmatched` for unrouted 404 paths—never raw IDs or query strings.
  - `/metrics` scrapes are excluded from HTTP request metrics so Prometheus polling does not distort application traffic measurements.
- **Latency Buckets:** Cumulative buckets `0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, +Inf` seconds.

---

## 6. Prometheus & Grafana Provisioning

- **Prometheus (`docker/prometheus/prometheus.yml`):** Scrapes `app:8080/metrics` every `10s` (`job="laravel-app"`) and retains 15 days of TSDB data in the `prometheus_data` volume.
- **Grafana Datasource (`docker/grafana/provisioning/datasources/prometheus.yml`):** Automatically registers `http://prometheus:9090` (`uid: prometheus`) as the default Prometheus data source.
- **Grafana Dashboard (`docker/grafana/dashboards/laravel-observability.json`):** Automatically loads into the `ESOF401` folder with 8 panels covering Request Rate, Total Requests, HTTP Error Rate (%), Response Time (p95 & p50), Total Orders Created, Scrape Target Status, and Route/Status breakdown.
