# Project Audit — Furni Laravel E-Commerce Application

**Project:** ESOF401 Final Assignment — Deploy and Observe  
**Repository:** `LaravelProject-main`  
**Audit Date:** 2026-12-14  

---

## 1. Existing Architecture

The repository is a monolithic web application built on **Laravel 13** (`laravel/framework: ^13.0`) targeting **PHP ^8.3**, using **Laravel Breeze (`^2.4`)** for session-based authentication and **Blade + Tailwind CSS / Vite** for server-rendered views.

### 1.1 Technology Stack
- **Backend Framework:** Laravel 13 (`bootstrap/app.php` routing & middleware registration).
- **Language Requirement:** PHP `^8.3` (local environment runs PHP `8.4.13`, Composer `2.8.12`).
- **Frontend Build:** Vite `^8.0.0`, `laravel-vite-plugin: ^3.0.0`, Tailwind CSS `^3.1.0`, Alpine.js `^3.4.2`, Bootstrap/template assets under `public/assets/`.
- **Database:** Configured via `config/database.php` (default `sqlite` in `.env.example`, supports `mysql`/`mariadb`/`pgsql`).
- **Session, Cache, Queue:** Default `database` drivers in `.env.example`; `phpunit.xml` sets isolated in-memory testing (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `CACHE_STORE=array`, `SESSION_DRIVER=array`).
- **Authentication & Authorization:**
  - Session-based authentication (`config/auth.php`, `routes/auth.php`).
  - Custom Role-Based Access Control (RBAC) via `App\Models\Role`, `role_user` pivot table, `User::hasRole()` / `User::hasAnyRole()`, and `App\Http\Middleware\RoleMiddleware` (aliased as `role`).

### 1.2 Domain Models & Schema
Inspected from `app/Models/` and `database/migrations/`:
- **`User`** (`users`): Authentication, owns `Product` records, `belongsToMany(Role::class)`.
- **`Role`** (`roles`, `role_user`): `name` (max 10 chars, unique), `description`.
- **`Category`** (`categories`): Self-referential `parent_id` (made nullable in `2026_05_26_094553_make_parent_id_nullable_in_categories.php`), `title`, `keywords`, `description`, `image`, `status`.
- **`Product`** (`products`): Belongs to `Category` and `User`; `title`, `keywords`, `description`, `detail`, `image`, `price` (`decimal(10,2)`), `stock`, `minstock`, `discount`, `status`.
- **`Cart`** (`carts`): Unique `(user_id, product_id)`, `quantity`, `price`.
- **`Order`** (`orders`): Nullable `user_id`, shipping/contact fields (`name`, `email`, `phone`, `address`, `city`, `country`, `zip_code`), `subtotal`, `shipping_price`, `total`, `shipping_method`, `payment_method`, `status` enum (`New`, `Accepted`, `Cancelled`, `Onshipping`, `Completed`).
- **`OrderItem`** (`order_items`): Belongs to `Order`, nullable `product_id`, snapshot `product_title`, `price`, `quantity`, `total`.
- **`Home`**: Empty placeholder model (`app/Models/Home.php`).

---

## 2. Existing Functionality

### 2.1 Storefront (`routes/web.php`)
- `GET /` (`HomeController@index`): Displays root categories (`parent_id = 0`) and latest 8 products (`front.home`).
- `GET /products` (`front\ProductController@index`): Lists all products (`front.products`).
- `GET /product/{product}` (`front\ProductController@show`): Displays single product details (`front.product`).
- `GET /category/{category}` (`HomeController@category`): Displays products belonging to a category and its direct children.

### 2.2 Authenticated Customer Cart & Checkout (`routes/web.php`)
Protected by `auth` middleware:
- `GET /cart`, `POST /cart/add/{product}`, `POST /cart/update/{cart}`, `DELETE /cart/remove/{cart}` (`front\CartController`).
- `GET /checkout` (`front\OrderController@checkout`): Computes subtotal/total from user's cart items and renders `front.checkout`.
- `POST /place-order` (`front\OrderController@placeOrder`): Creates `Order` and `OrderItem` rows inside a database transaction and clears the user's cart.
- `/profile` (`ProfileController`): Standard Breeze profile edit/update/delete.

