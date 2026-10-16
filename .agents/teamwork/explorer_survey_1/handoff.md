# Handoff Report: Survey of Backend Subsystems (`app/Core`, `app/Models`, `app/Services`, `app/Controllers`, `app/Cron`)

**Agent**: `explorer_survey_1`  
**Working Directory**: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_survey_1/`  
**Recipient**: Orchestrator Parent (`9cd9715b-1907-4355-b76c-12bb146d8fa8`)  
**Date**: 2026-10-16T17:40:00Z  
**Type**: Hard Handoff (Task Complete)

---

## 1. Observation

1. **File Counts and Inventory**:
   - Tool command: `find app/Core app/Models app/Services app/Controllers app/Cron -name "*.php" | cut -d/ -f1,2 | sort | uniq -c`
   - Output:
     ```
         109 app/Controllers
         125 app/Core
          14 app/Cron
          21 app/Models
          40 app/Services
     ```
   - Total PHP files: **309**.
   - Non-PHP files: Exactly 1 non-PHP file detected (`app/Core/.htaccess`).
   - Breakdown of `app/Core/`: 125 total PHP files, consisting of 57 database schema migrations in `app/Core/Migrations/` and 68 core kernel/library files across `Bootstrap/` (1), `Classes/` (25), `Exceptions/` (2), `Helpers/` (12), `Http/` (2), `Middleware/` (5), `Plugins/stripe-billing/` (2), `Routing/` (1), `Validation/` (2), and root `app/Core/` (16).
   - Breakdown of `app/Controllers/`: 109 total files across `Api/` (30), `Admin/` (20), `Admin/SettingsHandlers/` (13), `Superadmin/` (17), `Public/` (15), `User/` (7), `Employee/` (5), `Auth/` (1), `Integrations/` (1).
   - Breakdown of `app/Services/`: 40 total files across root (15), `Auth/` (6), `Calendar/` (2), `GoogleAds/` (5), `Payment/` (2), `Reservation/` (3), `SuperAdmin/` (7).
   - Breakdown of `app/Models/`: 21 total files across root (16 domain models, 1 abstract base class `BaseModel.php`, 4 `Booking*Trait.php` files).
   - Breakdown of `app/Cron/`: 14 standalone CLI scripts in root.

2. **Sacred Invariant in `app/Core/Config.php`**:
   - `view_file` at `app/Core/Config.php` lines 29–39:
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
   - Lines 517–519 in `app/Core/Config.php`:
     ```php
     if (!class_exists(class: \Config::class, autoload: false)) {
         class_alias(class: Config::class, alias: \Config::class);
     }
     ```
   - Lines 43–45 in `app/Core/aliases.php`:
     ```php
     if (class_exists(\Config::class, false) && !class_exists('App\\Core\\Config', false)) {
         class_alias(\Config::class, 'App\\Core\\Config');
     }
     ```
   - Observed that `app/Core/Config.php` is in the global namespace (no `namespace` keyword).

3. **Current PHPDoc & Comment Coverage**:
   - Token analysis across all 309 files:
     - Total file header docblocks: 23 / 309 files (7.4%).
     - Total classes documented: 40 / 225 classes (17.8%).
     - Total methods documented: 303 / 847 methods (35.8%).
     - Total helper/standalone functions documented: 125 / 593 functions (21.1%).
     - Over 92% of controller classes and methods in `app/Controllers/` completely lack PHPDoc docblocks.
     - Existing docblocks in `app/Models/` and `app/Services/` lack structured `@param`, `@return`, upstream caller, and downstream dependency annotations.

4. **Namespace and Inheritance Patterns**:
   - Controllers: `Api` controllers inherit from `\App\Core\Classes\BaseController`. `SettingsHandlers` inherit from `\App\Controllers\Admin\SettingsHandlers\SettingsHandlerBase`. Admin/Superadmin controllers are standalone classes called by the router.
   - Models: Only `Order` and `Product` extend `BaseModel`. All other models (`User`, `Company`, `Booking`, etc.) are direct PDO wrappers accepting `Database $db` or using `Database::getInstance()`.
   - Services: All 40 services are standalone classes without a common base class.
   - Cron: All 14 scripts are procedural CLI scripts without namespaces.

---

## 2. Logic Chain

1. **Premise 1**: The original user request and dispatch mandate mapping, surveying, and documenting 100% of PHP files in `app/Core/`, `app/Models/`, `app/Services/`, `app/Controllers/`, and `app/Cron/` without modifying any functional code or displacing sacred lines.
2. **Premise 2**: From Observation 1, the total scope of backend subsystem files is strictly defined at **309 PHP files** (Core: 125 [including 57 migrations], Controllers: 109, Services: 40, Models: 21, Cron: 14).
3. **Premise 3**: From Observation 2, lines 29–39 of `app/Core/Config.php` are currently intact and must remain byte-for-byte unmodified at their exact position. Because line 41 begins `class Config`, any added class docblock must be placed at line 40/41 onwards without inserting lines before line 39.
4. **Premise 4**: From Observation 3, the current documentation level is ~24.1%, with a massive documentation deficit in `app/Controllers/` (108/109 undocumented files) and `app/Core/Helpers/` (266 undocumented functions).
5. **Conclusion from Premise 1–4**: The annotation phase must systematically inject file-level headers (specifying role, upstream callers, downstream dependencies) and method-level docblocks (`@param`, `@return`, `@throws`, side-effects) across all 309 files while using automated syntax checks (`php -l`) and whitespace-stripped token equivalence (`php -w`) to guarantee 0 functional changes.

---

## 3. Caveats

1. **Migrations Scope**: `app/Core/Migrations/` contains 57 schema migration scripts. Under Acceptance Criteria 2 of `ORIGINAL_REQUEST.md`, migrations require only a structured file header block, not granular method docblocks.
2. **Third-Party Vendors / Stripped Libraries**: `PusherLite.php` and `PgpVerifier.php` in `app/Core/` are self-contained lightweight implementations; they contain some internal vendor logic that should be documented carefully without altering their cryptographic or network payload encoding.
3. **Subagent Scope Boundary**: This survey investigated `app/Core/`, `app/Models/`, `app/Services/`, `app/Controllers/`, and `app/Cron/`. View templates (`app/Views/`), localization dictionaries (`app/Lang/`), and resources (`app/Resources/`) were surveyed by `explorer_survey_2`.

---

## 4. Conclusion

The survey and mapping of `app/Core/`, `app/Models/`, `app/Services/`, `app/Controllers/`, and `app/Cron/` is complete. The 309 backend files, their inheritance structures, bootstrap lifecycles, and dependency relationships have been cataloged in detail in `analysis.md`. The sacred invariant in `app/Core/Config.php` is verified intact, and the documentation strategy is fully established for the upcoming annotation phase.

---

## 5. Verification Method

To independently verify the observations and findings in this report:

1. **Verify File Counts**:
   ```bash
   find app/Core app/Models app/Services app/Controllers app/Cron -name "*.php" | cut -d/ -f1,2 | sort | uniq -c
   ```
   *Expected output*: 109 Controllers, 125 Core, 14 Cron, 21 Models, 40 Services (Total: 309).

2. **Verify Sacred Invariant in `app/Core/Config.php`**:
   ```bash
   sed -n '29,39p' app/Core/Config.php
   ```
   *Expected output*: Exact lines matching the `dirname(path: __DIR__, levels: 3) . '/.env'` loader and warning comments.

3. **Verify Dual Class Alias for Config**:
   ```bash
   grep -n "class_alias.*Config" app/Core/Config.php app/Core/aliases.php
   ```
   *Expected output*: Line 518 of `app/Core/Config.php` and line 44 of `app/Core/aliases.php`.

4. **Verify PHP Syntax of Target Directories**:
   ```bash
   find app/Core app/Models app/Services app/Controllers app/Cron -name "*.php" -exec php -l {} + | grep -v "No syntax errors detected"
   ```
   *Expected output*: Empty (0 syntax errors).
