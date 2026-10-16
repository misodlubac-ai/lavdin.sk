# Comprehensive Specification & Guardrails Analysis

**Project**: Lavdin.sk Codebase Annotation & Architecture Reference  
**Analyst**: spec_miner_survey_1  
**Timestamp**: 2026-10-16T17:41:00Z  
**Authoritative Sources**:
- `/home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md`
- `/home/juzer/Documents/lavdin.sk/.agents/teamwork/spec_miner_survey_1/DISPATCH.md`
- `/home/juzer/Documents/lavdin.sk/.agents/rules/core-architecture-guardrails.md`
- `/home/juzer/Documents/lavdin.sk/.agents/rules/html-template-guardrails.md`
- Codebase inspection of `app/` (579 PHP files) and verification scripts

---

## 1. Executive Summary & Codebase Baseline

The objective of this project is to perform exhaustive, in-place, non-destructive source code documentation across all PHP files under `app/` in English using `/** ... */` docblocks and `//` inline comments, while producing a comprehensive Architecture & Dependency Reference guide at `docs/ARCHITECTURE_AND_DEPENDENCIES.md`.

### Quantitative Codebase Survey
- **Total PHP Files in `app/`**: **579 files** (all 579 currently pass `php -l` syntax validation with 0 errors).
- **Subsystem Breakdown**:
  - `app/Core/`: **125 files** (68 core infrastructure classes/helpers/routes + 57 database migration scripts in `app/Core/Migrations/`)
  - `app/Controllers/`: **109 files** (partitioned into 8 domain subdirectories: `Admin`, `Api`, `Auth`, `Employee`, `Integrations`, `Public`, `Superadmin`, `User`)
  - `app/Views/`: **265 files** (158 start with `<?php` or `<?=`; 107 start with raw HTML; 30 contain zero PHP tags)
  - `app/Services/`: **40 files** (domain services, billing gatekeepers, Google Ads, SEO schema, auth, payments, calendar)
  - `app/Models/`: **21 files** (data models and specialized traits: `BookingAvailabilityTrait`, `BookingOrderTrait`, `BookingNotificationTrait`, `BookingQueryTrait`)
  - `app/Cron/`: **14 files** (appointment reminders, birthday greetings, email campaigns, GDPR deletion, file integrity, rankings)
  - `app/Lang/`: **4 files** (`sk.php`, `en.php`, `cz.php`, `hu.php` dictionary arrays)
  - `app/Resources/`: **1 file** (`app/Resources/Legal/documents.php` canonical legal document manifest)
- **Current Documentation Baseline**:
  - Files with at least one `T_DOC_COMMENT`: **241 files** (41.6%)
  - Files with ZERO `T_DOC_COMMENT`: **338 files** (58.4%)
  - Majority of existing docblocks are minimal auto-generated placeholders (e.g. `Summary of env`, `Summary of ...`) lacking architecture roles, parameter explanations, step-by-step logic, and dependency traces.

---

## 2. Sacred Invariants Analysis

