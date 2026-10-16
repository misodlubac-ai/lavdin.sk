# Core Architecture & Security Guardrails (`app/Core`)

## 1. Boolean Environment Checks
- Never evaluate `env('APP_DEBUG')` or other boolean `.env` variables directly in an `if (...)` condition, because `env()` returns the literal string `"false"` which is truthy in PHP.
- Always use `\App\Core\Config::isDebug()` for debug checks, or `filter_var(env('KEY', false), FILTER_VALIDATE_BOOLEAN)` for other boolean flags.

## 2. Database Action Logging (`AdvancedLogger`)
- `\App\Core\AdvancedLogger::log($message, $level, $userId, $context)` only inserts into the `action_logs` database table when `$level === 'action'`.
- When logging audit/user actions via `AdvancedLogger`, always pass `'action'` as the `$level`.

## 3. Decoupled Tenant URLs (Lavdin 3)
- Never hardcode `https://{$slug}.lavdin.sk` when linking to a company profile or search result.
- Always resolve tenant URLs via `company_public_url($company)` (from `app/Core/Helpers/product_modules.php`, which inspects `billing_plan`, `subscription_status`, and `active_modules` to route to the subdomain, `/podnik/{slug}`, or `/book/{slug}`).

## 4. Production `.env` Path Invariant
- Do NOT modify `dirname(path: __DIR__, levels: 3 /* do not change ! */) . '/.env'` in `app/Core/Config.php`. Production relies on `.env` residing above the webroot.

## 5. HTTP Middleware Return Contract
- All middleware implementing `\App\Core\Middleware\MiddlewareInterface` must short-circuit requests by returning an `\App\Core\Http\Response` object (e.g., `Response::json([...], 401)`), never by echoing output directly and returning `null`.

## 6. Sanitize Session & Cookie Identifiers Before Path Construction
- Never interpolate `$_COOKIE['locale']`, `$_SESSION['locale']`, or any request parameter directly into `require`/`include` file paths (such as `app/Lang/{$locale}.php`). Always validate against a strict regex (`/^[a-z]{2}(?:_[A-Z]{2})?$/`) or explicit allowlist and verify path containment first.

## 7. Config Namespace Aliasing & Sacred `.env` Loader
- `app/Core/Config.php` defines `\Config` in the global namespace. Always keep `class_alias(\Config::class, 'App\\Core\\Config')` registered so both `\Config` and `\App\Core\Config` resolve safely, and **never** modify lines 29–38 of `app/Core/Config.php`.

## 8. Safe CSS Minification & Option Negative Caching
- Never strip spaces before colons (`' :'` -> `':'`) in CSS minification (`AssetBuilder::purgeAndMinifyCss()`), as it corrupts descendant pseudo-class selectors (`.card :hover` -> `.card:hover`).
- Use `array_key_exists($key, $cache)` rather than `isset($cache[$key])` when caching nullable database lookups (`get_option()`, `PermissionGuard`) so `null` results are not re-queried on every call.

## 9. Webhook Idempotency & Tenant Role Scoping
- Record webhook idempotency keys (`processed_stripe_events`) only *after* business state updates succeed (or inside the same DB transaction), and always scope `company_roles` queries by both `id` and `company_id`.

## 10. Traffic Filtering & Rate Limiting Must Precede Full-Page Cache Checks
- `TrafficFilter::checkRequest()` and `RateLimiter::checkLimit()` must always execute **before** any `RequestContext::isFastCacheable()` or full-page cache lookup in `App::checkTrafficAndCache()`, and `isFastCacheable()` must strictly require `REQUEST_METHOD === 'GET'`. Furthermore, early-boot rejection handlers (like `RateLimiter::rejectRequest()` at step 4) must not render full master layout views that depend on step-9 `SessionContext`.

## 11. Single-Pass Token Normalization in SQL Query Builders
- Whenever building dynamic SQL clauses and parameter arrays from tokenized user input (e.g., `SearchQueryBuilder::buildKeywordFilters()`), sanitize and filter tokens **once** into a normalized array before both placeholder generation (`?`) and parameter binding (`$this->cParams[]`) to prevent `SQLSTATE[HY093]` parameter count mismatches.

## 12. Validator Optional-Field & Zero-Value Semantics (`nullable` vs `empty()`)
- In `App\Core\Validation\Validator`, `nullable` must short-circuit on both `null` and `''` (empty string), and individual validation rule methods (`validateIn`, `validateNumeric`, `validateEmail`, etc.) must never use PHP's loose `empty($value)` to skip optional values — always check `$value === null || $value === ''` so `'0'` and `0` are properly validated.

## 13. Cross-Class Method Signature Verification & Autoloader-Backed CLI Tests
- Never call a method on another class from memory (especially after `/compact` or across phases) without first verifying the exact method name and static/instance signature in the target file.
- Note key `app/Core` APIs: `App\Core\Classes\Security` uses `Security::initNonce()` + `Security::setHeaders()` (not `sendSecurityHeaders()`), and `App\Core\Auth` is an instance-based service facade without a static `Auth::check()` method (use `SessionContext::$isLoggedIn` or `!empty($_SESSION['user_id'])`).
- In CLI verification scripts (`php -r`), always register the autoloader (or explicitly `require_once` all referenced classes) and assert `method_exists(TargetClass::class, 'methodName')` so `class_exists(...)` guards never silently fall back during testing.

## 14. Tests Must Not Touch Real `storage/` Files
- Test and verification scripts must never write to, truncate or `unlink()` files under the real `storage/logs/` (e.g. `slow_requests.log`, `app.log`). Redirect to a temp directory (e.g. via the `LAVDIN_LOG_DIR` override) and clean up only that directory.
- Rationale: `tests/test_performance_and_telemetry.php` once injected a CRLF test line into the production `slow_requests.log` and deleted the real file.

## 15. Request-Telemetry Logging & Session-Lock Hygiene
- Never log raw `REQUEST_URI` query strings or any user identifier (e-mail, username) in `storage/logs/*`. Log the path only (`parse_url($uri, PHP_URL_PATH)`).
- `DatabaseSessionHandler::read()` holds a MySQL `GET_LOCK` for the whole request. Call `session_write_close()` as soon as session data has been read and no further `$_SESSION` writes are needed, before slow I/O (Pusher, push notifications, heavy queries). Otherwise concurrent same-session requests are serialized.
- Before closing early, confirm the remaining code path only *reads* `$_SESSION`. `Security::verifyCsrfToken()` is read-only, but `Security::generateCsrfToken()` / `csrfField()` write `$_SESSION['csrf_token']`, so rendered pages that emit CSRF fields must not close the session before rendering. Pages rendered through the master layout must also stay open, because the layout consumes one-shot flags (`start_tutorial`, `gtm_fire_*`, `impersonation_notified`) via `unset()`/assignment.
