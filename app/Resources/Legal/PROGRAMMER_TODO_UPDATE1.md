# Lavdin – Update 1 / čo musí dorobiť programátor

Tento dokument dopĺňa bezpečné statické úpravy Update 1. Body nižšie **nie sú v tomto balíku implementované**, pretože vyžadujú databázu, migráciu, nové okno/modal, nové API workflow alebo integračný test. Zámerne nie je pridaný „polovičný“ kód, ktorý by vytváral neúplné právne dôkazy.

## 1. Evidencia akceptácie právnych dokumentov – DB

### Čo treba evidovať
Pre každú aktívnu akceptáciu minimálne:
- `user_id` a podľa kontextu `company_id`,
- identifikátor dokumentu: `platform`, `business`, `dpa`, `community`,
- presná verzia dokumentu alebo stabilný hash zdrojového/renderovaného dokumentu,
- `accepted_at`,
- `context`, napr. `customer_registration`, `business_registration`, `business_account_activation`, `employee_first_login`, `first_community_action`,
- odporúčané auditné údaje: IP/user-agent, ak sú právne a technicky odôvodnené.

### Dôležité pravidlá
- starý acceptance záznam sa pri novej verzii neprepisuje,
- administratívny import/verejný profil firmy nie je akceptácia,
- Privacy sa neukladá ako „GDPR súhlas“, pretože ide o informačný dokument,
- cookie consent a newsletter consent patria do samostatných mechanizmov.

### Kam prepojiť
- `app/Controllers/ApiAuthController.php`
  - zákazník: po úspešnom vytvorení účtu -> `platform`, context `customer_registration`,
  - firma: po úspešnej aktívnej registrácii -> `platform` + `business` + `dpa`, context `business_registration`.
- `app/Controllers/AuthAuthController.php` + `app/Views/Auth/google_setup.php`
  - Google zákazník: rovnaké `platform`, context `customer_registration`; Update 1 už doplnil checkbox aj serverovú kontrolu, chýba iba verzovaná DB evidencia.
- budúci claim/activation flow existujúceho firemného profilu -> rovnaké tri dokumenty, context `business_account_activation`.
- first-login pracovníka -> iba `platform`, ak aktuálna verzia ešte nebola používateľom prijatá; Privacy iba zobraziť.

### Zdroj verzie dokumentu
Použiť iba whitelist v:
- `app/Resources/Legal/documents.php`
- schválené DOCX: `app/Resources/Legal/source/`
- webová 1:1 verzia: `app/Resources/Legal/rendered/`

Nečítať názov/verziu z requestu od používateľa.

---

## 2. First-use Pravidlá komunity – DB + nový modal

### Kde sa musí gate použiť
Pred prvou z týchto akcií:
- recenzia,
- nová téma fóra,
- odpoveď/komentár vo fóre,
- používateľská chat správa.

Backend miesta už obsahujú TODO komentár:
- `app/Controllers/ApiForumController.php`
- `app/Controllers/PublicForumController.php` (legacy/non-JS POST fallback)
- `app/Controllers/ApiReviewController.php`
- `app/Controllers/ApiMessageController.php`

### Správanie
1. používateľ musí byť prihlásený,
2. backend overí, či prijal aktuálnu verziu `community`,
3. ak nie, obsah sa **nesmie vytvoriť**,
4. API vráti jednoznačný stav, napr. `community_acceptance_required`,
5. frontend otvorí jeden nenápadný modal,
6. modal obsahuje povinné prijatie Pravidiel komunity; Platform Terms sa aktívne prijímajú iba vtedy, ak používateľ ešte neprijal aktuálnu verziu, inak stačí odkaz; Privacy je iba informačný odkaz,
7. po uložení acceptance sa pôvodná akcia bezpečne zopakuje alebo používateľ pokračuje ručne.

### Čo ukladať
- user_id,
- document=`community`,
- version/hash,
- accepted_at,
- context=`first_community_action`,
- voliteľne auditný typ pôvodnej akcie (`review`, `forum_topic`, `forum_reply`, `chat_message`).

Nesmie sa automaticky označiť ako prijaté iba preto, že používateľ klikol „odoslať“ bez zobrazeného modalu.

