# Architecture & Implementation Plan: Decoupling Features into Independent Products

## Goal Description
Currently, Lavdin bundles together a reservation engine, a public catalog profile, and a custom subdomain website into a single monolithic package. Every business is forced to have a subdomain website, the catalog links directly to that subdomain rather than having its own marketplace profile, and the admin panel exposes all features simultaneously regardless of what the merchant needs.

This plan details the technical decoupling of Lavdin into **3 independent core products** that can be activated, deactivated, and monetized independently, plus modular add-ons:
1. **Catalog Listing (`catalog_listing`)**: Free public profile on `lavdin.sk/podnik/{slug}` to be discovered via search, SEO, and categories.
2. **Online Booking (`booking`)**: Standalone reservation engine with hosted booking at `lavdin.sk/book/{slug}`, embeddable iframe widget, and calendar/appointment management.
3. **Tenant Website (`website`)**: Dedicated public website hosted at `{subdomain}.lavdin.sk` (and custom domains) with portfolio, hero, services showcase, and about sections.
4. **Add-on Modules (`pos`, `ecommerce`, `courses`, `marketing`)**: Retained as optional extensions.

---

## Architecture Overview

```mermaid
graph TD
    subgraph Core Products ["Independent Core Products"]
        C["1. Catalog Listing<br/>(Marketplace Presence)<br/>Free / SEO & Discovery"]
        B["2. Online Booking<br/>(Reservation Engine)<br/>Capacity Tiers: Free/Starter/Pro/Ultimate"]
        W["3. Tenant Website<br/>(Branded Web Presence)<br/>Add-on or Bundled in Pro/Ultimate"]
    end

    subgraph Addons ["Add-on Modules"]
        POS["POS Cash Register"]
        ECOM["E-Commerce & Packages"]
        CRS["Courses & Academy"]
        MKT["Marketing & Automation"]
    end

    subgraph Public Surfaces ["Public Entry Points"]
        CatView["lavdin.sk/podnik/{slug}<br/>(Marketplace Profile)"]
        BookView["lavdin.sk/book/{slug}<br/>(Neutral Hosted Booking)"]
        WidgetView["Embed Widget / Iframe<br/>(Merchant External Site)"]
        SubdomainView["{subdomain}.lavdin.sk<br/>(Tenant Website)"]
    end

    C --> CatView
    B --> BookView
    B --> WidgetView
    W --> SubdomainView

    CatView -.->|"If Booking Active: 'Rezervovať'"| BookView
    CatView -.->|"If Website Active: 'Navštíviť web'"| SubdomainView
    SubdomainView -.->|"If Booking Active: 'Rezervovať'"| BookView
    SubdomainView -.->|"If Booking Inactive: 'Kontakt / Dopyt'"| InqModal["Inquiry / Contact Modal"]
```

---

## Routing & Dispatch Decision Matrix

```mermaid
flowchart TD
    Req["Incoming HTTP Request"] --> CheckHost{"Is Subdomain Request?<br/>(e.g. salon.lavdin.sk)"}
    
    CheckHost -- "Yes: Tenant Subdomain" --> TenantCheck{"Is 'website' module<br/>active for tenant?"}
    TenantCheck -- "Yes" --> RenderTenant["Render Tenant Theme<br/>(theme_master.php)<br/>Hero, About, Gallery, Services"]
    TenantCheck -- "No" --> TenantRedirect{"Is 'catalog_listing' active?"}
    TenantRedirect -- "Yes" --> RedirCat["302 Redirect to<br/>lavdin.sk/podnik/{slug}"]
    TenantRedirect -- "No" --> TenantBook{"Is 'booking' active?"}
    TenantBook -- "Yes" --> RedirBook["302 Redirect to<br/>lavdin.sk/book/{slug}"]
    TenantBook -- "No" --> Err404["404 Company Inactive"]

    CheckHost -- "No: Main Domain (lavdin.sk)" --> RouteMatch{"Matched Route"}
    RouteMatch -- "/podnik/{slug}" --> RenderMarketplaceProfile["Render Marketplace Profile<br/>(Public/ECommerce/company_profile.php)"]
    RouteMatch -- "/book/{slug}" --> RenderBooking["Render Booking Flow<br/>(Public/ECommerce/booking.php)"]
    RouteMatch -- "/katalog" --> RenderCatalog["Render Catalog Grid<br/>Cards link to /podnik/{slug}"]
    RouteMatch -- "/admin/*" --> AdminNav["Dynamic Admin Sidebar<br/>Filtered by active products"]
```

---

## User Review Required

> [!IMPORTANT]
> **1. Backward Compatibility for Existing Businesses:**
> All existing companies currently in the database will have all 3 features (`catalog_listing`, `booking`, `website`) marked active by default. No URLs, widgets, or existing workflows will break. Merchants can immediately turn off unneeded products in `Nastavenia > Aplikácie a moduly`.

