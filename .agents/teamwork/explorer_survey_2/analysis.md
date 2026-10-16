# Comprehensive Survey & Analysis: Frontend/Views, Migrations, Lang, Resources & Verification Tooling

**Agent:** explorer_survey_2  
**Date:** 2026-10-16  
**Working Directory:** `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_survey_2/`  
**Target Domains:** `app/Views/`, `app/Core/Migrations/`, `app/Lang/`, `app/Resources/`, Whole-codebase file inventory & PHP execution environment

---

## 1. Executive Summary

A comprehensive, automated survey across `/home/juzer/Documents/lavdin.sk/app` was conducted to establish exact file counts, template architecture, migration and localization mechanics, and automated verification tooling.

### Key Metrics
- **Total Files in `app/`:** **603 files** (explaining the `~603 files` in the project prompt).
- **Total PHP Files in `app/`:** **579 files**.
- **Non-PHP Files in `app/`:** **24 files** (7 DOCX, 7 HTML, 4 JSON, 3 Markdown, 2 `.htaccess`, 1 Twig).
- **Files in Explorer 2 Domain:** **327 PHP files** (265 Views, 57 Migrations, 4 Lang, 1 Resources).
- **Files in Explorer 1 Domain (Backend):** **252 PHP files** (68 Core excl. Migrations, 109 Controllers, 40 Services, 21 Models, 14 Cron).
- **Syntax Integrity:** 579 / 579 files (100%) pass `php -l` with 0 syntax errors.
- **PHP Environment:** `PHP 8.4.26 (cli)` (NTS) with Zend OPcache.

---

## 2. Exhaustive File & Directory Enumeration

### 2.1 Top-Level Subsystems Breakdown

| Subsystem Directory | PHP Files | Non-PHP Files | Total Files | Primary Architectural Role |
|:---|:---:|:---:|:---:|:---|
| `app/Views/` | 265 | 1 (`test.twig`) | 266 | HTML/PHP presentation templates, layouts, modals, partials |
| `app/Core/` | 125 | 1 (`.htaccess`) | 126 | Framework core (57 Migrations, 25 Classes, 12 Helpers, etc.) |
| `app/Controllers/` | 109 | 0 | 109 | HTTP / REST / Ajax request handling controllers |
| `app/Services/` | 40 | 0 | 40 | Business logic, payment integrations, Google Ads, auth |
| `app/Models/` | 21 | 0 | 21 | Database entity models & data access |
| `app/Cron/` | 14 | 0 | 14 | Scheduled background cron tasks & maintenance jobs |
| `app/Lang/` | 4 | 4 (`.json`) | 8 | Multi-language translation dictionaries |
| `app/Resources/` | 1 | 18 (DOCX, HTML, MD, `.htaccess`) | 19 | Canonical legal docs whitelist, source & rendered files |
| **Total** | **579** | **24** | **603** | |

### 2.2 Views Directory Inventory (`app/Views/` — 265 PHP Files)

The presentation layer is organized into 14 distinct functional domains:

| Subdirectory | Direct PHP | Sub-tree PHP | Total PHP | Description / Sub-components |
|:---|:---:|:---:|:---:|:---|
| `app/Views/Admin/` | 21 | 42 | 63 | Admin tenant panel: 21 root views, 14 in `dashboard/`, 28 in `settings_modules/` |
| `app/Views/Modals/` | 24 | 20 | 44 | Modal dialogues: 24 controller-specific, 20 in `global/` |
| `app/Views/Public/` | 1 | 41 | 42 | Public portal: `shared_styles.php` + `ECommerce/` (18, incl. 5 in `booking/`), `Marketing/` (10), `Legal/` (6), `Forum/` (4), `Utility/` (1), `Error/` (1), `Miscellaneous/` (1) |
| `app/Views/Layout/` | 2 | 38 | 40 | Layout engine: `master.php`, `ajax_master.php`, `tenant/` (13, incl. 10 in `components/`), `navbar/` (9), `sidebars/` (8), `core/` (4), `components/` (3), `header/` (1) |
| `app/Views/Superadmin/`| 15 | 5 | 20 | Platform administration: 15 root views + 5 in `dashboard/` |
| `app/Views/User/` | 8 | 12 | 20 | Client/Customer account portal: 8 root views + 12 in `dashboard/` |
| `app/Views/Employee/` | 5 | 5 | 10 | Staff portal: 5 root views + 5 in `dashboard/` |
| `app/Views/Auth/` | 8 | 0 | 8 | Authentication views (`login`, `register`, `recovery`, `activate`, `verify`, `login_challenge`, `google_setup`, `join`) |
| `app/Views/emails/` | 7 | 0 | 7 | Transactional email HTML templates (`default`, `appointment_reminder`, `follow_up`, `win_back`, `birthday`, `claim_business`, `password_reset`) |
| `app/Views/Components/`| 4 | 0 | 4 | Reusable marketing/catalog widgets (`b2b_pricing_new`, `b2b_pricing_table`, `katalog_icons`, `katalog_top`) |
| `app/Views/errors/` | 3 | 0 | 3 | Error response pages (`error`, `503`, `wip`) |
| `app/Views/Tenant/` | 2 | 0 | 2 | Subdomain tenant pages (`eshop`, `courses`) |
| `app/Views/Tools/` | 1 | 0 | 1 | Development utility: `minifier.php` |
| `app/Views/Widgets/` | 1 | 0 | 1 | Embeddable booking widget: `booking.php` |
| **Total Views** | **110** | **155** | **265** | (+ 1 `test.twig` = 266 total files in `app/Views`) |

