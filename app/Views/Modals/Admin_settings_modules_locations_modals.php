<?php

/**
 * View: Modals/Admin_settings_modules_locations_modals
 * Admin Salon Branches & Locations Modals
 *
 * Architectural Role:
 * Modal dialogues for adding salon branches, setting geographic coordinates, and configuring branch operating hours.
 *
 * Layout Mode:
 * Modal dialog component included in Admin/settings_modules/locations.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings_modules/locations.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Modal for Location -->
<div class="modal fade" id="locationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="locationModalTitle">Pridať pobočku</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="locationFormWrapper">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" id="loc_action" value="add_location">
                    <input type="hidden" name="location_id" id="loc_id" value="">

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Názov pobočky <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="loc_name" id="loc_name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Adresa</label>
                        <input type="text" class="form-control" name="loc_address" id="loc_address" placeholder="Napr. Hlavná 10">
                    </div>

                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-bold small">Mesto</label>
                            <input type="text" class="form-control" name="loc_city" id="loc_city">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold small">PSČ</label>
                            <input type="text" class="form-control" name="loc_zip" id="loc_zip">
                        </div>
                    </div>

                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_primary" id="loc_is_primary">
                        <label class="form-check-label small" for="loc_is_primary">Nastaviť ako primárnu pobočku</label>
                    </div>

                    <div class="mt-4 text-end">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Zrušiť</button>
                        <button type="button" class="btn btn-primary rounded-pill px-4" id="locationSubmitBtn">Uložiť</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
