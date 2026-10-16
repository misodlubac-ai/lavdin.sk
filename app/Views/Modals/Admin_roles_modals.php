<?php

/**
 * View: Modals/Admin_roles_modals
 * Admin Staff Roles & Permissions Modals
 *
 * Architectural Role:
 * Modal dialogues for defining customized employee permission roles, managing access checkboxes, and assigning staff members.
 *
 * Layout Mode:
 * Modal dialog component included in Admin/roles.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminRolesController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/roles.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Role Modal -->
<div class="modal fade" id="roleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-1px">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="roleModalTitle">Nová Rola</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-3">
                <form id="roleForm" class="js-role-form">
                    <input type="hidden" id="role_id" name="role_id" value="">

                    <div class="mb-4">
                        <label class="form-label fw-bold small">Názov Role (napr. "Manažér")</label>
                        <input type="text" class="form-control rounded-1px" id="role_name" required>
                    </div>

                    <label class="form-label fw-bold small mb-3">Zaškrtnite povolené moduly</label>
                    <div class="row g-2 px-1">
                        <?php foreach ($available_permissions ?? [] as $key => $label): ?>
                            <div class="col-12">
                                <!-- UPDATE 2 [ROLE-001]: close the wrapper class attribute so permission checkboxes render as real inputs. -->
                                <div class="form-check p-2 border rounded-1px">
                                    <input class="form-check-input ms-0 me-3 role-permission-cb" type="checkbox" value="<?= $key ?>" id="perm_<?= $key ?>">
                                    <label class="form-check-label fw-medium w-100" style="cursor:pointer;" for="perm_<?= $key ?>">
                                        <?= htmlspecialchars($label) ?>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mt-4 pt-3 border-top text-end">
                        <button type="button" class="btn btn-light me-2 rounded-1px" data-bs-dismiss="modal">Zrušiť</button>
                        <button type="submit" class="btn btn-primary rounded-1px" id="btnSaveRole">Uložiť</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
