# Task Assignment: Milestone 1 — Core & Cron Subsystems Annotation

## Objective
Annotate all 68 files in `app/Core/` (excluding `Migrations/`) and 14 files in `app/Cron/` (total: 82 files) with comprehensive English `/** ... */` PHPDoc and `//` inline comments.

## Mandatory Integrity Warning
DO NOT CHEAT. All implementations must be genuine. DO NOT hardcode test results, create dummy/facade implementations, or circumvent the intended task. A teamwork_preview_auditor will independently verify your work. Integrity violations WILL be detected and your work WILL be rejected.

## Authoritative Inputs
- User Request: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md`
- Project Architecture: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md`
- Survey Analysis: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_survey_1/analysis.md`
- Guardrail: `/home/juzer/Documents/lavdin.sk/.agents/rules/core-architecture-guardrails.md`

## Exclusive Write Ownership
You exclusively own:
- `app/Core/` (all 68 non-migration files: `Classes/`, `Helpers/`, `Middleware/`, `Validation/`, `Http/`, `Exceptions/`, `Bootstrap/`, `Routing/`, `Plugins/`, and root `app/Core/` files)
- `app/Cron/` (all 14 CLI automation scripts)
DO NOT modify `app/Core/Migrations/` or any other directory.

## Strict Invariants & Constraints
1. **Sacred Invariant in `app/Core/Config.php`**:
   - Lines 29–39 must remain byte-for-byte untouched at their exact sacred position:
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
   - SHA-256 of lines 29–39: `ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1`.
   - The docblock for `class Config` MUST be placed on or below line 40 so that lines 1–39 do NOT shift!
   - Dual class aliasing in `Config.php` (lines 517–519) and `aliases.php` (lines 43–45) must remain untouched.
2. **Zero Functional Code Changes**:
   - Do NOT alter any executable statements, expressions, control flow, signatures, class aliases, or return types.
   - Preserve all existing comments.
   - Run `php -l` on every file you edit.
   - Test that token comparison (ignoring comments/whitespace) shows 0 diff against git HEAD.
3. **PHPDoc Standards**:
   - Top-level file/class `/** ... */` docblock on every file explaining architectural role, upstream callers, downstream dependencies.
   - Full `/** ... */` docblocks on every class, method, and function explaining logic, `@param`, `@return`, `@throws`, side-effects.
   - Inline `//` comments explaining non-obvious logic, security checks, and bootstrap flow.

## Deliverables
- Annotated files in `app/Core/` and `app/Cron/`.
- Handoff report in `/home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m1_core_cron/handoff.md`.
- Send completion message to parent orchestrator (`9cd9715b-1907-4355-b76c-12bb146d8fa8`).


## 2026-10-16T17:45:21Z
You are worker_m1_core_cron.
Your working directory is /home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m1_core_cron/
Read /home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m1_core_cron/DISPATCH.md, /home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md, and /home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md.

MANDATORY INTEGRITY WARNING:
DO NOT CHEAT. All implementations must be genuine. DO NOT hardcode test results, create dummy/facade implementations, or circumvent the intended task. A teamwork_preview_auditor will independently verify your work. Integrity violations WILL be detected and your work WILL be rejected.

Milestone 1 Scope:
Annotate all 68 files in app/Core/ (excluding Migrations/) and 14 files in app/Cron/ (total: 82 files).
Strict constraints:
- Sacred Invariant: lines 29-39 in app/Core/Config.php must remain untouched byte-for-byte. Class docblock for Config must be on line 40 onwards.
- Zero functional code changes. Run php -l and token check on all files.
- Document classes, methods, parameters, return types, dependencies, and complex inline logic.
Write handoff.md in your working directory when complete.
When done, send a message to orchestrator parent at conversation ID 9cd9715b-1907-4355-b76c-12bb146d8fa8.

## 2026-10-16T18:36:27Z
**Context**: Milestone 1 Annotation (Core & Cron)
**Content**: Group 1 (16 root Core files) is verified. Please report your status on Group 2 (Bootstrap, Exceptions, Http, Middleware, Plugins, Routing, Validation) and Group 3 (Helpers).
**Action**: Continue annotating and verifying the remaining Core and Cron files.
