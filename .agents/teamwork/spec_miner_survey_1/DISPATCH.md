# Task Assignment: Specification & Guardrails Mining

## Objective
Thoroughly examine all authoritative requirements, specifications, and guardrails for the Lavdin.sk codebase annotation and architecture reference project.

## Authoritative Inputs
- User Request: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md`
- Guardrails:
  - `/home/juzer/Documents/lavdin.sk/.agents/rules/core-architecture-guardrails.md`
  - `/home/juzer/Documents/lavdin.sk/.agents/rules/html-template-guardrails.md`
  - Any other files under `/home/juzer/Documents/lavdin.sk/.agents/`

## Key Focus Areas
1. Sacred Invariants: Examine `app/Core/Config.php` lines 29–39. Verify exact byte contents, line boundaries, and why it is sacred.
2. Zero functional code change requirements: Exact constraints on preserving statements, expressions, signatures, class aliases, HTML output, and existing comments.
3. Verification rules: `php -l` checks, `php -w` token-stripping equivalence checks, token types (`T_COMMENT`, `T_DOC_COMMENT`).
4. Annotation standards: PHPDoc format for classes, methods, parameters, returns, dependencies, and file header blocks for templates/views/migrations/lang.
5. Architecture reference guide requirements for `docs/ARCHITECTURE_AND_DEPENDENCIES.md`.

## Deliverables
Write your findings to:
- `/home/juzer/Documents/lavdin.sk/.agents/teamwork/spec_miner_survey_1/analysis.md`
- `/home/juzer/Documents/lavdin.sk/.agents/teamwork/spec_miner_survey_1/handoff.md`

Send completion message to orchestrator (`9cd9715b-1907-4355-b76c-12bb146d8fa8`) with summary.


## 2026-10-16T17:29:50Z
You are spec_miner_survey_1.
Your working directory is /home/juzer/Documents/lavdin.sk/.agents/teamwork/spec_miner_survey_1/
Read /home/juzer/Documents/lavdin.sk/.agents/teamwork/spec_miner_survey_1/DISPATCH.md and /home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md.
Also inspect .agents/rules/ and any relevant files under .agents/.
Mine all exact specifications, sacred invariants (Config.php lines 29-39), zero-functional-change constraints, verification rules (php -l, php -w, token checks), and architecture reference requirements.
Write analysis.md and handoff.md in your working directory.
When done, send a message to orchestrator parent at conversation ID 9cd9715b-1907-4355-b76c-12bb146d8fa8 with your findings.