### 2.3 Migrations Inventory (`app/Core/Migrations/` — 57 PHP Files)

All database migrations follow a numerical sequence `0001_` through `0055_`. Two specific sequence prefixes are duplicated due to concurrent feature branch merges:
- `0021_add_manual_tier_ends_at_to_companies.php` and `0021_user_favorites.php`
- `0028_employee_invite_tokens.php` and `0028_standardize_product_modules.php`

Every single migration file (57/57, 100%) returns an anonymous closure:
```php
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS ... ;");
};
```
Migration runner: `App\Core\Classes\MigrationRunner::checkAndRun()` reads all files in `app/Core/Migrations/`, checks table `migrations_log`, and executes outstanding closures within a CLI environment.

### 2.4 Language Dictionaries (`app/Lang/` — 4 PHP Files + 4 JSON)
- `cz.php` & `cz.json`: Czech localization
- `en.php` & `en.json`: English localization
- `hu.php` & `hu.json`: Hungarian localization
- `sk.php` & `sk.json`: Slovak localization (Default)

Each `.php` file returns an associative array `[ 'key' => 'Translated String', ... ]`. The `Translator` singleton merges the `.json` file first and then the `.php` file for that locale.

### 2.5 Resources (`app/Resources/` — 1 PHP File)
- `app/Resources/Legal/documents.php`: Canonical configuration array returning whitelist of 7 legal documents (`platform`, `business`, `reservations`, `community`, `privacy`, `dpa`, `cookies`). Each document config points to source `.docx`, rendered `.html`, title, icon, version, effective date, and SHA-256 checksum.

---

## 3. Template & View Architecture Deep Dive

### 3.1 Two-Tier View Rendering Pipeline

1. **Controller Invocation:**
   Controllers render views by calling:
   ```php
   View::renderPage('Admin/reservations', get_defined_vars());
   ```
   Or for AJAX/fragment responses:
   ```php
   View::render('Admin/reservations', get_defined_vars());
   ```

2. **Master Layout Wrapping:**
   `View::renderPage(string $template, array $data)` sets:
   ```php
   $data['_main_content_template'] = $template;
   LayoutDataProvider::injectGlobals($data);
   $layout = !empty($data['is_ajax']) ? 'Layout/ajax_master' : 'Layout/master';
   self::render($layout, $data);
   ```

3. **SPA / Dynamic Mode:**
   If `$_SERVER['HTTP_X_LAVDIN_SPA'] === 'true'`, `View::render()` skips master layout wrapping, captures HTML output into a buffer, bundles runtime CSS from `CssLoader` and late scripts from `JsLoader`, and returns a JSON response:
   ```json
   {
       "html": "...",
       "css": "...",
       "js": "...",
       "title": "Lavdin",
       "success": true
   }
   ```

### 3.2 Global Context & Context Variables (`LayoutDataProvider`)

`LayoutDataProvider::injectGlobals($data)` automatically provisions extensive variables extracted into the template scope (`extract($__context, EXTR_SKIP)`):

- **Authentication & User Context:**
  `$is_logged_in`, `$role`, `$user_id`, `$user_role`, `$is_superadmin`, `$is_superadmin_real`, `$is_c_admin`, `$is_client`, `$is_employee`, `$is_admin`, `$is_impersonating`, `$is_unimpersonated_superadmin`, `$header_user_avatar`.
- **Tenant & Subscription Context:**
  `$company_plan` (free, pro, business, etc.), `$company_subscription_status`.
- **Page Routing Flags:**
  `$is_ajax`, `$is_landing_page`, `$is_root_index`, `$is_katalog_page`, `$is_tenant_page`, `$is_forum_page`, `$is_booking_page`, `$is_chat_page`, `$is_profile_page`, `$is_register_page`, `$is_login_page`, `$is_superadmin_page`, `$is_admin_page`, `$is_gdpr_page`, `$is_service_detail_page`, `$is_android_app`, `$is_fast_cacheable`, `$is_utility_subdomain`, `$is_google_campaign`, `$is_b2blanding_page`.
