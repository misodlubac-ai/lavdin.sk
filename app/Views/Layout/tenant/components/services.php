<?php

/**
 * View: Layout/tenant/components/services
 * Tenant Storefront Service Menu & Booking
 *
 * Architectural Role:
 * Categorized service price list displaying treatment durations, pricing tiers, and book appointment CTA buttons.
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
 * @var array          $services              Service catalog categorized by treatment type
 */
use App\Models\Media;

$company_id_val = (int) ($company_id ?? ($company['id'] ?? 0));
$has_booking = isset($has_booking) ? (bool)$has_booking : (function_exists('company_has_module') ? company_has_module($company_id_val, 'booking') : true);
$has_usable_calendar = ($employee_count ?? 0) > 0;
// Showcase bestsellers

if (!empty($showcase_services)): ?>
<div class="pm-card reveal-up mb-4 p-4 p-lg-5" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <p class="pm-section-label mb-1 text-primary fw-bold" style="font-size: 0.85rem; letter-spacing: 1px; text-transform: uppercase; color: #0d6efd !important;">Bestsellery</p>
            <h4 class="fw-bold mb-0" style="font-family: 'Outfit', sans-serif; color: #111827;">
                <i class="fas fa-star text-warning me-2" style="color: #f59e0b !important;"></i> Naše Bestsellery
            </h4>
        </div>
        <?php if (!empty($is_admin_on_own_page)): ?>
        <a href="/admin/settings#v-pills-page-hero" class="btn btn-sm btn-outline-primary px-3" style="border-radius: 8px !important;">
            <i class="fas fa-edit me-1"></i> Upraviť top služby
        </a>
        <?php endif; ?>
    </div>
    <div class="row g-4 mb-2">
    <?php foreach ($showcase_services as $sc): ?>
    <div class="col-md-6">
        <div class="pm-showcase-card h-100" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
            <?php $sc_img = Media::getCompanyUrl($sc['image_url'], '/assets/images/placeholders/service.jpg'); ?>
            <div class="position-relative">
                <img src="<?= $sc_img; ?>" alt="<?= htmlspecialchars($sc['title']); ?>" class="pm-showcase-img" style="height: 190px; width: 100%; object-fit: cover;">
                <div class="position-absolute top-0 end-0 m-3">
                    <span class="pm-badge" style="font-size:0.7rem; padding:4px 10px; border-radius: 6px; box-shadow:none;">TOP</span>
                </div>
            </div>
            <div class="p-4 d-flex flex-column justify-content-between flex-grow-1">
                <div>
                    <h6 class="fw-bold mb-2" style="font-family: 'Outfit', sans-serif; font-size: 1.1rem; color: #111827;">
                        <?= htmlspecialchars($sc['title']); ?>
                    </h6>
                    <p class="small mb-4 text-muted" style="font-family: 'Inter', sans-serif; line-height: 1.6; overflow-wrap: anywhere; color: #64748b;">
                        <?= htmlspecialchars(mb_substr($sc['description'] ?? '', 0, 80)) . (mb_strlen($sc['description'] ?? '') > 80 ? '…' : ''); ?>
                    </p>
                </div>
                <?php
                        $mapped_service_id = !empty($sc['service_id']) ? $sc['service_id'] : null;
        if (!$mapped_service_id) {
            $sc_key = mb_strtolower(trim($sc['title']));
            $mapped_service_id = $services_map[$sc_key] ?? null;
            if (!$mapped_service_id) {
                foreach ($services_map as $svc_name => $svc_id) {
                    if (str_contains($svc_name, $sc_key) || str_contains($sc_key, $svc_name)) {
                        $mapped_service_id = $svc_id;
                        break;
                    }
                }
            }
        }
        $booking_url = "/booking?company=" . htmlspecialchars((string) ($company_id ?? (int) null));
        if ($mapped_service_id) {
            $booking_url .= "&service=$mapped_service_id";
        }
        ?>
                <?php if ($has_booking): ?>
                <a href="<?= $booking_url; ?>" class="btn-lnd-primary w-100 justify-content-center mt-auto"
                    style="font-size:0.875rem; padding:10px 16px; border-radius: 8px !important; text-decoration: none;" data-no-transition>
                    <i class="fas <?= $has_usable_calendar ? 'fa-calendar-plus' : 'fa-envelope' ?> me-2"></i>
                    <?= $has_usable_calendar ? 'Rezervovať' : 'Poslať dopyt' ?>
                </a>
                <?php else: ?>
                <a href="#kontakt" class="btn-lnd-primary w-100 justify-content-center mt-auto"
                    style="font-size:0.875rem; padding:10px 16px; border-radius: 8px !important; text-decoration: none;" data-no-transition>
                    <i class="fas fa-info-circle me-2"></i>
                    Mám záujem
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
</div>
<?php endif; ?>

