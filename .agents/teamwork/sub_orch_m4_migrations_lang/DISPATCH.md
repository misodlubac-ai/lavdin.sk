# Task Assignment: Sub-Orchestrator for Milestone 4 (Migrations, Lang, Resources Annotation)

## Objective
Orchestrate the comprehensive English PHPDoc header annotation of all 57 schema migrations in `app/Core/Migrations/`, 4 translation dictionary files in `app/Lang/`, and 1 resource file in `app/Resources/` (total: 62 files) with ZERO functional code changes and full verification.

## Authoritative Inputs
- User Request: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md`
- Project Architecture: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md`
- Survey Analysis: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_survey_2/analysis.md`

## Scope & File Ownership
You exclusively own and orchestrate annotations for:
1. `app/Core/Migrations/` (57 files):
   - All 57 migration scripts returning closures: `function (\Database $db, callable $exec): void`.
2. `app/Lang/` (4 files):
   - `sk.php`, `en.php`, `cz.php`, `hu.php`
3. `app/Resources/` (1 file):
   - `app/Resources/Legal/documents.php`

## Strict Constraints
1. **Zero Functional Code Changes**:
   - Do NOT alter any SQL schema statements, column definitions, index definitions, table names, migration closure signatures, translation array keys/values, or legal document whitelists.
   - Preserve all existing comments.
2. **Documentation Standard**:
   - Migrations: Structured `/** ... */` file header docblock explaining the database tables created or modified, columns altered, indices added/dropped, migration runner invocation (`MigrationRunner::checkAndRun()`), and rollback implications.
   - Lang: Structured `/** ... */` file header docblock explaining localization language code, domain scope, integration with `Translator` helper and `__('key')` function, and translation completeness.
   - Resources: Structured `/** ... */` file header docblock explaining legal document definitions, compliance requirements (GDPR, terms of service), and controller access points.

## Execution Procedure
- Decompose into parallel batches (e.g., Batch 1: Migrations 001–030; Batch 2: Migrations 031–057; Batch 3: `app/Lang/` and `app/Resources/`).
- Dispatch `teamwork_preview_worker` agents with the integrity warning.
- Verify each batch with `php -l` and tokenizer comparison.
- Write `SCOPE.md`, `progress.md`, and `handoff.md` in `/home/juzer/Documents/lavdin.sk/.agents/teamwork/sub_orch_m4_migrations_lang/`.
- Send completion message to parent orchestrator (`9cd9715b-1907-4355-b76c-12bb146d8fa8`).

