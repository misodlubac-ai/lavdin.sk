<?php

/**
 * View: Layout/tenant/components/sidebar
 * Tenant Storefront Mobile Info Sidebar
 *
 * Architectural Role:
 * Mobile offcanvas drawer showing salon opening hours, contact phone, street address, and interactive map.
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
 * @var array          $company               Tenant business contact info and hours
 */
?>
<div class="col-lg-4 align-self-start" style="position: sticky; top: 100px; z-index: 10;">
    <?php

    use App\Models\Booking;
    use App\Models\Media;

    ?>
    <div class="sidebar-wrapper d-flex flex-column gap-4">
        <!-- Contact / Map -->
        <div class="pm-card p-4 reveal-up" id="kontakt" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
            <h5 class="fw-bold mb-3" style="font-family: 'Outfit', sans-serif; color: #111827;"
                <?= !empty($is_admin_on_own_page) ? 'contenteditable="true" data-editable-field="contact_title"' : ''; ?>>
                <i class="fas fa-map-marker-alt text-primary me-2" style="color: #0d6efd !important;"></i>
                <?= htmlspecialchars($company['contact_title'] ?? 'Kde nás nájdete'); ?>
            </h5>
            <?php if (!empty($company['contact_subtitle']) || !empty($is_admin_on_own_page)): ?>
            <p class="small mb-3 text-muted" style="font-family: 'Inter', sans-serif; color: #64748b;"
                <?= !empty($is_admin_on_own_page) ? 'contenteditable="true" data-editable-field="contact_subtitle"' : ''; ?>>
                <?= htmlspecialchars($company['contact_subtitle'] ?? 'Podnadpis kontaktu'); ?>
            </p>
            <?php endif; ?>

            <?php
                    $addr = trim(!empty($company['contact_address'])
                        ? $company['contact_address']
                        : (($company['street'] ?? '') . ', ' . ($company['city'] ?? '')), ', ');
    if (!empty($addr) && $addr !== ','): ?>
            <div class="pm-map mb-3 overflow-hidden shadow-sm"
                style="border: 1px solid #e5e7eb; border-radius: 12px;">
                <iframe loading="lazy"
                    src="https://maps.google.com/maps?q=<?= urlencode($addr); ?>&t=m&z=15&output=embed" title="Mapa"
                    allowfullscreen allow="geolocation" style="width:100%; min-height:180px; border:none; display: block;"></iframe>
            </div>
            <?php else: ?>
            <div class="pm-map d-flex align-items-center justify-content-center mb-3 bg-light"
                style="background: #f8fafc; min-height: 180px; border: 1px solid #e5e7eb; border-radius: 12px;">
                <div class="text-center text-muted small">
                    <i class="fas fa-map-marker-slash mb-2 d-block fa-2x opacity-50"></i>
                    Poloha zatiaľ nie je zadaná
                </div>
            </div>
            <?php endif; ?>

            <div class="d-flex flex-column gap-2">
                <div>
                    <p class="fw-bold mb-1" style="font-family: 'Outfit', sans-serif; font-size: 1.05rem; color: #111827;"><?= htmlspecialchars($company['name'] ?? ''); ?></p>
                    <p class="small mb-2 text-muted" style="font-family: 'Inter', sans-serif; color: #64748b;"
                        <?= !empty($is_admin_on_own_page) ? 'contenteditable="true" data-editable-field="contact_address"' : ''; ?>>
                        <?= !empty($company['contact_address']) ? nl2br(htmlspecialchars($company['contact_address'])) : htmlspecialchars($addr); ?>
                    </p>
                </div>

                <?php $ph = $company['contact_phone'] ?? $company['phone'] ?? '';
    if (!empty($ph)): ?>
                <a href="tel:<?= preg_replace('/\s+/', '', $ph); ?>"
                    class="d-flex align-items-center gap-2 text-decoration-none py-1"
                    style="font-size:0.92rem; color: #111827;"
                    <?= !empty($is_admin_on_own_page) ? 'contenteditable="true" data-editable-field="contact_phone"' : ''; ?>>
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                        style="width:32px; height:32px; background: #eff6ff; color: #0d6efd; flex-shrink: 0;">
                        <i class="fas fa-phone-alt" style="font-size:0.8rem;"></i>
                    </div>
                    <span class="fw-medium"><?= htmlspecialchars($ph); ?></span>
                </a>
                <?php endif; ?>

                <?php $em = $company['contact_email'] ?? $company['email'] ?? '';
    if (!empty($em)): ?>
                <a href="mailto:<?= htmlspecialchars($em); ?>"
                    class="d-flex align-items-center gap-2 text-decoration-none py-1 mt-1"
                    style="font-size:0.92rem; color: #111827;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                        style="width:32px; height:32px; background: #eff6ff; color: #0d6efd; flex-shrink: 0;">
                        <i class="far fa-envelope" style="font-size:0.8rem;"></i>
                    </div>
                    <span class="fw-medium"><?= htmlspecialchars($em); ?></span>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Opening Hours -->
        <div class="pm-card p-4 reveal-up" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
            <h5 class="fw-bold mb-3" style="font-family: 'Outfit', sans-serif; color: #111827;">
                <i class="far fa-clock text-primary me-2" style="color: #0d6efd !important;"></i> Otváracie hodiny
            </h5>
            <?php
            $hours = isset($company_id) ? $GLOBALS['app']->get(Booking::class)->getOpeningHours($company_id) : [];
    $today = (int) date('N');
    $days = [1 => 'Pondelok', 2 => 'Utorok', 3 => 'Streda', 4 => 'Štvrtok', 5 => 'Piatok', 6 => 'Sobota', 7 => 'Nedeľa'];
    foreach ($days as $num => $dayName): ?>
            <div
                class="pm-hours-row <?= ($num == $today) ? 'is-today' : ''; ?> d-flex justify-content-between align-items-center px-3 py-2 rounded-3 mb-2"
                style="<?= ($num == $today) ? 'background: #eff6ff; border: 1px solid #bfdbfe;' : 'background: #ffffff; border: 1px solid #f1f5f9;'; ?>">
                <span class="pm-day"
                    style="font-size:0.9rem; <?= ($num == $today) ? 'color: #1d4ed8; font-weight:700;' : 'color: #4b5563; font-weight: 500;'; ?>">
                    <?= $dayName; ?>
                    <?= ($num == $today) ? '<small class="ms-1 fw-bold">(dnes)</small>' : ''; ?>
                </span>
                <?php if (!empty($hours[$num]) && empty($hours[$num]['is_closed']) && !empty($hours[$num]['open_time'])): ?>
                <span class="fw-bold"
                    style="font-size:0.9rem; <?= ($num == $today) ? 'color: #1d4ed8;' : 'color: #111827;'; ?>">
                    <?= substr($hours[$num]['open_time'], 0, 5) . ' – ' . substr($hours[$num]['close_time'], 0, 5); ?>
                </span>
                <?php else: ?>
                <span class="badge bg-danger-subtle text-danger" style="background: #fef2f2 !important; color: #ef4444 !important; font-size: 0.75rem; font-weight: 700; padding: 4px 8px; border-radius: 6px;">ZATVORENÉ</span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Owner Profile Card -->
        <?php if (!empty($company_owner) && !empty($company_owner['id'])):
            $owner_img = !empty($company_owner['user_profile']) ? Media::getCompanyUrl($company_owner['user_profile']) : 'https://ui-avatars.com/api/?name=' . urlencode($company_owner['firstname'] . '+' . $company_owner['lastname']) . '&background=random&color=fff';
            $owner_url = '/profile?id=' . (int) $company_owner['id'];
            ?>
        <div class="pm-card p-4 reveal-up text-center" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
            <h5 class="fw-bold mb-3" style="font-family: 'Outfit', sans-serif; color: #111827;">
                <i class="fas fa-user-circle text-primary me-2" style="color: #0d6efd !important;"></i> Majiteľ
            </h5>
            <div class="mb-3 d-flex justify-content-center">
                <img src="<?= htmlspecialchars($owner_img); ?>" alt="Majiteľ" class="rounded-circle shadow-sm"
                    style="width: 72px; height: 72px; object-fit: cover; border: 3px solid #0d6efd;">
            </div>
            <h6 class="fw-bold mb-1" style="font-family: 'Outfit', sans-serif; font-size: 1.05rem; color: #111827;">
                <?= htmlspecialchars($company_owner['firstname'] . ' ' . $company_owner['lastname']); ?>
            </h6>
            <p class="small mb-3 text-muted" style="color: #64748b;">Prečítajte si viac o majiteľovi tejto prevádzky.</p>
            <a href="<?= $owner_url ?>" rel="noopener" class="btn-lnd-outline btn w-100 justify-content-center"
                style="border-radius: 8px !important; font-size: 0.875rem; padding: 8px 16px; text-decoration: none;">
                <i class="fas fa-user-alt me-2"></i> Zobraziť profil
            </a>
        </div>
        <?php endif; ?>

        <!-- Help / Chat -->
        <div class="pm-card p-4 reveal-up text-center" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
            <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background: #eff6ff; color: #0d6efd;">
                <i class="fas fa-headset fa-2x"></i>
            </div>
            <h5 class="fw-bold mb-2" style="font-family: 'Outfit', sans-serif; color: #111827;">Potrebujete pomoc?</h5>
            <p class="small mb-4 text-muted" style="color: #64748b;">Máte otázky? Sme tu pre vás a radi pomôžeme.</p>
            <?php if (!empty($company_admin_username)): ?>
            <?php if ($is_logged_in ?? false): ?>
            <a href="<?= PANEL_URL; ?>/chat?user_name=<?= urlencode($company_admin_username); ?>"
                class="btn-lnd-primary btn w-100 justify-content-center" style="border-radius: 8px !important; padding: 10px 16px; text-decoration: none;">
                <i class="fas fa-comment-dots me-2"></i> Napísať nám
            </a>
            <?php else: ?>
            <button type="button" class="btn-lnd-primary btn w-100 justify-content-center booking-auth-required"
                style="border-radius: 8px !important; padding: 10px 16px; text-decoration: none;">
                <i class="fas fa-comment-dots me-2"></i> Napísať nám
            </button>
            <?php endif; ?>
            <?php else: ?>
            <a href="mailto:<?= htmlspecialchars($company['contact_email'] ?? $company['email'] ?? ''); ?>"
                class="btn-lnd-primary btn w-100 justify-content-center" style="border-radius: 8px !important; padding: 10px 16px; text-decoration: none;">
                <i class="far fa-envelope me-2"></i> Kontaktovať e-mailom
            </a>
            <?php endif; ?>
        </div>
    </div> <!-- End sticky div -->
</div> <!-- End col-lg-4 -->