---

## 3. Podmienky rezervácie – DB prepojenie

Update 1 odstránil nesprávny generický checkbox „obchodné podmienky + privacy“ a pred finálnym CTA zobrazuje Podmienky rezervácie + informačný Privacy odkaz.

### Dorobiť pri úspešnom vytvorení rezervácie
V `app/Models/BookingOrderTrait.php`, v tom istom úspešnom booking/DB workflow, uložiť:
- `order_id` / booking ID,
- `company_id`,
- `user_id` alebo guest context,
- dokument `reservations`,
- presnú verziu/hash,
- čas finálneho úkonu,
- režim potvrdenia: manuálna žiadosť/pending vs automaticky confirmed,
- ak sa používa osobitný právny informačný blok, jeho verziu.

### Dôležité
- záznam sa nesmie vytvoriť, ak booking zlyhal,
- historická rezervácia musí vedieť spätne preukázať, čo bolo pri vytvorení zobrazené,
- nepripájať sem nový Platform Terms checkbox pri každej rezervácii,
- Privacy nie je súhlas.

Rozhodnúť s DB programátorom, či to bude samostatná tabuľka (odporúčané kvôli histórii) alebo verzované polia na `orders`. Update 1 to zámerne neurčuje migráciou.

---

## 4. DSA / „Nahlásiť obsah“ – nový formulár + API + DB

Update 1 nepridal nefunkčné tlačidlá smerujúce na neexistujúci endpoint. V kóde sú TODO komentáre na miestach, kam sa majú napojiť po vytvorení workflow.

### Verejná stránka
Vytvoriť napr.:
- GET `/nahlasit-obsah` – dostupné aj bez prihlásenia,
- POST/API endpoint na uloženie reportu.

### Minimálne polia
- typ cieľa: review/forum topic/forum post/company profile/user profile/chat message/general,
- `target_id`,
- URL alebo dostatočný kontext,
- kategória dôvodu,
- podrobné vysvetlenie,
- meno/názov oznamovateľa podľa použiteľných právnych podmienok,
- e-mail pre potvrdenie/rozhodnutie podľa použiteľných právnych podmienok,
- potvrdenie dobrej viery,
- report ID/kód,
- created_at,
- stav (`received`, `reviewing`, `resolved`, `rejected` alebo finálny dohodnutý enum).

### Kde pridať nenápadné menu „⋯ → Nahlásiť“
- recenzie (`app/Views/Layout/tenant/elegant/reviews.php`, `app/Views/Layout/tenant/compact/reviews.php` + dynamické loadery),
- témy/príspevky/odpovede fóra (`app/Views/Public/Forum/topic.php`),
- relevantný verejný obsah profilov (`app/Views/Layout/tenant/elegant/elegant.php`, `app/Views/Layout/tenant/compact/compact.php`, `app/Views/Public/Miscellaneous/profile.php`),
- používateľské chat správy (`assets/js/modules/lavdin_chat_engine.js`).

Poznámka priamo pri chat rendri je v:
- `assets/js/modules/lavdin_chat_engine.js`

Pri chate:
- nahlasovať len používateľskú správu, nie systémovú/transakčnú notifikáciu,
- pri nahlásení prijatej správy overiť, že oznamovateľ je skutočný účastník/príjemca správy,
- report nesmie správu automaticky zmazať alebo skryť.

---

## 5. Moderácia po reporte – admin workflow

Nevytvárať automatické AI filtre iba kvôli právnym dokumentom.

Admin rozhodnutie má vedieť evidovať minimálne:
- `moderation_action`,
- content/account ID,
- `reason_code`,
- skutkové okolnosti,
- zdroj podnetu,
- porušené pravidlo/právny základ,
- `automation_used` (aktuálne pri manuálnom rozhodnutí false),
- rozsah/trvanie opatrenia,
- `notice_sent_at`.

Pri odstránení/skrytí/obmedzení z dôvodu nezákonnosti alebo porušenia pravidiel pripraviť reason notice používateľovi, ak sa neuplatní zákonná výnimka.

---

## 6. Chat – dátový model pred retention/export/delete

