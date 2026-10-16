# LAVDIN - Tasks Checklist

Všetky úlohy boli úspešne implementované, overené a otestované.

---

## 1. Rezervačný systém (Booking System)
- [x] **Pre-filled Message (Predvyplnená správa):**
  - Dynamicky predvyplnené pole správy/poznámky (`#guestNote`) podľa konkrétnej služby vybratej používateľom: `"Dobrý deň, chcem si rezervovať termín na službu: {Service Name}."`. Používateľské manuálne úpravy sú rešpektované.
  - *Súbory:* `assets/js/modules/booking/booking_v2.js`
- [x] **Step Logic - Bez výberu zamestnanca (No Employee Selected):**
  - Upravená logika krokov / stepper: ak služba nevyžaduje výber konkrétneho zamestnanca, zobrazia sa iba 2 kroky.
  - *Súbory:* `app/Views/Public/ECommerce/booking.php`, `assets/js/modules/booking/booking_v2.js`
- [x] **Oprava exportu analytických údajov (Analytics Export Fix):**
  - Opravený export analytických údajov do CSV (vyčistenie výstupných bufferov `ob_end_clean()`, UTF-8 BOM `\xEF\xBB\xBF` pre Excel, lokalizované hlavičky metriky, `data-no-ajax` atribút zabraňujúci zachyteniu AJAX navigáciou).
  - *Súbory:* `app/Controllers/Admin/AdminAnalyticsController.php`, `app/Views/Admin/analytics.php`

---

## 2. Funkčnosť & QA (Core Functionality & QA)
- [x] **Stránka "Kampaň 3" (Campaign 3):**
  - Auditované a opravené všetky CTA tlačidlá a formulár `#campaignWebRequestForm`. Pridaný CSRF token a zdrojový identifikátor, v JS opravené odosielanie parametra `email` a hlavičky `X-CSRF-Token`, v controlleri doplnená robustná podpora extrakcie údajov a ukladania do tabuľky `marketing_leads`.
  - *Súbory:* `app/Views/Public/Marketing/campaign3.php`, `assets/js/modules/public/public_landing_init.js`, `app/Controllers/Public/PublicFeedbackController.php`
- [x] **Stránka "Pre firmy" (For Companies):**
  - Auditované všetky navigačné a akčné tlačidlá (`#produkty`, `#ako-to-funguje`, `/register?type=company`, `/kampan-1`, `/kampan-2`, `/kampan-3`), overené smerovanie a responzivita.
  - *Súbory:* `app/Views/Public/Marketing/b2b_landing.php`, `app/Services/MarketingService.php`

---

## 3. Pätička (Footer)
- [x] **Chyba sociálnych sietí (Social Links Bug):**
  - Overené ukladanie a načítanie v CMS a pätičke.
  - *Súbory:* `app/Views/Layout/core/footer.php`, `app/Controllers/Superadmin/SuperadminSettingsController.php`
- [x] **Prečistenie navigácie (Navigation Cleanup):**
  - Odstránený odkaz "O nás" z hlavného navigačného zoznamu pätičky.
  - *Súbory:* `app/Views/Layout/core/footer.php`

---

## 4. Stránka "Kampaň 2" (Campaign 2)
- [x] **Prvý obrázok (First Image):**
  - Zväčšená veľkosť prvého obrázka v hero sekcii na desktope aj mobile, upravené centrovanie a proporcie kontajnerov. Zväčšený a zarovnaný aj obrázok v Bloku 1.
  - *Súbory:* `app/Views/Public/Marketing/campaign2.php`
- [x] **Mobilná responzivita (Mobile Responsiveness):**
  - Na mobilných zobrazeniach skrytý textový/cenový overlay blok v sekcii `#rezervacie-zacnite` pomocou responzívnej triedy `d-none d-md-block` a CSS pravidla pre prekrytia.
  - *Súbory:* `app/Views/Public/Marketing/campaign2.php`

---

## 5. Stránka "Pre firmy" (For Companies)
- [x] **Záhlavie / Hero sekcia (Header/Hero Section):**
  - Aktualizované moderné rozloženie a štýly hornej sekcie (jemný radiálny gradient glow, plávajúce štatistické odznaky, hover efekty mockupu laptopu, responzívny dizajn pre mobily).
  - *Súbory:* `app/Views/Public/Marketing/b2b_landing.php`
- [x] **Hlavné CTA tlačidlá (CTAs):**
  - Zabezpečené 3 hlavné akčné tlačidlá na desktope aj mobile ("Vybrať riešenie", "Pozrieť ako funguje", priamy link na registráciu firmy).
  - *Súbory:* `app/Views/Public/Marketing/b2b_landing.php`

---

## 6. Stránka "Kampaň 3" (Campaign 3)
- [x] **Prvý obrázok (First Image):**
  - Nastavený prvý obrázok na masážny motív s čiernym pozadím (`/assets/images/kampan/k3-web-na-mieru.webp`).
  - *Súbory:* `app/Views/Public/Marketing/campaign3.php`
- [x] **Druhý obrázok (Second Image):**
  - Nahradený poškodený asset za čistý, validný WebP obrázok (`/assets/images/kampan/k3-web-v-dobe-ai.webp` vygenerovaný z originálu `k3-web-v-dobe-ai.png`) s jasným HTML komentárom pre budúce úpravy.
  - *Súbory:* `app/Views/Public/Marketing/campaign3.php`
- [x] **Tretí obrázok (Third Image):**
  - Nastavený tretí obrázok na priehľadnú verziu hero assetu (`/assets/images/campaign/hero-3.png`).
  - *Súbory:* `app/Views/Public/Marketing/campaign3.php`
