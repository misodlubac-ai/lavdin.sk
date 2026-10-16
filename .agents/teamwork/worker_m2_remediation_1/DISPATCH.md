# Task Assignment: Milestone 2 Remediation Worker (Iteration 2)

## Objective
Remediate the two defective files in Milestone 2 (`app/Services/SuperAdmin/SuperAdminDebug.php` and `app/Services/SuperAdmin/SuperAdminUsers.php`) using the verified remediation plan and artifacts produced by `explorer_m2_remediation_1`.

## MANDATORY INTEGRITY WARNING
DO NOT CHEAT. All implementations must be genuine. DO NOT hardcode test results, create dummy/facade implementations, or circumvent the intended task. A teamwork_preview_auditor will independently verify your work. Integrity violations WILL be detected and your work WILL be rejected.

## Authoritative Inputs
1. User Request: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md`
2. Project Architecture & Plan: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md`
3. Forensic Auditor Evidence: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/auditor_m2_1/handoff.md`
4. Remediation Explorer Analysis: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_m2_remediation_1/analysis.md`
5. Remediation Explorer Handoff: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_m2_remediation_1/handoff.md`
6. Verified Patches:
   - `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_m2_remediation_1/SuperAdminDebug.patch`
   - `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_m2_remediation_1/SuperAdminUsers.patch`
7. Verified Proposed Files:
   - `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_m2_remediation_1/proposed_SuperAdminDebug.php`
   - `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_m2_remediation_1/proposed_SuperAdminUsers.php`

## Exclusive Write Scope
You exclusively own:
- `app/Services/SuperAdmin/SuperAdminDebug.php`
- `app/Services/SuperAdmin/SuperAdminUsers.php`
DO NOT modify any other files in `app/Models/` or `app/Services/` (the other 59 files are already verified 100% pristine).

## Action Plan
1. Apply the verified remediation:
   Either apply the patches:
   `patch app/Services/SuperAdmin/SuperAdminDebug.php < .agents/teamwork/explorer_m2_remediation_1/SuperAdminDebug.patch`
   `patch app/Services/SuperAdmin/SuperAdminUsers.php < .agents/teamwork/explorer_m2_remediation_1/SuperAdminUsers.patch`
   OR copy the verified proposed files:
   `cp .agents/teamwork/explorer_m2_remediation_1/proposed_SuperAdminDebug.php app/Services/SuperAdmin/SuperAdminDebug.php`
   `cp .agents/teamwork/explorer_m2_remediation_1/proposed_SuperAdminUsers.php app/Services/SuperAdmin/SuperAdminUsers.php`
2. Verify syntax on both files:
   `php -l app/Services/SuperAdmin/SuperAdminDebug.php`
   `php -l app/Services/SuperAdmin/SuperAdminUsers.php`
3. Run the full 61-file verification script:
   `php /tmp/verify_m2_tokens.php`
   Confirm that it outputs genuinely:
   `Total files checked: 61`
   `Syntax errors: 0`
   `Token errors: 0`
   `ALL 61 FILES VERIFIED: ZERO SYNTAX ERRORS, ZERO TOKEN DIFFERENCES!`
4. Verify sacred invariants:
   `php tests/verify_sacred_invariants.php`
5. Run domain test suites:
   `php tests/test_search_engine_backend.php`
   `php tests/test_subscription_lifecycle.php`
6. Verify docblocks across `app/Models/` and `app/Services/`:
   `php tests/verify_docblocks.php app/Models`
   `php tests/verify_docblocks.php app/Services`
   Ensure 100% docblock coverage is achieved.
7. Write `handoff.md` with complete verification command outputs in your working directory.
8. Send completion message back to parent orchestrator (`9cd9715b-1907-4355-b76c-12bb146d8fa8`).


## 2026-10-16T19:08:55Z
You are worker_m2_remediation_1.
Your working directory is /home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m2_remediation_1/
Read:
- /home/juzer/Documents/lavdin.sk/.agents/teamwork/worker_m2_remediation_1/DISPATCH.md
- /home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md
- /home/juzer/Documents/lavdin.sk/.agents/teamwork/auditor_m2_1/handoff.md
- /home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_m2_remediation_1/analysis.md
- /home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_m2_remediation_1/handoff.md

MANDATORY INTEGRITY WARNING:
DO NOT CHEAT. All implementations must be genuine. DO NOT hardcode test results, create dummy/facade implementations, or circumvent the intended task. A teamwork_preview_auditor will independently verify your work. Integrity violations WILL be detected and your work WILL be rejected.

Scope & Task:
Remediate app/Services/SuperAdmin/SuperAdminDebug.php and app/Services/SuperAdmin/SuperAdminUsers.php to eliminate all functional token drift while retaining 100% of authentic docblocks.
Apply the verified patches from .agents/teamwork/explorer_m2_remediation_1/ (or copy the verified proposed files proposed_SuperAdminDebug.php and proposed_SuperAdminUsers.php).
Run:
- php -l on both files
- php /tmp/verify_m2_tokens.php (confirm 0 syntax errors, 0 token errors across all 61 files)
- php tests/verify_sacred_invariants.php
- php tests/test_search_engine_backend.php
- php tests/test_subscription_lifecycle.php
- php tests/verify_docblocks.php app/Models
- php tests/verify_docblocks.php app/Services

Write handoff.md in your working directory with all verification command outputs.
When done, send a message to orchestrator parent at conversation ID 9cd9715b-1907-4355-b76c-12bb146d8fa8.
