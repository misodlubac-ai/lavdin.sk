# Architecture Survey & Backend Subsystems Analysis
**Subsystems**: `app/Core/`, `app/Models/`, `app/Services/`, `app/Controllers/`, `app/Cron/`  
**Application**: Lavdin.sk  
**Date**: 2026-10-16  
**Investigator**: `explorer_survey_1`  

---

## 1. Executive Summary & File Inventory

A comprehensive survey of the backend PHP codebase across the five target subsystems reveals a total of **309 PHP files** (and 1 non-PHP configuration file: `app/Core/.htaccess`).

| Subsystem Directory | Total PHP Files | Subdirectories / Breakdown | Key Architectural Role |
| :--- | :---: | :--- | :--- |
| `app/Core/` | **125** | `app/Core` root: 16<br>`Classes/`: 25<br>`Helpers/`: 12<br>`Middleware/`: 5<br>`Validation/`: 2<br>`Http/`: 2<br>`Exceptions/`: 2<br>`Bootstrap/`: 1<br>`Routing/`: 1<br>`Plugins/stripe-billing/`: 2<br>`Migrations/`: 57 | Core application kernel, runtime bootstrapper, database singleton, security filters, rate limiters, declarative routing, session handler, templating, and schema migrations. |
| `app/Models/` | **21** | Root models: 16<br>Base class: 1 (`BaseModel.php`)<br>Booking traits: 4 | Data access layer; Active Record (`Order`, `Product`) and custom PDO domain entities (`User`, `Company`, `Booking`, etc.) with modular traits for availability, notifications, orders, and queries. |
| `app/Services/` | **40** | Root services: 15<br>`Auth/`: 6<br>`Calendar/`: 2<br>`GoogleAds/`: 5<br>`Payment/`: 2<br>`Reservation/`: 3<br>`SuperAdmin/`: 7 | Encapsulated business domain operations, third-party integrations (Stripe, Google Ads, Google Calendar, WebSupport, Pusher), asynchronous queues, and feature gatekeepers. |
| `app/Controllers/` | **109** | `Api/`: 30<br>`Admin/`: 20<br>`Admin/SettingsHandlers/`: 13<br>`Superadmin/`: 17<br>`Public/`: 15<br>`User/`: 7<br>`Employee/`: 5<br>`Auth/`: 1<br>`Integrations/`: 1 | HTTP endpoint orchestrators. `Api/` controllers inherit from `BaseController`. `Admin/SettingsHandlers/` inherit from `SettingsHandlerBase`. Receives requests, triggers validation, delegates to Services/Models, returns JSON or renders views. |
| `app/Cron/` | **14** | Root scripts: 14 | Standalone CLI automation scripts executed periodically via `crontab` (appointment reminders, subscription sweeps, GDPR deletions, Google Ads sync, ranking score updates). |
| **Total** | **309** | — | — |

---

## 2. Sacred Invariant Verification (`app/Core/Config.php`)

### Invariant Status: 100% Intact and Verified

In accordance with `.agents/rules/core-architecture-guardrails.md` (Guardrail 4 & Guardrail 7) and `ORIGINAL_REQUEST.md`:

```php
// Lines 29 to 39 in app/Core/Config.php:
//  ---------------------------------------------------------------
//      DO NOT TOUCH, IT IS SET UP EXACTLY HOW IT SHOULD BE !!!
//  ---------------------------------------------------------------
if (!file_exists(filename: dirname(path: __DIR__, levels: 3 /* do not change ! */) . '/.env')) {
    error_log(message: 'Fatal-Error: .env súbor sa nenašiel');
    throw new Exception('Critical Environmental Error');
} EnvParser::load(filePath: dirname(path: __DIR__, levels: 3 /* do not change ! */) . '/.env');
//  ---------------------------------------------------------------
//      DO NOT TOUCH, IT IS SET UP EXACTLY HOW IT SHOULD BE !!!
//  ---------------------------------------------------------------
```