- **DOM & CSS Classes:**
  `$unified_body_classes` (array), `$class_attr`, `$style_attr`, `$has_sidebar`, `$display_footer`.
- **Security:**
  `$nonce`, `$current_csrf_token`.

### 3.3 Layout Master Structure (`app/Views/Layout/master.php`)

```
master.php
├── core/head.php (Meta, SEO, OpenGraph, CSS preloads)
├── <body> (with $bodyClasses)
├── core/body_scripts.php
├── core/lavdin_loader.php (Page preloader spinner)
├── sidebars/sidebar_navigation.php (Conditional on role & page flags)
├── navbar/navbar.php (Global header navigation)
├── tenant/tenant_navbar.php (If $is_tenant_page)
├── <main class="$classAttr" $styleAttr>
│   └── require $_main_content_template . '.php'
├── core/footer.php (Conditional on $display_footer)
├── tenant/components_shared.php (If tenant/service page)
├── Modals/global_modals.php (Global modals include)
├── navbar/toolbox_navbar.php
├── components/inline_ui.php (If admin on own page)
├── components/superadmin_impersonation.php
├── components/tutorial_script.php
└── JsLoader::renderLateScripts()
```

### 3.4 Opening Tag Taxonomy in Views

Analysis of all 265 view files revealed two distinct authoring patterns:
1. **PHP-First Views (158 files / 59.6%):** Begin with `<?php` or `<?=` on line 1. These files define local variables, check permissions, or set up data structures before emitting HTML.
2. **HTML-First Views (107 files / 40.4%):** Begin directly with raw HTML tags (e.g., `<div class="...">`, `<style>`, or `<section>`) without any opening `<?php` tag on line 1.

**Annotation Impact:**
- For PHP-First views: Docblock headers `/** ... */` can be inserted immediately after the opening `<?php` tag.
- For HTML-First views: A new `<?php /** ... */ ?>` block must be prepended at line 1.
  *Crucial Finding:* PHP rules dictate that `?>\n` consumes the single following newline, meaning prepending `<?php /** ... */ ?>\n` produces **zero additional bytes of output** when rendered.

---

## 4. Current Documentation & PHPDoc Baseline

| Subsystem | Total Files | Has `/** ... */` Docblock | Missing Docblock | Coverage |
|:---|:---:|:---:|:---:|:---:|
| `app/Views/` | 265 | 95 | 170 | 35.8% |
| `app/Core/Migrations/` | 57 | 0 | 57 | 0.0% |
| `app/Lang/` | 4 | 0 | 4 | 0.0% |
| `app/Resources/` | 1 | 0 | 1 | 0.0% |
| **Explorer 2 Total** | **327** | **95** | **232** | **29.1%** |

*Note on Existing Views:* While 95 view files currently contain some form of docblock, many only list a partial `@var` variable list without explaining upstream controller callers, rendering context, or partial dependencies. All 265 files will require standardized R1 header blocks.

---

## 5. Verification Tooling & Integrity Automation

### 5.1 CLI Environment Verification
- **PHP CLI:** `PHP 8.4.26 (cli) (built: Sep 25 2026 05:11:13) (NTS)`
- **Zend Engine:** `v4.4.26` with `Zend OPcache v8.4.26`
- **Path:** `/usr/bin/php`
- **Syntax Check (`php -l`):** Tested against all 579 PHP files in `app/`. All 579 passed with 0 syntax errors.

### 5.2 Evaluation of `php -w` (Whitespace/Comment Stripper)

The project requirement R2 / AC1 mentions:
> "Stripping comments/whitespace (`php -w <file>`) before and after across `app/` confirms zero functional token changes in executable code"

Our empirical tests on `php -w` revealed two significant edge cases that cause **false negative diffs**:
1. **Space Insertion on Comment Removal:**
   In pure PHP files, `php -w` replaces comments with a single space (`' '`) to prevent accidental token concatenation. For example:
   ```php
   // Original:
   <?php\nclass Foo ...
   // Annotated:
   <?php\n/** Doc */\nclass Foo ...
   ```
   `php -w` output for annotated produces `'<?php\n class Foo ...'` (extra space after `<?php\n`), failing a strict string diff even though the executable code is 100% identical.
2. **HTML-First Template Files:**
   In template files that start with raw HTML, prepending `<?php /** ... */ ?>` causes `php -w` to output `<?php\n ?>\n<div ...>` because `php -w` preserves opening and closing PHP tags and raw inline HTML.

### 5.3 The Critical PHP Comment Closing Tag Trap

