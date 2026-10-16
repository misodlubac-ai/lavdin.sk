<?php



/**
 * View: Layout/tenant/components/hero
 * Tenant Storefront Hero Banner
 *
 * Architectural Role:
 * Salon homepage hero header with full-width cover photo, business title, rating badge, address, and booking button.
 *
 * Layout Mode:
 * Tenant component partial.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Tenant\TenantIndexController::index().
 *
 * Layout & Partial Dependencies:
 * - Theme Master: app/Views/Layout/tenant/theme_master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $company               Tenant company profile entity
 * @var string         $banner_image          Context variable
 * @var bool           $is_admin_on_own_page  Context variable
 * @var int            $company_id            Context variable
 */
?>

<div class="pm-hero-upgraded" id="home">

    <div class="pm-hero-bg-wrapper">
        <img id="hero-main-bg" src="<?= htmlspecialchars($banner_image); ?>" alt="Hero"
            class="pm-hero-main-img-animated" data-image-field="banner_image">
    </div>

    <div class="pm-hero-overlay-deep"></div>

    <div class="pm-hero-content-wrapper reveal-up">

        <!-- Logo -->
        <?php if (!empty($company['about_logo'])): ?>
        <div class="mb-3 d-flex justify-content-center">
            <div class="pm-glass-logo rounded-circle" style="background: #ffffff; border: 2px solid rgba(255, 255, 255, 0.2); box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2); padding: 4px;">
                <img id="about-logo" src="<?= htmlspecialchars(\App\Models\Media::getCompanyUrl($company['about_logo'], '/')); ?>" alt="" class="rounded-circle"
                    style="width: 64px; height: 64px; object-fit: cover;"
                    data-image-field="about_logo">
            </div>
        </div>
        <?php elseif ($is_admin_on_own_page): ?>
        <div class="mb-3 d-flex justify-content-center">
            <div class="pm-glass-logo rounded-circle" style="background: #ffffff; border: 2px solid rgba(255, 255, 255, 0.2); box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2); padding: 4px;">
                <div id="about-logo" class="rounded-circle d-flex align-items-center justify-content-center bg-primary text-white fw-bold"
                    style="width: 64px; height: 64px; font-size: 1.5rem; cursor: pointer;"
                    data-image-field="about_logo" title="Nahrajte logo">
                    <?= strtoupper(substr($company['name'] ?? 'L', 0, 1)); ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Badges -->
        <div class="mb-3 d-flex flex-wrap align-items-center justify-content-center gap-2">
            <?php if (!empty($company['hero_badge']) || $is_admin_on_own_page): ?>
            <span class="pm-badge"
                <?= $is_admin_on_own_page ? 'contenteditable="true" data-editable-field="hero_badge"' : ''; ?>>
                <span class="pm-live-dot"></span>
                <?= htmlspecialchars($company['hero_badge'] ?? 'Prémiový Salón'); ?>
            </span>
            <?php endif; ?>
            <?php if ($is_admin_on_own_page || !empty($company['category'])): ?>
            <span class="pm-badge"
                <?= $is_admin_on_own_page ? 'contenteditable="true" data-editable-field="category"' : ''; ?>>
                <?= htmlspecialchars($company['category'] ?? ($is_admin_on_own_page ? 'Zadajte kategóriu' : '')); ?>
            </span>
            <?php endif; ?>
        </div>

        <!-- Typography -->
        <?php $title_color = !empty($company['hero_title_color']) ? htmlspecialchars($company['hero_title_color']) : ''; ?>
        <h1 class="fw-bold mb-2"
            style="font-family: 'Outfit', -apple-system, BlinkMacSystemFont, sans-serif; font-size: clamp(1.65rem, 5vw, 3rem); letter-spacing: -0.025em; line-height: 1.2; text-shadow: 0 2px 14px rgba(0, 0, 0, 0.45); <?= $title_color ? "color: $title_color !important;" : 'color: #ffffff;' ?>"
            <?= $is_admin_on_own_page ? 'contenteditable="true" data-editable-field="hero_title" data-editable-color="hero_title_color"' : ''; ?>>
            <?= htmlspecialchars($company['hero_title'] ?? $company['name'] ?? 'Naša Prevádzka'); ?>
        </h1>

        <p class="mb-3 mx-auto subtitle-text"
            style="font-family: 'Inter', sans-serif; max-width: 600px; font-size: clamp(0.925rem, 1.8vw, 1.05rem); color: rgba(255, 255, 255, 0.9); line-height: 1.55; text-shadow: 0 1px 4px rgba(0, 0, 0, 0.3);"
            <?= $is_admin_on_own_page ? 'contenteditable="true" data-editable-field="hero_description"' : ''; ?>>
            <?= htmlspecialchars($company['hero_description'] ?? 'Objavte novú úroveň služieb a elegancie. Váš pohodlný termín čaká.'); ?>
        </p>

        <!-- Mobile Location & Contact Meta Strip -->
        <?php
        $hero_city = trim(($company['city'] ?? '') . ', ' . ($company['street'] ?? ''), ', ');