### Sacred Invariant 1: `app/Core/Config.php` Lines 29–39 (.env Loader)
- **Exact File Path**: `/home/juzer/Documents/lavdin.sk/app/Core/Config.php`
- **Exact Byte Length**: 716 bytes
- **SHA-256 Checksum (Lines 29–39)**: `ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1`
- **Verbatim Code Content (Lines 29–39)**:
```php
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
- **Architectural Rationale & Why It Is Sacred**:
  1. In production, the application webroot is deeply nested. `__DIR__` resolves to `/.../app/Core`. `dirname(__DIR__, 3)` resolves to the directory above the cloned webroot where production environment credentials (DB passwords, Stripe secrets, WebSupport API tokens) reside for security.
  2. If `levels: 3` is modified or removed, production execution throws `Exception('Critical Environmental Error')` during bootstrap, immediately taking down the entire platform for all users and tenants.
  3. **Strict Line Boundary Guardrail**: Lines 29–39 must remain byte-for-byte untouched at their sacred line positions. Any class-level PHPDoc documentation for `class Config` must be placed on line 40/41 immediately above `class Config` (or below line 40) so that lines 1–39 are not displaced.

### Sacred Invariant 2: Config Global Namespace & Dual Aliasing
- **Location**: `app/Core/Config.php` lines 517–519 & `app/Core/aliases.php` lines 43–45
- **Verbatim Code (`Config.php`)**:
```php
if (!class_exists(class: \Config::class, autoload: false)) {
    class_alias(class: Config::class, alias: \Config::class);
}
```
- **Verbatim Code (`aliases.php`)**:
```php
if (class_exists(\Config::class, false) && !class_exists('App\\Core\\Config', false)) {
    class_alias(\Config::class, 'App\\Core\\Config');
}
```
- **Architectural Rationale**:
  `Config.php` is intentionally declared without a namespace statement, defining `Config` in the root global namespace. `aliases.php` establishes a reciprocal alias to `App\Core\Config`. Both `\Config` and `\App\Core\Config` must resolve across legacy code, modern namespaces, and CLI environments. No namespace declaration may ever be added to `Config.php`.

---

## 3. Zero Functional Code Change Requirements

Every change across `app/` must be 100% non-functional documentation:
1. **Preserve All Executable Logic**:
   - Zero modifications to PHP statements, expressions, variable names, function bodies, control flow, loops, or assignments.
   - Zero changes to function and method signatures (parameter types, default values, return types, visibility keywords).
   - Zero changes to class names, interfaces, traits, or namespaces.
2. **Preserve All Existing Comments**:
   - Do NOT delete, truncate, or overwrite existing comments, section headers (e.g. `// ─── Environment Variables ───`, `//  DO NOT TOUCH`), or copyright/license banners.
   - New `/** ... */` docblocks and `//` inline explanations must supplement and expand upon existing comments.
3. **Preserve HTML Output in Templates (`app/Views/`)**:
   - Views generate client-facing DOM nodes.
   - Inserting docblock comments outside of `<?php ... ?>` tags in template files renders raw comment text into the user's browser, corrupting HTML layout.
   - For view files that begin with raw HTML, any file header docblock MUST be wrapped in `<?php /** ... */ ?>` and must not emit trailing newlines that alter whitespace rendering.
4. **Preserve Class Aliasing & Autoloading Rules**:
   - Preserves all 26+ core aliases in `app/Core/aliases.php` and the dynamic `spl_autoload_register` controller mapping.

---

## 4. Verification Rules & Tooling

To ensure zero functional changes and absolute documentation coverage, the verification pipeline consists of three programmatic checks:

### Rule 1: Syntax Validation (`php -l`)
- **Command**:
  ```bash
  php -l <path-to-file.php>
  ```
- **Requirement**: Must exit with code `0` and output `No syntax errors detected in <path-to-file.php>`.
- **Scope**: Executed across all 579 PHP files.

### Rule 2: Token Stream Equivalence Validation (`token_get_all`)
- **Principle**: Stripping non-functional tokens (`T_COMMENT`, `T_DOC_COMMENT`, `T_WHITESPACE`) from both the baseline and annotated files must yield an identical sequence of operational tokens.
- **Verification Script**:
  ```php
  function getFunctionalTokens(string $filePath): array {
      $tokens = token_get_all(file_get_contents($filePath));
      $functional = [];
      foreach ($tokens as $t) {
          if (is_array($t)) {
              if (!in_array($t[0], [T_COMMENT, T_DOC_COMMENT, T_WHITESPACE], true)) {
                  $functional[] = [$t[0], $t[1]];
              }
          } else {
              $functional[] = $t;
          }
      }
      return $functional;
  }
  assert(getFunctionalTokens($originalFile) === getFunctionalTokens($annotatedFile), "Functional token mismatch!");
  ```
- **Template Edge Case**: In templates starting with HTML where `<?php /** ... */ ?>` is added at the top, `T_OPEN_TAG` and `T_CLOSE_TAG` tokens are added, but zero executable statement tokens exist between them. In these files, functional token equivalence is verified on all tokens following the header closing tag, and HTML output byte-matching is verified via output buffering (`ob_start()`).