> [!IMPORTANT]
> **2. Catalog Cards Click Behavior:**
> Catalog cards on `lavdin.sk/katalog` previously led directly to `company.lavdin.sk`. They will now lead to `lavdin.sk/podnik/{slug}`. On that marketplace profile page, if the company has an active `website`, a prominent button ("Navštíviť webstránku") leads to `{subdomain}.lavdin.sk`.

> [!NOTE]
> **3. Booking Link URLs:**
> `/book/{slug}` and `/rezervacia/{slug}` will be canonical short URLs for direct customer bookings. The legacy `/booking?company={subdomain}` continues to work without interruption.

---

## Proposed Changes

### Component 1: Data Model & Module Helpers
Standardize feature flags into `companies.active_modules` (JSON) and provide clean helper functions.

#### [NEW] `app/Core/Helpers/product_modules.php`
- Functions:
  - `company_has_module(int $company_id, string $module): bool`
  - `company_get_modules(int $company_id): array`
  - `company_set_modules(int $company_id, array $modules): void`
- Recognized modules:
  - Core: `'catalog_listing'`, `'booking'`, `'website'`
  - Add-ons: `'pos'`, `'ecommerce'`, `'courses'`, `'marketing'`
- Default for new businesses: configured during onboarding.
- Default fallback if `active_modules` is empty/null: `['catalog_listing' => true, 'booking' => true, 'website' => true]` to maintain 100% backwards compatibility for existing tenants.

#### [NEW] `app/Core/Migrations/0028_standardize_product_modules.php`
- Migration ensuring `active_modules` column exists in `companies` with default `'{"catalog_listing":true,"booking":true,"website":true}'`.
- Backfills any `NULL` rows with the default JSON.

---

### Component 2: Routing & Tenant Dispatcher

#### [MODIFY] `app/Core/Classes/AppDispatcher.php`
- In `dispatchTenantSubdomain(string $subdomain)`:
  - Check if `company_has_module($company_id, 'website')` is true.
  - If `website` is **disabled**:
    - If `company_has_module($company_id, 'catalog_listing')` is true, 302 redirect to `APP_PROTOCOL . APP_DOMAIN . '/podnik/' . urlencode($subdomain)`.
    - Else if `company_has_module($company_id, 'booking')` is true, 302 redirect to `APP_PROTOCOL . APP_DOMAIN . '/book/' . urlencode($subdomain)`.
    - Else redirect to `/response_code` (inactive).
  - If `website` is **enabled**, continue normal tenant rendering.

#### [MODIFY] `app/Core/routes.php`
- Register routes:
  - `$router->get(path: '/podnik/{slug}', handler: [PublicECommercekatalogController::class, 'companyProfileView']);`
  - `$router->get(path: '/book/{slug}', handler: [PublicECommerceController::class, 'bookingView']);`
  - `$router->get(path: '/rezervacia/{slug}', handler: [PublicECommerceController::class, 'bookingView']);`

---

### Component 3: Catalog & Marketplace Profile

#### [MODIFY] `app/Controllers/PublicECommercekatalogController.php`
- Add `companyProfileView()` method:
  - Fetches company and company_profile by subdomain/slug.
  - Checks if `catalog_listing` is active (if not, returns 404).
  - Loads services, gallery, reviews, opening hours, employees.
  - Checks if `booking` is active (`$has_booking`) and if `website` is active (`$has_website`).
  - Sets SEO tags and renders view `Public/ECommerce/company_profile`.

#### [NEW] `app/Views/Public/ECommerce/company_profile.php`
- Light design system matching Lavdin marketing standards:
  - **Header**: Logo, Business Name, Category pill, Verified badge, City, Star rating (`★ 4.9 (42 hodnotení)`).
  - **Action bar**:
    - Primary CTA: If `booking` is active: `<a href="/book/<?= $slug ?>" class="btn-lnd-primary"><i class="fas fa-calendar-check"></i> Rezervovať termín</a>`. If `booking` is inactive: `<a href="#contact-section" class="btn-lnd-primary"><i class="fas fa-envelope"></i> Napísať správu / Kontakt</a>`.
    - Secondary CTA: If `website` is active: `<a href="https://<?= $slug ?>.lavdin.sk" target="_blank" class="btn-lnd-outline"><i class="fas fa-globe"></i> Navštíviť webstránku</a>`.
    - Quick phone and navigation buttons.
  - **Tab navigation / Sections**:
    - **O nás**: Bio description, opening hours table with live "Otvorené teraz" / "Zatvorené" pill, Google map embed, contact details.
    - **Cenník a služby**: Category-grouped service cards with duration, price, and "Rezervovať" action (if booking active).
    - **Galéria**: Grid of company photos with lightbox.
    - **Hodnotenia**: Star breakdown + verified customer reviews.

#### [MODIFY] `app/Views/Public/ECommerce/katalog.php`
- Update card links:
  - Card title and "Zobraziť profil" link point to `/podnik/<?= urlencode($comp['subdomain']) ?>` instead of external subdomain.
  - If `comp['emp_count'] > 0`, "Rezervovať termín" button links to `/book/<?= urlencode($comp['subdomain']) ?>`.

