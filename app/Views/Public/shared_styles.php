<?php

/**
 * View: Public/shared_styles
 * Public Storefront Shared Styles Partial
 *
 * Architectural Role:
 * Shared stylesheet definitions and CSS variables partial loaded across public storefront views.
 *
 * Layout Mode:
 * Partial styling component.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::render().
 *
 * Layout & Partial Dependencies:
 * - Styles: CSS custom properties and responsive utility classes
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string|null    $armor                 CSP armor attribute
 */
?>
<style <?= $armor ?? ''; ?>>
body.is-b2blanding-page header#header.header.fixed-top.header-glass:not(.sticky) .btn-link,
body.is-b2blanding-page header#header.header.fixed-top.header-glass:not(.sticky) .nav__link {
    color: #0f172a !important;
}

body.is-b2blanding-page .logo-img {
    filter: invert(0);
}

body.is-landing-page:not(.is-katalog-page).light-theme .header.header-glass:not(.sticky) .btn-link {
    color: #000000 !important;
}

body.is-landing-page:not(.is-katalog-page).light-theme .header.header-glass:not(.sticky) .nav__link {
    color: #000000 !important;
}

body.is-landing-page .logo-img {
    filter: invert(0);
}

/* Missing landing page sections styles */
.lavdin-campaign {
    overflow-x: hidden;
    width: 100%;
}

.text-white {
    color: #ffffff;
}

/* ═══════════════════════════════════════════════════════════
   LAVDIN CAMPAIGNS (1-4) & LANDING UNIFIED RESPONSIVE DESIGN SYSTEM
   ═══════════════════════════════════════════════════════════ */

/* Hero Section Base */
.landing-hero-wrapper,
.lavdin-campaign .custom-light-hero {
    background-color: #ffffff !important;
    color: #111827 !important;
    font-family: 'Inter', system-ui, -apple-system, sans-serif;
    overflow-x: hidden;
    position: relative;
    padding-top: clamp(0.75rem, 2vh, 2rem);
    padding-bottom: 3.5rem;
}

@media (min-width: 992px) {

    .landing-hero-wrapper,
    .lavdin-campaign .custom-light-hero {
        padding-top: 3.5rem;
        padding-bottom: 4.5rem;
        min-height: 80vh;
        display: flex;
        align-items: center;
    }
}

/* Ambient shapes */
.lavdin-campaign .hero-bg-shapes {
    position: absolute;
    inset: 0;
    pointer-events: none;
    background:
        radial-gradient(circle at 12% 18%, rgba(13, 110, 253, 0.08) 0%, transparent 35%),
        radial-gradient(circle at 88% 28%, rgba(13, 202, 240, 0.07) 0%, transparent 40%);
    z-index: 0;
}

/* Typography */
.landing-hero-wrapper h1,
.lavdin-campaign .custom-light-hero h1 {
    font-size: 3.25rem;
    font-weight: 800;
    color: #111827 !important;
    line-height: 1.1;
    letter-spacing: -0.03em;
    margin-bottom: 1rem;
}

.landing-hero-wrapper .text-blue,
.lavdin-campaign .text-blue {
    color: #0d6efd !important;
}

.landing-hero-wrapper .small-title,
.lavdin-campaign .small-title {
    color: #0d6efd !important;
    text-transform: uppercase;
    font-weight: 600;
    letter-spacing: 1.5px;
    font-size: 0.85rem;
    margin-bottom: 1rem;
    display: block;
}

.landing-hero-wrapper .subtitle-text,
.lavdin-campaign .custom-light-hero .subtitle-text,
.lavdin-campaign .custom-light-hero .lead {
    font-size: 1.1rem;
    color: #4b5563 !important;
    line-height: 1.5;
    margin-bottom: 2rem;
}

/* Feature Cards Block (Responsive) */
.cards-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin-bottom: 2rem;
}

.card-item {
    background: #ffffff !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 12px;
    padding: 1.25rem;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s cubic-bezier(0.16, 1, 0.3, 1),
        background-color 0.2s ease !important;
}

