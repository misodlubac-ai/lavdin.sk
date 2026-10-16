<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Landing Page & Marketing Content Service
 *
 * @package   App\Services
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\Frontend\HomeController (renders landing page hero, feature grids, product offerings)
 *   - App\Controllers\Frontend\CampaignController (renders dedicated B2B campaign pages /kampan-1, /kampan-2, /kampan-3)
 * - Downstream Dependencies:
 *   - None (static declarative configuration arrays)
 * - Database Tables:
 *   - None directly accessed (in-code curated marketing copy)
 */

namespace App\Services;

/**
 * Service providing structured marketing copy, decoupled product offerings, feature benefits, and FAQs.
 *
 * Feeds presentation templates with marketing data for consumer landing pages and merchant acquisition campaigns.
 */
class MarketingService
{
    /**
     * Retrieves primary marketing features with icons, headlines, descriptions, and uplift statistics.
     *
     * @return array<int, array{icon: string, title: string, desc: string, stat: string, stat_label: string}>
     */
    public static function getFeatures(): array
    {
        return [
            [
                'icon' => 'fas fa-calendar-check text-primary',
                'title' => 'Online Rezervácie 24/7',
                'desc' => 'Dovoľte zákazníkom rezervovať si termín kedykoľvek a odkiaľkoľvek bez zbytočných telefonátov.',
                'stat' => '+40%',
                'stat_label' => 'viac rezervácií'
            ],
            [
                'icon' => 'fas fa-bell text-warning',
                'title' => 'SMS a E-mail Pripomienky',
                'desc' => 'Automatické pripomienky znížia počet nedostavení sa na termín na minimum.',
                'stat' => '-80%',
                'stat_label' => 'menej výpadkov'
            ],
            [
                'icon' => 'fas fa-chart-pie text-success',
                'title' => 'Pokročilé Štatistiky',
                'desc' => 'Sledujte svoje tržby, najobľúbenejšie služby a výkonnosť vašich zamestnancov.',
                'stat' => '100%',
                'stat_label' => 'prehľad nad biznisom'
            ]
        ];
    }

