<?php

/**
 * View: Modals/Admin_dashboard_subdomain_onboarding_modals
 * Admin Dashboard Subdomain Onboarding Modals
 *
 * Architectural Role:
 * Modal wizard assisting new tenant businesses in selecting salon subdomain, connecting custom domains, and verifying DNS records.
 *
 * Layout Mode:
 * Modal dialog component included in Admin/dashboard/subdomain_onboarding.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminIndexController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/dashboard/subdomain_onboarding.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="modal fade" id="subdomainOnboardingModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg" >
            <div class="modal-body p-4 p-md-5 text-center">
                <div class="mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle mb-3"
                        style="width: 80px; height: 80px;">
                        <i class="fas fa-globe fs-1"></i>
                    </div>
                    <h3 class="fw-bold">Vyberte si svoju webovú adresu</h3>
                    <p class="text-muted">Gratulujeme k založeniu profilu! Predtým, než začnete, zvoľte si alias,
                        pod ktorým vás vaši zákazníci nájdu.</p>
                </div>

                <form id="subdomainOnboardingForm">
                    <?php csrf_field(); ?>
                    <div class="input-group input-group-lg mb-3">
                        <span class="input-group-text border-end-0 text-muted fs-6">https://</span>
                        <input type="text" name="subdomain" id="newSubdomainInput"
                            class="form-control border-start-0 border-end-0 fw-bold text-center ps-0 pe-0"
                            placeholder="vas-nazov" required pattern="[a-z0-9-]+" style="box-shadow: none;">
                        <span class="input-group-text border-start-0 text-muted fs-6">.<?= APP_DOMAIN ?></span>
                    </div>
                    <div id="subdomainError" class="text-danger small fw-bold mb-4" style="display:none;"></div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold" >
                        Uložiť a pokračovať <i class="fas fa-arrow-right ms-2"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>