.card-item:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 24px -8px rgba(0, 0, 0, 0.15) !important;
}

.card-icon {
    color: #0d6efd !important;
    font-size: 1.5rem;
    margin-bottom: 0.75rem;
    transition: transform 0.3s ease, background-color 0.3s ease;
}

.card-item:hover .card-icon {
    transform: scale(1.1) rotate(5deg);
    background-color: #dbeafe !important;
}

.card-title {
    font-weight: 700;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
    color: #0d6efd !important;
}

.card-desc {
    font-size: 0.8rem;
    color: #4b5563 !important;
    line-height: 1.4;
    margin: 0;
}

/* Final check */
.final-check {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 2rem;
    font-weight: 500;
    color: #111827 !important;
}

.final-check i {
    color: #0d6efd !important;
    font-size: 1.2rem;
}

/* Buttons */
.buttons-group {
    display: flex;
    gap: 1rem;
    margin-bottom: 2rem;
}

.btn-lnd-primary {
    background-color: #0d6efd !important;
    color: #ffffff !important;
    border: none !important;
    border-radius: 8px !important;
    padding: 0.875rem 1.75rem !important;
    font-weight: 600 !important;
    text-decoration: none !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 0.5rem !important;
    transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.2s ease !important;
}

.btn-lnd-primary:hover {
    background-color: #0b5ed7 !important;
    color: #ffffff !important;
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(13, 110, 253, 0.25) !important;
}

.btn-lnd-outline {
    background-color: #ffffff !important;
    color: #0d6efd !important;
    border: 1px solid #0d6efd !important;
    border-radius: 8px !important;
    padding: 0.875rem 1.75rem !important;
    font-weight: 600 !important;
    text-decoration: none !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 0.5rem !important;
    transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.2s ease !important;
}

.btn-lnd-outline:hover {
    background-color: #f8f9fa !important;
    color: #0b5ed7 !important;
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(13, 110, 253, 0.12) !important;
}

.lavdin-campaign a.btn {
    color: var(--bs-btn-color);
    text-decoration: none;
}

.lavdin-campaign a.btn:hover,
.lavdin-campaign a.btn:focus-visible {
    color: var(--bs-btn-hover-color);
}

.lavdin-campaign a.btn:active,
.lavdin-campaign a.btn.active {
    color: var(--bs-btn-active-color);
}

/* Mascot Centralized */
.hero-mascot-wrapper,
.lavdin-campaign .campaign-mascot-wrapper {
    width: 220px;
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: center;
    align-items: center;
}

@media (min-width: 768px) {

    .hero-mascot-wrapper,
    .lavdin-campaign .campaign-mascot-wrapper {
        width: 240px;
        margin-top: -20px;
    }
}

.campaign-mascot-glow,
.lavdin-campaign .campaign-mascot-glow {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: min(135%, 380px);
    height: 135%;
    background: radial-gradient(circle, rgba(13, 110, 253, 0.15) 0%, rgba(255, 255, 255, 0) 70%);
    z-index: -1;
    pointer-events: none;
}

/* Desktop Mascot Wrap */
.campaign-desktop-mascot-wrap,
.lavdin-campaign .campaign-desktop-mascot-wrap {
    position: relative;
    width: 100%;
    max-width: 420px;
    margin: 0 auto;
    z-index: 1;
}

