<?php

/**
 * View: Admin/settings_modules/locations
 * Admin Settings Salon Branches & Physical Addresses
 *
 * Architectural Role:
 * Multi-location salon branches manager configuring physical street addresses, GPS map markers, and parking guidelines.
 *
 * Layout Mode:
 * Partial settings module included in Admin/settings.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings.php
 * - Modals: app/Views/Modals/Admin_settings_modules_locations_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $locations             Salon physical branch locations
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="tab-pane fade <?= (!empty($active_view) && $active_view === 'locations' ? 'show active' : ''); ?>"
    id="v-pills-locations">
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div
            class="card-header card border-bottom-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0"><i class="fas fa-map-marker-alt text-primary me-2"></i> Pobočky</h5>
            <button type="button" class="btn btn-primary btn-sm rounded-pill fw-bold btn-add-location"
                data-bs-toggle="modal" data-bs-target="#locationModal">
                <i class="fas fa-plus me-1"></i> Pridať pobočku
            </button>
        </div>
        <div class="card-body px-4 pb-4">
            <p class="text-muted small mb-4">
                Správa viacerých pobočiek pod jedným účtom. Priraďte zamestnancov a služby k špecifickým lokalitám.
            </p>

            <?php if (empty($locations)): ?>
            <div class="alert alert-light text-center border p-5 rounded-3">
                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex justify-content-center align-items-center mb-3"
                    style="width: 60px; height: 60px;">
                    <i class="fas fa-map-marked-alt fs-3"></i>
                </div>
                <h6 class="fw-bold">Zatiaľ nemáte žiadne pobočky</h6>
                <p class="text-muted small mb-0">Kliknite na "Pridať pobočku" pre vytvorenie vašej prvej pobočky.</p>
            </div>
            <?php else: ?>
            <div class="row g-3">
                <?php foreach ($locations as $loc): ?>
                <div class="col-md-6">
                    <div class="card h-100 border shadow-none rounded-3 position-relative">
                        <?php if ($loc['is_primary']): ?>
                        <span
                            class="position-absolute top-0 end-0 translate-middle badge rounded-pill bg-success mt-2 me-2">
                            Primárna
                        </span>
                        <?php endif; ?>
                        <div class="card-body p-3 d-flex align-items-start gap-3">
                            <div class="bg-light rounded p-2 text-muted">
                                <i class="fas fa-building fs-4"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1"><?= htmlspecialchars($loc['name']) ?></h6>
                                <p class="small text-muted mb-0">
                                    <?= htmlspecialchars($loc['address']) ?>, <?= htmlspecialchars($loc['city']) ?>
                                    <?= htmlspecialchars($loc['zip']) ?>
                                </p>
                            </div>
                        </div>
                        <div class="card-footer card border-top p-2 text-end">
                            <button type="button"
                                class="btn btn-sm btn-link text-primary text-decoration-none btn-edit-location"
                                data-location='<?= htmlspecialchars(json_encode($loc), ENT_QUOTES, "UTF-8") ?>'
                                data-bs-toggle="modal" data-bs-target="#locationModal">Upraviť</button>
                            <button type="button"
                                class="btn btn-sm btn-link text-danger text-decoration-none btn-delete-location"
                                data-location-id="<?= $loc['id'] ?>">Odstrániť</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/Modals/Admin_settings_modules_locations_modals.php'; ?>