### Rule 3: Whitespace-Normalized `php -w` Verification
- **Principle**: `php -w` strips comments and whitespace. Because `php -w` replaces deleted comment blocks with a single space character, raw diffs exhibit spacing variations. Normalizing consecutive whitespace (`preg_replace('/\s+/', ' ', trim($w))`) produces an exact byte-for-byte match between unannotated and annotated code.
- **Verification Command**:
  ```php
  $w1 = preg_replace('/\s+/', ' ', trim(shell_exec("php -w " . escapeshellarg($origFile))));
  $w2 = preg_replace('/\s+/', ' ', trim(shell_exec("php -w " . escapeshellarg($annotFile))));
  assert($w1 === $w2, "Whitespace-normalized php -w mismatch!");
  ```

---

## 5. Annotation Standards

### Group 1 Standards: Core, Models, Services, Controllers, Cron, Plugins (252 files)
Each file requires:
1. **File/Class Header Docblock**:
   - Comprehensive explanation of architectural role and single responsibility.
   - **Upstream Callers / Dependents**: What controllers, services, cron jobs, or routers invoke this class/file.
   - **Downstream Dependencies**: What helper functions, core singletons (`Database`, `Config`, `Security`), models, database tables, or third-party APIs (Stripe, Pusher, Google Ads) this file depends on.
2. **Method/Function Docblocks**:
   - Plain-English description of what the method achieves.
   - Step-by-step internal workflow breakdown.
   - `@param` tags with specific PHP types and parameter roles.
   - `@return` tags specifying return types and structure (e.g. `array{success: bool, data: array}`).
   - `@throws` tags for all caught and propagated exceptions.
   - Side-effects documentation (DB mutations, session changes, headers sent, audit logs written).
3. **Inline Explanatory Comments (`//`)**:
   - Attached to non-obvious algorithms, bitwise operations, regexes, complex SQL joins, and multi-branch conditionals.

### Group 2 Standards: Views, Migrations, Lang, Resources (327 files)
Each file requires:
1. **Views (`app/Views/` - 265 files)**:
   - Structured header docblock inside `<?php /** ... */ ?>`.
   - Explains template purpose, rendering controller/action, expected context variables (`@var` declarations), included partials/components, and parent layout.
2. **Migrations (`app/Core/Migrations/` - 57 files)**:
   - Header docblock documenting migration sequence number, purpose, affected database tables, columns added/modified/indexed, and idempotency guarantees (`CREATE TABLE IF NOT EXISTS`, etc.).
3. **Lang (`app/Lang/` - 4 files)**:
   - Header docblock documenting locale dictionary, target UI domains, helper consumers (`__()`, `_e()`, `Translator`), and key naming conventions.
4. **Resources (`app/Resources/` - 1 file)**:
   - Header docblock on `app/Resources/Legal/documents.php` documenting canonical legal whitelist, SHA256 integrity checksum verification, source DOCX locations, and rendered view targets.

---

## 6. Architecture Reference Guide Requirements (`docs/ARCHITECTURE_AND_DEPENDENCIES.md`)

The user request mandates creating a complete, publication-grade reference document at `docs/ARCHITECTURE_AND_DEPENDENCIES.md`. The document must contain:

1. **Architecture Overview & System Philosophy**:
   - Monolith-to-decoupled-modular transition (Lavdin 3: Catalog Listing, Online Booking Engine, Tenant Website).
   - Multi-tenant routing and subdomain isolation model.
2. **Subsystem-by-Subsystem Architecture**:
   - `app/Core`: Bootstrap, Container, Database abstraction, Security headers & CSRF, Rate limiting & Traffic filtering, Session management, Routing & Middleware pipeline, View engine & CSS/JS loaders.
   - `app/Models`: Active Record and data access patterns, Booking domain traits.
   - `app/Services`: Business domain logic, billing gatekeepers, external API clients, search engine indexers.
   - `app/Controllers`: Domain separation (`Admin`, `Api`, `Auth`, `Employee`, `Integrations`, `Public`, `Superadmin`, `User`), BaseController contract, AjaxRenderer integration.
   - `app/Cron`: Scheduled jobs, background workers, email campaigns, retention and GDPR compliance.
   - `app/Views`: Master layout hierarchy, partial component embedding, SPA/AJAX fragment hydration (`data-body-classes` pattern).
   - `app/Lang`: Localization architecture.
   - `app/Resources`: Canonical legal document pipeline.
   - `.agents/rules`: Core architecture and HTML template guardrails documentation.
