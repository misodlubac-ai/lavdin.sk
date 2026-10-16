# QA Walkthrough: Lavdin 3 Decoupled Products Transition

This document provides a comprehensive end-to-end manual QA walkthrough checklist for validating the 3 decoupled core products across Lavdin:
1. **Catalog Listing** (`catalog_listing`): `https://lavdin.sk/podnik/{slug}`
2. **Online Booking Engine** (`booking`): `https://lavdin.sk/book/{slug}`
3. **Tenant Website** (`website`): `https://{subdomain}.lavdin.sk`

---

## Scenario A: Catalog-Only Merchant (2-Minute Business Card Setup)

**Goal**: Verify intent-based registration, streamlined 2-step onboarding wizard, and tailored catalog dashboard for merchants who only want local marketplace visibility.

### 1. Registration (`/register`)
- [ ] Navigate to `https://lavdin.sk/register` (or `http://localhost/register`).
- [ ] Select business registration tab: **"Firma / Podnikateľ"**.
- [ ] Observe Step 1 product intent selector:
  - [ ] Three checkboxes appear: **Profil v Katalógu (Zadarmo)**, **Online Rezervácie**, **Webová Stránka**.
  - [ ] Leave **Profil v Katalógu** checked.
  - [ ] Uncheck **Online Rezervácie** and uncheck **Webová Stránka**.
  - [ ] Verify invariant: Attempting to uncheck all three checkboxes is blocked (at least one product must remain selected).
- [ ] Observe Subdomain input field:
  - [ ] Label displays **"Subdoména (Voliteľné)"**.
  - [ ] Required indicator is absent.
  - [ ] Leave the subdomain field completely empty.
- [ ] Fill in business name, e.g., `"Kaderníctvo Krása & Štýl Košice"`.
- [ ] Complete steps 2 & 3 (admin account credentials, contact phone, terms agreement) and submit.
- [ ] **Expected Outcome**:
  - Registration succeeds.
  - `companies.active_modules` stores `{"catalog_listing": true, "booking": false, "website": false}`.
  - `companies.subdomain` is automatically populated with a collision-free ASCII slug: `kadernictvo-krasa-styl-kosice`.

---

### 2. Adaptive Onboarding Wizard (`/admin/fast-setup`)
- [ ] Log in as the newly registered merchant and navigate to `/admin/fast-setup`.
- [ ] Observe adaptive step progress bar:
  - [ ] Notice only **2 active steps** are rendered on the progress track: **Krok 1 (Vizitka)** and **Krok 2 (Otváracie hodiny)**.
  - [ ] Website design (Banner/Farby), Service Durations, and Team Calendar steps are omitted.
- [ ] In **Krok 1 (Vizitka podniku)**:
  - [ ] Verify category & subcategory dropdowns are present in Step 1.
  - [ ] Verify business logo upload is present in Step 1.
  - [ ] Verify live website preview iframe is **hidden** (no website layout clutter).
  - [ ] Click **"Pokračovať"** (Next).
- [ ] In **Krok 2 (Otváracie hodiny)**:
  - [ ] Set business opening hours for Monday – Friday.
  - [ ] Verify the action button says **"Dokončiť nastavenie"** (`finish_fast_setup=1`).
  - [ ] Click **"Dokončiť nastavenie"**.
- [ ] Observe Completion Screen:
  - [ ] Displays celebration badge: **"Váš katalógový profil je pripravený!"**.
  - [ ] Explains that the business profile is live on Lavdin marketplace.
  - [ ] Primary button directs to `/admin/` dashboard.
- [ ] **Expected Outcome**:
  - Entire setup completed in ~2 minutes.
  - `companies.onboarding_completed` is set to `1`.

---

### 3. Admin Dashboard (`/admin/`)
- [ ] Navigate to `/admin/`.
- [ ] **Alerts Bar**:
  - [ ] Verify the yellow warning banner *"Rezervačný systém vypnutý - pridajte zamestnancov"* is **ABSENT**.
- [ ] **Onboarding Checklist**:
  - [ ] Step *"Kto u vás pracuje"* (team) is **OMITTED** from the checklist.
  - [ ] Only relevant catalog steps (Profil, Služby, Otváracie hodiny) are evaluated.
- [ ] **Hero Header (`hero.php`)**:
  - [ ] Headline greeting description displays catalog copy: *"Spravujte svoj profil a prezentáciu podniku"*.
  - [ ] Action buttons display: **"Moje služby"** (`/admin/settings?view=services`) and **"Produkty"** (`/admin/modules`).
  - [ ] Buttons *"Moje rezervácie"* and *"Nový termín"* are **ABSENT**.
  - [ ] Hero KPI card displays:
    - Pulsing green status dot.
    - Title: **"Katalógový Profil"**.
    - Status: **"Aktívny"**.
    - Profile readiness percentage progress bar.