### Key Technical Findings:
1. **Zero Functional Code Drift**: Lines 33–36 strictly load the production `.env` located 3 directory levels above `app/Core/` (above the webroot) via `dirname(__DIR__, levels: 3) . '/.env'`.
2. **Namespace & Aliasing**:
   - `app/Core/Config.php` is intentionally declared in the **global namespace** (no `namespace` statement at lines 1–10).
   - Lines 517–519 register the global class alias:
     ```php
     if (!class_exists(class: \Config::class, autoload: false)) {
         class_alias(class: Config::class, alias: \Config::class);
     }
     ```
   - `app/Core/aliases.php` lines 43–45 register the reverse namespaced alias:
     ```php
     if (class_exists(\Config::class, false) && !class_exists('App\\Core\\Config', false)) {
         class_alias(\Config::class, 'App\\Core\\Config');
     }
     ```
     This dual aliasing ensures that both legacy code calling `\Config::get()` and modern code calling `\App\Core\Config::get()` resolve to the identical class instance.
3. **Docblock Placement Constraint**: When adding PHPDoc to `Config.php`, the class-level docblock for `class Config` MUST be added **below line 40** (or directly preceding `class Config` at line 41) without displacing lines 1–39 to preserve the sacred line index invariant.

---

## 3. Subsystem Architectural Breakdown & Key Classes

### 3.1. `app/Core/` (68 non-migration files + 57 migrations)
The application kernel and infrastructure layer.

- **Bootstrap Sequence (`app/Core/init.php` & `app/Core/Bootstrap/App.php`)**:
  1. `init.php` restores client IP from Cloudflare/proxies via `app/Core/Helpers/cloudflare.php`.
  2. Loads `Config.php` and invokes `\Config::boot()`.
  3. Loads Composer `vendor/autoload.php` and `app/Core/aliases.php`.
  4. Requires all procedural helpers in `app/Core/Helpers/*.php`.
  5. Executes `App::boot()`:
     - Enforces host validation (`lavdin.sk`, `lavdin.com`, `localhost`).
     - Fast security check: `TrafficFilter::checkRequest()` blocks malicious bot user agents and honeypot hits before database queries.
     - Dependency Injection: Instantiates `SimpleContainer` and registers `Database::getInstance()`.
     - Rate Limiting & Page Cache: `RateLimiter::checkLimit()` and fast-path static HTML cache (`RequestContext::isFastCacheable()`).
     - Session Initializer: Instantiates `DatabaseSessionHandler` binding sessions to MySQL.
     - Security: Sets CSP headers, generates per-request nonces (`APP_NONCE`, `APP_ARMOR`), and initializes CSRF tokens via `Security::init()`.
     - Error Handling: Registers `ExceptionHandler`.
     - Gatekeepers: Evaluates `SystemGuard::checkMaintenanceMode()`, `BillingGatekeeper::checkAccess()`, and runs `MigrationRunner::checkAndRun()`.
     - Dispatch: Delegates to `AppDispatcher::dispatch()`.
- **Routing & Dispatch (`app/Core/Classes/AppDispatcher.php` & `app/Core/Routing/Router.php`)**:
  - `AppDispatcher` handles tenant domain segregation:
    - If tenant subdomain (e.g. `salon.lavdin.sk`): checks tenant subscription (`active`, `trial`), verifies module access via `company_has_module($id, 'website')`, loads theme via `Routing::resolveTheme()`, and calls `View::renderPage()`.
    - If main domain (`www.lavdin.sk` / `forum.lavdin.sk`): builds `Router`, loads routes from `app/Core/routes.php`, and dispatches the `Request`.
  - `Router` parses routes with dynamic segments (`{param}`), executes middleware pipeline (`AuthMiddleware`, `RoleMiddleware`, `CsrfMiddleware`), and uses reflection (`resolveArgs()`) to autowire controller dependencies from `SimpleContainer`.
