<?php

/**
 * View: Modals/Public_Miscellaneous_profile_modals
 * Public Profile Inquiry Modals
 *
 * Architectural Role:
 * Modal dialogues for sending direct customer inquiries and messages to salon providers.
 *
 * Layout Mode:
 * Modal dialog component included in Public/Miscellaneous/profile.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MiscellaneousController::profile().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Public/Miscellaneous/profile.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="modal fade" id="redirectModal" tabindex="-1" aria-labelledby="redirectModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content shadow-lg rounded-1">
                    <div class="modal-header pb-0">
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
                    </div>
                    <div class="modal-body p-4 text-center pt-0">
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-4"
                            style="width: 80px; height: 80px;">
                            <i class="fas fa-external-link-alt fa-3x"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Otvoriť v administrácii?</h4>
                        <p class="text-muted mb-4">Ste prihlásený. Chcete otvoriť tento profil v prostredí administrácie pre
                            viac možností?</p>
                        <div class="d-flex justify-content-center gap-3">
                            <button type="button" class="btn btn-light px-4 py-2 rounded-pill fw-bold"
                                data-bs-dismiss="modal">Zostať tu</button>
                            <a href="<?= htmlspecialchars($redirect_target) ?>"
                                class="btn btn-primary px-4 py-2 rounded-pill fw-bold shadow-sm">Prejsť do administrácie</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