Pred zásahom do DB chatu treba rozlíšiť aspoň kontext:
- `business_customer`,
- `user_to_user`,
- `user_to_lavdin`,
- `moderation_security`/legal hold podľa finálneho modelu.

Prepojiť s existujúcim chatom:
- controller `app/Controllers/ApiMessageController.php`,
- service/model aktuálne pracujúci s `users_chat`,
- UI `app/Views/User/chat.php`, `app/Views/Admin/chat.php`,
- renderer `assets/js/modules/lavdin_chat_engine.js`.

Nerobiť slepý delete celej konverzácie iba podľa company/user ID bez klasifikácie právneho kontextu.

---

## 7. Recenzie

Aktuálne backend už vyžaduje prihlásenie.

Dorobiť neskôr:
- first-use Community Rules gate,
- report menu po vytvorení DSA workflow,
- moderáciu s uloženým dôvodom.

**Teraz neimplementovať:**
- povinnú Lavdin rezerváciu pre každú recenziu,
- badge „Overená rezervácia“, kým neexistuje reálne a spoľahlivo overená technická väzba,
- automatické mazanie negatívnej recenzie po nahlásení firmou.

---

## 8. Fórum

Update 1 už server-side vypol anonymné vytváranie tém/príspevkov a UI neprihlásenému používateľovi ponúka login namiesto guest reply formulára.

Dorobiť:
- first-use Community Rules acceptance,
- report menu pre konkrétny topic/post,
- admin moderation workflow.

Pri reteste vyskúšať aj priamy POST bez session – musí skončiť bezpečným auth flow/401/403 a nesmie vytvoriť obsah.

---

## 9. Cookie nastavenia

Update 1 upravil iba existujúce UI:
- `Odmietnuť nepovinné`,
- `Nastaviť podľa seba`,
- `Prijať všetko`,
- kategórie nevyhnutné / analytické / marketingové,
- odkaz `Viac o cookies`,
- footer `Nastavenie cookies` znovu otvorí existujúci panel.

### Overiť pred ďalšou zmenou
V podkladoch je konflikt:
- právne/implementačné pravidlá hovoria približne 6 mesiacov,
- QA2 technický príklad uvádza 31536000 sekúnd / 365 dní.

Preto Update 1 **nemení existujúcich 365 dní** a priamo v `assets/js/modules/cookies.js` je TODO komentár. Pred produkciou zjednotiť jednu záväznú hodnotu a podľa nej upraviť cookie Max-Age/expiry.

Navyše integračne otestovať Google Consent Mode + GTM poradie podľa existujúceho QA2 checklistu; Update 1 nezavádza druhý paralelný tracking zdroj.

---

## 10. Platené plány / Stripe

Update 1 pridal iba bezpečný odkaz na Obchodné podmienky pri výbere plánov. Ceny ani Stripe workflow nemenil.

Pred reálnym Stripe checkoutom programátor musí overiť/zabezpečiť:
- názov vybraného plánu/služby,
- presnú cenu,
- fakturačné obdobie,
- hlavné limity/funkcie,
- automatické obnovenie, ak sa uplatňuje,
- odkaz na Obchodné podmienky,
- jednoznačné CTA s povinnosťou zaplatiť.

Nevytvárať samostatný checkbox „Súhlasím so Stripe“.

---

## 11. Firemný profil – aktivácia/prevzatie

Ak existuje alebo pribudne flow, kde firma preberá/importovaný verejný profil:
- pred plným prístupom vyžiadať rovnakú kombinovanú akceptáciu `platform + business + DPA`,
- context `business_account_activation`,
- samotné vytvorenie/import profilu Lavdinom nesmie vytvoriť acceptance record.

Treba dohľadať konkrétny claim/activation endpoint podľa produkčného workflow a napojiť ho na rovnakú centrálnu acceptance službu ako registráciu; neimplementovať druhý odlišný mechanizmus.

---

## 12. Pracovník / zamestnanec – first login

Ak firma vytvorí iba interný employee záznam bez loginu, nič sa cez Lavdin neakceptuje.