    /**
     * Get decoupled modular products offered by Lavdin.
     * Each product can be activated independently.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getDecoupledProducts(): array
    {
        return [
            [
                'id' => 'catalog_listing',
                'name' => 'Profil v Katalógu',
                'title' => 'Nech vás zákazníci nájdu',
                'badge' => 'Zadarmo navždy',
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'icon' => 'fas fa-store text-primary',
                'url_pattern' => 'lavdin.sk/podnik/{slug}',
                'url_example' => 'https://lavdin.sk/podnik/vas-podnik',
                'desc' => 'Pridajte sa do vyhľadávača a predstavte svoju firmu cez profesionálny profil. Ukážte služby, fotografie a kontakty ľuďom, ktorí hľadajú práve vašu ponuku.',
                'features' => [
                    'Zaradenie do mestského a kategóriového vyhľadávania',
                    'Kompletný cenník služieb a otváracie hodiny',
                    'Overené zákaznícke hodnotenia a recenzie',
                    'Prepojenie na telefón, mapu a sociálne siete',
                    'Optimalizácia pre vyhľadávače (Google SEO)'
                ],
                'cta_text' => 'Pridať firmu zadarmo',
                'cta_url' => '/register?type=company&product=catalog',
                'cta2_text' => 'Pozrieť vyhľadávač',
                'cta2_url' => '/kampan-1',
            ],
            [
                'id' => 'booking',
                'name' => 'Online Rezervačný Systém',
                'title' => 'Majte termíny pod kontrolou',
                'badge' => 'Najobľúbenejšie',
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'icon' => 'fas fa-calendar-check text-success',
                'url_pattern' => 'lavdin.sk/book/{slug}',
                'url_example' => 'https://lavdin.sk/book/vas-podnik',
                'desc' => 'Umožnite zákazníkom rezervovať si termín online. Rezervácie, kalendár a správa zákazníkov vám pomôžu udržať prehľad a venovať viac času svojej práci.',
                'features' => [
                    'Samostatná rezervačná linka lavdin.sk/book/{slug}',
                    'Vložiteľný iframe rezervačný widget pre ľubovoľný web',
                    'Automatické SMS a e-mailové pripomienky termínov',
                    'Správa zamestnancov, pracovných zmien a dovoleniek',
                    'Synchronizácia s osobným Google Kalendárom'
                ],
                'cta_text' => 'Pozrieť rezervačný systém',
                'cta_url' => '/register?type=company&product=booking',
                'cta2_text' => 'Viac informácií',
                'cta2_url' => '/kampan-2'
            ],
            [
                'id' => 'website',
                'name' => 'Webová Stránka na Subdoméne',
                'title' => 'Predstavte svoju firmu po svojom',
                'badge' => 'Vlastná doména',
                'badge_class' => 'bg-info-subtle text-info border border-info-subtle',
                'icon' => 'fas fa-globe text-info',
                'url_pattern' => '{subdomain}.lavdin.sk',
                'url_example' => 'https://vas-podnik.lavdin.sk',
                'desc' => 'Vyberte si hotový dizajn alebo si nechajte pripraviť web na mieru. Prispôsobíme ho vašim obrázkom, textom a službám a doladíme detaily, aby vystihoval vašu značku.',
                'features' => [
                    'Vlastná dedikovaná subdoména {vas-podnik}.lavdin.sk',
                    'Moderné responzívne šablóny a výber farebných motívov',
                    'Sekcie O nás, galéria fotografií a prezentácia tímu',
                    'Interaktívna mapa prevádzky a kontaktný formulár',
                    'Jednoduché prepojenie s online rezerváciami aj katalógom'
                ],
                'cta_text' => 'Vybrať si vlastný web',
                'cta_url' => '/register?type=company&product=website',
                'cta2_text' => 'Bezplatná ukážka webu',
                'cta2_url' => '/kampan-3'
            ]
        ];
    }

    /**
     * Retrieves common landing page FAQ questions and answers.
     *
     * @return array<int, array{q: string, a: string}>
     */
    public static function getFaqs(): array
    {
        return [
            [
                'q' => 'Ako rýchlo môžem začať systém používať?',
                'a' => 'Po registrácii máte svoj systém pripravený do 15 minút. Stačí pridať služby a otváracie hodiny.'
            ],
            [
                'q' => 'Potrebujem na to vlastnú webstránku?',
                'a' => 'Nie, Lavdin vám automaticky vytvorí profesionálnu rezervačnú stránku.'
            ],
            [
                'q' => 'Môžem si vyskúšať systém zadarmo?',
                'a' => 'Áno, ponúkame 21 dní na vyskúšanie všetkých prémiových funkcií úplne zadarmo.'
            ]
        ];
    }

    /**
     * Retrieves consumer landing page scrolling ticker items.
     *
     * @return string[] List of ticker slogan strings
     */
    public static function getTickerItems(): array
    {
        return [
            '21 dní zadarmo',
            'Žiadne skryté poplatky',
            'Zákaznícka podpora 24/7',
            'Zabezpečenie dát',
            'Jednoduché nastavenie',
            'Zvýšenie ziskov'
        ];
    }

    /**
     * Retrieves B2B merchant portal scrolling ticker items.
     *
     * @return string[]
     */
    public static function getB2BTickerItems(): array
    {
        return [
            'Zákazníci vás nájdu podľa lokality',
            'Jednoduchá online rezervácia',
            'Profil prevádzky zdarma',
            'Všetky služby na jednom mieste',
            'Prepojenie so zákazníkmi 24/7'
        ];
    }

