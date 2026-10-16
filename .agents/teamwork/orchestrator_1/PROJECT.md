# Project: Lavdin.sk Codebase Annotation & Architecture Reference

## Architecture Overview
Lavdin.sk is a multi-tenant booking, scheduling, and salon/e-commerce platform built on PHP 8.4 with MySQL.
- **Request Lifecycle**: Entry via `init.php` -> Cloudflare IP restoration -> `Config::boot()` (.env loader sacred block) -> procedural helpers (`app/Core/Helpers/*.php`) -> `App::boot()` (host validation, `TrafficFilter`, DI container `SimpleContainer`, database singleton `Database::getInstance()`, `RateLimiter`, static HTML cache, `DatabaseSessionHandler`, CSP & security nonces, CSRF initialization, `ExceptionHandler`, `SystemGuard`, `BillingGatekeeper`, `MigrationRunner`) -> `AppDispatcher::dispatch()` -> `Router` / dynamic theme rendering -> `BaseController` / `Controllers` -> `Services` & `Models` -> `View::renderPage()` (`master.php` / `ajax_master.php`).
- **Scope**: Exactly 579 PHP files across `app/` (and 24 non-PHP asset/doc files in `app/`).

## Feature Inventory
Every feature, constraint, and requirement assigned to a milestone:
| # | Feature | Description | Milestone | Source |
|---|---------|-------------|-----------|--------|
| 1 | Automated Verification Harness | Scripts for `php -l`, token equivalence (`token_get_all`), docblock coverage, Config invariant | E2E Testing Track | ORIGINAL_REQUEST §Acceptance Criteria |
| 2 | Sacred Invariant Preservation | Byte-for-byte exact preservation of `app/Core/Config.php` lines 29–39 (SHA256 ab063181...) and class aliases | All Milestones | Guardrail 4 & ORIGINAL_REQUEST R2 |
| 3 | Core Subsystem Documentation | PHPDoc + inline comments for 68 kernel files in `app/Core/` | M1 | ORIGINAL_REQUEST R1 |
| 4 | Cron Subsystem Documentation | PHPDoc + inline comments for 14 CLI automation scripts in `app/Cron/` | M1 | ORIGINAL_REQUEST R1 |
| 5 | Models Subsystem Documentation | PHPDoc + inline comments for 21 Active Record & domain models in `app/Models/` | M2 | ORIGINAL_REQUEST R1 |
| 6 | Services Subsystem Documentation | PHPDoc + inline comments for 40 business logic & integration services in `app/Services/` | M2 | ORIGINAL_REQUEST R1 |
| 7 | Controllers Subsystem Documentation | PHPDoc + inline comments for 109 HTTP & API controllers in `app/Controllers/` | M3 | ORIGINAL_REQUEST R1 |
| 8 | Migrations Subsystem Documentation | Structured file header docblocks for 57 schema migrations in `app/Core/Migrations/` | M4 | ORIGINAL_REQUEST R1 |
| 9 | Lang & Resources Documentation | Structured file header docblocks for 4 `app/Lang/` files and 1 `app/Resources/` file | M4 | ORIGINAL_REQUEST R1 |
| 10 | Views & Templates Documentation | Structured file header docblocks (`<?php /** ... */ ?>` safe HTML envelope) for 265 views in `app/Views/` | M5 | ORIGINAL_REQUEST R1 |
| 11 | Architecture & Dependency Reference | Comprehensive guide at `docs/ARCHITECTURE_AND_DEPENDENCIES.md` & `.agents/` documentation | M6 | ORIGINAL_REQUEST R3 |
| 12 | Full Acceptance Verification & Audit | 100% `php -l` clean, 0 functional token changes, 100% doc coverage, forensic audit | M7 (Final) | ORIGINAL_REQUEST Acceptance Criteria |