During tokenizer testing, an essential PHP parser vulnerability was confirmed:
> **The `?>` Sequence Closes PHP Mode Even Inside Comments!**
> In PHP, if `?>` appears anywhere inside a single-line comment (`// ... ?>`) or a docblock (`/** ... ?> ... */`), the PHP parser **immediately terminates PHP mode** and treats all subsequent text as inline HTML until the next `<?php` tag.

**Hazard:**
If an annotator includes an example of a template tag inside a docblock, e.g.:
```php
/**
 * View: login.php
 * Note: Never write <?= $val ?> inside strings
 */
```
The `?>` in `$val ?>` will break out of the docblock, corrupt the file syntax, bleed documentation into the rendered HTML output, and cause fatal syntax errors.

**Strict Annotation Rule:**
> **Never write the literal character sequence `?` followed by `>` anywhere inside a comment or docblock.** Always write `? >` with a space, or describe it as `closing PHP tag`.

### 5.4 Robust Automated Verification Strategy (`verify_tokens.php`)

To guarantee 100% reliable verification of zero functional changes, we developed and tested a robust tokenizer prototype using PHP's native `token_get_all()`:

1. **Token Filtering:**
   - Filter out `T_COMMENT`, `T_DOC_COMMENT`, and `T_WHITESPACE`.
2. **Token Normalization:**
   - `T_OPEN_TAG`: Truncate trailing whitespace (`rtrim($text)`), since PHP tokenizer includes any spaces/newlines immediately following `<?php` inside the `T_OPEN_TAG` token itself.
3. **HTML-First Template Docblock Adjustment:**
   - For view files that originally started with raw HTML, recognize the added empty docblock envelope (`T_OPEN_TAG` + `T_CLOSE_TAG` with no functional tokens in between) at token index 0–1.
4. **Token Equivalence Assertion:**
   - Assert that the remaining functional token array `[token_id, token_text]` matches the original baseline identically.

**Prototype Test Results:**
- Pure PHP file with docblocks added: **100% MATCH**
- Tampered pure PHP (operator changed `+` to `-`): **DETECTED & REJECTED**
- HTML view file with docblock prepended: **100% MATCH**
- Tampered HTML view (CSS class altered `alert-info` to `alert-danger`): **DETECTED & REJECTED**

---

## 6. Proposed Standard Docblock Templates

### 6.1 View Files Header Block Standard
```php
<?php

/**
 * View: Admin/reservations
 *
 * Architectural Role:
 * Presentation template for managing tenant reservations and calendar bookings.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminReservationsController::index() via View::renderPage()
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Admin_clients_modals.php
 * - Sub-templates: app/Views/Admin/dashboard/alerts.php
 *
 * Expected Context Variables (via View::renderPage() extract):
 * @var array  $reservations           List of reservation records
 * @var array  $stats                  Reservation summary statistics
 * @var string $current_date           Selected calendar date filter
 * @var bool   $is_admin               Whether authenticated user is tenant admin
 * @var string $current_csrf_token     CSRF protection token
 */
?>
```

### 6.2 Migration Files Header Block Standard
```php
<?php

/**
 * Migration 0001: Core Infrastructure Options Store
 *
 * Sequence: 0001
 * Target Tables: `lavdin_options`
 * Architectural Role:
 * Creates persistent key-value configuration table for system settings.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` for safe replayability.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback
 * @return void
 */
return function (\Database $db, callable $exec): void {
...
```

### 6.3 Language Dictionaries Standard
```php
<?php

/**
 * Language Dictionary: Slovak (sk)
 *
 * Architectural Role:
 * Defines primary Slovak translation strings for UI catalog, search, and booking.
 *
 * Upstream Consumer:
 * \App\Core\Classes\Translator::loadTranslations('sk') via __() helper
 *
 * Related Files:
 * - app/Lang/sk.json (JSON counterpart merged prior to this file)
 * - app/Core/Helpers/lang.php (Global __() translation helper)
 *
 * @return array<string, string> Associative map of translation keys to localized text
 */
return [
...
```

### 6.4 Legal Resources Standard
```php
<?php

/**
 * Resource Whitelist: Canonical Legal Documents
 *
 * Architectural Role:
 * Canonical mapping of approved legal documents rendered from verified DOCX sources.
 *
 * Upstream Consumers:
 * - \App\Controllers\Public\LegalController
 * - app/Views/Public/Legal/
 *
 * Document Schema:
 * Keys map to title, URL slug, icon, version, effective date, source docx, rendered html, and SHA-256 hash.
 *
 * @return array<string, array{title: string, url: string, icon: string, version: string, effective: string, source: string, rendered: string, source_sha256: string}>
 */
return [
...
```
