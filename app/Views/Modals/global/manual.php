<?php

/**
 * View: Modals/global/manual
 * Feature User Manual & Quick Guide Modal
 *
 * Architectural Role:
 * Contextual feature documentation dialog displaying step-by-step guides for salon management features.
 *
 * Layout Mode:
 * Global modal partial.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string|null    $manual_topic          Active help topic key
 */
// Views/Modals/Client/manual.php

$manual_pages = [
    'index.php' => [
        'title' => 'Prehľad a štatistiky',
        'icon' => 'fas fa-chart-pie',
        'content' => '
    <p>Tento panel vám poskytuje komplexný prehľad o výkonnosti vášho podnikania za zvolené časové obdobie.</p>
    <ul>
        <li><strong>Dnešné rezervácie:</strong> Celkový počet unikátnych termínov naplánovaných na dnešný deň.</li>
        <li><strong>Očakávané tržby:</strong> Odhadované celkové príjmy zo zrealizovaných a nadchádzajúcich služieb (bez blokovaných alebo zrušených termínov).</li>
        <li><strong>Noví zákazníci:</strong> Počet unikátnych klientov, ktorí si vytvorili rezerváciu počas tohto obdobia.</li>
        <li><strong>Čakajúce rezervácie:</strong> Termíny, ktoré čakajú na vaše manuálne schválenie (ak je zapnuté schvaľovanie rezervácií).</li>
    </ul>
    <div class="alert alert-info mt-3" >
        <i class="fas fa-lightbulb me-2"></i> <strong>Tip:</strong> Pomocou prepínača dátumov v pravom hornom rohu môžete filtrovať údaje za posledných 7 dní, 30 dní alebo za aktuálny kalendárny mesiac.
    </div>
    <p class="mt-3 small text-muted">Grafy zobrazené nižšie vizuálne znázorňujú trendy rastu vášho podnikania a vyťaženosť kapacít v čase.</p>
'
    ],
    'reservations.php' => [
        'title' => 'Správa rezervácií a kalendára',
        'icon' => 'fas fa-calendar-check',
        'content' => '
    <p>Sekcia rezervácií vám umožňuje spravovať všetky prichádzajúce objednávky od klientov a mať prehľad o vašom harmonograme.</p>
    <ul>
        <li><strong>Interaktívny kalendár:</strong> Zobrazuje farebne odlíšené časové bloky pre rôzne služby a priradených zamestnancov.</li>
        <li><strong>Detaily rezervácie:</strong> Kliknutím na ktorýkoľvek naplánovaný termín v kalendári zobrazíte kontaktné údaje klienta, detaily služby a špeciálne poznámky.</li>
        <li><strong>Správa stavov:</strong> Jednoducho aktualizujte stav rezervácie na dokončenú, zrušenú alebo potvrdenú, aby ste udržali svoje záznamy presné.</li>
        <li><strong>Manuálne pridanie:</strong> Kliknutím na tlačidlo "Pridať termín" môžete manuálne vložiť rezervácie vytvorené telefonicky alebo osobne.</li>
        <li><strong>Blokovanie času:</strong> Potrebujete prestávku? Vytvorte si "Blokovaný termín", čím sa označíte ako nedostupný a zabránite klientom v rezervácii počas tohto času.</li>
    </ul>
'
    ],
    'book_manual.php' => [
        'title' => 'Manuálne vytvorenie rezervácie',
        'icon' => 'fas fa-plus-circle',
        'content' => '
    <p>Tento nástroj vám umožňuje manuálne naplánovať termíny, ktoré boli dohodnuté mimo online rezervačného systému (napr. telefonicky alebo osobne).</p>
    <ol>
        <li><strong>Výber služby:</strong> Vyberte konkrétnu službu z vašej ponuky, o ktorú má zákazník záujem.</li>
        <li><strong>Dátum a čas:</strong> Zvoľte dátum a dostupný časový úsek. Systém automaticky vypočíta trvanie na základe zvolenej služby.</li>
        <li><strong>Údaje o zákazníkovi:</strong> Zadajte meno a e-mailovú adresu zákazníka, aby mal istotu, že dostane automatické potvrdenie rezervácie a pripomienky.</li>
    </ol>
    <div class="alert alert-warning mt-3 small" >
        <i class="fas fa-exclamation-triangle me-2"></i> <strong>Upozornenie:</strong> Pri manuálnom zadávaní systém automaticky kontroluje časové kolízie (napr. prekrývajúce sa termíny). Ak dôjde ku kolízii, budete na ňu upozornení, no v prípade potreby ju môžete ignorovať a termín vytvoriť.
    </div>
'
    ],
    'settings.php' => [
        'title' => 'Nastavenia a konfigurácia',
        'icon' => 'fas fa-cog',
        'content' => '
    <p>Spravujte základné konfigurácie vašej platformy, ktoré sú rozdelené do nasledujúcich sekcií:</p>
    <div class="accordion accordion-flush" id="manualSettingsAccordion">
        <div class="accordion-item bg-transparent">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed px-0 bg-transparent fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#manSet1">
                    <i class="fas fa-tools me-2 text-primary"></i> Prevádzka a základy
                </button>
            </h2>
            <div id="manSet1" class="accordion-collapse collapse" data-bs-parent="#manualSettingsAccordion">
                <div class="accordion-body px-0 small">
                    <ul>
                        <li><strong>Služby:</strong> Nakonfigurujte názvy služieb, ceny a ich presné trvanie.</li>
                        <li><strong>Kategórie:</strong> Usporiadajte svoje služby do logických skupín (napr. Pánske strihy, Farbenie).</li>
                        <li><strong>Otváracie hodiny:</strong> Definujte štandardnú týždennú dostupnosť vašej prevádzky.</li>
                        <li><strong>Členovia tímu:</strong> Pridajte profily zamestnancov a priraďte im konkrétne služby, na ktoré majú kvalifikáciu.</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="accordion-item bg-transparent">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed px-0 bg-transparent fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#manSet2">
                    <i class="fas fa-desktop me-2 text-primary"></i> Webstránka a vzhľad
                </button>
            </h2>
            <div id="manSet2" class="accordion-collapse collapse" data-bs-parent="#manualSettingsAccordion">
                <div class="accordion-body px-0 small">
                    <ul>
                        <li><strong>Úvodná sekcia / O nás:</strong> Prispôsobte úvodný text a správy, ktoré zákazníci uvidia na domovskej stránke ako prvé.</li>
                        <li><strong>Dizajn a farby:</strong> Upravte prvky rozhrania a pozadia tak, aby ladili s identitou vašej značky.</li>
                        <li><strong>Galéria portfólia:</strong> Nahrajte kvalitné fotografie svojej práce, aby ste prilákali viac klientov.</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="accordion-item bg-transparent">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed px-0 bg-transparent fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#manSet3">
                    <i class="fas fa-credit-card me-2 text-primary"></i> Platby a notifikácie
                </button>
            </h2>
            <div id="manSet3" class="accordion-collapse collapse" data-bs-parent="#manualSettingsAccordion">
                <div class="accordion-body px-0 small">
                    <ul>
                        <li><strong>Spracovanie platieb:</strong> Integrujte systém Stripe na bezpečné prijímanie online platieb a záloh vopred.</li>
                        <li><strong>SMS notifikácie:</strong> Nastavte automatické SMS pripomienky, čím výrazne znížite počet nedostavených klientov.</li>
                        <li><strong>Pravidlá rezervácií:</strong> Stanovte pravidlá pre to, ako dlho vopred je možné termíny rezervovať alebo zrušiť.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
'
    ],
    'reviews.php' => [
        'title' => 'Hodnotenia a spätná väzba od zákazníkov',
        'icon' => 'fas fa-star',
        'content' => '
    <p>Spätná väzba od klientov je kľúčová pre zlepšovanie vašich služieb. Táto sekcia zobrazuje všetky recenzie, ktoré zákazníci odoslali po svojich termínoch.</p>
    <ul>
        <li><strong>Priemerné hodnotenie:</strong> Zhrnutie celkového hodnotenia vášho podnikania na základe spätnej väzby.</li>
        <li><strong>Moderovanie:</strong> Máte možnosť skryť recenzie, ktoré porušujú pravidlá komunity alebo obsahujú nevhodný obsah.</li>
        <li><strong>Propagácia:</strong> Kvalitné a pozitívne recenzie sa automaticky zvýrazňujú na vašej webstránke, čo buduje dôveru u nových klientov.</li>
    </ul>
'
    ],
];
