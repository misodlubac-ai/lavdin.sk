# TEST_READY — Lavdin.sk Verification Test Suite

**Test Suite Status:** READY & OPERATIONAL  
**Release Date:** 2026-10-16  
**Author:** test_writer_e2e_1  

---

## Master Verification Command

To run the complete automated verification pipeline across all 579 PHP files:

```bash
# Final Full Acceptance Run (Exits 0 ONLY when 100% docblocks and 0 token diff are verified)
php tests/run_all_verifications.php

# Active Milestone Development Run (Passes with partial docblock coverage during milestone work)
php tests/run_all_verifications.php --allow-partial
```

---

## Verification Test Script Inventory

| Script | Purpose | Execution Command | Exit 0 Condition |
|:---|:---|:---|:---|
| `tests/verify_syntax.php` | Syntax integrity linter | `php tests/verify_syntax.php` | All 579 PHP files pass `php -l` with 0 errors |
| `tests/verify_sacred_invariants.php` | Sacred architecture invariants | `php tests/verify_sacred_invariants.php` | `Config.php:29-39` SHA-256 matches `ab063181...`, line 40 guard, dual aliases intact |
| `tests/verify_tokens.php` | Token stream equivalence | `php tests/verify_tokens.php` | 100% functional token match against baseline cache / git HEAD |
| `tests/verify_docblocks.php` | PHPDoc coverage scanner | `php tests/verify_docblocks.php` | 100% header and method docblock coverage across all subsystems |
| `tests/run_all_verifications.php` | Master test suite orchestrator | `php tests/run_all_verifications.php` | All 4 verifiers execute and pass cleanly |

---

## Worker Agent Quick Reference

Milestone worker agents can run targeted verifications on single files or specific subsystems during annotation:

```bash
# Verify syntax of a single file:
php tests/verify_syntax.php app/Models/User.php

# Verify token equivalence of a single file (ensures zero functional code changes):
php tests/verify_tokens.php --file=app/Models/User.php

# Check documentation coverage of a specific subsystem:
php tests/verify_docblocks.php app/Models/ --allow-partial
```

Detailed test architecture and guardrail defenses are documented in `TEST_INFRA.md`.