    /**
     * Retrieves B2B platform merchant feature highlights with stats.
     *
     * @return array<int, array{icon: string, title: string, desc: string, stat: string, stat_label: string}>
     */
    public static function getB2BFeatures(): array
    {
        return [
            [
                'icon' => 'fas fa-search',
                'title' => 'Vyhľadateľnosť',
                'desc' => 'Vaša prevádzka sa zobrazí podľa kategórie, mesta a typu služby. Ľudia vás nájdu aj vtedy, keď ešte nepoznajú váš názov.',
                'stat' => '+40%',
                'stat_label' => 'šancí na kontakt'
            ],
            [
                'icon' => 'fas fa-id-card',
                'title' => 'Profil prevádzky',
                'desc' => 'Získate čistý profil s popisom, adresou, fotkami, službami, kontaktom a tlačidlami pre akciu.',
                'stat' => '100%',
                'stat_label' => 'profesionalita'
            ],
            [
                'icon' => 'fas fa-bolt',
                'title' => 'Rýchla akcia',
                'desc' => 'Návštevník nemusí hľadať kontakt po internete. Z profilu sa dostane rovno na rezerváciu, web alebo telefonát.',
                'stat' => '-20%',
                'stat_label' => 'stratených záujemcov'
            ],
            [
                'icon' => 'fas fa-star',
                'title' => 'Dôveryhodnosť',
                'desc' => 'Hodnotenia, recenzie a kompletný profil pomáhajú zákazníkovi rozhodnúť sa rýchlejšie.',
                'stat' => '★★★★★',
                'stat_label' => 'silnejšia pozícia'
            ],
            [
                'icon' => 'fas fa-th-large',
                'title' => 'Kategórie služieb',
                'desc' => 'Krása, wellness, zdravie, šport, remeslá, kurzy, zvieratá, foto, eventy aj odborné služby.',
                'stat' => '10+',
                'stat_label' => 'odborov'
            ],
            [
                'icon' => 'fas fa-clock',
                'title' => 'Rezervácie 24/7',
                'desc' => 'Keď chcete, profil môže byť prepojený s online rezerváciou. Zákazník si termín vyberie aj večer.',
                'stat' => '24/7',
                'stat_label' => 'dostupnosť'
            ]
        ];
    }

    /**
     * Retrieves B2B onboarding onboarding steps with step numbering, text, and icons.
     *
     * @return array<int, array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function getB2BSteps(): array
    {
        return [
            ['01', 'Založíte profil', 'Vyplníte názov prevádzky, kategóriu, mesto, kontakt a krátky popis toho, čo ponúkate.', 'fas fa-user-plus'],
            ['02', 'Doplníte služby', 'Pridáte služby, ceny, fotky, otváracie hodiny a spôsob, ako vás má zákazník kontaktovať.', 'fas fa-paint-brush'],
            ['03', 'Začnete byť vidieť', 'Profil je verejný v katalógu. Zákazníci vás môžu vyhľadať podľa lokality alebo služby.', 'fas fa-check-circle'],
        ];
    }

    /**
     * Retrieves B2B business benefits.
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    public static function getB2BBenefits(): array
    {
        return [
            ['fas fa-robot', 'Automatický Marketing', 'Systém sám pošle <strong>pripomienky</strong> pred termínom a <strong>win-back</strong> e-maily.'],
            ['fas fa-mobile-alt', 'Vždy dostupné 24/7', 'Viac ako <strong>50% zákazníkov</strong> si robí rezervácie večer. Neprichádzajte o nich.'],
            ['fas fa-search-location', 'Lokálna viditeľnosť', 'Váš profil zaradíme do nášho <strong>katalógu</strong>. Ľudia vás nájdu, keď hľadajú služby.'],
        ];
    }

    /**
     * Retrieves B2B marketing FAQs.
     *
     * @return array<int, array{q: string, a: string}>
     */
    public static function getB2BFaqs(): array
    {
        return [
            [
                'q' => 'Je základný profil naozaj zadarmo?',
                'a' => '<p>Áno, vytvorenie základného profilu, ktorý vás zaradí do vyhľadávania a na mapu prevádzok, je pre jednotlivcov a freelancerov úplne zadarmo.</p>'
            ],
            [
                'q' => 'Čo získam v prémiovej verzii?',
                'a' => '<p>Prémiová verzia obsahuje navyše vlastnú subdoménu, správu zamestnancov a tímu, automatické e-maily a notifikácie, ako aj detailné štatistiky a prehľady.</p>'
            ],
            [
                'q' => 'Ako funguje 21-dňová skúšobná doba?',
                'a' => '<p>Počas prvých 21 dní môžete využívať všetky prémiové funkcie (ako PRO balík) úplne zadarmo. Nepožadujeme zadanie platobnej karty. Následne si môžete vybrať balík, ktorý vám najviac vyhovuje, vrátane bezplatnej FREE verzie.</p>'
            ],
            [
                'q' => 'Potrebujem technické znalosti na správu profilu?',
                'a' => '<p>Vôbec nie. Náš systém je navrhnutý tak, aby bol maximálne intuitívny. Profil a všetky služby si nastavíte za pár minút aj cez mobilný telefón.</p>'
            ]
        ];
    }
}
