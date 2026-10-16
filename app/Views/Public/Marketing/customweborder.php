<?php

/**
 * View: Public/Marketing/customweborder
 * Custom Website Order Inquiry Page
 *
 * Architectural Role:
 * Inquiry and brief submission form for salons purchasing custom web design and domain branding services.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MarketingController::customWebOrder() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
    <div class="lw intro">
        <div>
            <p class="eyebrow">VYBERTE SI SVOJ NOVÝ WEB</p>
            <h1 id="title">Váš ďalší web.<br>
                <span>Už pripravený.</span>
            </h1>
            <p class="lead">Dizajn, ktorý vám sadne. Prezrite si hotové ukážky<br class="desktop"> a vyberte tú,
                ktorú premeníme na váš web.</p>
        </div>
        <aside class="price"><span>Každý dostupný dizajn</span><strong>149<span>€</span></strong>
            <p>Jeden dizajn. Jeden zákazník.</p>
        </aside>
    </div>
    <div class="promise"><span class="promise-icon">✓</span>
        <p><strong>Váš web zostane jedinečný.</strong> Po predaji a integrácii dizajn vyradíme z ponuky.
            Ďalšiemu zákazníkovi ho už neponúkneme.</p>
    </div>
    <div class="toolbar">
        <div class="filters" role="group" aria-label="Filtrovať ukážky"></div><span class="count"
            aria-live="polite"></span>
    </div>
    <div class="carousel" aria-label="Dostupné webové dizajny">
        <div class="track" tabindex="0" aria-label="Ukážky webov; posúvajte šípkami alebo potiahnutím"></div>
    </div>
    <div class="bottom">
        <p>Kliknutím na ukážku otvoríte celý web. <span>Preskúmajte ho aj na mobile.</span></p>
        <div class="navigation"><button class="prev" aria-label="Predchádzajúce ukážky">←</button><span class="position"
                aria-live="polite"></span><button class="next" aria-label="Ďalšie ukážky">→</button></div>
    </div>
    <section class="lw request-section" id="navrh-na-mieru" aria-labelledby="request-title">
        <div class="request-intro">
            <p class="eyebrow">NENAŠLI STE TEN PRAVÝ WEB?</p>
            <h2 id="request-title">Začnime vašou<br><span>predstavou.</span>
            </h2>
            <p>
                Napíšte nám, čo potrebujete. Pripravíme návrh pre vaše podnikanie, prispôsobíme ho vašim obrázkom a
                textom a spoločne doladíme detaily.</p>
            <ol>
                <li><span>01</span> Poviete nám, čo sa vám páči.</li>
                <li><span>02</span> Prispôsobíme dizajn vášmu obsahu.</li>
                <li><span>03</span> Doladíme detaily a dohodneme integráciu.</li>
            </ol><small>Rozsah a cenu návrhu si potvrdíme podľa zadania.</small>
        </div>
        <form class="request-form" id="design-request">
            <div class="request-fields"><label>Vaše meno<input name="name" autocomplete="name" required
                        placeholder="Meno a priezvisko" maxlength="120"></label><label>E-mail<input name="email"
                        type="email" autocomplete="email" required placeholder="vas@email.sk"
                        maxlength="200"></label><label class="wide">Čomu sa venujete?<input name="business" required
                        placeholder="Napr. masážne štúdio, autoservis, remeselné služby…"
                        maxlength="250"></label><label>Aký
                    štýl sa vám páči?<select name="style">
                        <option>Nechám si poradiť</option>Čistý a minimalistický</option>Elegantný a prémiový
                        </option>Moderný a výrazný</option>Jemný a prirodzený</option>
                    </select></label><label>Máte texty a fotografie?<select name="content">
                        <option>Áno, mám oboje</option>Mám len fotografie</option>Mám len texty</option>Potrebujem
                        pomôcť s obsahom</option>
                    </select></label><label class="wide">Čo má váš web obsahovať?<textarea name="needs" required
                        rows="4" placeholder="Vaše služby, galériu, cenník, rezervácie… Čo je pre vás dôležité?"
                        maxlength="4000"></textarea></label><label class="wide">Inšpirácia a podklady
                    <span>(nepovinné)</span><textarea name="references" rows="2"
                        placeholder="Odkazy na weby, ktoré sa vám páčia, alebo na vaše fotografie a texty."
                        maxlength="3000"></textarea></label></div><button class="request-submit" type="submit">Pripraviť
                žiadosť o návrh ↗</button>
            <p class="request-note">Najprv vám ukážeme zhrnutie. Potom ho môžete skopírovať alebo poslať na náš
                kontakt.</p>
            <div class="request-result" hidden>
                <h3>Vaša žiadosť je pripravená.</h3><label>Zhrnutie zadania<textarea id="request-summary" rows="9"
                        readonly></textarea></label>
                <div class="dialog-actions"><button type="button" id="request-copy">Skopírovať žiadosť</button><a
                        id="request-contact" hidden>Poslať žiadosť ↗</a></div>
                <p id="request-status" role="status">Žiadosť zatiaľ nebola odoslaná.</p>
            </div>
        </form>
    </section>

    <dialog id="interest">
        <form method="dialog"><button class="close" aria-label="Zavrieť">×</button></form>
        <p class="eyebrow">VÁŠ VÝBER</p>
        <h2></h2>
        <p class="chosen-price">149 €</p>
        <p>Pošlite nám názov vybraného dizajnu. Potvrdíme dostupnosť a dohodneme integráciu.</p>
        <label>Text vášho dopytu<textarea id="message" rows="4" readonly></textarea></label>
        <div class="dialog-actions">
            <button id="copy">Skopírovať dopyt</button><a id="contact" hidden>Poslať dopyt ↗</a>
        </div>
        <p id="copy-status" role="status">

        </p>
    </dialog>