- [ ] **Basic Statistics (`stats_basic.php`)**:
  - [ ] Reservation orders card (*"Objednávky"*) and pending orders card are **ABSENT**.
  - [ ] In their place, catalog cards are displayed:
    - Card 1: **"Služby v ponuke"** showing count of active services, linking to `/admin/settings?view=services`.
    - Card 2: **"Verejná prezentácia"** showing status *"Aktívny"*, linking directly to `https://lavdin.sk/podnik/{slug}` in a new tab.
- [ ] **Calendar & Upcoming Queue**:
  - [ ] Interactive booking calendar grid (`calendar.php`) is **ABSENT**.
  - [ ] Upcoming reservations queue (`upcoming.php`) is **ABSENT**.
- [ ] **Quick Actions**:
  - [ ] Action *"Zamestnanci"* is **ABSENT**.
  - [ ] Action *"Môj Web"* is replaced by **"Môj Profil"**, linking to `https://lavdin.sk/podnik/{slug}`.

---

## Scenario B: Standalone Online Booking Engine Merchant

**Goal**: Verify standalone appointment scheduling without a tenant website.

### 1. Registration (`/register`)
- [ ] In `/register`, select **"Firma / Podnikateľ"**.
- [ ] Under product intent, select **Online Rezervácie** (and optionally **Profil v Katalógu**).
- [ ] Keep **Webová Stránka** unchecked.
- [ ] Verify subdomain field is optional; enter custom slug `"studio-elixir"` (or leave blank to auto-generate).
- [ ] Submit registration.
- [ ] **Expected Outcome**:
  - `companies.active_modules` stores `{"catalog_listing": true, "booking": true, "website": false}`.

---

### 2. Adaptive Onboarding Wizard (`/admin/fast-setup`)
- [ ] Navigate to `/admin/fast-setup`.
- [ ] Step flow includes:
  - [ ] Krok 1 (Základné údaje).
  - [ ] Krok 2 (Otváracie hodiny).
  - [ ] Krok 3 (Služby a trvanie).
  - [ ] Krok 4 (Zamestnanci a kalendáre).
  - [ ] Krok 5 (Rezervačné pravidlá a predstih).
- [ ] Website theme/banner design sections are cleanly hidden.
- [ ] Complete steps and finish onboarding.

---

### 3. Admin Dashboard (`/admin/`) & Preview Routing
- [ ] Visit `/admin/`.
- [ ] Hero KPI card displays **"Dnešné rezervácie"** with today's reservation counter.
- [ ] Primary buttons display **"Moje rezervácie"** and **"Nový termín"**.
- [ ] Interactive booking calendar (`calendar.php`) and upcoming appointments (`upcoming.php`) are **PRESENT**.
- [ ] Quick Actions display **"Rezervácie"**, **"Zamestnanci"**, and **"Rezervačný Widget"**.
- [ ] Public preview link button routes directly to `https://lavdin.sk/book/studio-elixir` (standalone booking engine).
- [ ] Visiting `https://lavdin.sk/book/studio-elixir`:
  - [ ] Standalone booking view loads cleanly with service list, employee picker, and time slot selector.
  - [ ] Direct booking flow operates without requiring a tenant website.

---

## Scenario C: Full Tenant Website Merchant

**Goal**: Verify tenant website on dedicated subdomain `{subdomain}.lavdin.sk` with all 3 products active.

### 1. Registration (`/register`)
- [ ] In `/register`, check all 3 products: **Profil v Katalógu**, **Online Rezervácie**, and **Webová Stránka na subdoméne**.
- [ ] Verify Subdomain field:
  - [ ] Required indicator is active (**"Subdoména *"**).
  - [ ] Submitting with empty subdomain triggers validation error: *"Subdoména je povinná pri aktivácii webovej stránky"*.
- [ ] Enter subdomain `"barbershop-elite"`.
- [ ] Submit registration.
- [ ] **Expected Outcome**:
  - `companies.active_modules` stores `{"catalog_listing": true, "booking": true, "website": true}`.
  - Subdomain is registered as `barbershop-elite`.

---

### 2. Adaptive Onboarding Wizard (`/admin/fast-setup`)
- [ ] In `/admin/fast-setup`:
  - [ ] Full 6-step flow is active.
  - [ ] Live website preview iframe renders `https://barbershop-elite.lavdin.sk`.
  - [ ] Step 2 & Step 6 contain full website theme, hero banner image upload, color palettes, and navigation settings.
