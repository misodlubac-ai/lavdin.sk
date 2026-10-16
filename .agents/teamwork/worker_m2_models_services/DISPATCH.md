# Task Assignment: Milestone 2 — Models & Services Subsystems Annotation

## Objective
Annotate all 21 files in `app/Models/` and 40 files in `app/Services/` (total: 61 files) with comprehensive English `/** ... */` PHPDoc and `//` inline comments.

## Mandatory Integrity Warning
DO NOT CHEAT. All implementations must be genuine. DO NOT hardcode test results, create dummy/facade implementations, or circumvent the intended task. A teamwork_preview_auditor will independently verify your work. Integrity violations WILL be detected and your work WILL be rejected.

## Authoritative Inputs
- User Request: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md`
- Project Architecture: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md`
- Survey Analysis: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_survey_1/analysis.md`

## Exclusive Write Ownership
You exclusively own:
- `app/Models/` (all 21 files: `BaseModel.php`, 16 domain models, and 4 `Booking*Trait.php` files)
- `app/Services/` (all 40 files: root services, `Auth/`, `Calendar/`, `GoogleAds/`, `Payment/`, `Reservation/`, `SuperAdmin/`)
DO NOT modify any files outside these directories.

## Strict Invariants & Constraints
1. **Zero Functional Code Changes**:
   - Do NOT alter any queries, business logic, expressions, method signatures, return values, or database interactions.
   - Preserve all existing comments.
   - Run `php -l` on every file you edit.
   - Test that token comparison (ignoring comments/whitespace) shows 0 diff against git HEAD.
2. **PHPDoc Standards**:
   - File/class header docblocks: Detail domain responsibility, database tables touched, upstream callers (Controllers, Cron, other Services), downstream dependencies (Core classes, PDO, external APIs like Stripe/Google/WebSupport).
   - Method docblocks: `@param`, `@return`, `@throws`, side-effects, transaction boundaries, SQL logic explanation.
   - Inline comments on complex reservation availability algorithms, pricing calculations, OAuth token exchanges, and Stripe webhook handling.

## Deliverables
- Annotated files in `app/Models/` and `app/Services/`.
- Handoff report in `/home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m2_models_services/handoff.md`.
- Send completion message to parent orchestrator (`9cd9715b-1907-4355-b76c-12bb146d8fa8`).


## 2026-10-16T17:45:21Z
You are worker_m2_models_services.
Your working directory is /home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m2_models_services/
Read /home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m2_models_services/DISPATCH.md, /home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md, and /home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md.

MANDATORY INTEGRITY WARNING:
DO NOT CHEAT. All implementations must be genuine. DO NOT hardcode test results, create dummy/facade implementations, or circumvent the intended task. A teamwork_preview_auditor will independently verify your work. Integrity violations WILL be detected and your work WILL be rejected.

Milestone 2 Scope:
Annotate all 21 files in app/Models/ and 40 files in app/Services/ (total: 61 files).
Strict constraints:
- Zero functional code changes. Run php -l and token check on all files.
- Document classes, methods, parameters, return types, upstream callers, downstream dependencies, and complex inline logic (availability, pricing, stripe).
Write handoff.md in your working directory when complete.
When done, send a message to orchestrator parent at conversation ID 9cd9715b-1907-4355-b76c-12bb146d8fa8.