$hero_phone = $company['contact_phone'] ?? $company['phone'] ?? '';
?>
        <?php if ($hero_city || $hero_phone): ?>
        <div class="pm-hero-mobile-meta d-flex d-md-none flex-wrap align-items-center justify-content-center gap-2 mb-3">
            <?php if ($hero_city): ?>
            <span class="pm-hero-meta-badge">
                <i class="fas fa-map-marker-alt me-1 text-primary"></i>
                <?= htmlspecialchars($hero_city); ?>
            </span>
            <?php endif; ?>
            <?php if ($hero_phone): ?>
            <a href="tel:<?= preg_replace('/\s+/', '', $hero_phone); ?>" class="pm-hero-meta-badge">
                <i class="fas fa-phone-alt me-1 text-primary"></i>
                <?= htmlspecialchars($hero_phone); ?>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Integrated Action Bar -->
        <div id="heroActionButtons"
            class="pm-glass-panel d-flex flex-column flex-md-row align-items-center justify-content-center gap-2 gap-md-3 p-2 rounded-4 mx-auto"
            style="background: #ffffff; border: 1px solid #e5e7eb; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15); max-width: 100%; width: max-content;">

            <!-- Location Block (Desktop) -->
            <div class="d-none d-md-flex align-items-center px-4 py-2" style="border-right: 1px solid #e5e7eb;">
                <div class="text-start">
                    <span class="d-block pm-action-label" style="font-size: 0.75rem; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Lokalita</span>
                    <span class="pm-action-text d-flex align-items-center" style="font-size: 0.95rem; font-weight: 600; color: #111827;">
                        <i class="fas fa-map-marker-alt me-2 text-primary" style="color: #0d6efd !important;"></i>
                        <?= htmlspecialchars($hero_city ?: 'Nájdite nás'); ?>
                    </span>
                </div>
            </div>

            <!-- Contact Block (Desktop) -->
            <?php if (!empty($hero_phone)): ?>
            <div class="d-none d-md-flex align-items-center px-4 py-2" style="border-right: 1px solid #e5e7eb;">
                <div class="text-start">
                    <span class="d-block pm-action-label" style="font-size: 0.75rem; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Kontakt</span>
                    <a href="tel:<?= preg_replace('/\s+/', '', $hero_phone); ?>"
                        class="pm-action-text d-flex align-items-center" style="font-size: 0.95rem; font-weight: 600; color: #111827; text-decoration: none;">
                        <i class="fas fa-phone-alt me-2 text-primary" style="color: #0d6efd !important;"></i>
                        <?= htmlspecialchars($hero_phone); ?>
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Action Buttons Container -->
            <div class="pm-hero-actions-container d-flex flex-column flex-md-row align-items-center gap-2 px-2 py-1 w-100 justify-content-center">
                <!-- Secondary Utility Action Buttons -->
                <div class="pm-hero-secondary-actions d-flex align-items-center gap-2 justify-content-center">
                    <?php if (isset($company_id)): ?>
                    <button type="button"
                        class="pm-btn-icon pm-btn-icon-circle btn-contact <?= ($is_contact ?? false) ? 'is-contact' : ''; ?>"
                        title="<?= ($is_contact ?? false) ? 'V kontaktoch' : 'Pridať do kontaktov'; ?>"
                        data-company-id="<?= (int) $company_id; ?>">
                        <i class="<?= ($is_contact ?? false) ? 'fas' : 'far'; ?> fa-address-book"></i>
                    </button>

                    <button type="button"
                        class="pm-btn-icon pm-btn-icon-circle btn-favorite <?= ($is_fav ?? false) ? 'is-favorite' : ''; ?>"
                        title="<?= ($is_fav ?? false) ? 'Odobrať z obľúbených' : 'Pridať k obľúbeným'; ?>"
                        data-company-id="<?= (int) $company_id; ?>">
                        <i class="<?= ($is_fav ?? false) ? 'fas' : 'far'; ?> fa-heart"></i>
                    </button>

                    <?php if (!empty($company_admin_username)): ?>
                    <?php if ($is_logged_in ?? false): ?>
                    <a href="<?= PANEL_URL; ?>/chat?user_name=<?= urlencode($company_admin_username); ?>"
                        class="pm-btn-icon pm-btn-icon-circle" title="Napísať nám">
                        <i class="fas fa-comment-dots"></i>
                    </a>
                    <?php else: ?>
                    <button type="button" class="pm-btn-icon pm-btn-icon-circle booking-auth-required" title="Napísať nám">
                        <i class="fas fa-comment-dots"></i>
                    </button>
                    <?php endif; ?>
                    <?php endif; ?>
                    <?php endif; ?>

                    <?php if (!empty(get_option("company_{$company_id}_stripe_sec", ''))): ?>
                    <a href="/gift-cards?company=<?= (int) ($company_id ?? 0); ?>" class="pm-btn-icon pm-btn-icon-circle"
                        title="Kúpiť darčekovú poukážku">
                        <i class="fas fa-gift text-primary"></i>
                    </a>
                    <?php endif; ?>
                </div>

                <!-- Primary Booking / Contact CTA -->
                <?php
        $company_id_val = (int) ($company_id ?? ($company['id'] ?? 0));
$has_booking = isset($has_booking) ? (bool)$has_booking : (function_exists('company_has_module') ? company_has_module($company_id_val, 'booking') : true);
$has_usable_calendar = ($employee_count ?? 0) > 0;
?>
                <?php if ($has_booking): ?>
                <a href="/booking?company=<?= (int) ($company_id ?? 0); ?>"
                    class="btn-lnd-primary pm-btn-book pm-hero-book-btn d-flex align-items-center justify-content-center"
                    data-no-transition style="border-radius: 8px !important; text-decoration: none;">
                    <i
                        class="fas <?= $has_usable_calendar ? 'fa-calendar-check' : 'fa-envelope' ?> pm-hero-book-icon me-2"></i>
                    <span
                        class="pm-hero-book-text"><?= $has_usable_calendar ? 'Rezervovať termín' : 'Poslať dopyt' ?></span>
                </a>
                <?php else: ?>
                <a href="#kontakt"
                    class="btn-lnd-primary pm-btn-book pm-hero-book-btn d-flex align-items-center justify-content-center"
                    data-no-transition style="border-radius: 8px !important; text-decoration: none;">
                    <i class="fas fa-envelope pm-hero-book-icon me-2"></i>
                    <span class="pm-hero-book-text">Napísať správu</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>