.campaign-desktop-mascot-wrap img,
.lavdin-campaign .campaign-desktop-mascot-wrap img {
    width: 100%;
    height: auto;
    display: block;
    transform: rotate(4deg);
    transform-origin: bottom center;
    filter: drop-shadow(0 25px 35px rgba(0, 0, 0, 0.1));
    transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

.campaign-desktop-mascot-wrap:hover img,
.lavdin-campaign .campaign-desktop-mascot-wrap:hover img {
    transform: rotate(4deg) translateY(-4px) scale(1.015);
}


/* Search bar & Typer trigger */
.search-and-chips {
    margin-bottom: 0;
    width: 100%;
}

.search-and-chips .lnd-search-trigger {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    padding: 0.85rem 1.25rem;
    font-size: 1.05rem;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

.search-and-chips .lnd-search-trigger:hover {
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.08) !important;
    border-color: #0d6efd !important;
    transform: translateY(-2px);
}

.search-and-chips .trigger-inner {
    display: flex;
    align-items: center;
    gap: 0.85rem;
}

.search-and-chips .trigger-hint {
    font-size: 0.75rem;
    padding: 0.2rem 0.5rem;
    border-radius: 4px;
    font-weight: 600;
}

.lnd-search-trigger.lnd-hs-bar-replacement {
    background: #ffffff !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 5px !important;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05) !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
    color: #4b5563 !important;
}

.lnd-search-trigger.lnd-hs-bar-replacement .trigger-hint {
    background: rgba(0, 0, 0, 0.05);
    color: #4b5563 !important;
    border: 1px solid rgba(0, 0, 0, 0.1) !important;
}

.lnd-search-trigger.lnd-hs-bar-replacement .trigger-inner {
    color: #4b5563;
}

.lnd-search-trigger.lnd-hs-bar-replacement .trigger-inner i {
    color: #0d6efd;
    font-size: 1.1rem;
}

.lnd-hs-typed {
    color: #4b5563;
    font-weight: 500;
}

.lnd-hs-placeholder {
    color: #4b5563;
}

.lnd-hs-typed:empty {
    display: none;
}

.lnd-hs-typed:not(:empty)+.lnd-hs-placeholder {
    display: none;
}

.lnd-hs-typed::after {
    content: '';
    display: inline-block;
    width: 2px;
    height: 1.1em;
    margin-left: 2px;
    vertical-align: -0.15em;
    background: #4b5563;
    animation: lndHsCaret 1s steps(1) infinite;
}

@keyframes lndHsCaret {
    50% {
        opacity: 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    .lnd-hs-typed::after {
        animation: none;
    }
}

/* Animations */
@keyframes lndFadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes lndFadeInLeft {
    from {
        opacity: 0;
        transform: translateX(-30px);
    }

    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes lndFadeInRight {
    from {
        opacity: 0;
        transform: translateX(30px);
    }

    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes lndZoomIn {
    from {
        opacity: 0;
        transform: scale(0.95);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }
}

.lnd-anim {
    opacity: 0;
    will-change: opacity, transform;
}

.lavdin-campaign .lnd-anim {
    opacity: 1 !important;
}

.lnd-anim.lnd-anim-visible.lnd-fade-in-up {
    animation: lndFadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

.lnd-anim.lnd-anim-visible.lnd-fade-in-left {
    animation: lndFadeInLeft 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

.lnd-anim.lnd-anim-visible.lnd-fade-in-right {
    animation: lndFadeInRight 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

.lnd-anim.lnd-anim-visible.lnd-zoom-in {
    animation: lndZoomIn 1s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

.lnd-delay-100 {
    animation-delay: 100ms;
}

.lnd-delay-200 {
    animation-delay: 200ms;
}

.lnd-delay-300 {
    animation-delay: 300ms;
}

.lnd-delay-400 {
    animation-delay: 400ms;
}

.lnd-delay-500 {
    animation-delay: 500ms;
}

.cat-chip {
    transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.2s ease, box-shadow 0.2s ease;
}

.cat-chip:hover {
    transform: translateY(-2px);
    border-color: #0d6efd !important;
    box-shadow: 0 4px 6px -1px rgba(13, 110, 253, 0.2) !important;
}

.glass-card {
    background: rgba(255, 255, 255, 0.95);
    border: 1px solid rgba(0, 0, 0, 0.08);
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
}

/* Mobile responsive typography and layout */
@media (max-width: 991.98px) {

    .landing-hero-wrapper,
    .lavdin-campaign .custom-light-hero {
        padding-top: clamp(0.5rem, 1.2vh, 1rem) !important;
        margin-top: 0 !important;
        padding-bottom: 2rem;
    }

    .landing-hero-wrapper h1,
    .lavdin-campaign .custom-light-hero h1 {
        font-size: 1.75rem !important;
        line-height: 1.2 !important;
        text-align: center;
        letter-spacing: -0.02em;
        margin-bottom: 0.5rem !important;
    }

    .landing-hero-wrapper .small-title,
    .lavdin-campaign .small-title {
        text-align: center;
    }

    .landing-hero-wrapper .subtitle-text,
    .lavdin-campaign .custom-light-hero .subtitle-text,
    .lavdin-campaign .custom-light-hero .lead {
        text-align: center;
        margin-left: auto !important;
        margin-right: auto !important;
    }

    /* Override feature cards for mobile */
    .hero-cards {
        display: grid !important;
        grid-template-columns: 1fr !important;
        gap: 1rem !important;
        text-align: center !important;
        margin-top: 1rem !important;
        margin-bottom: 2.5rem !important;
    }

    .card-item {
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
    }

    .card-item:hover {
        transform: none;
        box-shadow: none !important;
    }

    .card-icon {
        width: 50px;
        height: 50px;
        background-color: #e0f2fe !important;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        margin: 0 auto 0.75rem auto;
    }

    .card-title {
        font-size: 0.8rem;
        color: #111827 !important;
        margin-bottom: 0.25rem;
        line-height: 1.2;
    }

    .card-desc {
        font-size: 0.75rem;
        line-height: 1.3;
    }

    .buttons-group:not(.d-none),
    .lavdin-campaign .campaign-hero-btns-mobile:not(.d-none) {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        width: 100%;
        margin-top: 1rem;
        margin-bottom: 1.5rem;
    }

    .btn-lnd-primary,
    .btn-lnd-outline {
        width: 100% !important;
    }
}

/* FAQ Details Smooth Chevron */
.lavdin-campaign details[name="faq-group"] summary i.fa-chevron-down {
    transition: transform 0.25s ease;
}

.lavdin-campaign details[name="faq-group"][open] summary i.fa-chevron-down {
    transform: rotate(180deg);
}

/* Interactive Hit Boxes for Profile Card */
.lnd-profile-hit:focus-visible {
    outline: 2px solid #0d6efd;
    outline-offset: 2px;
}

.lnd-section {
    background-color: #f8f9fa;
    padding: 5rem 0;
}

.lnd-features-bg {
    padding: 5rem 0;
}

.pre-koho-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-top: 2rem;
}

.lnd-cat-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    font-weight: 500;
    color: #4b5563;
}

.cat-icon-wrap {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background-color: #e0f2fe;
    color: #0d6efd;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
}

.lnd-side-hustle-box {
    position: relative;
    background: #ffffff;
    border-radius: 24px;
    padding: 2.5rem;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
    margin-bottom: 2rem;
    overflow: hidden;
}

.lnd-side-hustle-box-bg {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(13, 110, 253, 0.05) 0%, rgba(13, 110, 253, 0) 100%);
    pointer-events: none;
}

.lnd-side-hustle-box-icon {
    width: 56px;
    height: 56px;
    background: #fff3cd;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    margin-bottom: 1.5rem;
}

.lnd-side-hustle-box-title {
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 1rem;
    color: #111827;
}

.lnd-side-hustle-box-text {
    font-size: 1.1rem;
    color: #4b5563;
    line-height: 1.6;
}

.lnd-stats-row {
    display: flex;
    gap: 1rem;
}

.lnd-stat-chip {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 1rem 1.5rem;
    flex: 1;
    text-align: center;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.02);
}

.lnd-stat-chip-value {
    font-size: 1.25rem;
    font-weight: 800;
    margin-bottom: 0.25rem;
}

.lnd-stat-chip-label {
    font-size: 0.85rem;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
}

.text-gradient-primary {
    background: linear-gradient(135deg, #0d6efd, #0dcaf0);
    background-clip: text;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
</style>

<?php if (!empty($theme_color)): ?>
<style <?= defined('APP_ARMOR') ? APP_ARMOR : ($armor ?? ''); ?>>
:root {
    --sd-primary: <?=htmlspecialchars($theme_color) ?>;
}
</style>
<?php endif; ?>