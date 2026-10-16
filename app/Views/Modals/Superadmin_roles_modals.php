<?php



/**
 * View: Modals/Superadmin_roles_modals
 * Superadmin System Roles Modals
 *
 * Architectural Role:
 * Modal dialogues for managing platform RBAC roles, permission flags, and access rule overrides.
 *
 * Layout Mode:
 * Modal dialog component included in Superadmin/roles.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminRolesController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Superadmin/roles.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 * @var array          $r                     Context variable
 */
?>
<!-- Permissions Modal -->
    <div class="modal fade" id="permsModal<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
            <div class="modal-content cat-style-34">
                <div class="modal-header pb-0 cat-style-35">
                    <div>
                        <h5 class="modal-title fw-bold d-flex align-items-center cat-style-36">Konfigurácia Oprávnení</h5>
                        <p class="text-muted mb-0 small">Upravujete práva pre rolu: <strong class="text-primary"><?= htmlspecialchars($r['display_name']) ?></strong></p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body p-4 pt-3">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="action" value="update_permissions">
                        <input type="hidden" name="role_id" value="<?= $r['id'] ?>">

                        <?php
                        $role_perms = ($db ?? false) ? $db->fetchAll("SELECT permission_id FROM role_permissions WHERE role_id = ?", [$r['id']]) : [];
$active_perms = array_column($role_perms ?? [], 'permission_id');
?>

                        <div class="row g-4">
                            <?php foreach ($grouped_permissions ?? [] as $group => $perms): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="card h-100 border-0 shadow-sm" >
                                        <div class="card-body p-4">
                                            <h6 class="permission-group-title">
                                                <i class="fas fa-folder-open me-2 text-primary"></i> <?= htmlspecialchars($group) ?>
                                            </h6>
                                            <div class="d-flex flex-column gap-3 mt-3">
                                                <?php foreach ($perms as $p): ?>
                                                    <div class="form-check form-switch m-0 d-flex align-items-start gap-3 p-3 border rounded hover-ion-all js-role-perm-row" style="cursor: pointer;" data-bs-target="perm<?= $r['id'] ?>_<?= $p['id'] ?>">
                                                        <input class="form-check-input fs-4 m-0 mt-1 flex-shrink-0 js-role-perm-cb" type="checkbox" role="switch" name="permissions[]"
                                                            value="<?= $p['id'] ?>" id="perm<?= $r['id'] ?>_<?= $p['id'] ?>"
                                                            <?= in_array($p['id'], $active_perms) ? 'checked' : '' ?>>
                                                        <label class="form-check-label w-100 m-0 js-role-perm-label" for="perm<?= $r['id'] ?>_<?= $p['id'] ?>" style="cursor: pointer;">
                                                            <span class="d-block fw-bold text-dark"><?= htmlspecialchars($p['name']) ?></span>
                                                            <span class="d-block text-muted mt-1 small lh-sm">
                                                                <?= htmlspecialchars($p['description']) ?>
                                                            </span>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                </div>
                <div class="modal-footer border-top-0 p-4">
                    <button type="button" class="btn btn-light px-4 fw-bold rounded-pill" data-bs-dismiss="modal">Zrušiť</button>
                    <button type="submit" class="btn btn-primary px-5 fw-bold rounded-pill shadow-sm">
                        <i class="fas fa-save me-2"></i> Uložiť Zmeny
                    </button>
                </div>
                </form>
            </div>
        </div>
    </div>

<!-- Create Role Modal -->
<div class="modal fade" id="createRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content cat-style-34">
            <div class="modal-header pb-0 cat-style-35">
                <div>
                    <h5 class="modal-title fw-bold d-flex align-items-center cat-style-36">Vytvoriť Novú Rolu</h5>
                    <p class="text-muted mb-0 small">Definujte základné informácie o novej roli v systéme. Po vytvorení budete môcť detailne nastaviť jej oprávnenia.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 pt-3">
                <form method="POST">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" value="create_role">

                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark">Zobrazovaný názov <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg border-0" name="display_name" placeholder="Napr. Hlavný Editor" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark">Interný názov <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text border-0 text-muted fw-bold">@</span>
                            <input type="text" class="form-control form-control-lg border-0 ps-2" name="name" placeholder="napr. main_editor" required pattern="[a-z0-9_]+">
                        </div>
                        <div class="form-text mt-2 text-muted small"><i class="fas fa-info-circle me-1"></i> Iba malé písmená bez diakritiky a podčiarkovníky.</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark">Popis roly</label>
                        <textarea class="form-control border-0" name="description" rows="3" placeholder="Krátky popis, na čo táto rola slúži..."></textarea>
                    </div>

                    <div class="d-grid mt-5">
                        <button type="submit" class="btn btn-primary btn-lg fw-bold rounded-pill shadow-sm">
                            Vytvoriť rolu a nastaviť oprávnenia <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