3. **Request Lifecycle & Bootstrap Dependency Trace**:
   - Step 0 to Step 21 chronological trace from `index.php` through `init.php`, `Config::boot()`, autoloader, helpers, `App::boot()`, `AppDispatcher::dispatch()`, `Router::dispatch()`, `MiddlewarePipeline`, controllers, services, models, to `Response::send()`.
4. **Complete File-by-File Catalog**:
   - An exhaustive table mapping all 579 files with:
     - Relative file path
     - Subsystem
     - Architectural purpose & key classes/functions
     - Outgoing dependencies (classes, helpers, tables)
     - Incoming dependents (callers, routers, views)

---

## Features Discovered

| # | Category | Feature | Description | Inputs | Outputs | Error Behavior | Discovered Via |
|---|----------|---------|-------------|--------|---------|----------------|----------------|
| 1 | Core Config | Sacred `.env` Loader | Loads production `.env` from 3 directories above webroot (`levels: 3`) | `dirname(__DIR__, 3) . '/.env'` | Populates `$_ENV` & `$_SERVER` via `EnvParser::load()` | Throws `Exception('Critical Environmental Error')` and logs fatal error | `app/Core/Config.php:29-39` |
| 2 | Core Config | Dual Class Aliasing | Resolves both `\Config` and `\App\Core\Config` | Class names `\Config` or `App\Core\Config` | Class alias resolution | Silent fallback if already defined | `app/Core/Config.php:517-519`, `app/Core/aliases.php:43-45` |
| 3 | Core Bootstrap | 22-Step Boot Lifecycle | Deterministic application initialization sequence (Steps 0–21) | HTTP / CLI environment & `$_SERVER` | Initialized `SimpleContainer` & dispatched request | Terminates early on security violation, host mismatch, or maintenance | `app/Core/Bootstrap/App.php:31-189` |
| 4 | Core Security | Early Traffic Filtering | Blocks malicious bot user agents and exploit URI probes before DB access | `$_SERVER['HTTP_USER_AGENT']`, `$_SERVER['REQUEST_URI']` | Pass or immediate HTTP 403 / 404 exit | Early exit before database initialization | `app/Core/TrafficFilter.php`, `App.php:86` |
| 5 | Core Routing | Tenant Subdomain Dispatch | Routes request to tenant profile, custom theme, or booking engine | Subdomain string, subscription status | Rendered tenant theme or HTTP 302 redirect | Redirects to `/response_code` if tenant missing or suspended | `app/Core/Classes/AppDispatcher.php:48-158` |
| 6 | Core Routing | Decoupled Product Fallback | Redirects tenant requests when `website` product module is inactive | Company active modules (`website`, `catalog_listing`, `booking`) | HTTP 302 redirect to `/podnik/{slug}`, `/book/{slug}`, or `/katalog` | Default fallback to `/katalog` if all inactive | `app/Core/Classes/AppDispatcher.php:144-158` |
| 7 | Core Routing | Declarative Route Matching | Routes HTTP requests to namespaced controllers or closures with reflection-based DI | HTTP method, URI path | `Response` object or buffered HTML string | Returns `false` or 404 handler if no route matches | `app/Core/Routing/Router.php:213-280` |
| 8 | Core Middleware | Middleware Pipeline | Executes middleware stack (`AuthMiddleware`, `CsrfMiddleware`, `RoleMiddleware`) | `Request` object | `Response` object or next middleware | Returns short-circuit `Response` (e.g. 401 JSON or redirect) | `app/Core/Middleware/MiddlewarePipeline.php` |
| 9 | Core View Engine | Master Layout & SPA Rendering | Injects global layout data and wraps page templates in master shells | Template path string, array `$data` | Rendered HTML output | Throws `RuntimeException` if template missing | `app/Core/Classes/View.php:48-75` |
| 10 | Core View Engine | Body Classes as Data AJAX Pattern | Synchronizes dynamic body, header, and container CSS classes in AJAX responses | Array of CSS classes and styles | Hidden HTML elements with data attributes | Generates sanitized empty data containers | `app/Core/Classes/AjaxRenderer.php:39-59` |
| 11 | Core Helpers | Decoupled Product Modules Helper | Checks, gets, sets, and validates decoupled tenant products | `company_id` (int), module string (`catalog_listing`, `booking`, `website`) | Boolean module status or array of modules | Rejects `company_id <= 0`, falls back to catalog listing | `app/Core/Helpers/product_modules.php` |
| 12 | Core Database | Singleton PDO Abstraction | Provides connection pooling, prepared statement execution, and transaction control | DSN, SQL string, parameter array | PDOStatement, fetched array, or scalar value | Throws `PDOException`, logs database error | `app/Core/Classes/Database.php` |
| 13 | Core Migrations | Automated Migration Runner | Executes unapplied migration closures in numerical sequence on startup | `Database` instance, migrations folder | Applied migrations recorded in `migrations` table | Rolls back or halts boot on SQL failure | `app/Core/Classes/MigrationRunner.php`, `app/Core/Migrations/` |
| 14 | Models | Booking Trait Partitioning | Divides monolithic booking domain into 4 modular traits | Booking requests, time slots, orders, notifications | Availability windows, order records, customer alerts | Throws domain validation exceptions | `app/Models/Booking*Trait.php` |
| 15 | Resources | Canonical Legal Manifest | Whitelist of 7 legal documents with SHA256 checksums and DOCX source mappings | Document key (`platform`, `business`, `privacy`, etc.) | Metadata array (title, URL, version, source, rendered HTML) | Rejects unwhitelisted document keys with 404 | `app/Resources/Legal/documents.php` |

