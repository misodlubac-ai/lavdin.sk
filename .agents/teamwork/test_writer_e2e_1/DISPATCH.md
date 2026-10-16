# Task Assignment: E2E Verification & Testing Track

## Objective
Build an automated, comprehensive verification test suite in `tests/` that programmatically verifies all acceptance criteria for the Lavdin.sk codebase annotation and architecture project, and publish `TEST_INFRA.md` and `TEST_READY.md`.

## Authoritative Inputs
- User Request: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md`
- Project Architecture & Plan: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md`
- Survey Findings:
  - `/home/juzer/Documents/lavdin.sk/.agents/teamwork/spec_miner_survey_1/analysis.md`
  - `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_survey_1/analysis.md`
  - `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_survey_2/analysis.md`

## Deliverables in `tests/`
Create the following executable verification test scripts (executable via `php tests/<script>`):
1. `tests/verify_syntax.php`:
   - Scans all 579 PHP files in `app/`.
   - Runs `php -l` on every file.
   - Reports exact file list and exits with 0 only if all 579 files have zero syntax errors.
2. `tests/verify_sacred_invariants.php`:
   - Inspects `app/Core/Config.php`.
   - Verifies lines 29 to 39 match the sacred `.env` loader chunk:
     `dirname(path: __DIR__, levels: 3 /* do not change ! */) . '/.env'`
   - Verifies SHA-256 checksum of lines 29–39 is exactly `ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1`.
   - Verifies class alias `\Config` at lines 517–519 of `Config.php` and `App\Core\Config` at lines 43–45 of `app/Core/aliases.php`.
   - Exits 0 on match, non-zero on violation.
3. `tests/verify_tokens.php`:
   - Compares current PHP files in `app/` against git HEAD (using `git show HEAD:<file>` or git diff).
   - Extracts tokens using `token_get_all()`.
   - Strips/ignores non-functional tokens (`T_COMMENT`, `T_DOC_COMMENT`, `T_WHITESPACE`).
   - Normalizes `T_OPEN_TAG` trailing whitespace (`rtrim`).
   - For HTML-first views that prepended `<?php /** ... */ ?>`, handles the opening/closing tag envelope so zero rendered content difference is verified.
   - Fails if ANY executable PHP token, statement, expression, or operator differs between HEAD and current.
4. `tests/verify_docblocks.php`:
   - Programmatically checks 100% documentation coverage:
     - 100% of files in `app/` (all 579 files) must have a top-level file or class `/** ... */` docblock.
     - 100% of functions and methods in `app/Core/` (excl. Migrations), `app/Models/`, `app/Services/`, `app/Controllers/`, and `app/Cron/` must have `/** ... */` docblocks.
     - 100% of files in `app/Views/`, `app/Core/Migrations/`, `app/Lang/`, and `app/Resources/` must have a file header docblock explaining purpose and dependencies.
   - Exits 0 only if coverage is 100%.
5. `tests/run_all_verifications.php`:
   - Master test runner executing all 4 verifiers. Exits 0 only when all 4 pass.

## Coordination Deliverables
1. Publish `TEST_INFRA.md` at project root with methodology, feature inventory, test runner commands, and coverage thresholds.
2. Publish `TEST_READY.md` at project root with runner command: `php tests/run_all_verifications.php`.
3. Report results to `/home/juzer/Documents/lavdin.sk/.agents/teamwork/test_writer_e2e_1/handoff.md`.
4. Send completion message to orchestrator parent (`9cd9715b-1907-4355-b76c-12bb146d8fa8`).


## 2026-10-16T17:44:40Z
You are test_writer_e2e_1.
Your working directory is /home/juzer/Documents/lavdin.sk/.agents/teamwork/test_writer_e2e_1/
Read /home/juzer/Documents/lavdin.sk/.agents/teamwork/test_writer_e2e_1/DISPATCH.md, /home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md, and /home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md.
Build the comprehensive automated verification test suite in tests/:
- tests/verify_syntax.php
- tests/verify_sacred_invariants.php
- tests/verify_tokens.php
- tests/verify_docblocks.php
- tests/run_all_verifications.php
Publish TEST_INFRA.md and TEST_READY.md at project root.
Document your results in handoff.md in your working directory.
When done, send a message to orchestrator parent at conversation ID 9cd9715b-1907-4355-b76c-12bb146d8fa8.
