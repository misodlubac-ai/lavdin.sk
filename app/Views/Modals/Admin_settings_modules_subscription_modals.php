<?php

/**
 * View: Modals/Admin_settings_modules_subscription_modals
 * Admin Subscription Upgrade Modals
 *
 * Architectural Role:
 * Modal dialogues for upgrading tenant subscription plans, switching billing intervals (monthly/annual), and launching Stripe Checkout.
 *
 * Layout Mode:
 * Modal dialog component included in Admin/settings_modules/subscription.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings_modules/subscription.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Cancel Subscription Confirmation Modal -->
        <div class="modal fade" id="cancelSubscriptionModal" tabindex="-1" aria-labelledby="cancelSubscriptionModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow-lg" >
                    <div class="modal-body p-5 text-center">
                        <div
                            style="width: 70px; height: 70px; margin: 0 auto 20px; background: #fef2f2;  display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-exclamation-triangle text-danger" style="font-size: 1.75rem;"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Naozaj chcete zrušiť predplatné?</h4>
                        <p class="text-muted mb-4">Po zrušení predplatného:</p>
                        <ul class="list-unstyled text-start small text-muted mb-4 mx-auto" style="max-width: 350px;">
                            <li class="mb-2"><i class="fas fa-times text-danger me-2"></i> Stratíte prístup k dashboardu
                            </li>
                            <li class="mb-2"><i class="fas fa-times text-danger me-2"></i> Vaša verejná stránka bude
                                deaktivovaná</li>
                            <li class="mb-2"><i class="fas fa-times text-danger me-2"></i> Existujúce rezervácie nebudú
                                ovplyvnené</li>
                            <li class="mb-2"><i class="fas fa-info-circle text-primary me-2"></i> Prístup zostáva aktívny do
                                konca fakturačného obdobia</li>
                        </ul>
                        <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center">
                            <button type="button" class="btn btn-outline-secondary px-4 py-2 fw-bold"
                                data-bs-dismiss="modal">
                                <i class="fas fa-arrow-left me-1"></i> Nie, ponechať
                            </button>
                            <button type="button" class="btn btn-danger px-4 py-2 fw-bold shadow-sm"
                                id="confirmCancelSubscription">
                                <i class="fas fa-times-circle me-1"></i> Áno, zrušiť predplatné
                            </button>
                        </div>
                        <div id="cancelSubscriptionSpinner" class="mt-3 d-none">
                            <div class="spinner-border spinner-border-sm text-danger" role="status">
                                <span class="visually-hidden">Načítavam...</span>
                            </div>
                            <span class="text-muted small ms-2">Spracovávam zrušenie...</span>
                        </div>
                        <div id="cancelSubscriptionError" class="alert alert-danger mt-3 d-none small"></div>
                    </div>
                </div>
            </div>
        </div>