Ak pracovník dostane vlastný účet:
- zamestnávateľ nesmie prijať Platform Terms v jeho mene,
- pred prvým plným použitím účtu pracovník prijme aktuálne Platform Terms,
- Privacy je len informačný odkaz,
- DPA pracovník neprijíma,
- Community Rules až pri prvej komunitnej akcii,
- ak používateľ už aktuálne Platform Terms prijal v inom kontexte, neopakovať ich iba kvôli firemnej role.

Toto vyžaduje DB stav/acceptance lookup + nové first-login UI, preto nie je v Update 1 implementované.

---

## 13. Kontakt / ARS

Právne centrum už zobrazuje `info@lavdin.sk` ako priamy ľudský kontakt.

Samostatný workflow žiadosti o nápravu/ARS pri spotrebiteľskom spore priamo s Lavdinom vyžaduje návrh formulára, evidenciu stavu a odpovede. Update 1 ho nevytvára bez dohodnutého DB/API návrhu.

---

## Definition of Done po programátorských zásahoch

1. pri každej akceptácii sa dá spätne určiť používateľ/firma, dokument, verzia/hash, čas a kontext,
2. staré acceptance záznamy zostávajú zachované,
3. neprihlásený používateľ nevytvorí review/forum/chat obsah priamym API requestom,
4. prvá komunitná akcia bez acceptance nevytvorí obsah,
5. ďalšie komunitné akcie po acceptance neotvárajú modal znovu pre tú istú verziu,
6. booking ukladá verziu Podmienok rezervácie iba pri úspešnom finálnom úkone,
7. report vytvorí report record, ale automaticky nemaže obsah,
8. chat report možno priradiť ku konkrétnej správe a účastníkovi,
9. Privacy nie je nikde povinný „GDPR súhlas“,
10. cookie banner aj footer panel fungujú na www/panel/subdoménach podľa finálne zvolenej cookie retencie,
11. platený checkout ukazuje cenu/obdobie/obnovenie a zmluvné podmienky pred záväzným CTA,
12. všetky zmenené PHP/JS súbory prejdú syntax kontrolou a integračnými retestami.
---

## 14. Nasadenie – JavaScript bundle cache (kritické)

`app/Core/Classes/JsLoader.php` v produkcii používa názov bundle odvodený od zoznamu skriptov a `APP_VERSION`, nie od obsahu zmenených modulov. V baseline už existujú produkčné bundle súbory pre aktuálnu verziu.

Preto pri nasadení Update 1:
- **nemeňte `APP_VERSION` iba kvôli tomuto patchu bez kontroly migrácií**, pretože `MigrationRunner` používa zmenu `APP_VERSION` aj ako trigger migrácií,
- po nasadení vymažte/regenerujte príslušný JS bundle cache v `assets/js/cache/` (najbezpečnejšie riadeným deployment cache-clear mechanizmom),
- následne overte, že prehliadač skutočne načítal nové verzie `registration_wizard.js`, `booking_v2.js`, `cookies.js`, `lavdin_reviews.js`, `lavdin_chat_engine.js`, `theme_elegant.js` a `theme_compact.js`.

Update 1 zámerne nepribaľuje staré generované bundle súbory ani nemení `APP_VERSION`, aby nespustil databázové migrácie bez kontroly.

---

## 15. Nálezy zámerne presunuté do Update 2 (bug audit)

Tieto body sa počas Update 1 ukázali pri kontrole integračných ciest, ale **nie sú v tomto balíku opravované**, aby sa nemiešala kategória právnej integrácie s bugfix balíkom:

- `/google-verification`: aktuálna route v `app/Core/routes.php` odkazuje na inú cestu view než fyzicky existujúci `app/Views/Public/Marketing/google_verification.php`. Update 1 upravil iba právny odkaz v existujúcom view; samotný route bug preniesť do Update 2.
- `PublicForumController` legacy/non-JS POST fallback: formuláre obsahujú CSRF token, ale v samotnom controllery nie je na prvý pohľad lokálne volanie overenia tokenu. Pred patchom v Update 2 overiť, či ho nevynucuje globálna vrstva/middleware; ak nie, opraviť ako samostatný bezpečnostný bug.

Nerobiť tieto opravy „popri“ nasadení Update 1 bez samostatného overenia.

