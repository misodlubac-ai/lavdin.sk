# Project: Lavdin 3 Decoupled Products Transition

## Architecture
Lavdin transitions from a monolithic tenant website model to 3 independently activatable core products:
1. **Catalog Listing** (`catalog_listing`): Local marketplace visibility at `https://lavdin.sk/podnik/{slug}`. Free tier entry.
2. **Online Booking Engine** (`booking`): Standalone booking calendar and appointment scheduling at `https://lavdin.sk/book/{slug}`.
3. **Tenant Website** (`website`): Full business website on dedicated subdomain at `https://{subdomain}.lavdin.sk`.

Any merchant may choose any combination (1, 2, or all 3), but at least one product must remain active.
The `companies.subdomain` column serves as the universal slug for tenant subdomains as well as standalone routes `/podnik/{slug}` and `/book/{slug}`.

## Feature Inventory
| # | Feature | Description | Milestone | Source |
|---|---------|-------------|-----------|--------|
| 1 | Registration Product Checkboxes | Step 1 checkboxes for Catalog, Booking, and Website | M1 | Survey 1 (R1) |
| 2 | Conditional Subdomain Requirement | Subdomain required ONLY if Website is checked; optional if unchecked | M1 | Survey 1 (R1) |
| 3 | Auto-Generated Slug Logic | Clean, unique, diacritic-free slug generated from company name when subdomain omitted | M1 | Survey 1 (R1) |
| 4 | Registration Module Persistence | Persist merchant's chosen products to `companies.active_modules` via `company_set_modules()` | M1 | Survey 1 (R1) |
| 5 | Fast Setup Route Alias | Add `/admin/fast-setup` route alongside `/admin/fast_setup` and `/admin/onboarding` | M2 | Survey 2 (R2) |
| 6 | Adaptive Fast Setup Controller | `AdminFastSetupController` passes decoupled product flags (`has_website`, `has_booking`, `has_catalog`, `only_catalog`) and `FS_MODULES` to frontend | M2 | Survey 2 (R2) |
| 7 | Fast Setup Tier Exemption | `AdminSettingsPostHandlerController` exempts fast-setup submissions from `module_toggling` tier gate | M2 | Survey 2 (R2) |
| 8 | Dynamic Fast Setup Navigation | Client-side reactive step flow: 2-step setup for catalog only, conditional step skipping for booking/website | M2 | Survey 2 (R2) |
| 9 | Adaptive Fast Setup Views | Conditional layout in `fast-setup.php`: Step 1 Category/Subcategory/Logo & preview toggle, Step 4 duration rules, Step 5 team toggle, Step 6 appearance vs reservation rules, dynamic celebration screen | M2 | Survey 2 (R2) |
| 10 | B2B Marketing 3-Product Showcase | `/pre-firmy` landing page clearly displays and differentiates the 3 independent products and URLs | M3 | Survey 3 (R3) |
| 11 | Homepage Marketing Decoupling | Homepage CTA band and copy updated to present independent modular choices | M3 | Survey 3 (R3) |
| 12 | Admin Dashboard Controller Decoupling | `AdminIndexController` loads modules, dynamically configures `$onboarding` steps (omitting employees when booking off) | M4 | Survey 3 (R4) |
| 13 | Admin Dashboard Widgets Decoupling | `alerts.php`, `hero.php`, `onboarding.php`, `quick_actions.php`, `stats_basic.php`, `index.php` gate widgets on active modules | M4 | Survey 3 (R4) |
| 14 | Unified Preview Link Routing | `Company::getPreviewLink()` routes to `{subdomain}.lavdin.sk`, `/book/{slug}`, or `/podnik/{slug}` according to active products | M4 | Survey 3 (R4) |
| 15 | Automated Testing & Regression Verification | Extend `test_product_modules_decoupling.php`, run all regression suites, lint modified files, provide manual QA walkthrough | M5 | Survey 3 (AC) |

## Milestones
| # | Name | Scope | Dependencies | Status |
|---|------|-------|-------------|--------|
| 1 | Intent-Based Merchant Registration | R1: `register.php`, `registration_wizard.js`, `Company.php`, `ApiAuthController.php`, `AuthAuthController.php` | none | DONE |
| 2 | Adaptive Onboarding Wizard | R2: `routes.php`, `AdminFastSetupController.php`, `AdminSettingsPostHandlerController.php`, `SettingsGeneralHandler.php`, `fast-setup.php`, `fast_setup_wizard.js` | M1 | DONE |
| 3 | B2B Marketing & Homepage Presentation | R3: `b2b_landing.php`, `MarketingService.php`, `landing.php` | none | DONE |
| 4 | Admin Dashboard Widgets & Preview Routing | R4: `AdminIndexController.php`, `index.php`, `dashboard/*`, `Company::getPreviewLink` | M1, M2 | DONE |
| 5 | E2E Testing, Regression Verification & QA Walkthrough | Quality: `test_product_modules_decoupling.php`, test runners, linting, QA walkthrough | M1, M2, M3, M4 | DONE |

## Code Layout
- `app/Views/Auth/register.php` (Registration view)
- `assets/css/pages/auth_register.css` (Registration CSS)
- `assets/js/modules/auth/registration_wizard.js` (Registration JS)
- `app/Models/Company.php` (Company model, register method, slug generator, getPreviewLink)
- `app/Controllers/ApiAuthController.php` & `AuthAuthController.php` (Auth controllers)
- `app/Core/routes.php` (Routes configuration)
- `app/Controllers/AdminFastSetupController.php` (Fast setup controller)
- `app/Controllers/AdminSettingsPostHandlerController.php` (Fast setup POST handler)
- `app/Controllers/SettingsHandlers/SettingsGeneralHandler.php` (General settings handler)
- `app/Views/Admin/fast-setup.php` (Fast setup view)
- `assets/js/modules/admin/fast_setup_wizard.js` (Fast setup JS)
- `app/Views/Public/Marketing/b2b_landing.php` (B2B landing view)
- `app/Services/MarketingService.php` (Marketing data service)
- `app/Views/Public/Marketing/landing.php` (Homepage view)
- `app/Controllers/AdminIndexController.php` (Admin index controller)
- `app/Views/Admin/index.php` (Admin dashboard view)
- `app/Views/Admin/dashboard/*` (Admin dashboard widget partials)
- `tests/test_product_modules_decoupling.php` (Automated decoupling test suite)

## Interface Contracts
### `Company::generateUniqueSlug(string $name, ?Database $db = null): string`
- Input: business name string, optional Database instance
- Output: lowercase, ASCII-only, URL-safe slug string guaranteed unique in `companies.subdomain` table
- Error handling: fallbacks to 'podnik' or 'podnik-{n}' if empty or reserved

### `Company::register(array $data): array`
- Accepts optional `active_modules` array (`['catalog_listing' => bool, 'booking' => bool, 'website' => bool]`)
- If `website` is true: `subdomain` is required
- If `website` is false: `subdomain` is optional; if omitted, automatically generates unique slug via `generateUniqueSlug()`
- Persists chosen modules to `companies.active_modules` via `company_set_modules()`
- Returns: `['success' => bool, 'company_id' => int, 'error' => ?string]`

### `Company::getPreviewLink(?int $company_id, ?string $subdomain = null): string`
- Returns:
  - `https://{domain}/podnik/{subdomain}` if `website` is disabled and `catalog_listing` is active
  - `https://{domain}/book/{subdomain}` if `website` is disabled and `booking` is active
  - `https://{subdomain}.{domain}` if `website` is active