### 2.3 Admin Panel (`routes/web.php`)
Protected by `['auth', 'role:admin']` under `/admin`:
- Dashboard (`admin\AdminController@index`): Summary counts and latest 5 orders.
- Categories CRUD (`admin\CategoryController`).
- Products CRUD (`admin\ProductController`).
- Orders management (`admin\OrderController`): List, filter by status, show, update status.
- Users management (`admin\UserController`): List, show, edit roles, update, delete.

---

## 3. Existing Tests

Inspected under `tests/`:
- `tests/Unit/ExampleTest.php`: Trivial `assertTrue(true)`.
- `tests/Feature/ExampleTest.php`: `GET /` expecting HTTP 200 (missing `RefreshDatabase`).
- `tests/Feature/ProfileTest.php`: Breeze profile view, update, and deletion tests (5 tests).
- `tests/Feature/Auth/`: Breeze authentication suite (`AuthenticationTest`, `EmailVerificationTest`, `PasswordConfirmationTest`, `PasswordResetTest`, `PasswordUpdateTest`, `RegistrationTest`).
- **Missing test coverage:** Zero tests exist for products, categories, cart operations, checkout/order placement, admin RBAC enforcement, API endpoints, health checks, metrics, or logging.

---

## 4. Existing Logging, Health, Docker, and CI/CD

- **Logging:** Default Laravel `config/logging.php` (`stack` -> `single` in `storage/logs/laravel.log`). Zero custom application `Log::info/warning/error` calls exist in controllers or services.
- **Health Check:** Only Laravel's built-in `/up` route (`bootstrap/app.php:11`), which does not perform structured dependency checks (database, cache, writable storage) or return JSON diagnostics.
- **Metrics:** None (`routes/api.php` and Prometheus instrumentation do not exist).
- **Docker:** No `Dockerfile`, `.dockerignore`, or `docker-compose.yml` exists.
- **CI/CD:** No `.github/workflows/` directory or pipeline exists.
- **Dependencies:** Neither `vendor/` nor `node_modules/` is installed yet; no `.env` or SQLite file is checked in.

---

## 5. Identified Problems (Bugs, Security Issues, and Deployment Blockers)

1. **PSR-4 Class Name Casing Mismatch (`app/Http/Controllers/admin/AdminController.php:7`):**
   Declares `class adminController` instead of `class AdminController` while `routes/web.php:3` imports `AdminController`. Case-sensitive Linux filesystems (Docker/GitHub Actions) and strict autoloading/reflection can fail on mismatched casing.
2. **Missing `dashboard` Route (`routes/web.php` vs Breeze Controllers & Views):**
   `resources/views/layouts/navigation.blade.php` and four Breeze auth controllers (`EmailVerificationPromptController`, `VerifyEmailController`, `EmailVerificationNotificationController`, `ConfirmablePasswordController`) as well as `AuthenticationTest`, `RegistrationTest`, and `EmailVerificationTest` reference `route('dashboard')`, which is undefined in `routes/web.php`.
3. **Unconditional Database Query in Global View Composer (`app/Providers/AppServiceProvider.php:23-33`):**
   `View::composer('*', ...)` queries `Category` on every rendered Blade view—including error pages (e.g., 404/500/503) or when the database is unavailable or unmigrated—turning DB outages or error responses into cascading exceptions.
4. **Broken & Insecure Seeder (`database/seeders/AdminUserSeeder.php`):**
   - Queries `Role::where('name', 'admin')->first()` and `Role::where('name', 'user')->first()` without creating roles first, causing a null-pointer crash (`$adminRole->id`) on a fresh database.
   - Hardcodes a weak numeric default password.
   - `DatabaseSeeder` also uses `User::factory()->create(['email' => 'test@example.com'])` without `firstOrCreate`, making `db:seed` non-idempotent.