- **Foundation Base Classes**:
  - `BaseController` (`app/Core/Classes/BaseController.php`): Injects `SimpleContainer` and `Request`. Provides standardized `jsonResponse()` (throwing `HttpResponseException`), `redirect()`, `requireAuth()`, `requireCsrf()`, `requireMethod()`.
  - `Database` (`app/Core/Classes/Database.php`): PDO singleton with `fetchAll()`, `fetchRow()`, `fetchValue()`, `execute()`, and transaction primitives (`beginTransaction`, `commit`, `rollback`).
  - `View` (`app/Core/Classes/View.php`): View rendering engine extracting view data and buffering layout templates.

### 3.2. `app/Models/` (21 files)
Data access and business domain representations.

- **Base Class & Traits**:
  - `BaseModel.php`: Lightweight ORM / Active Record abstraction defining `$table`, `$primaryKey`, `$fillable`, and static helpers `find()`, `where()`, `create()`, `update()`, `delete()`.
  - Used by: `Order.php` (`orders` table) and `Product.php` (`products` table).
- **Core Booking Model & Composition**:
  - `Booking.php`: Primary appointment entity composing 4 specialized traits:
    - `BookingAvailabilityTrait.php`: Slot math, employee working hour ranges, collision detection.
    - `BookingNotificationTrait.php`: Automated customer notification triggers.
    - `BookingOrderTrait.php`: Converts reservations to billed order records.
    - `BookingQueryTrait.php`: Advanced SQL query builders for calendar ranges and filtering.
- **Independent Domain Models (PDO Wrapper Pattern)**:
  - `User.php`: Customer and merchant account registration, profile management, password updates.
  - `Company.php`: Tenant profiles, branding, opening hours, business settings.
  - `Employee.php`: Staff scheduling, service assignments, break intervals.
  - `Client.php`: CRM customer entity, client notes, reservation history.
  - `Analytics.php`, `Chat.php`, `CRM.php`, `Forum.php`, `LegalAcceptance.php`, `Marketing.php`, `Media.php`, `Review.php`, `Support.php`.

### 3.3. `app/Services/` (40 files)
Domain logic and external boundary adapters.

- **Authentication Services (`app/Services/Auth/`)**:
  - `LoginService`: Credential verification, PGP 2FA challenges, brute-force mitigation.
  - `UserRegistrationService`: New tenant and user account provisioning.
  - `PasswordResetService`: Secure password reset token generation and validation.
  - `EmailVerificationService`: Email activation workflow.
  - `OAuthService`: Google Social Sign-In and account linking.
  - `ImpersonationService`: Superadmin tenant impersonation session swapping.
- **Reservation & Scheduling Services (`app/Services/Reservation/` & `app/Services/Calendar/`)**:
  - `ReservationService`: Reservation lifecycle orchestrator (creation, rescheduling, cancellation, slot locks).
  - `AvailabilityService`: Dynamic real-time slot generation respecting shifts, holidays, and simultaneous bookings.
  - `PricingService`: Tier pricing, coupon discounts, voucher balances, and deposit calculations.
  - `GoogleCalendarService` & `CalendarSyncService`: Google Calendar API v3 bidirectional calendar synchronization.
- **Billing & Payment Services (`app/Services/Payment/`)**:
  - `StripeService`: Stripe Checkout Sessions, subscription webhooks, customer portal links.
  - `GiftCardService`: Gift card lifecycle, code issuance, balance redemption.
  - `BillingGatekeeper`: Enforces plan quotas (max employees, services, monthly bookings).
- **Platform Management Services (`app/Services/SuperAdmin/`)**:
  - `SuperAdmin`, `SuperAdminCompanies`, `SuperAdminUsers`, `SuperAdminCategories`, `SuperAdminStats`, `SuperAdminDebug`, `SuperAdminMail`.
