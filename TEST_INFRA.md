# Lavdin.sk Test Infrastructure & Automated Verification Harness

**Status:** ACTIVE & PRODUCTION-READY  
**Primary Test Runner:** `php tests/run_all_verifications.php`  
**Target Codebase:** `app/` (580 PHP files)  
**Execution Environment:** PHP 8.4.26 CLI  

---

## 1. Executive Overview & Architecture

The Lavdin.sk automated verification harness provides an authoritative, zero-dependency, programmatic validation suite designed to enforce strict code integrity and documentation coverage across all 580 PHP files in the application.

### Core Architectural Invariants Enforced
1. **Zero Functional Code Drift (Token Equivalence):**  
   Every modification across `app/` must be 100% non-functional documentation (PHPDoc `/** ... */` and inline `//` comments). Any modification to executable PHP tokens (statements, expressions, variables, operators, return values, control structures) fails immediately.
2. **Sacred Config Preservation:**  
   `app/Core/Config.php` lines 29–39 contain the mission-critical multi-tenant `.env` loader (`dirname(path: __DIR__, levels: 3 /* do not change ! */) . '/.env'`). These lines must remain byte-for-byte and line-for-line untouched with exact SHA-256 checksum `ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1`.
3. **Dual Class Aliasing:**  
   Preserves global `\Config` in `Config.php` and `App\Core\Config` in `app/Core/aliases.php`.
4. **100% Documentation Coverage:**  
   Requires 100% file/class header docblocks across all 580 files, and 100% function/method docblocks across `Core`, `Models`, `Services`, `Controllers`, and `Cron`.

---

## 2. Quantitative Subsystem Inventory

| Subsystem | PHP Files | Methods / Functions | Verification Standards Required |
|:---|:---:|:---:|:---|
| `app/Core/` | 68 | ~478 | File/Class header docblock + 100% method/function docblocks + Sacred Config check |
| `app/Core/Migrations/` | 57 | N/A (Closures) | Structured migration header docblock (tables, columns, idempotency) |
| `app/Models/` | 21 | ~145 | File/Class header docblock + 100% method docblocks + DB table dependencies |
| `app/Services/` | 40 | ~204 | File/Class header docblock + 100% method docblocks + API integrations |
| `app/Controllers/` | 109 | ~303 | File/Class header docblock + 100% method docblocks + HTTP routes/payloads |
| `app/Cron/` | 14 | ~1 | File header docblock + schedule frequency + dependencies |
| `app/Views/` | 265 | N/A (Templates) | File header docblock (`<?php /** ... */ ?>` envelope for HTML-first templates) |
| `app/Lang/` | 4 | N/A (Matrices) | File header docblock + locale dictionary schema |
| `app/Resources/` | 1 | N/A (Manifest) | File header docblock + canonical legal document whitelist |
| **Total Codebase** | **580** | **~1,131** | **100% Syntax Clean (`php -l`), 0 Token Diff, 100% Docblock Coverage** |

---

## 3. Verification Suite Catalog (`tests/`)

### 3.1. `tests/verify_syntax.php` — Syntax Integrity Linter
- **Mechanism:** Scans all 580 PHP files in `app/` and executes `php -l` using an asynchronous process pool (default 8 workers).
- **Execution Speed:** ~7.2 seconds for all 580 files.
- **Commands:**
  ```bash
  php tests/verify_syntax.php                  # Scan all 580 files
  php tests/verify_syntax.php app/Core/        # Scan specific subdirectory
  php tests/verify_syntax.php app/Models/User.php # Scan single file
  php tests/verify_syntax.php --verbose        # Show each file checked
  ```
- **Exit Code:** `0` on clean syntax, `1` on syntax error or file count mismatch.

### 3.2. `tests/verify_sacred_invariants.php` — Architecture Guardrail Checker
- **Mechanism:** Direct byte inspection and cryptographic validation of `app/Core/Config.php` and `app/Core/aliases.php`.
- **Invariants Checked:**
  1. `app/Core/Config.php` is in global namespace (no `namespace` statement).
  2. Lines 29–39 match exact sacred chunk with SHA-256 hash `ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1`.
  3. `levels: 3 /* do not change ! */` parameter is present exactly twice.
  4. `class Config` declaration begins on or below line 40.
  5. Global class alias `\Config` is preserved at lines 517–519.
  6. Reverse class alias `App\Core\Config` is preserved in `aliases.php`.
