# Task Assignment: Sub-Orchestrator for Milestone 1 (Core & Cron Annotation)

## Objective
Orchestrate the comprehensive English PHPDoc and inline comment annotation of all 68 files in `app/Core/` (excluding `Migrations/`) and 14 files in `app/Cron/` (total: 82 files) with ZERO functional code changes, strict sacred invariant preservation, and full verification.

## Authoritative Inputs
- User Request: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md`
- Project Architecture: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md`
- Survey Analysis: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_survey_1/analysis.md`
- Sacred Invariant Rules: `/home/juzer/Documents/lavdin.sk/.agents/rules/core-architecture-guardrails.md`

## Scope & File Ownership
You exclusively own and orchestrate annotations for:
1. `app/Core/` (68 files):
   - `app/Core/` root (16 files): `init.php`, `Config.php`, `aliases.php`, `routes.php`, `constants.php`, `PgpVerifier.php`, `PusherLite.php`, `RateLimiter.php`, `Security.php`, `Session.php`, `SystemGuard.php`, `TenantConfig.php`, `TrafficFilter.php`, `UserSecurity.php`, `Version.php`, `test_env.php`
   - `app/Core/Classes/` (25 files): `AppDispatcher.php`, `Database.php`, `BaseController.php`, `View.php`, `SimpleContainer.php`, `RequestContext.php`, `AjaxRenderer.php`, `AssetHelper.php`, `BillingGatekeeper.php`, `Breadcrumbs.php`, `DatabaseSessionHandler.php`, `ExceptionHandler.php`, `HtmlHelper.php`, `LayoutDataProvider.php`, `Log.php`, `MigrationRunner.php`, `ModuleGate.php`, `PerformanceTracer.php`, `Profiler.php`, `Response.php`, `Slugger.php`, `Str.php`, `SvgHelper.php`, `ThemeEngine.php`, `UrlHelper.php`
   - `app/Core/Helpers/` (12 files): `cloudflare.php`, `csrf.php`, `formatting.php`, `general.php`, `modules.php`, `product_modules.php`, `production_env.php`, `production_url.php`, `routing.php`, `session.php`, `theme.php`, `url.php`
   - `app/Core/Middleware/` (5 files): `AuthMiddleware.php`, `RoleMiddleware.php`, `CsrfMiddleware.php`, `BillingMiddleware.php`, `MaintenanceMiddleware.php`
   - `app/Core/Validation/` (2 files): `Validator.php`, `FormValidator.php`
   - `app/Core/Http/` (2 files): `Request.php`, `Response.php`
   - `app/Core/Exceptions/` (2 files): `HttpException.php`, `ValidationException.php`
   - `app/Core/Bootstrap/` (1 file): `App.php`
   - `app/Core/Routing/` (1 file): `Router.php`
   - `app/Core/Plugins/stripe-billing/` (2 files): `StripeBillingPlugin.php`, `WebhookHandler.php`
2. `app/Cron/` (14 files):
   - All 14 CLI automation scripts in `app/Cron/*.php`
3. DO NOT touch `app/Core/Migrations/` (owned by M4).

## Strict Constraints & Invariants
1. **Sacred Invariant in `app/Core/Config.php`**:
   - Lines 29–39 must remain byte-for-byte untouched at their sacred line positions:
     `dirname(path: __DIR__, levels: 3 /* do not change ! */) . '/.env'`
   - The class-level docblock for `class Config` MUST be placed on or below line 40!
   - Dual aliasing (`Config` <-> `\Config` <-> `\App\Core\Config`) must remain intact.
2. **Zero Functional Code Changes**:
   - No statements, expressions, signatures, class aliases, or return types modified.
   - All existing comments preserved.
   - Run `php -l` and tokenizer comparison (`tests/verify_tokens.php` or `token_get_all`) after each batch.
3. **Documentation Standard**:
   - Every file must have a top-level `/** ... */` docblock detailing architectural role, responsibilities, upstream callers, and downstream dependencies.
   - Every class, interface, method, and function must have a complete `/** ... */` docblock with `@param`, `@return`, `@throws`, side-effects, and internal algorithm explanation.
   - Non-obvious control flow, SQL queries, and middleware pipelines must have `//` inline comments.

## Execution Procedure
- Decompose into parallel batches (e.g., Batch 1: Core Classes & Bootstrap; Batch 2: Core Helpers, Middleware, Http, Exceptions, Plugins; Batch 3: Core root & Cron).
- Dispatch `teamwork_preview_worker` agents armed with the integrity warning.
- Verify each batch with `php -l` and token check.
- Run review and gate check before declaring milestone complete.
- Write `SCOPE.md`, `progress.md`, and `handoff.md` in `/home/juzer/Documents/lavdin.sk/.agents/teamwork/sub_orch_m1_core_cron/`.
- Send completion message to parent orchestrator (`9cd9715b-1907-4355-b76c-12bb146d8fa8`).

