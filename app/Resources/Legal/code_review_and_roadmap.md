# Comprehensive Code Review & Technical Advisory Report

**Target Platform:** Lavdin (`lavdin.sk`)  
**Context Directives:** `/goal` · `/boost` · `/plan` · `/teamwork-preview`  
**Date:** October 2026

---

## Executive Summary & Architecture Overview

The **Lavdin platform** is a bespoke multi-tenant SaaS booking, scheduling, CRM, and local service marketplace built on **PHP 8.4** and **MySQL**. It operates using a lightweight custom MVC architecture:
- **Routing:** Declarative routing via [`Router`](file:///home/juzer/Documents/lavdin.sk/app/Core/Routing/Router.php#L19-L35).
- **Container:** Lightweight dependency container via [`SimpleContainer`](file:///home/juzer/Documents/lavdin.sk/app/Core/Classes/SimpleContainer.php#L8-L30).
- **Dispatching:** Centralized request lifecycle and tenant isolation via [`AppDispatcher`](file:///home/juzer/Documents/lavdin.sk/app/Core/Classes/AppDispatcher.php#L22-L47).

This lightweight architecture delivers fast cold boot times (< 5ms) without framework bloat. However, an in-depth codebase audit reveals significant architectural liabilities, high-severity security oversights, and critical performance bottlenecks that must be resolved as the platform scales.

---

## 1. Verified Technical Findings & Root-Cause Corrections

| Topic | Verified Reality in Code | Severity & Impact |
| :--- | :--- | :--- |
| **Availability N+1 Query & External API Bottleneck** | In [`BookingAvailabilityTrait::getCalendarAvailability`](file:///home/juzer/Documents/lavdin.sk/app/Models/BookingAvailabilityTrait.php#L344-L386), rendering monthly availability loops through every day of the month calling `getAvailableSlots()`. This causes **120+ database queries and up to 30 synchronous outbound Google Calendar HTTP API calls** per single calendar view. | **Critical / DoS Risk**<br>High latency or request timeouts on monthly calendar navigation under normal traffic. |
| **Random Employee Slot Allocation Flaw** | In [`BookingAvailabilityTrait.php:83-96`](file:///home/juzer/Documents/lavdin.sk/app/Models/BookingAvailabilityTrait.php#L83-L96), if no employee is specified, the system executes `array_rand($employee_ids)` and checks availability **exclusively for that single random employee**. If that random employee is booked, the UI shows "no slots available", hiding free slots of other staff. | **High / Core Business Flaw**<br>Lost booking conversions and false "fully booked" status. |
| **Cross-Tenant Subdomain CSRF Bypass** | In [`Security.php:266-273`](file:///home/juzer/Documents/lavdin.sk/app/Core/Classes/Security.php#L266-L273), any `Origin` or `Referer` ending in `.APP_DOMAIN` is treated as `$is_same_origin = true`. Line 273 only rejects requests if `!$token_valid && !$is_same_origin`. Thus, **any tenant subdomain bypasses CSRF validation entirely**. Additionally, [`CsrfMiddleware`](file:///home/juzer/Documents/lavdin.sk/app/Core/Middleware/CsrfMiddleware.php#L9-L38) is registered on zero routes in [`routes.php`](file:///home/juzer/Documents/lavdin.sk/app/Core/routes.php). | **Critical / Cross-Tenant Vulnerability**<br>A compromised or malicious tenant subdomain can forge state-altering POST requests across tenants and superadmin endpoints. |
| **Catalog Search Index Missing Services** | In [`SearchIndexService.php:81-86`](file:///home/juzer/Documents/lavdin.sk/app/Services/SearchIndexService.php#L81-L86), search indexing queries only `SELECT name FROM products WHERE company_id = ?`, completely ignoring records in `services`. | **High / Business Discovery Failure**<br>Service-based businesses cannot be found in the marketplace catalog via their service names. |
| **Customer Cancellation Broken Route** | Cancellation links generated in [`BookingNotificationTrait.php:75`](file:///home/juzer/Documents/lavdin.sk/app/Models/BookingNotificationTrait.php#L75) and [`cron_appointment_reminders.php:102`](file:///home/juzer/Documents/lavdin.sk/app/Cron/cron_appointment_reminders.php#L102) point customers to `/cancel-reservation`. This route is missing from [`routes.php`](file:///home/juzer/Documents/lavdin.sk/app/Core/routes.php#L167) (which only has `/user/cancel_reservation`) and is blocked on tenant subdomains by [`AppDispatcher::$is_allowed_page`](file:///home/juzer/Documents/lavdin.sk/app/Core/Classes/AppDispatcher.php#L64-L72). | **Medium / Broken UX**<br>Customers attempting to cancel reservations hit a 404 error page. |
| **Zero Automated Test Coverage** | Tests in [`tests/`](file:///home/juzer/Documents/lavdin.sk/tests) ([`TenantIsolationTest.php`](file:///home/juzer/Documents/lavdin.sk/tests/TenantIsolationTest.php#L5-L13), [`CsrfTest.php`](file:///home/juzer/Documents/lavdin.sk/tests/CsrfTest.php#L5-L14)) do not instantiate application classes or hit DB fixtures; they assert tautologies (`1 !== 2`). | **High / Engineering Risk**<br>Regressions cannot be detected automatically before live deployment. |
| **Missing Automated Stripe Deposit Refunds** | In [`ReservationService::cancelReservation`](file:///home/juzer/Documents/lavdin.sk/app/Services/Reservation/ReservationService.php#L152-L198) and [`StripeService.php`](file:///home/juzer/Documents/lavdin.sk/app/Services/Payment/StripeService.php#L16-L206), cancellation only sets `orders.status = 'cancelled'`. `StripeService` contains no refund logic; all deposits remain captured in Stripe. | **Business Flow Gap**<br>Requires manual merchant handling in Stripe Dashboard. |

---

## 2. Strategic Review: `/goal` (Product Mission & Architecture Alignment)

### 2.1 The Strategic Mission
Lavdin aims to be the premier operating system for local services and businesses in Slovakia:
1. **Tenant White-Labeling:** Independent subdomains (`*.lavdin.sk`) and custom domains.
2. **Unified Booking & Commerce:** Scheduling, payments, deposits, packages, gift cards, and POS.
3. **Marketplace Discovery:** The main domain directory driving organic SEO traffic to tenant businesses.

### 2.2 Structural Liabilities
- **God-Traits in Domain Models:** [`Booking`](file:///home/juzer/Documents/lavdin.sk/app/Models/Booking.php) delegates to massive traits ([`BookingOrderTrait`](file:///home/juzer/Documents/lavdin.sk/app/Models/BookingOrderTrait.php) [949 lines], [`BookingAvailabilityTrait`](file:///home/juzer/Documents/lavdin.sk/app/Models/BookingAvailabilityTrait.php) [414 lines]) mixing DB transactions, cURL calls, price calculations, and HTML templates.
- **Dispersed Single Source of Truth for Plan Limits:**
  - [`app/Core/Plans.php:23-55`](file:///home/juzer/Documents/lavdin.sk/app/Core/Plans.php#L23-L55): Free allows 50 bookings; Starter allows 3 employees and unlimited bookings; Pro allows 10 employees.
  - [`app/Core/Helpers/tiers.php:120-148`](file:///home/juzer/Documents/lavdin.sk/app/Core/Helpers/tiers.php#L120-L148): Free allows 30 bookings; Starter allows 2 employees and 100 bookings; Pro allows unlimited employees.
  - [`app/Views/Components/b2b_pricing_new.php:54-126`](file:///home/juzer/Documents/lavdin.sk/app/Views/Components/b2b_pricing_new.php#L54-L126): Advertises Starter with 1 employee and 100 bookings; Pro with unlimited employees.

---

## 3. Acceleration Review: `/boost` (Performance, Security & Conversion)

### 3.1 Performance Accelerators
1. **Batch Monthly Availability Calculation:**
   - In [`BookingAvailabilityTrait.php:344-386`](file:///home/juzer/Documents/lavdin.sk/app/Models/BookingAvailabilityTrait.php#L344-L386), replace 31 daily calls with a single monthly aggregation query:
     ```sql
     SELECT a.date, a.start_time, a.end_time, a.employee_id 
     FROM appointments a 
     JOIN orders o ON a.order_id = o.id 
     WHERE o.company_id = ? 
       AND a.date BETWEEN ? AND ? 
       AND o.status NOT IN ('cancelled', 'blocked');
     ```
   - Fetch Google Calendar busy ranges for the entire month in a single API call rather than 30 sequential HTTP calls.
2. **Asynchronous Search Reindexing:**
   - In [`AdminSettingsPostHandlerController.php:215`](file:///home/juzer/Documents/lavdin.sk/app/Controllers/AdminSettingsPostHandlerController.php#L215), reindexing is triggered synchronously on every settings tab save:
     ```php
     new \App\Services\SearchIndexService()->reindexCompany($company_id);
     ```
   - Offload to background queue: `QueueService::push('reindex_company', ['company_id' => $company_id])` in [`cron_worker.php`](file:///home/juzer/Documents/lavdin.sk/cron_worker.php#L177).
3. **Granular Settings Dispatch:**
   - Instead of instantiating all 12 settings handlers in [`AdminSettingsPostHandlerController.php:189-202`](file:///home/juzer/Documents/lavdin.sk/app/Controllers/AdminSettingsPostHandlerController.php#L189-L202), dispatch POST requests by tab key (e.g. `POST /admin/settings?tab=hours`) and instantiate only the active handler.

### 3.2 Security Accelerators
1. **Unconditional CSRF Validation:**
   - In [`Security.php:266-273`](file:///home/juzer/Documents/lavdin.sk/app/Core/Classes/Security.php#L266-L273), remove the blanket trust for `str_ends_with($parsed_host, '.' . APP_DOMAIN)`. Enforce strict `Security::verifyCsrfToken($token)` on all state-mutating requests.
2. **Register Route-Level Middleware:**
   - Attach `'csrf'` middleware to state-altering route groups in [`routes.php`](file:///home/juzer/Documents/lavdin.sk/app/Core/routes.php).
   - Ensure fallback web forms (e.g. [`PublicForumController.php:88`](file:///home/juzer/Documents/lavdin.sk/app/Controllers/PublicForumController.php#L88)) explicitly check tokens.
3. **Eliminate Global Scope Extraction:**
   - Replace `extract($GLOBALS, EXTR_SKIP)` in controllers with typed dependency injection via `RequestContext` and constructor injection.

### 3.3 Conversion & SEO Accelerators
1. **Fix Service Search Indexing:**
   - Update [`SearchIndexService.php:81-86`](file:///home/juzer/Documents/lavdin.sk/app/Services/SearchIndexService.php#L81-L86) to index both `services` and `products`:
     ```php
     $services = $this->db->fetchAll("SELECT name FROM services WHERE company_id = ? AND is_active = 1", [$companyId]);
     $products = $this->db->fetchAll("SELECT name FROM products WHERE company_id = ? AND is_active = 1", [$companyId]);
     $serviceNames = array_merge(array_column($services, 'name'), array_column($products, 'name'));
     ```
2. **Multi-Staff Slot Union:**
   - When no specific employee is chosen, calculate the union of available slots across all qualified staff instead of picking one random employee via `array_rand`.
3. **Structured Schema Markup:**
   - Inject `LocalBusiness`, `Service`, and `AggregateRating` JSON-LD schemas into [`tenant_theme_master.js`](file:///home/juzer/Documents/lavdin.sk/app/Core/Classes/AppDispatcher.php#L136) and layout templates.

---

## 4. Execution Roadmap: `/plan`

```
┌────────────────────────────────────────────────────────────────────────┐
│                        LAVDIN ROADMAP OVERVIEW                         │
├────────────────────────────────┬───────────────────────────────────────┤
│ Phase A: Immediate Hotfixes    │ 1. Fix /cancel-reservation route & 404│
│ (24-48 hours)                  │ 2. Fix SearchIndexService services qry│
│                                │ 3. Patch Security.php CSRF bypass     │
│                                │ 4. Fix random employee slot selection │
├────────────────────────────────┼───────────────────────────────────────┤
│ Phase B: Product & Compliance  │ 1. Complete Legal Update 1 (DSA, Gate)│
│ (Phase 4 scope, 1-2 weeks)     │ 2. Phase 4.4 SEO schemas & sitemaps   │
│                                │ 3. Phase 4.5 i18n translation catalogs│
│                                │ 4. Phase 4.6 Webhooks & GCal sync     │
├────────────────────────────────┼───────────────────────────────────────┤
│ Phase C: Engineering Safety    │ 1. Git repository & .gitignore        │
│ (Phase 3 scope, 2 weeks)       │ 2. Local Docker setup (pdo_mysql)     │
│                                │ 3. Real integration test suite        │
│                                │ 4. CI/CD pipeline (php -l, PHPStan)   │
├────────────────────────────────┼───────────────────────────────────────┤
│ Phase D: Modernization         │ 1. Split Booking God-traits into DTOs │
│ (Phase 5, 1 month)             │ 2. Unify Plans.php / tiers.php limits │
│                                │ 3. Pure async event queues            │
└────────────────────────────────┴───────────────────────────────────────┘
```

### Phase A: Immediate Hotfixes (Next 24–48 Hours)
- [ ] **Fix Cancellation Routing:** Register `/cancel-reservation` alias in [`routes.php`](file:///home/juzer/Documents/lavdin.sk/app/Core/routes.php#L167) and add it to `$is_allowed_page` in [`AppDispatcher::dispatchTenantSubdomain`](file:///home/juzer/Documents/lavdin.sk/app/Core/Classes/AppDispatcher.php#L64-L72).
- [ ] **Fix Search Indexing:** Update [`SearchIndexService.php`](file:///home/juzer/Documents/lavdin.sk/app/Services/SearchIndexService.php#L81) to index from both `services` and `products`.
- [ ] **Patch CSRF Bypass:** In [`Security.php:273`](file:///home/juzer/Documents/lavdin.sk/app/Core/Classes/Security.php#L273), mandate valid CSRF tokens across all tenant subdomains.
- [ ] **Fix Staff Availability Union:** In [`BookingAvailabilityTrait.php:83-96`](file:///home/juzer/Documents/lavdin.sk/app/Models/BookingAvailabilityTrait.php#L83-L96), evaluate availability across all eligible staff when no employee is selected.

### Phase B: Product & Compliance (1–2 Weeks)
- [ ] **Legal Update 1 Backlog:** Build the `/nahlasit-obsah` DSA reporting form, enforce Community Rules acceptance gate, and audit-log booking terms acceptance as specified in [`PROGRAMMER_TODO_UPDATE1.md`](file:///home/juzer/Documents/lavdin.sk/app/Resources/Legal/PROGRAMMER_TODO_UPDATE1.md#L102-L138).
- [ ] **Phase 4.4 SEO:** Generate XML sitemaps per tenant and inject JSON-LD schemas.
- [ ] **Phase 4.5 i18n:** Move hardcoded strings to `app/Lang/` (SK/EN/CZ/HU).
- [ ] **Phase 4.6 Webhooks & Resilient GCal:** Webhooks on reservation events and GCal sync exponential backoff.

### Phase C: Engineering Safety (2 Weeks)
- [ ] **Version Control Hygiene:** Initialize a Git repository with proper `.gitignore` (`.env`, `storage/logs/`, `storage/cache/`, `vendor/`).
- [ ] **Local Environment Support:** Provide Docker Compose with `php8.4-cli` and `pdo_mysql`.
- [ ] **Real Test Suite:** Replace dummy assertions in [`tests/`](file:///home/juzer/Documents/lavdin.sk/tests) with real integration tests verifying booking overlaps and tenant data isolation.
- [ ] **CI Pipeline:** Automated GitHub Actions running `php -l`, PHPStan level 5, and PHPUnit.

### Phase D: Architecture & Scalability (1 Month)
- [ ] **Unify Tier Definitions:** Consolidate pricing, employee limits, and booking quotas into [`Plans.php`](file:///home/juzer/Documents/lavdin.sk/app/Core/Plans.php#L23) as the single source of truth.
- [ ] **Decompose God-Traits:** Refactor [`BookingOrderTrait.php`](file:///home/juzer/Documents/lavdin.sk/app/Models/BookingOrderTrait.php) into discrete services (`PricingService`, `SlotValidationService`, `NotificationService`).
- [ ] **Background Event Queues:** Offload search reindexing, notification emails, and calendar synchronization to background worker processes.

---

## 5. Teamwork & Operational Protocols: `/teamwork-preview`

Operating over SSHFS on a live production deployment requires strict engineering protocols:

1. **The Full-Stack Mandate:**
   Every task modifying functionality must cover all layers: **Migration ➔ Service/Model ➔ Controller ➔ Route ➔ View ➔ JS**. Never deliver an endpoint without its registered route and UI.
2. **Mandatory Pre-Save Syntax Validation:**
   Run `php -l path/to/file.php` before saving any file to prevent production downtime.
3. **Database Migration Protocol:**
   Because local CLI lacks `pdo_mysql`, run schema migrations via a temporary protected HTTP script calling `MigrationRunner::checkAndRun($db)`, test immediately, and remove the runner.
4. **Transition from Live SSHFS to Git & Staging:**
   Set up a staging environment (`staging.lavdin.sk`) and deploy via Git branches using [`deploy.sh`](file:///home/juzer/Documents/lavdin.sk/deploy.sh), verified by CI before production merges.