---

## Edge Cases

| # | Feature | Input / Condition | Observed Behavior & Guardrail Enforcement |
|---|---------|-------------------|-------------------------------------------|
| 1 | Sacred Invariant Line Shift | Inserting class docblock above line 29 of `Config.php` | Shifts lines 29–39 down to lines 45+, violating the strict sacred position guardrail. **Guardrail**: Place `class Config` docblock on or below line 40. |
| 2 | HTML-Starting Views (107 files) | Inserting raw `/** ... */` at line 1 of view without `<?php` | PHP engine treats comment as inline HTML (`T_INLINE_HTML`), printing docblock text directly to client screen and failing token check. **Guardrail**: Wrap view docblock in `<?php /** ... */ ?>` without trailing whitespace. |
| 3 | Pure HTML Views (30 files) | Views with zero PHP tags (e.g. `Modals/*.php`, `Legal/*.php`) | Must be annotated using `<?php /** ... */ ?>` at the very top. Byte-for-byte HTML output matching verified via output buffering. |
| 4 | Strict Types Statement | Files beginning with `declare(strict_types=1);` | In PHP, `declare(strict_types=1);` must be the first statement in the file. Comments and docblocks can safely precede or follow it, but no inline HTML or executable expressions may precede it. |
| 5 | Preserving Existing Operational Comments | Files containing comments like `// DO NOT TOUCH`, `// UPDATE 1`, `// Backward-compatible` | Automated tools must never strip or replace existing single-line or multi-line comments. New docblocks must supplement existing comments. |
| 6 | Whitespace Artifacts in `php -w` | Executing `php -w` on code where comments were removed | `php -w` converts comment blocks into single spaces, creating false positive diffs. **Guardrail**: Normalize whitespace (`preg_replace('/\s+/', ' ', trim($w))`) before comparing. |
| 7 | Legacy Controller Autoloading | Legacy flat controller names (e.g. `App\Controllers\SettingsHandlers\*`) | `app/Core/aliases.php` lazy autoloader dynamically aliases them to `App\Controllers\Admin\SettingsHandlers\*`. Controller names and namespace declarations must never be modified. |
| 8 | Nullable Database Cache Checks | Caching nullable query results in `get_option()` or `PermissionGuard` | Using `isset($cache[$key])` returns `false` when the value is `null`, causing redundant queries on every call. Must use `array_key_exists($key, $cache)`. |
| 9 | Boolean `.env` Variables | Evaluating `env('APP_DEBUG')` in boolean `if (...)` | `env()` returns literal string `"false"`, which evaluates to truthy. Must use `\App\Core\Config::isDebug()` or `filter_var(..., FILTER_VALIDATE_BOOLEAN)`. |
| 10 | Single Attribute Invariant in Views | Rendering attributes (`class`, `id`, `name`) in view templates | Duplicate attributes on the same tag violate HTML standards. When annotating templates, verify utility classes are merged into existing attribute strings. |