- [ ] Complete all 6 steps and finalize.

---

### 3. Admin Dashboard & Public Access
- [ ] Visit `/admin/`.
- [ ] Dashboard displays complete management suite:
  - [ ] Hero displays today's bookings.
  - [ ] Basic stats show orders and revenue.
  - [ ] Quick action **"Môj Web"** opens `https://barbershop-elite.lavdin.sk`.
  - [ ] Navigation sidebar includes both **"Vzhľad Stránky"** and **"Rezervácie"**.
- [ ] Verify Public Endpoints:
  - [ ] Tenant Website: `https://barbershop-elite.lavdin.sk` loads full business website.
  - [ ] Standalone Booking: `https://lavdin.sk/book/barbershop-elite` loads booking engine.
  - [ ] Catalog Listing: `https://lavdin.sk/podnik/barbershop-elite` loads marketplace profile card.

---

## Scenario D: Public B2B Presentation & Homepage Presentation

**Goal**: Verify public marketing materials communicate product decoupling clearly to Slovak entrepreneurs.

### 1. B2B Landing Page (`/pre-firmy`)
- [ ] Navigate to `https://lavdin.sk/pre-firmy`.
- [ ] **Hero Section**:
  - [ ] Subtitle clearly communicates independence:
    *"Katalógový profil, rezervačný systém alebo vlastný web na subdoméne. Vyberte si presne to, čo váš podnik potrebuje."*
  - [ ] Badge displays **"3 Nezávislé Produkty"**.
- [ ] **3-Product Showcase (`#produkty`)**:
  - [ ] Product 1: **Profil v Katalógu**
    - [ ] URL preview: `lavdin.sk/podnik/vas-podnik`
    - [ ] Price badge: **Zadarmo**
    - [ ] Key features: Lokálna viditeľnosť, recenzie, kontaktná vizitka.
    - [ ] CTA: *"Vytvoriť profil zadarmo"*.
  - [ ] Product 2: **Online Rezervačný Systém**
    - [ ] URL preview: `lavdin.sk/book/vas-podnik`
    - [ ] Price badge: **Samostatný systém**
    - [ ] Key features: 24/7 rezervácie, SMS pripomienky, kalendár zamestnancov, vložiteľný widget.
    - [ ] CTA: *"Začať s rezerváciami"*.
  - [ ] Product 3: **Webová Stránka Podniku**
    - [ ] URL preview: `vas-podnik.lavdin.sk`
    - [ ] Price badge: **Vlastná subdoména**
    - [ ] Key features: Profesionálny web za 15 minút, mobilný dizajn, SEO optimalizácia.
    - [ ] CTA: *"Vytvoriť web stránku"*.
- [ ] **FAQ Section (`#faq`)**:
  - [ ] Verify FAQ question: *"Môžem používať len katalóg alebo len rezervácie bez webu?"*.
  - [ ] Answer explicitly confirms modular choice without forced bundling.

---

### 2. Homepage (`/`)
- [ ] Navigate to `https://lavdin.sk/`.
- [ ] Scroll to bottom entrepreneur CTA band.
- [ ] Headline states: *"Máte firmu alebo poskytujete služby?"*.
- [ ] Text highlights: *"Vyberte si profil v katalógu, online rezervácie alebo vlastný web na subdoméne."*
- [ ] 3 badges visible: **"Profil v katalógu (Zadarmo)"**, **"Online rezervácie"**, **"Vlastný web"**.
- [ ] Primary button directs to `/pre-firmy#produkty`.

---

## Scenario E: Product Switching in Settings (`/admin/modules`)

**Goal**: Verify that an active merchant can enable or disable products dynamically at any time.

- [ ] Log in as existing merchant and navigate to `https://lavdin.sk/admin/modules`.
- [ ] View displays 3 product cards with live toggles:
  - [ ] Profil v Katalógu (`catalog_listing`)
  - [ ] Online Rezervácie (`booking`)
  - [ ] Webová Stránka (`website`)
- [ ] **Invariant Protection**:
  - [ ] Attempting to uncheck all 3 switches triggers automatic protection warning:
    *"Aspoň jeden produkt musí zostať aktívny. Profil v katalógu bol ponechaný ako predvolený."*
- [ ] Toggle off **Online Rezervácie** and save:
  - [ ] Visit `/admin/` -> Booking calendar and reservation stats disappear dynamically.
  - [ ] Public `/book/{slug}` redirects to `/podnik/{slug}`.
- [ ] Toggle on **Online Rezervácie** and save:
  - [ ] Visit `/admin/` -> Booking calendar and reservation stats reappear immediately.