- **Infrastructure Services**:
  - `QueueService` & `QueueWorker`: Asynchronous job dispatching and background worker daemon.
  - `SearchIndexService`: Catalog search indexing and cache management.
  - `SeoSchemaService`: JSON-LD structured data generator (`LocalBusiness`, `Organization`, etc.).
  - `WebhookService`: Outbound webhook dispatcher with HMAC SHA256 signing.
  - `WebSupportApi`: DNS and domain management via WebSupport REST API.
  - `HealthCheckService`, `NotificationService`, `LoyaltyService`, `MarketingService`, `MessageService`, `ForumService`, `LegalAcceptanceService`.

### 3.4. `app/Controllers/` (109 files)
HTTP interface adapters translating web and API requests into business operations.

- **API Layer (`app/Controllers/Api/` - 30 controllers)**:
  - All extend `BaseController`.
  - Handle AJAX and mobile client requests: `ApiAuthController`, `ApiReservationController`, `ApiCartController`, `ApiProductController`, `ApiCompanyController`, `ApiPusherDiagnosticsController`, `ApiGoogleAdsController`, `ApiNotificationController`, etc.
  - Enforce authentication via `$this->requireAuth()` or route middleware `auth`, validate HTTP methods via `$this->requireMethod('POST')`, verify CSRF via `$this->requireCsrf()`, and return standardized JSON via `$this->jsonResponse()`.
- **Tenant Admin Dashboard (`app/Controllers/Admin/` - 20 controllers + 13 settings handlers)**:
  - Manage tenant business operations: `AdminReservationsController`, `AdminClientsController`, `AdminSettingsController`, `AdminAnalyticsController`, `AdminProductsController`, `AdminLoyaltyController`, `AdminPosController`, `AdminModulesController`, etc.
  - Settings Subsystem (`app/Controllers/Admin/SettingsHandlers/`):
    - Subsystem base class: `SettingsHandlerBase` (`handle(?string &$success_msg, ?string &$error_msg): bool`).
    - 12 modular tab handlers: `SettingsGeneralHandler`, `SettingsHoursHandler`, `SettingsServicesHandler`, `SettingsEmployeesHandler`, `SettingsHolidaysHandler`, `SettingsLocationsHandler`, `SettingsGalleryHandler`, `SettingsShowcaseHandler`, `SettingsCustomSectionsHandler`, `SettingsEventsHandler`, `SettingsMiscHandler`, `SettingsUserHandler`.
- **Superadmin Platform Panel (`app/Controllers/Superadmin/` - 17 controllers)**:
  - Platform administration: `SuperadminCompaniesController`, `SuperadminUsersController`, `SuperadminAnalyticsController`, `SuperadminGoogleAdsController`, `SuperadminImpersonateController`, `SuperadminSettingsController`, `SuperadminDebugController`, etc.
- **Public Marketplace & Store (`app/Controllers/Public/` - 15 controllers)**:
  - `PublicMarketingController` (implements `PublicMarketingControllerInterface`), `PublicECommerceKatalogController`, `PublicCartController`, `PublicCartSuccessController`, `PublicForumController`, `PublicGiftCardCheckoutController`, `PublicSocialProofController`, etc.
- **Customer & Staff Portals (`app/Controllers/User/` - 7 controllers, `app/Controllers/Employee/` - 5 controllers, `app/Controllers/Auth/` - 1 controller, `app/Controllers/Integrations/` - 1 controller)**:
  - User booking dashboard, reviews, role switching, employee schedule views, Google Calendar OAuth callbacks.

### 3.5. `app/Cron/` (14 files)
Background scheduled cron tasks.