---

### Component 4: Standalone Booking Page & Subdomain Website Decoupling

#### [MODIFY] `app/Controllers/PublicECommerceController.php`
- In `bookingView()`:
  - Support `{slug}` route parameter from `/book/{slug}` in addition to `?company=`.
  - Validate that `company_has_module($company_id, 'booking')` is active.
  - If booking is disabled for this company, redirect to `/podnik/{slug}` with an informational notice.

#### [MODIFY] `app/Views/Layout/tenant/theme_master.php` & Tenant Components
- Check `$has_booking = company_has_module($company_id, 'booking')`.
- If `$has_booking` is **false**:
  - Hero CTA: Changes from "Rezervovať termín" to "Napíšte nám" / "Zistiť viac", opening `#contactModal` or scrolling to contact.
  - Services section: Displays prices and descriptions without the calendar booking triggers; cards show "Mám záujem" / inquiry button.
  - Team section: Avatars & bios shown without "Rezervovať u tohto špecialistu" buttons.
  - Mobile sticky bar: Replaced with quick call / inquiry trigger instead of booking flow.

---

### Component 5: Dynamic Admin Panel & Module Settings

#### [MODIFY] `app/Views/Layout/sidebars/admin.php`
- Read company active modules:
  - `$has_booking = company_has_module($company_id, 'booking');`
  - `$has_website = company_has_module($company_id, 'website');`
  - `$has_catalog = company_has_module($company_id, 'catalog_listing');`
- Conditionally render sidebar sections:
  - **Manažment (Reservations, Calendar, Manual booking)**: Only shown if `$has_booking` is true.
  - **Vzhľad Stránky (Hero, About, Media, Gallery, Custom sections)**: Only shown if `$has_website` is true.
  - **Moja Prevádzka (Hours, Services, Team, Locations)**: Always visible (shared core data).
  - Add explicit link in sidebar to **"Aplikácie a produkty"** (`/admin/modules`).

#### [MODIFY] `app/Views/Admin/modules.php` & `AdminModulesController.php`
- Modernize the Modules page to show the 3 Core Products prominently at the top:
  1. **Rezervačný systém (Online Booking)**: Toggle switch, status badge, feature summary.
  2. **Profil v katalógu (Catalog Listing)**: Toggle switch, status badge ("Zadarmo"), link to public profile `/podnik/{slug}`.
  3. **Webová stránka a subdoména (Tenant Website)**: Toggle switch, status badge, link to `{subdomain}.lavdin.sk`.
- Below core products: Add-on modules (POS, E-Commerce, Courses, Marketing).
- Form submission updates `companies.active_modules` atomically.

---

### Component 6: Intent-based Onboarding

#### [MODIFY] `app/Views/Admin/fast-setup.php` & `AdminFastSetupController.php`
- Step 1 of Fast Setup: "Čo chcete na Lavdine nastaviť?"
  - `[x] Chcem prijímať online rezervácie` (Booking)
  - `[x] Chcem firemný profil v katalógu Lavdin` (Catalog)
  - `[x] Chcem vlastnú webstránku na subdoméne` (Website)
- Form dynamically reveals/skips steps based on selection:
  - If `booking` is unchecked: skips employee calendar hours / booking rules.
  - If `website` is unchecked: skips hero banner styling / visual layout.

---

## Verification Plan

### Automated Tests
1. **PHP Syntax & Linting:**
   ```bash
   php -l app/Core/Helpers/product_modules.php
   php -l app/Controllers/PublicECommercekatalogController.php
   php -l app/Controllers/PublicECommerceController.php
   php -l app/Controllers/AdminModulesController.php
   php -l app/Core/Classes/AppDispatcher.php
   php -l app/Views/Public/ECommerce/company_profile.php
   ```
2. **PHPUnit Suite:**
   ```bash
   vendor/bin/phpunit
   ```

### Manual Verification Checklist
1. **Catalog Listing:**
   - Visit `/katalog` -> Verify company cards link to `/podnik/{slug}`.
   - Visit `/podnik/{slug}` -> Verify header, services list, hours, reviews, and dynamic CTAs render cleanly.
2. **Booking Engine:**
   - Visit `/book/{slug}` -> Verify neutral booking flow loads and completes appointments.
   - Deactivate `booking` module for a test company -> Verify `/book/{slug}` redirects gracefully and `/podnik/{slug}` switches to Inquiry mode.
3. **Tenant Website:**
   - Visit `{subdomain}.lavdin.sk` with `website` active -> Verify full website loads.
   - Deactivate `website` module -> Visit `{subdomain}.lavdin.sk` -> Verify 302 redirect to `/podnik/{slug}`.
4. **Admin Panel Sidebar:**
   - When only `catalog_listing` is active -> Verify "Rezervácie" and "Vzhľad Stránky" are hidden; "Aplikácie a produkty" is easily accessible.
   - Toggle modules in `/admin/modules` -> Verify sidebar dynamically updates immediately.
