# Specification Mining & Guardrails Handoff Report

**Agent**: spec_miner_survey_1  
**Working Directory**: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/spec_miner_survey_1/`  
**Target Milestone**: Survey & Specification Mining  
**Date**: 2026-10-16T17:42:00Z  

---

## 1. Observation

1. **User Request & Dispatch Directives**:
   - `/home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md`: Requires annotating all PHP files under `app/` in English using `/** ... */` docblocks and `//` inline comments, preserving 100% of executable code and existing comments, preserving sacred invariants, and producing `docs/ARCHITECTURE_AND_DEPENDENCIES.md`.
   - `/home/juzer/Documents/lavdin.sk/.agents/teamwork/spec_miner_survey_1/DISPATCH.md`: Mandates mining sacred invariants (`Config.php` lines 29–39), zero-functional-change constraints, verification rules (`php -l`, `php -w`, token checks), and architecture reference guide requirements.
2. **Codebase Inventory**:
   - `find app -type f -name "*.php" | wc -l` confirmed exactly **579 PHP files** under `app/`.
   - Directory breakdown:
     - `app/Core`: 125 files (68 infrastructure files + 57 migrations in `app/Core/Migrations/`)
     - `app/Controllers`: 109 files across 8 domain folders (`Admin`, `Api`, `Auth`, `Employee`, `Integrations`, `Public`, `Superadmin`, `User`)
     - `app/Views`: 265 files (158 start with `<?php` or `<?=`; 107 start with raw HTML; 30 have zero PHP tags)
     - `app/Services`: 40 files
     - `app/Models`: 21 files
     - `app/Cron`: 14 files
     - `app/Lang`: 4 files (`sk.php`, `en.php`, `cz.php`, `hu.php`)
     - `app/Resources`: 1 file (`app/Resources/Legal/documents.php`)
3. **Current Documentation Baseline**:
   - Running in-memory token analysis across all 579 files revealed:
     - Files with at least one `T_DOC_COMMENT`: **241 files** (41.6%)
     - Files with ZERO `T_DOC_COMMENT`: **338 files** (58.4%)
4. **Sacred Invariants (`app/Core/Config.php`)**:
   - Lines 29–39 verbatim:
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
   - Length: 716 bytes. SHA-256: `ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1`.
   - Lines 517–519: `if (!class_exists(class: \Config::class, autoload: false)) { class_alias(class: Config::class, alias: \Config::class); }`
   - `app/Core/aliases.php` lines 43–45: `if (class_exists(\Config::class, false) && !class_exists('App\\Core\\Config', false)) { class_alias(\Config::class, 'App\\Core\\Config'); }`
5. **Syntax and Verification Baseline**:
   - `php -l` executed across all 579 files: 0 syntax errors detected.
   - Verified that `php -w` strips comments and leaves single-space artifacts, which match 100% upon whitespace normalization (`preg_replace('/\s+/', ' ', trim($w))`).
   - Verified that token extraction via `token_get_all()` filtering `[T_COMMENT, T_DOC_COMMENT, T_WHITESPACE]` produces identical functional token streams.

---

## 2. Logic Chain

1. **Scope and File Count**: The original request estimated ~603 files; empirical directory scan proves the actual active count in `app/` is **579 files** (Obs. 2). All 579 files currently compile without error (Obs. 5).
2. **Documentation Deficit**: 338 files lack any docblocks, and the existing 241 files mostly feature minimal stub docblocks (Obs. 3). Every file requires systematic documentation matching R1 standards.
3. **Partitioning into Workstreams**:
   - **Group 1 (Logic files - 252 files)**: `app/Core` (68), `app/Controllers` (109), `app/Services` (40), `app/Models` (21), `app/Cron` (14). Requires file/class docblocks documenting upstream callers and downstream dependencies + method-level docblocks + complex inline comments.
   - **Group 2 (Templates & Declarations - 327 files)**: `app/Views` (265), `app/Core/Migrations` (57), `app/Lang` (4), `app/Resources` (1). Requires structured file header docblocks inside PHP tags documenting purpose, context variables, dependencies, and tables.
4. **Sacred Position Preservation**:
   - If an agent inserts a docblock above line 29 of `app/Core/Config.php`, the sacred `.env` loader is pushed down, violating the sacred line invariant (Obs. 4).
   - Therefore, the docblock for `class Config` MUST be inserted on line 40/41, directly above `class Config`, keeping lines 1–39 byte-for-byte at their exact line numbers.
5. **Template Output Integrity**:
   - 107 view files begin with raw HTML (Obs. 2). Adding `/** ... */` outside of `<?php ... ?>` outputs raw text in the browser (`T_INLINE_HTML`).
   - Docblocks on view files must be enclosed in `<?php /** ... */ ?>` without trailing whitespace so zero HTML output changes occur.
6. **Automated Verification Pipeline**:
   - Verification must be three-tiered:
     - Tier 1: `php -l <file>` (must exit 0).
     - Tier 2: Whitespace-normalized `php -w` diff (must match baseline).
     - Tier 3: Functional token check (`token_get_all` ignoring `T_COMMENT`, `T_DOC_COMMENT`, `T_WHITESPACE`).

---

## 3. Caveats

1. **HTML Views Token Stream**: In views starting with raw HTML, introducing `<?php /** ... */ ?>` introduces `T_OPEN_TAG` and `T_CLOSE_TAG` tokens into the AST. The token equivalence checker must verify that no functional expressions exist within the added tag and that the rendered output buffer is identical.
2. **Third-party Library Directories**: Top-level `vendor/`, `storage/`, and `assets/` directories are outside the `app/` annotation scope as defined in ORIGINAL_REQUEST.md.
3. **Pre-existing Warning**: Running decoupling tests emits `PHP Warning: The use statement with non-compound name 'Throwable' has no effect in ... product_modules.php on line 6`. This is pre-existing and harmless, but functional code changes are forbidden so it must be left untouched.

---

## 4. Conclusion

- The codebase specification, sacred invariants, zero-functional-change rules, and verification procedures are completely mapped and documented in `analysis.md`.
- All 579 files in `app/` are ready for structured annotation divided across the two logical groups (Group 1: 252 logic files; Group 2: 327 template/declaration files).
- The detailed architecture guide specification for `docs/ARCHITECTURE_AND_DEPENDENCIES.md` is fully drafted with subsystems breakdown, 22-step boot sequence, and 579-file catalog schema.

---

## 5. Verification Method

To independently verify the facts and invariants reported:
1. **File Count Verification**:
   ```bash
   find app -type f -name "*.php" | wc -l
   # Expected output: 579
   ```
2. **Syntax Clean Baseline**:
   ```bash
   find app -name "*.php" | xargs -n 100 php -l | grep -v "^No syntax errors"
   # Expected output: (empty, exit 0)
   ```
3. **Sacred Block Checksum**:
   ```bash
   php -r '
   $lines = file("app/Core/Config.php");
   $chunk = implode("", array_slice($lines, 28, 11));
   echo "Lines 29-39 SHA256: " . hash("sha256", $chunk) . "\n";
   '
   # Expected output: ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1
   ```
4. **Existing Decoupling Test Suite**:
   ```bash
   php tests/test_product_modules_decoupling.php
   # Expected output: 88 Passed, 0 Failed
   ```