- `cron_appointment_reminders.php`: Sends reminder emails/SMS to customers before scheduled bookings.
- `cron_birthday_greetings.php`: Distributes automated birthday discounts and greeting emails.
- `cron_email_campaign.php`: Processes queued batches of marketing campaign emails.
- `cron_file_integrity.php`: Computes SHA256 hashes of core PHP files to detect unauthorized tampering.
- `cron_post_visit_followup.php`: Requests customer reviews following completed appointments.
- `cron_rankings.php`: Recomputes tenant catalog ranking scores.
- `cron_security_alert.php`: Aggregates rate-limit violations and alerts administrators.
- `cron_subscriptions.php`: Sweeps expired trials and unbacked paid plans, downgrading to free tier.
- `cron_winback_campaign.php`: Re-engages customers dormant for 60/90 days.
- `gdpr_deletion_job.php`: Permanently purges accounts pending deletion after 30-day grace period.
- `clean_expired_retention.php`: Cleans expired user packages and dormant loyalty points balances.
- `google_calendar_sync.php`: Bidirectional calendar sync between Lavdin and Google Calendar.
- `google_ads_sync_metrics.php`: Pulls performance metrics from Google Ads API.
- `google_ads_upload_conversions.php`: Uploads offline conversion events to Google Ads.

---

## 4. Upstream & Downstream Dependency Matrix

```
┌────────────────────────────────────────────────────────┐
│                   HTTP Request / CLI                   │
└───────────────────────────┬────────────────────────────┘
                            │
               ┌────────────┴────────────┐
               ▼                         ▼
      Web Requests (HTTP)         CLI (app/Cron/)
               │                         │
               ▼                         ▼
     app/Core/init.php             app/Core/init.php
     app/Core/Bootstrap/App        app/Core/Config.php
               │                         │
     ┌─────────┴─────────┐               │
     ▼                   ▼               │
TrafficFilter       RateLimiter          │
     │                   │               │
     └─────────┬─────────┘               │
               ▼                         │
        Security & Nonces                │
               │                         │
               ▼                         │
     app/Core/Routing/Router             │
     app/Core/Middleware/Pipeline        │
               │                         │
               ▼                         │
      app/Controllers/                   │
    (Api, Admin, Public, etc.)           │
               │                         │
               ├─────────────────────────┘
               ▼
        app/Services/
    (Reservation, Payment, Auth, etc.)
               │
               ▼
        app/Models/
    (Booking, User, Company, Order, etc.)
               │
               ▼
     app/Core/Classes/Database (PDO)
```

### Detailed Subsystem Dependency Table:

| Subsystem | Upstream Callers (What depends on this) | Downstream Dependencies (What this depends on) |
| :--- | :--- | :--- |
| **`app/Core/`** | `app/Controllers/*`, `app/Services/*`, `app/Models/*`, `app/Cron/*`, `public/index.php` | MySQL Database, PHP PDO, Composer autoloader, `.env`, Cloudflare headers, filesystem. |
| **`app/Models/`** | `app/Controllers/*`, `app/Services/*`, `app/Cron/*`, `app/Views/*` | `App\Core\Classes\Database`, `App\Core\Auth`, `app/Core/Helpers/*`, Database tables (`users`, `companies`, `reservations`, `orders`, etc.). |
| **`app/Services/`** | `app/Controllers/*`, `app/Cron/*`, `AppDispatcher` | `App\Core\Classes\Database`, `App\Core\Mail`, `app/Models/*`, External APIs (Stripe, Google Ads, Google Calendar, WebSupport, Pusher). |
| **`app/Controllers/`** | `AppDispatcher`, `Router` (invoked via HTTP requests) | `App\Core\Classes\BaseController`, `App\Core\Http\Request`, `App\Core\Http\Response`, `app/Services/*`, `app/Models/*`, `App\Core\Classes\View`. |
| **`app/Cron/`** | Linux `crontab`, systemd timers | `app/Core/init.php`, `App\Core\Classes\Database`, `App\Core\Mail`, `app/Services/*`, `app/Models/*`. |

---

## 5. Current PHPDoc Status & Gap Analysis

A precise token-level analysis across all 309 target files reveals the following documentation coverage metrics:

