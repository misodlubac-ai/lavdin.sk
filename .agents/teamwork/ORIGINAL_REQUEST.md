# Original User Request

## 2026-10-16T17:27:23Z

Analyze the `app/` and `.agents/` directories of the Lavdin.sk application, annotate every PHP file in `app/` with comprehensive English `/** ... */` PHPDoc and `//` inline comments explaining what each file does, how its classes/functions work internally, and what each file/method depends on and is depended upon by, and produce a comprehensive Architecture & Dependency Reference guide alongside `.agents/` documentation.

Working directory: /home/juzer/Documents/lavdin.sk
Integrity mode: development

## Reference Material & Sacred Invariants
- `.agents/rules/core-architecture-guardrails.md` — Core architecture invariants that must be strictly respected. In particular, **never** modify lines 29–39 of `app/Core/Config.php` (`dirname(path: __DIR__, levels: 3 /* do not change ! */) . '/.env'`).
- `.agents/rules/html-template-guardrails.md` — HTML and template guardrails for view files.

## Requirements

### R1. In-Place Source Code Documentation (`/** ... */` & `//`) Across `app/`
Annotate all PHP files in `app/` (~603 files) in English using `/** ... */` docblocks and `//` inline explanatory notes while preserving all existing comments and functional code:
- **Core, Models, Services, Controllers, Cron, and Plugins (`app/Core/`, `app/Models/`, `app/Services/`, `app/Controllers/`, `app/Cron/`):**
  - Add a file/class-level `/** ... */` header explaining the file's architectural role, responsibilities, upstream callers (what depends on this file), and downstream dependencies (which classes, helpers, database tables, or external APIs it depends on).
  - Add `/** ... */` docblocks to every class, interface, method, and standalone function explaining what it does, how it achieves it step by step, parameters (`@param`), return values (`@return`), side effects, and specific method-level dependencies.
  - Add `//` inline comments inside complex methods, SQL query builders, middleware pipelines, security checks, and bootstrap sequences to explain non-obvious mechanics and control flow.
- **Views, Migrations, Lang, and Resources (`app/Views/`, `app/Core/Migrations/`, `app/Lang/`, `app/Resources/`):**
  - Add a structured `/** ... */` header block (and key section `//` comments where helpful) to each file explaining the template/migration/resource purpose, the controller or service that renders or executes it, the expected context variables/tables, and partial/component dependencies.

### R2. Zero Functional Code Changes & Sacred Invariant Preservation
Strictly preserve 100% of functional PHP code, behavior, and existing comments:
- Do NOT alter any executable PHP statements, expressions, signatures, class aliases, or HTML output structure.
- In `app/Core/Config.php`, lines 29–39 (`dirname(path: __DIR__, levels: 3 /* do not change ! */) . '/.env'`) must remain byte-for-byte untouched at their sacred position or only documented below line 40.

### R3. Comprehensive Architecture & Dependency Reference Document & `.agents/` Analysis
Create a detailed reference document at `docs/ARCHITECTURE_AND_DEPENDENCIES.md` (and document `.agents/` rules and codebase architecture) that provides:
- A complete subsystem-by-subsystem breakdown (`app/Core`, `app/Models`, `app/Services`, `app/Controllers`, `app/Cron`, `app/Views`, `app/Lang`, `app/Resources`, and `.agents/rules`).
- The request lifecycle & bootstrap dependency chain (from `init.php` / `App` / `Config` through `TrafficFilter`, `RateLimiter`, `Router`, `MiddlewarePipeline`, `Controllers`, `Services`/`Models`, to `View`/`AjaxRenderer`).
- A file-by-file catalog mapping each file's purpose, key functions, outgoing dependencies (`uses` / `requires` / DB tables / helpers), and incoming dependents (what calls or relies on it).

## Acceptance Criteria

### 1. Syntax & Functional Integrity Verification (Programmatic)
- [ ] Every `.php` file under `app/` passes `php -l <file>` with zero syntax errors.
- [ ] Stripping comments/whitespace (`php -w <file>`) before and after across `app/` confirms zero functional token changes in executable code (only `T_COMMENT` and `T_DOC_COMMENT` tokens are added/updated).
- [ ] `app/Core/Config.php` preserves the exact `.env` loader block (`dirname(path: __DIR__, levels: 3 /* do not change ! */) . '/.env'`) and `class_alias(class: Config::class, alias: \Config::class)`.

### 2. Documentation Coverage Verification (Programmatic)
- [ ] 100% of PHP files in `app/Core/` (excluding `Migrations/`), `app/Models/`, `app/Services/`, `app/Controllers/`, and `app/Cron/` contain both a file/class `/** ... */` docblock with dependency documentation and `/** ... */` docblocks on all functions/methods.
- [ ] 100% of PHP files in `app/Views/`, `app/Core/Migrations/`, and `app/Lang/` contain an explanatory `/** ... */` file header block documenting purpose and dependencies.

### 3. Architecture & Dependency Reference Completeness
- [ ] `docs/ARCHITECTURE_AND_DEPENDENCIES.md` exists and documents all subdirectories of `app/` and `.agents/`, including request lifecycle diagrams, dependency chains, and a complete file-by-file responsibility and dependency index.

