<?php

/**
 * View: Admin/settings_modules/team
 * Admin Settings Staff Team Management
 *
 * Architectural Role:
 * Staff team roster editor for creating employee profiles, defining work shifts, setting commission rates, and assigning services.
 *
 * Layout Mode:
 * Partial settings module included in Admin/settings.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $employees             Salon staff team member entities
 * @var string         $current_csrf_token    CSRF protection token
 */
if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'team' ? 'show active' : ''; ?>" id="v-pills-team" role="tabpanel">
    <div class="settings-module-header">
        <div class="settings-module-icon"><i class="fas fa-users"></i></div>
        <div>
            <h3 class="settings-module-title">Tím a personál</h3>
            <p class="settings-module-desc">Správa zamestnancov a ich prístupov do systému.</p>
        </div>
        <div class="ms-auto">
            <button type="button" class="btn btn-modern btn-sm collapsed" data-bs-toggle="collapse"
                data-bs-target="#collapseAddEmployee" id="btnAddEmployeeToggle">
                <i class="fas fa-plus me-2"></i><span>Pridať zamestnanca</span>
            </button>
        </div>
    </div>
    <div class="collapse mb-4" id="collapseAddEmployee">
        <div class="card-modern shadow-sm p-4"
            style="border-left: 4px solid #2563eb !important; ">
            <h5 class="fw-bold mb-4" id="employeeFormTitle">Pridať nového zamestnanca</h5>
            <div class="row g-3">
                <input type="hidden" name="employee_id" value="" id="employee_id_field">

                <div class="col-md-6">
                    <label class="small fw-bold">Meno</label>
                    <input type="text" name="emp_firstname" id="emp_firstname" class="input-modern rounded-1px">
                </div>
                <div class="col-md-6">
                    <label class="small fw-bold">Priezvisko</label>
                    <input type="text" name="emp_lastname" id="emp_lastname" class="input-modern rounded-1px">
                </div>
                <div class="col-md-6">
                    <label class="small fw-bold">Email</label>
                    <input type="email" name="emp_email" id="emp_email" class="input-modern rounded-1px">
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="emp_is_active" name="emp_is_active"
                            value="1" checked>
                        <label class="form-check-label fw-bold" for="emp_is_active">Aktívny
                            zamestnanec</label>
                        <div class="small text-muted">Neaktívny zamestnanec sa nebude zobrazovať v ponuke rezervácií.
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="small fw-bold">Telefón</label>
                    <input type="text" name="emp_phone" id="emp_phone" class="input-modern rounded-1px">
                </div>
                <div class="col-md-6">
                    <label class="small fw-bold">Pozícia</label>
                    <input type="text" name="emp_position" id="emp_position" class="input-modern rounded-1px"
                        placeholder="Napr. Senior Stylist">
                </div>
                <div class="col-md-12">
                    <!-- UPDATE 2 [TEAM-PHOTO-001]: the backend already expects emp_image_file; wire the existing upload flow instead of a dead URL field. -->
                    <label class="small fw-bold" for="emp_image_file">Profilová fotografia</label>
                    <input type="hidden" name="profile_image_existing" id="emp_image_existing" value="">
                    <input type="file" name="emp_image_file" id="emp_image_file" class="input-modern rounded-1px"
                        accept="image/jpeg,image/png,image/webp,image/gif">
                    <div class="small text-muted mt-1">JPEG, PNG, WebP alebo GIF, maximálne 5 MB. Pri úprave bez novej fotografie zostane pôvodná.</div>
                    <img id="emp_image_preview" alt="Náhľad profilovej fotografie" class="mt-2 d-none" style="width:96px;height:96px;object-fit:cover;">
                    <div id="emp_image_current_wrap" class="small text-muted mt-2 d-none">
                        Aktuálna fotografia: <span id="emp_image_current_name"></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="small fw-bold">Zobrazovaný Titul (Voliteľné)</label>
                    <input type="text" name="display_title" id="emp_display_title" class="input-modern rounded-1px" placeholder="Napr. Hair Stylist, Master">
                </div>
                <div class="col-md-12">
                    <label class="small fw-bold">Krátke Bio / Popis</label>
                    <textarea name="emp_description" id="emp_description" class="input-modern rounded-1px" rows="3" placeholder="Pár viet o zamestnancovi pre zákazníkov..."></textarea>
                </div>

                <div class="col-12" id="employeeAccessSection">
                    <hr class="my-3 opacity-10">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="create_access_check" name="create_access"
                            value="1">
                        <label class="form-check-label fw-bold" for="create_access_check">Vytvoriť prístup do
                            systému
                            (Login)</label>
                        <div class="small text-muted">Zamestnanec sa bude môcť prihlásiť a
                            spravovať svoje rezervácie.</div>
                    </div>
                    <div id="password_wrap" style="display:none;">
                        <div class="dash-input-group mb-3">
                            <label class="small fw-bold text-primary">Prístupové heslo</label>
                            <input type="password" name="password" class="input-modern border-primary rounded-1px" placeholder="Zadajte heslo pre zamestnanca">
                        </div>
                        <div class="dash-input-group mb-3">
                            <label class="small fw-bold text-primary">Vlastná Rola / Prístupové Oprávnenia</label>
                            <select name="company_role_id" id="emp_company_role_id" class="form-select border-primary rounded-1px">
                                <option value="">Základný prístup (Len vlastné rezervácie)</option>
                                <?php if (!empty($available_roles)): foreach ($available_roles as $ar): ?>
                                    <option value="<?= $ar['id'] ?>"><?= htmlspecialchars($ar['name']) ?></option>
                                <?php endforeach; endif; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <label class="small fw-bold mb-3 d-block">Poskytované služby</label>
                    <div class="row g-2 px-1">
                        <?php foreach ($services as $svc): ?>
                            <div class="col-md-4 col-6">
                                <div class="form-check p-2 border rounded-0 bg-opacity-10 mb-0 rounded-1px">
                                    <input class="form-check-input ms-0 me-2 emp-service-checkbox" type="checkbox"
                                        name="services[]" value="<?= $svc['id'] ?>" id="svc_<?= $svc['id'] ?>">
                                    <label class="form-check-label small fw-medium" for="svc_<?= $svc['id'] ?>">
                                        <?= htmlspecialchars($svc['name']) ?>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-12 text-end mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-light px-4 fw-bold me-2 rounded-1px"
                        id="btnCancelEmployee">Zrušiť</button>
                    <button type="submit" name="Employee::add" value="1"
                        class="btn btn-modern px-5 fw-bold rounded-1px" id="btnSubmitEmployee">Uložiť
                        zamestnanca</button>
                </div>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover border">
            <thead >
                <tr>
                    <th>Meno</th>
                    <th>Pozícia</th>
                    <th>Prístup</th>
                    <th class="text-end">Akcie</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($employees)): ?>
                    <tr>
                        <td colspan="4" class="text-center py-4 text-muted">Zatiaľ nemáte žiadnych zamestnancov.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($employees as $e):
                        $emp_svc_ids = $services_by_employee_map[$e['id']] ?? [];
                        ?>
                        <tr>
                            <td class="fw-bold">
                                <?= htmlspecialchars($e['firstname'] . ' ' . $e['lastname']) ?>
                            </td>
                            <td><?= htmlspecialchars($e['position']) ?></td>
                            <td>
                                <?php if ($e['user_id']): ?>
                                    <span class="badge badge-premium bg-success-soft"><i class="fas fa-check-circle me-1"></i> Má prístup</span>
                                    <?php if (!empty($e['company_role_id'])):
                                        $roleName = '';
                                        foreach ($available_roles as $ar) {
                                            if ($ar['id'] == $e['company_role_id']) {
                                                $roleName = $ar['name'];
                                                break;
                                            }
                                        }
                                        ?>
                                        <div class="small text-muted mt-1 fw-bold"><?= htmlspecialchars($roleName) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge badge-premium text-muted border">Bez prístupu</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-modern-outline me-1 btn-edit-employee"
                                    data-id="<?= $e['id'] ?>" data-firstname="<?= htmlspecialchars($e['firstname']) ?>"
                                    data-lastname="<?= htmlspecialchars($e['lastname']) ?>"
                                    data-email="<?= htmlspecialchars($e['email']) ?>"
                                    data-phone="<?= htmlspecialchars($e['phone'] ?? '') ?>"
                                    data-position="<?= htmlspecialchars($e['position'] ?? '') ?>"
                                    data-image="<?= htmlspecialchars($e['profile_image'] ?? '') ?>"
                                    data-description="<?= htmlspecialchars($e['description'] ?? '') ?>"
                                    data-display_title="<?= htmlspecialchars($e['display_title'] ?? '') ?>"
                                    data-company_role_id="<?= $e['company_role_id'] ?? '' ?>"
                                    data-is_active="<?= $e['is_active'] ?>" data-services='<?= json_encode($emp_svc_ids) ?>'>
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="submit" name="Employee::delete_action" value="<?= $e['id'] ?>"
                                    class="btn btn-sm btn-outline-danger js-confirm-delete"
                                    data-confirm="Naozaj chcete zmazať tohto zamestnanca?">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>