- **Commands:**
  ```bash
  php tests/verify_sacred_invariants.php
  ```
- **Exit Code:** `0` on 6/6 pass, `1` on any violation.

### 3.3. `tests/verify_tokens.php` — Token Stream Equivalence Verifier
- **Mechanism:** Tokenizes PHP files using `token_get_all()`, filters non-functional tokens (`T_COMMENT`, `T_DOC_COMMENT`, `T_WHITESPACE`), normalizes `T_OPEN_TAG` trailing whitespace, and verifies that the functional token stream matches baseline.
- **Baseline Resolution:**
  - Fast in-memory lookup against `tests/.baseline_tokens.json` precomputed hashes.
  - Fallback to `git show HEAD:<file>` if git repository is active and commit exists.
- **Template Envelope Defense:**
  - For HTML-first views where `<?php /** ... */ ?>` was prepended to raw HTML, automatically recognizes and normalizes the docblock envelope `[T_OPEN_TAG, T_CLOSE_TAG]` so 100% functional match is verified without false positives.
- **Commands:**
  ```bash
  php tests/verify_tokens.php                                       # Verify all 580 files
  php tests/verify_tokens.php --file=app/Services/Auth/LoginService.php # Verify single file (used by worker agents)
  php tests/verify_tokens.php app/Models/                           # Verify directory
  php tests/verify_tokens.php --generate-baseline                   # Snapshot current files to cache
  ```
- **Exit Code:** `0` on 100% token match, `1` if any executable token differs.

### 3.4. `tests/verify_docblocks.php` — PHPDoc Documentation Coverage Scanner
- **Mechanism:** Full AST token parser analyzing:
  - Top-level file header docblocks or class docblocks across all 580 files.
  - Function and method docblocks across Core, Models, Services, Controllers, and Cron.
  - Distinguishes between `use function ...` imports (which are not functions) and actual declared methods.
  - Automatically skips anonymous closures inside method bodies.
- **Reporting:** Displays an ASCII matrix showing file counts, header doc counts & %, method counts & %, and total coverage % per subsystem.
- **Commands:**
  ```bash
  php tests/verify_docblocks.php                  # Strict mode (requires 100% coverage, exits 1 if < 100%)
  php tests/verify_docblocks.php --allow-partial  # Permissive mode (reports metrics and exits 0)
  php tests/verify_docblocks.php app/Models/      # Scan single subsystem
  php tests/verify_docblocks.php --verbose        # List exact missing files and methods
  php tests/verify_docblocks.php --json           # Machine-readable JSON output
  ```

### 3.5. `tests/run_all_verifications.php` — Master Test Runner
- **Mechanism:** Master pipeline executing all 4 verifiers sequentially using deadlock-free `exec()` execution.
- **Execution Summary:**
  1. `[1/4] Syntax Integrity Linter (php -l on 580 files)`
  2. `[2/4] Sacred Invariants (Config.php lines 29-39 & Aliases)`
  3. `[3/4] Token Stream Equivalence (Zero Functional Code Changes)`
  4. `[4/4] PHPDoc Documentation Coverage`
- **Commands:**
  ```bash
  php tests/run_all_verifications.php                 # Strict mode: full acceptance verification
  php tests/run_all_verifications.php --allow-partial # Development mode: allows partial docblocks during milestones
  php tests/run_all_verifications.php --verbose       # Show verbose output from each step
  ```
- **Exit Code:** `0` only when all steps pass.

---

## 4. Defenses Against Known Edge Cases

1. **The PHP Comment Closing Tag Trap (`?>` inside comments):**  
   In PHP, writing `?` followed by `>` inside a comment (`// ... ?>` or `/** ... ?> ... */`) immediately breaks out of PHP mode and emits raw HTML. The verification suite enforces that no literal `?>` appears inside docblocks.
2. **Deadlock-Free Process Execution:**  
   `run_all_verifications.php` uses `exec()` with `2>&1` instead of blocking synchronous pipe reads, preventing OS pipe buffer deadlocks when scanning large outputs.
3. **Dual Baseline Resolution:**  
   `verify_tokens.php` uses `tests/.baseline_tokens.json` as a fast, zero-dependency baseline cache, eliminating git index lock contention over network/sshfs filesystems.
4. **HTML View Whitespace Rendering:**  
   Prepending `<?php /** ... */ ?>\n` to view templates consumes the single following newline, guaranteeing 0 extra bytes of HTML output rendered to clients.
