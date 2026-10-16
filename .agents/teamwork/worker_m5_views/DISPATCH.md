# Task Assignment: Milestone 5 — Views & Templates Subsystem Annotation

## Objective
Annotate all 265 PHP files in `app/Views/` with comprehensive English `/** ... */` PHPDoc headers and section explanatory comments.

## Mandatory Integrity Warning
DO NOT CHEAT. All implementations must be genuine. DO NOT hardcode test results, create dummy/facade implementations, or circumvent the intended task. A teamwork_preview_auditor will independently verify your work. Integrity violations WILL be detected and your work WILL be rejected.

## Authoritative Inputs
- User Request: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md`
- Project Plan: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md`
- Survey Analysis: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_survey_2/analysis.md`
- HTML Template Guardrails: `/home/juzer/Documents/lavdin.sk/.agents/rules/html-template-guardrails.md`

## Exclusive Write Ownership
You exclusively own:
- `app/Views/` (all 265 PHP files across `Admin/`, `Modals/`, `Public/`, `Layout/`, `Superadmin/`, `User/`, `Employee/`, `Auth/`, `emails/`, `Components/`, `errors/`, `Tenant/`, `Tools/`, `Widgets/`)
DO NOT modify any files outside `app/Views/`. DO NOT modify non-PHP files like `test.twig`.

## Strict Invariants & Template Guardrails
1. **Raw HTML View Files (107 files)**:
   - Views that begin with raw HTML without an opening PHP tag MUST enclose their header docblock in:
     `<?php\n/**\n * ...\n */\n?>\n`
   - Notice: the closing `?>\n` consumes the single immediate trailing newline. There must be ZERO trailing spaces between `?>` and the newline, and NO extra newlines before the HTML content.
   - Verify with output buffering test: requiring the view in an empty output buffer must produce byte-for-byte identical output to the pre-edit version.
2. **PHP-First View Files (158 files)**:
   - Place the docblock immediately after the existing opening `<?php` tag.
3. **Absolute Prohibition on Literal Closing Tag**:
   - NEVER include the literal characters `?` followed by `>` within any docblock or comment, as PHP immediately exits PHP mode even inside comments.
4. **Zero Functional Code or HTML Changes**:
   - Do NOT alter any HTML tags, CSS classes, attributes, inline scripts, JavaScript, expressions, variable outputs (`<?= ... ?>`), control structures (`foreach`, `if`), or existing comments.
   - Enrich existing `@var` docblocks rather than replacing or duplicating them.
5. **PHPDoc Standards**:
   - Structured header docblock on every view file detailing:
     * Template purpose & architectural role
     * Layout mode (`Layout/master.php` desktop/mobile or `Layout/ajax_master.php` SPA)
     * Upstream rendering controller & action (`View::renderPage(...)` or `View::render(...)`)
     * Expected context variables (both explicit controller variables and global layout variables)
     * Child partials, components, modals, or include dependencies

## Deliverables
- Annotated files in `app/Views/`.
- Handoff report in `/home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m5_views/handoff.md`.
- Send completion message to parent orchestrator (`9cd9715b-1907-4355-b76c-12bb146d8fa8`).


## 2026-10-16T18:59:41Z
You are worker_m5_views.
Your working directory is /home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m5_views/
Read /home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m5_views/DISPATCH.md, /home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md, and /home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md.

MANDATORY INTEGRITY WARNING:
DO NOT CHEAT. All implementations must be genuine. DO NOT hardcode test results, create dummy/facade implementations, or circumvent the intended task. A teamwork_preview_auditor will independently verify your work. Integrity violations WILL be detected and your work WILL be rejected.

Milestone 5 Scope:
Annotate all 265 PHP files in app/Views/ (Admin: 63, Modals: 44, Public: 42, Layout: 40, Superadmin: 20, User: 20, Employee: 10, Auth: 8, emails: 7, Components: 4, errors: 3, Tenant: 2, Tools: 1, Widgets: 1).
Strict constraints:
- HTML-first views (107 files): wrap header docblocks in `<?php /** ... */ ?>\n` with zero trailing spaces and verify 0 byte HTML rendering diff.
- PHP-first views (158 files): place docblock after `<?php`.
- Zero functional code or HTML structure alterations.
- Never write literal `?>` in comments.
- Run php -l and token check on all files.
Write handoff.md in your working directory when complete.
When done, send a message to orchestrator parent at conversation ID 9cd9715b-1907-4355-b76c-12bb146d8fa8.
