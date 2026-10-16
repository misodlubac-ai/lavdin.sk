<?php

/**
 * View: Modals/Superadmin_users_modals
 * Superadmin Global User Management Modals
 *
 * Architectural Role:
 * Modal dialogues for manually editing user email addresses, triggering password reset links, and adjusting roles.
 *
 * Layout Mode:
 * Modal dialog component included in Superadmin/users.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminUsersController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Superadmin/users.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Modal: User Edit/View -->
<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content cat-style-34">
            <div class="modal-header pb-0 cat-style-35">
                <h5 class="modal-title fw-bold d-flex align-items-center cat-style-36" id="userModalTitle">Upraviť
                    užívateľa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 pt-3">
                <form id="userForm">
                    <input type="hidden" id="userId" name="user_id">

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label text-muted small fw-semibold">Používateľské meno</label>
                            <input type="text" class="form-control" id="userUsername" name="username" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label text-muted small fw-semibold">Rola</label>
                            <select class="form-select" id="userRole" name="role">
                                <option value="superadmin">Superadmin</option>
                                <option value="company_admin">Company Admin</option>
                                <option value="employee">Zamestnanec</option>
                                <option value="user">Užívateľ</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-semibold">Email</label>
                        <input type="email" class="form-control" id="userEmail" name="email" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label text-muted small fw-semibold">Meno</label>
                            <input type="text" class="form-control" id="userFirstname" name="firstname">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label text-muted small fw-semibold">Priezvisko</label>
                            <input type="text" class="form-control" id="userLastname" name="lastname">
                        </div>
                    </div>

                    <div class="mb-3" id="passwordGroup" style="display:none;">
                        <label class="form-label text-muted small fw-semibold">Heslo (pre nového užívateľa)</label>
                        <input type="password" class="form-control" id="userPassword" name="password">
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="sendActivation" name="send_activation"
                                value="1" checked>
                            <label class="form-check-label small" for="sendActivation">
                                Poslať aktivačný email
                            </label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0 justify-content-between">
                <a href="#" id="btnImpersonateModal" class="btn btn-outline-primary" style="display: none;"><i
                        class="fas fa-user-secret me-1"></i> Prihlásiť sa ako</a>
                <div>
                    <button type="button" class="btn btn-light me-2" data-bs-dismiss="modal">Zrušiť</button>
                    <button type="button" class="btn btn-primary px-4" id="btnSaveUser">Uložiť</button>
                </div>
            </div>
        </div>
    </div>
</div>