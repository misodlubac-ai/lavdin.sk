<?php

/**
 * View: Layout/components/tutorial_script
 * Interactive Onboarding Tour Script Loader
 *
 * Architectural Role:
 * Guided product walkthrough and feature onboarding tooltip driver script for first-time tenant admins.
 *
 * Layout Mode:
 * Layout component partial included in Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $is_admin              Whether user is a salon administrator
 */
$armor ??= "";

if (!defined('IN_LAVDIN')) {
    exit;
}
?>

<script <?= $armor; ?>>
<?php ob_start(); ?>
    (function() {
        const _lavdin_init = function() {
            const tutorialsMap = {
                <?php if (($is_tenant_page ?? false) && ($is_admin_on_own_page ?? false)):
                    ?> 'index': [{
                    title: 'Live Editor',
                    content: 'Vitajte na vašej verejnej stránke! Tu vidíte to isté, čo vaši zákazníci, ale navyše máte možnosť stránku priamo upravovať.',
                    placement: 'center',
                    interactive: false
                }, {
                    element: '.admin-live-editor',
                    title: 'Hlavný panel úprav',
                    content: 'Tento panel dole slúži na rýchle zmeny, ako je úprava pozadia, zmena témy alebo prechod do plných nastavení.',
                    placement: 'top',
                    interactive: false,
                    optional: true
                }],
                <?php else: ?> 'index': [{
                        title: 'Vitajte v systéme Lavdin!',
                        content: 'Tento sprievodca vás prevedie celým rozhraním krok po kroku. Nebojte sa, kedykoľvek ho môžete zastaviť.',
                        placement: 'center',
                        interactive: false
                    }, {
                        element: '.dash-page-hero',
                        title: 'Hlavný panel',
                        content: 'Tu nájdete rýchly prehľad o vašom podnikaní — nové rezervácie, tržby, zákazníci a upozornenia.',
                        placement: 'bottom',
                        interactive: false,
                        optional: true
                    },
                    {
                        element: '.onboarding-progress-container',
                        title: 'Rýchle nastavenie',
                        content: 'Tu vidíte svoj pokrok. Pre kompletné nastavenie prevádzky kliknite na tlačidlo Pokračovať.',
                        placement: 'bottom',
                        interactive: false,
                        optional: true
                    }
                ],
                <?php endif; ?> 'fast_setup': [{
                        element: '#fsStep1',
                        title: '1. Profil prevádzky',
                        content: 'V tomto kroku vyplníte základné informácie o vašej prevádzke. Po vyplnení kliknite na tlačidlo <strong> Pokračovať < /strong> dole.',
                        placement: 'right',
                        interactive: false,
                        optional: true
                    },
                    {
                        element: '#fsStep2',
                        title: '2. Lokalita a obsah',
                        content: 'Kde vás zákazníci nájdu? Nastavte tiež, či chcete zobraziť galériu a iné doplnky. Potom kliknite na <strong> Pokračovať </strong>.',
                        placement: 'right',
                        interactive: false,
                        optional: true
                    },
                    {
                        element: '#fsStep3',
                        title: '3. Otváracie hodiny',
                        content: 'Kedy ste pre zákazníkov k dispozícii? Nastavte si otváracie časy a pauzy.',
                        placement: 'right',
                        interactive: false,
                        optional: true
                    },
                    {
                        element: '#fsStep4',
                        title: '4. Vaše služby',
                        content: 'Pridajte služby, ktoré ponúkate, ich cenu a trvanie.',
                        placement: 'right',
                        interactive: false,
                        optional: true
                    },
                    {
                        element: '#fsStep5',
                        title: '5. Váš tím',
                        content: 'Pridajte zamestnancov, ktorí budú tieto služby vykonávať.',
                        placement: 'right',
                        interactive: false,
                        optional: true
                    },
                    {
                        element: '#fsStep6',
                        title: '6. Výber témy a nastavenia',
                        content: 'Vyberte si tému stránky a nastavte pravidlá rezervácií. Nakoniec kliknite na <strong>Dokončiť nastavenie </strong>.',
                        placement: 'right',
                        interactive: false,
                        optional: true
                    },
                    {
                        element: '#fsComplete',
                        title: 'Výborne!',
                        content: 'Rýchle nastavenie je hotové. Vaša stránka je pripravená a môžete prijímať rezervácie.',
                        placement: 'center',
                        interactive: false,
                        optional: true
                    }
                ],
                'reservations': [{
                        title: 'Správa Rezervácií',
                        content: 'Tu spravujete všetky prichádzajúce rezervácie od zákazníkov. Vidíte ich stav, dátum aj službu.',
                        placement: 'center',
                        interactive: false
                    },
                    {
                        element: '.res-stats-grid',
                        title: 'Štatistiky rezervácií',
                        content: 'Tieto karty zobrazujú počty podľa stavu — čakajúce, potvrdené, zaplatené a zrušené. Kliknite na kartu pre rýchle filtrovanie.',
                        placement: 'bottom',
                        interactive: false,
                        optional: true
                    },
                    {
                        element: '.res-pills',
                        title: 'Rýchle filtre',
                        content: 'Kliknutím sem rýchlo vyfiltrujete len určitý typ rezervácií, napríklad len čakajúce alebo potvrdené.',
                        placement: 'bottom',
                        interactive: false,
                        optional: true
                    },
                    {
                        element: '.res-filters',
                        title: 'Rozšírené vyhľadávanie',
                        content: 'Hľadajte konkrétneho zákazníka podľa mena, emailu alebo filtrujte podľa dátumov.',
                        placement: 'bottom',
                        interactive: false,
                        optional: true
                    },
                    {
                        element: 'a[href*="book_manual"]',
                        title: 'Manuálna rezervácia',
                        content: 'Ak vám zákazník zavolal alebo prišiel osobne, tu ho môžete pridať manuálne bez online objednávky.',
                        placement: 'bottom',
                        interactive: false,
                        optional: true
                    },
                    {
                        title: 'Poďme do nastavení',
                        content: 'Teraz sa pozrieme na plné Nastavenia prevádzky. V menu (pod položkou <strong>Moja Prevádzka</strong>) kliknite na <strong> Prehľad </strong>.',
                        placement: 'center',
                        interactive: false
                    }
                ],
                'settings': [{
                        title: 'Centrum Nastavení',
                        content: 'Toto je srdce vášho účtu. Odtiaľto ovládate takmer všetko — od profilu cez služby až po dizajn vašej stránky.',
                        placement: 'center',
                        interactive: false
                    },
                    {
                        element: '.settings-nav',
                        title: 'Navigácia nastavení',
                        content: 'Nastavenia sú rozdelené do kategórií — <strong>Prevádzka</strong> (služby, hodiny, tím), <strong>Vzhľad stránky </strong> (dizajn, hero, galéria) a <strong>Systém</strong> (platby,notifikácie).',
                        placement: 'right',
                        interactive: false,
                        optional: true
                    },
                    {
                        element: '.settings-tab-strip',
                        title: 'Mobilná navigácia',
                        content: 'Na mobile máte nastavenia rozdelené do posuvnej lišty hore. Ťahajte prstom doľava alebo doprava.',
                        placement: 'bottom',
                        interactive: false,
                        optional: true
                    },
                    {
                        element: '#mainSaveBar',
                        title: 'Uloženie zmien',
                        content: 'Po úprave nastavení kliknite na <strong>Uložiť</strong>. Zmeny sa ihneď prejavia na vašej verejnej stránke.',
                        placement: 'top',
                        interactive: false,
                        optional: true
                    },
                    {
                        title: 'Úprava vašej stránky',
                        content: 'Posledný krok! V menu kliknite na tlačidlo <strong>Zobraziť moju stránku</strong> pre úpravu vašej verejnej stránky.',
                        placement: 'center',
                        interactive: false,
                        is_final: true
                    }
                ],
                'reviews': [{
                    title: 'Recenzie zákazníkov',
                    content: 'Tu nájdete všetky hodnotenia od zákazníkov. Môžete na ne odpovedať a budovať si reputáciu.',
                    placement: 'center',
                    interactive: false
                }],
                'chat': [{
                    title: 'Chat so zákazníkmi',
                    content: 'V tejto sekcii komunikujete priamo so zákazníkmi v reálnom čase.',
                    placement: 'center',
                    interactive: false
                }],
                'book_manual': [{
                    title: 'Manuálna rezervácia',
                    content: 'Tu môžete vytvoriť rezerváciu manuálne — napríklad keď vám zákazník zavolal alebo prišiel osobne.',
                    placement: 'center',
                    interactive: false
                }]
            };

            tutorialsMap['onboarding'] = tutorialsMap['fast_setup'];

            const initLavdinTutorial = function() {
                if (!window._lavdinTutorial && typeof LavdinTutorial !== 'undefined') {
                    window._lavdinTutorial = new LavdinTutorial(tutorialsMap);
                }
            };

            const syncTutorialToWizard = function() {
                if (window._lavdinTutorial && window._lavdinTutorial.isActive) {
                    const activeCard = document.querySelector('.fs-step-card.active');
                    if (activeCard) {
                        const stepId = activeCard.id;
                        const match = stepId.match(/fsStep(\d+)/);
                        if (match) {
                            const stepNum = parseInt(match[1]); // 1 to 6
                            const tutorialIndex = stepNum - 1; // 0 to 5
                            if (window._lavdinTutorial.currentStepIndex !== tutorialIndex) {
                                window._lavdinTutorial.currentStepIndex = tutorialIndex;
                                window._lavdinTutorial.showStep(tutorialIndex);
                            }
                        } else if (stepId === 'fsComplete') {
                            if (window._lavdinTutorial.currentStepIndex !== 6) {
                                window._lavdinTutorial.currentStepIndex = 6;
                                window._lavdinTutorial.showStep(6);
                            }
                        }
                    }
                }
            };

            const setupFastSetupSync = function() {
                if (window._fsTutorialObserverInstalled) return;
                window._fsTutorialObserverInstalled = true;

                if (window.location.pathname.includes('/admin/onboarding') || window.location.pathname
                    .includes('/admin/fast_setup')) {
                    if (!document.getElementById('fs-tutorial-styles')) {
                        const style = document.createElement('style');
                        style.id = 'fs-tutorial-styles';
                        style.innerHTML =
                            '.tutorial-popover .tutorial-btn-next, .tutorial-popover .tutorial-btn-prev { display: none !important; }';
                        document.head.appendChild(style);
                    }

                    const observer = new MutationObserver((mutations) => {
                        mutations.forEach((mutation) => {
                            if (mutation.attributeName === 'class' && mutation.target
                                .classList.contains('active')) {
                                syncTutorialToWizard();
                            }
                        });
                    });
                    document.querySelectorAll('.fs-step-card, #fsComplete').forEach(el => observer.observe(
                        el, {
                            attributes: true
                        }));

                    // Also trigger an initial sync to ensure we're looking at the right step
                    setTimeout(syncTutorialToWizard, 100);
                }
            };

            initLavdinTutorial();
            setupFastSetupSync();

            window.startLavdinTutorial = function() {
                initLavdinTutorial();
                if (window._lavdinTutorial) {
                    window._lavdinTutorial.isActive = false;
                    window._lavdinTutorial.start();

                    if (window.location.pathname.includes('/admin/onboarding') || window.location.pathname
                        .includes('/admin/fast_setup')) {
                        syncTutorialToWizard();
                    }
                } else {
                    console.warn("LavdinTutorial class is not loaded yet. Skipping.");
                }
            };

            <?php
                        if (isset($_SESSION['start_tutorial'])): ?>
            setTimeout(function() {
                if (!document.getElementById('tutorialPopup')) {
                    window.startLavdinTutorial();
                }
            }, 1000);
            <?php unset($_SESSION['start_tutorial']);
                        endif; ?>

            if (!window._lavdinTutorialClickListenerAdded) {
                window._lavdinTutorialClickListenerAdded = true;
                document.addEventListener('click', function(e) {
                    const btn = e.target.closest(
                        '#restartTutorialBtn, #restartTutorialBtnTwo, #startLavdinTutorialBtn');
                    if (btn) {
                        e.preventDefault();
                        localStorage.removeItem('lavdin_tutorial_active');
                        localStorage.removeItem('lavdin_tutorial_step');
                        localStorage.removeItem('lavdin_tutorial_name');
                        window.startLavdinTutorial();
                    }
                });
            }
        };
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', _lavdin_init);
        else _lavdin_init();
    })();
<?= \AssetBuilder::minifyJs(ob_get_clean()); ?>
</script>