| Subsystem | Total Files | Files w/ File Header | Total Classes | Documented Classes | Total Methods | Documented Methods | Total Funcs | Documented Funcs | Coverage Assessment |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :--- |
| `app/Core/` | 125 | 9 (7.2%) | 52 | 18 (34.6%) | 299 | 111 (37.1%) | 333 | 67 (20.1%) | Partial in key classes (`AppDispatcher`, `BaseController`), completely missing in helpers and migrations. |
| `app/Models/` | 21 | 0 (0.0%) | 21 | 10 (47.6%) | 123 | 103 (83.7%)* | 53 | 11 (20.8%) | Rudimentary 1-line docblocks exist on some methods; completely lacking `@param`, `@return`, upstream callers, and downstream table dependencies. |
| `app/Services/` | 40 | 1 (2.5%) | 41 | 11 (26.8%) | 147 | 68 (46.3%) | 86 | 46 (53.5%) | Minimal docblocks; missing architectural role, external API specifications, and side-effect details. |
| `app/Controllers/`| 109 | 1 (0.9%) | 111 | 1 (0.9%) | 277 | 21 (7.6%) | 121 | 1 (0.8%) | Severe deficit. >92% of controller classes and action methods have ZERO docblocks. |
| `app/Cron/` | 14 | 12 (85.7%) | 0 | 0 (N/A) | 1 | 0 (0.0%) | 0 | 0 (N/A) | Has introductory comments explaining crontab frequency, but lacks structured `@package`, upstream/downstream dependency documentation, and error conditions. |
| **Total** | **309** | **23 (7.4%)** | **225** | **40 (17.8%)** | **847** | **303 (35.8%)** | **593** | **125 (21.1%)** | **Overall Documentation Coverage: ~24.1%** |

*\*Note: Many existing method docblocks in Models are auto-generated 1-line comments (e.g. `/** Update user personal information */`) without `@param`, `@return`, `@throws`, or dependency specifications.*

### Specific Documentation Gaps Identified:
1. **File-Level Headers Missing**: 286 out of 309 files (~92.6%) lack a formal file-level header explaining the file's architectural role, upstream callers, downstream dependencies, and package grouping.
2. **Controller Layer Blindspot**: 108 of 109 controller files lack class docblocks, and 256 of 277 controller action methods lack docblocks specifying accepted query/body parameters, authorization requirements, and response payload formats.
3. **Helper Functions**: Over 266 helper functions in `app/Core/Helpers/` have no docblocks detailing parameters and return types.
4. **Sacred Config Preservation**: `app/Core/Config.php` requires careful documentation that must be appended below line 40 to avoid modifying lines 29–39.

---

## 6. Recommendations & Implementation Roadmap

1. **Phase 1: File Header & Namespace Ingestion (All 309 Files)**:
   - Inject structured `/** ... */` file headers into all 309 files.
   - Header standard:
     ```php
     /**
      * File: app/Controllers/Api/ApiAuthController.php
      * Role: Controller - Authentication REST API
      * Upstream Callers:
      *   - Router (routes.php: POST /api/auth/login)
      * Downstream Dependencies:
      *   - App\Core\Auth (authentication logic)
      *   - App\Core\Classes\BaseController (jsonResponse)
      *   - App\Core\Classes\Database (credential verification)
      *   - App\Core\SessionManager (session creation)
      * Database Tables: `users`, `action_logs`
      */
     ```
2. **Phase 2: Class & Method Annotations**:
   - Provide full docblocks for all classes and methods with `@param`, `@return`, `@throws`, and step-by-step logic descriptions (`What it does:` and `How it does it:`).
3. **Phase 3: Sacred Invariant Guard**:
   - In `app/Core/Config.php`, strictly preserve lines 29–39 byte-for-byte; insert docblocks for `Config` class starting at or after line 40.
4. **Phase 4: Token Invariant Verification**:
   - Run `php -l` and compare `php -w <file>` token outputs before and after to verify 100% functional equivalence.