<!-- Services list + search -->
<div class="pm-card reveal-up p-4 p-lg-5" id="sluzby" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
    <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
        <div>
            <p class="pm-section-label mb-1 text-primary fw-bold" style="font-size: 0.85rem; letter-spacing: 1px; text-transform: uppercase; color: #0d6efd !important;">Kompletná ponuka</p>
            <h4 class="fw-bold mb-0" style="font-family: 'Outfit', sans-serif; font-size: 1.85rem; color: #111827;"
                <?= !empty($is_admin_on_own_page) ? 'contenteditable="true" data-editable-field="services_title"' : ''; ?>>
                <?= htmlspecialchars(!empty($company['services_title']) ? $company['services_title'] : 'Naše Služby'); ?>
            </h4>
        </div>
        <?php if (!empty($is_admin_on_own_page)): ?>
        <a href="/admin/services" class="btn btn-sm btn-outline-primary"
            style="padding: 6px 16px; font-size: 0.8rem; border-radius: 8px !important;">
            <i class="fas fa-edit me-1" style="font-size: 0.75rem;"></i> Spravovať služby
        </a>
        <?php endif; ?>
    </div>

    <?php if (!empty($company['services'])): ?>
    <?php
        $grouped = [];
        foreach ($company['services'] as $svc) {
            $grouped[$svc['category_name'] ?: 'Ostatné'][] = $svc;
        }
        ?>

    <div class="services-nav-premium reveal-up mb-4" style="background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px;">
        <div class="search-container-premium">
            <i class="fas fa-search search-icon-premium"></i>
            <input type="text" id="serviceSearchInput" class="search-input-premium" placeholder="Hľadajte službu..."
                autocomplete="off">
        </div>

        <div class="categories-wrapper-premium">
            <div class="categories-inner-premium">
                <button type="button" class="nav-link-pill active" data-category="all">
                    <i class="fas fa-th-large me-2"></i>Všetko
                </button>
                <?php foreach (array_keys($grouped) as $catName): ?>
                <button type="button" class="nav-link-pill"
                    data-category="<?= htmlspecialchars(str_replace(' ', '-', $catName)); ?>">
                    <?= htmlspecialchars($catName); ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!empty($is_admin_on_own_page)): ?>
        <div class="admin-actions-premium">
            <a href="/admin/services" class="btn-manage-premium" title="Nastavenia služieb">
                <i class="fas fa-cog"></i>
            </a>
        </div>
        <?php endif; ?>
    </div>

    <div id="pmServicesContainer">
        <?php foreach ($grouped as $catName => $svcs): ?>
        <div class="service-category-group mb-4" data-cat-slug="<?= htmlspecialchars(str_replace(' ', '-', $catName)); ?>">
            <div class="pm-cat-label mb-3" style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; color: #64748b; font-weight: 700;">
                <?= htmlspecialchars($catName); ?></div>
            <?php foreach ($svcs as $svc): ?>
            <div class="pm-service-row service-row-premium service-search-item"
                data-search-term="<?= htmlspecialchars(strtolower($svc['name'] . ' ' . ($svc['description'] ?? ''))); ?>"
                style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 18px 24px; margin-bottom: 12px; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
                <div class="flex-grow-1 pe-3">
                    <a href="/sluzba/<?= htmlspecialchars($svc['id']); ?>" class="pm-service-name" style="font-family: 'Outfit', sans-serif; font-weight: 700; color: #111827; font-size: 1.05rem; text-decoration: none;">
                        <?= htmlspecialchars($svc['name']); ?>
                    </a>
                    <div class="pm-service-dur my-1" style="font-size: 0.8rem; color: #64748b;">
                        <i class="far fa-clock me-1 text-primary" style="color: #0d6efd !important;"></i><?= (int) $svc['duration']; ?> min
                    </div>
                    <?php if (!empty($svc['description'])): ?>
                    <div class="pm-service-desc mb-2" style="font-family: 'Inter', sans-serif; font-size: 0.875rem; color: #4b5563; line-height: 1.55;">
                        <?= htmlspecialchars(mb_substr($svc['description'], 0, 70)) . (mb_strlen($svc['description']) > 70 ? '…' : ''); ?>
                    </div>
                    <?php endif; ?>
                    <a href="/sluzba/<?= $svc['id'] ?>" class="pm-service-detail-link" style="font-size: 0.78rem; color: #0d6efd; text-decoration: none; font-weight: 600;">
                        <i class="fas fa-info-circle me-1"></i> Viac informácií
                    </a>
                </div>
                <div class="text-end d-flex flex-column align-items-end justify-content-between flex-shrink-0">
                    <div class="pm-service-price fw-bold" style="font-size: 1.15rem; color: #0d6efd;">
                        <?php
                                    if ($svc['price'] === null || trim((string)$svc['price']) === '') {
                                        echo '<span style="font-size:0.85rem; color: #64748b; font-weight: 500;">Cena na vyžiadanie</span>';
                                    } elseif ((float)$svc['price'] == 0) {
                                        echo '<span class="text-success fw-bold">Zdarma</span>';
                                    } else {
                                        echo number_format((float)$svc['price'], 2, ',', ' ') . ' €';
                                    }
                ?>
                    </div>
                    <?php if ($has_booking): ?>
                    <a href="<?= PANEL_URL; ?>/booking?company=<?= (int) ($company_id ?? 0); ?>&service=<?= (int) $svc['id']; ?>"
                        class="btn-lnd-primary btn btn-sm mt-3" style="font-size: 0.8rem; padding: 6px 16px; border-radius: 8px !important; text-decoration: none;"
                        data-no-transition>
                        <?= $has_usable_calendar ? 'Vybrať' : 'Dopytovať' ?>
                    </a>
                    <?php else: ?>
                    <a href="#kontakt"
                        class="btn btn-outline-primary btn-sm mt-3" style="font-size: 0.8rem; padding: 6px 16px; border-radius: 8px !important; text-decoration: none;">
                        <i class="fas fa-info-circle me-1"></i> Mám záujem
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <p class="pm-no-results text-center py-4" style="display:none;" id="noServicesFound">
        <i class="fas fa-search-minus me-2 text-muted"></i>Žiadne výsledky pre vaše hľadanie: "<span id="noServicesTerm"></span>"
    </p>
    <?php else: ?>
    <div class="text-center py-5 bg-light rounded-4 border border-light-subtle my-2">
        <i class="fas fa-concierge-bell fa-2x mb-3 text-muted opacity-50"></i>
        <p class="mb-0 text-muted fw-medium">Ponuka služieb sa pripravuje.</p>
    </div>
    <?php endif; ?>
</div>