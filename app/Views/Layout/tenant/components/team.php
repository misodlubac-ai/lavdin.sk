<?php

/**
 * View: Layout/tenant/components/team
 * Tenant Storefront Staff Team Roster
 *
 * Architectural Role:
 * Staff team members gallery with employee photos, professional titles, specialties, and direct booking links.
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
 * @var array          $employees             Active staff members list
 */
?>
<!-- Team -->
<?php

use App\Models\Media;
use App\Models\Employee;

$employees_list = [];
try {
    $employees_list = isset($company_id) ? Employee::getAll($company_id) : [];
} catch (Throwable $e) {
}
if (!empty($employees_list)): ?>
    <div class="pm-card reveal-up p-4 p-lg-5" id="nas-tim" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <p class="pm-section-label mb-1 text-primary fw-bold" style="font-size: 0.85rem; letter-spacing: 1px; text-transform: uppercase; color: #0d6efd !important;">Tím</p>
                <h4 class="fw-bold mb-0" style="font-family: 'Outfit', sans-serif; color: #111827;">
                    <i class="fas fa-users-cog me-2 text-primary" style="color: #0d6efd !important;"></i> Naši odborníci
                </h4>
            </div>
            <?php if ($is_admin_on_own_page ?? false): ?>
                <a href="/admin/employees" class="btn btn-sm btn-outline-primary px-3" style="border-radius: 8px !important;">
                    <i class="fas fa-user-plus me-1"></i> Spravovať tím
                </a>
            <?php endif; ?>
        </div>
        <div class="row g-3">
            <?php foreach ($employees_list as $emp):
                $emp_img = !empty($emp['image'])
                    ? Media::getCompanyUrl($emp['image'], '')
                    : 'https://i.pravatar.cc/150?u=' . $emp['id'];
                ?>
                <div class="col-sm-6">
                    <div class="pm-team-card h-100 d-flex flex-column justify-content-between" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                        <div>
                            <img src="<?= htmlspecialchars($emp_img); ?>" alt="<?= htmlspecialchars($emp['firstname']); ?>"
                                class="pm-team-avatar rounded-circle" style="width: 88px; height: 88px; object-fit: cover; margin: 0 auto 16px; border: 2px solid #e5e7eb; display: block;">
                            <div class="fw-bold" style="font-family: 'Outfit', sans-serif; font-size: 1.05rem; color: #111827;">
                                <?= htmlspecialchars($emp['firstname'] . ' ' . $emp['lastname']); ?>
                            </div>
                            <div class="text-primary fw-semibold" style="font-size: 0.85rem; margin-top: 4px; color: #0d6efd !important;">
                                <?= htmlspecialchars($emp['position'] ?? 'Profesionál'); ?>
                            </div>
                            <?php if (!empty($emp['bio']) || !empty($emp['description'])): ?>
                                <p class="text-muted small mt-2 mb-0" style="font-family: 'Inter', sans-serif; font-size: 0.82rem; line-height: 1.5; color: #64748b;">
                                    <?= htmlspecialchars($emp['bio'] ?? $emp['description']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <?php
                        $company_id_val = (int) ($company_id ?? ($company['id'] ?? 0));
                $has_booking = isset($has_booking) ? (bool)$has_booking : (function_exists('company_has_module') ? company_has_module($company_id_val, 'booking') : true);
                ?>
                        <?php if ($has_booking): ?>
                        <a href="/booking?company=<?= (int) ($company_id ?? 0); ?>&employee=<?= (int) $emp['id']; ?>"
                            class="btn-lnd-primary btn btn-sm w-100 mt-3" style="font-size: 0.8rem; padding: 7px 14px; border-radius: 8px !important; text-decoration: none;" data-no-transition>
                            <i class="fas fa-calendar-check me-1"></i> Rezervovať
                        </a>
                        <?php else: ?>
                        <a href="#kontakt"
                            class="btn btn-outline-primary btn-sm w-100 mt-3" style="font-size: 0.8rem; padding: 7px 14px; border-radius: 8px !important; text-decoration: none;">
                            <i class="fas fa-envelope me-1"></i> Kontaktovať
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php else: ?>
    <div class="pm-card reveal-up text-center p-5" id="nas-tim" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
        <i class="fas fa-users fa-3x mb-3 text-muted opacity-50"></i>
        <p class="text-muted mb-0 fw-medium">Náš tím sa pripravuje.</p>
    </div>
<?php endif; ?>