5. **Missing Validation, Stock Enforcement, and Exception Leakage in Order Placement (`app/Http/Controllers/front/OrderController.php:45-128`):**
   - `placeOrder()` does not validate `name`, `email`, or `address` (`orders.name`, `orders.email`, `orders.address` are `NOT NULL`).
   - Does not check `Product::stock` or decrement inventory upon order creation.
   - Catches `\Exception $e` and flashes raw `$e->getMessage()` to the user, risking internal SQL/stack detail exposure.
6. **Cart IDOR Vulnerability & Missing Quantity Validation (`app/Http/Controllers/front/CartController.php:21-59`):**
   - `update(Request $request, Cart $cart)` and `remove($id)` do not verify `$cart->user_id === Auth::id()`, allowing any authenticated user to modify or delete another user's cart items.
   - `add()` and `update()` do not validate `quantity >= 1`.
7. **Hardcoded `user_id = 1` in Admin Product Creation (`app/Http/Controllers/admin/ProductController.php:34`):**
   Assigns `$validatedData['user_id'] = 1` instead of `Auth::id()`, failing foreign-key constraints if user ID `1` does not exist.
8. **Unvalidated Order Status Update (`app/Http/Controllers/admin/OrderController.php:31-45`):**
   Assigns `$request->status` directly without validating against the allowed enum values (`New`, `Accepted`, `Cancelled`, `Onshipping`, `Completed`).
9. **Category Title Validation Mismatch (`app/Http/Controllers/admin/CategoryController.php:36,89`):**
   Validates `title` as `nullable` even though `categories.title` is `NOT NULL` in the migration.
10. **Newline Literal in `orders.payment_method` Default (`database/migrations/2026_06_06_134440_create_orders_table.php:31-32`):**
    Contains an embedded line break inside `'Cash / Bank\nTransfer'`.
11. **Baseline Test Failure (`tests/Feature/ExampleTest.php`):**
    Hits `/` (which triggers `HomeController` + `AppServiceProvider` DB queries) without `RefreshDatabase`, failing against a fresh `:memory:` SQLite database.

---

## 6. Planned Implementation

1. **Stabilization & Bug Fixes (Phase 2):** Fix `AdminController` class casing, `AppServiceProvider` DB resilience, `dashboard` route alignment, `CartController` ownership/validation, `OrderController` validation/error handling, `admin/ProductController` user assignment, `admin/OrderController` status validation, `admin/CategoryController` title validation, and idempotent env-configurable seeders + model factories.
2. **Shared Business Services & REST API (Phase 2):** Introduce `ProductService` and `OrderService` reused by both web and API controllers; add API endpoints (`GET /api/products`, `GET /api/products/{product}`, `POST /api/orders`, `GET /api/orders`, `GET /api/orders/{order}`) with FormRequest validation and stateless HTTP Basic + session auth (`api.auth`).
3. **Observability Endpoints & Structured Logging (Phases 2 & 3):** Implement `GET /health` (DB, cache, storage checks), `GET /metrics` (Prometheus text exposition via `MetricsService` and `PrometheusMetricsMiddleware` using strictly bounded labels), and sanitized `INFO`/`WARNING`/`ERROR` logging across auth, API, orders, and RBAC.
4. **Automated Testing (Phase 4):** Fix baseline test issues and add isolated `:memory:` SQLite feature tests covering products, orders, invalid requests, auth/RBAC, `/health`, `/metrics`, and sanitized logging.
5. **Containerization & Observability Stack (Phases 5 & 7):** Build a multi-stage non-root PHP 8.4 + Apache `Dockerfile`, `.dockerignore`, and `docker-compose.yml` integrating Laravel, MySQL 8.4, Prometheus, and Grafana with provisioned data sources, dashboard JSON, health checks, and persistent volumes.
6. **CI/CD & Documentation (Phases 6, 8, 9, 10):** Add `.github/workflows/ci.yml`, run live traffic & failure verification against the Docker stack, and deliver `README.md`, `docs/DEPLOYMENT_AND_OBSERVABILITY.md`, `docs/VERIFICATION.md`, and `docs/ESOF401_FINAL_REPORT.md`.