## Milestones
| # | Name | Scope | Dependencies | Status | Assigned Agent | Key Outputs |
|---|------|-------|-------------|--------|----------------|-------------|
| E2E | E2E Verification & Testing Track | Create test runner scripts (`tests/verify_syntax.php`, `tests/verify_tokens.php`, `tests/verify_docblocks.php`, `tests/verify_sacred_invariants.php`), publish `TEST_READY.md` | None | **DONE** | test_writer_e2e_1 (9e77b44f) | `TEST_INFRA.md`, `TEST_READY.md`, master runner `tests/run_all_verifications.php` |
| M1 | Core & Cron Annotation | 68 `app/Core/` files (excl. Migrations) + 14 `app/Cron/` files | E2E | IN_PROGRESS | worker_m1_core_cron (ffb43563) | 16 root files verified clean, subdirectories in progress |
| M2 | Models & Services Annotation | 21 `app/Models/` files + 40 `app/Services/` files | E2E | **DONE** | worker_m2_remediation_1 (9a194fb9) | 61/61 files annotated, Gate PASS (Reviewers APPROVE, Challengers APPROVE, Auditor CLEAN) |
| M3 | Controllers Annotation | 109 `app/Controllers/` files (`Api/`, `Admin/`, `Superadmin/`, `Public/`, `User/`, `Employee/`, etc.) | M1, M2 | IN_PROGRESS | worker_m3_controllers (4d4a5ea8) | In progress |
| M4 | Migrations, Lang & Resources Annotation | 57 `app/Core/Migrations/` files + 4 `app/Lang/` + 1 `app/Resources/` | E2E | **DONE** | worker_m4_migrations_lang (8fed1eaa) | 62/62 files annotated, Gate PASS (Reviewers APPROVE, Challengers APPROVE, Auditor CLEAN) |
| M5 | Views & Templates Annotation | 265 `app/Views/` files (Admin, Modals, Public, Layout, Superadmin, User, Employee, etc.) | M3 | IN_PROGRESS | worker_m5_views (a5538761) | In progress |
| M6 | Architecture & Dependency Reference Guide | Create `docs/ARCHITECTURE_AND_DEPENDENCIES.md` and `.agents/` documentation | M1, M2, M3, M4, M5 | PLANNED | TBD | Pending M1-M5 |
| M7 | Final E2E Verification & Forensic Audit | Run full test suite across all 579 files, verify zero token diff, verify 100% doc coverage, run Forensic Auditor | M6, E2E | PLANNED | TBD | Acceptance |

## Interface Contracts & Invariants
### Sacred Invariant: `app/Core/Config.php`
- Lines 29–39: Exact byte content:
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
- SHA-256 Checksum: `ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1`.
- Line position: MUST start at line 29 and end at line 39. Any class docblock for `class Config` MUST be placed on or below line 40.
- Dual Class Aliases: Lines 517–519 of `Config.php` and lines 43–45 of `app/Core/aliases.php` must remain untouched.

### Zero Functional Change Contract
- No modification of executable PHP statements, expressions, control structures, function/method signatures, parameter lists, or return statements.
- No changes to existing comments (`//`, `/* */`, `/** */`) — only additions or enriching docblocks.
- Views starting with raw HTML must enclose header docblocks in `<?php\n/**\n * ...\n */\n?>\n` with zero trailing whitespace before HTML content to ensure byte-for-byte identical rendered output.
- No literal `?>` within any docblock or comment.

## Code Layout
- `app/Core/` (68 files): Kernel classes, procedural helpers, middleware, validation, exception handling.
- `app/Core/Migrations/` (57 files): Database schema definitions. [DONE]
- `app/Models/` (21 files): Data access models and booking traits.
- `app/Services/` (40 files): Domain services and third-party integrations.
- `app/Controllers/` (109 files): HTTP and API endpoints.
- `app/Cron/` (14 files): Background cron automation scripts.
- `app/Views/` (265 files): Presentation layouts, templates, modals, partials.
- `app/Lang/` (4 files): Localization dictionary matrices. [DONE]
- `app/Resources/` (1 file): Legal documents. [DONE]
- `docs/ARCHITECTURE_AND_DEPENDENCIES.md`: Architectural reference and 579-file catalog.
- `tests/`: Automated verification suite scripts.
