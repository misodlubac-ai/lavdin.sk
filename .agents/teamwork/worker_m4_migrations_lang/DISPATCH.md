# Task Assignment: Milestone 4 — Migrations, Lang & Resources Annotation

## Objective
Annotate all 57 schema migrations in `app/Core/Migrations/`, 4 translation files in `app/Lang/`, and 1 resource file in `app/Resources/` (total: 62 files) with comprehensive English `/** ... */` PHPDoc headers.

## Mandatory Integrity Warning
DO NOT CHEAT. All implementations must be genuine. DO NOT hardcode test results, create dummy/facade implementations, or circumvent the intended task. A teamwork_preview_auditor will independently verify your work. Integrity violations WILL be detected and your work WILL be rejected.

## Authoritative Inputs
- User Request: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md`
- Project Architecture: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md`
- Survey Analysis: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_survey_2/analysis.md`

## Exclusive Write Ownership
You exclusively own:
- `app/Core/Migrations/` (all 57 migration files)
- `app/Lang/` (all 4 translation files: `sk.php`, `en.php`, `cz.php`, `hu.php`)
- `app/Resources/` (1 PHP file: `app/Resources/Legal/documents.php`)
DO NOT modify any other files.

## Strict Invariants & Constraints
1. **Zero Functional Code Changes**:
   - Do NOT alter any SQL schema statements, column definitions, index definitions, table names, migration closure signatures, translation array keys/values, or legal document whitelists.
   - Preserve all existing comments.
   - Run `php -l` on every file you edit.
   - Test that token comparison (ignoring comments/whitespace) shows 0 diff against git HEAD.
2. **PHPDoc Standards**:
   - Migrations: Structured `/** ... */` file header docblock explaining the database tables created or modified, columns altered, indices added/dropped, migration runner invocation (`MigrationRunner::checkAndRun()`), and rollback implications.
   - Lang: Structured `/** ... */` file header docblock explaining localization language code, domain scope, integration with `Translator` helper and `__('key')` function, and translation completeness.
   - Resources: Structured `/** ... */` file header docblock explaining legal document definitions, compliance requirements (GDPR, terms of service), and controller access points.

## Deliverables
- Annotated files in `app/Core/Migrations/`, `app/Lang/`, and `app/Resources/`.
- Handoff report in `/home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m4_migrations_lang/handoff.md`.
- Send completion message to parent orchestrator (`9cd9715b-1907-4355-b76c-12bb146d8fa8`).


## 2026-10-16T17:45:21Z
You are worker_m4_migrations_lang.
Your working directory is /home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m4_migrations_lang/
Read /home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m4_migrations_lang/DISPATCH.md, /home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md, and /home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md.

MANDATORY INTEGRITY WARNING:
DO NOT CHEAT. All implementations must be genuine. DO NOT hardcode test results, create dummy/facade implementations, or circumvent the intended task. A teamwork_preview_auditor will independently verify your work. Integrity violations WILL be detected and your work WILL be rejected.

Milestone 4 Scope:
Annotate all 57 files in app/Core/Migrations/, 4 files in app/Lang/, and 1 file in app/Resources/ (total: 62 files).
Strict constraints:
- Zero functional code changes. Run php -l and token check on all files.
- Structured file header docblocks documenting schema changes, tables, columns, indexes, translation matrix, and legal documents.
Write handoff.md in your working directory when complete.
When done, send a message to orchestrator parent at conversation ID 9cd9715b-1907-4355-b76c-12bb146d8fa8.
