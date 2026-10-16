<?php

/**
 * View: Admin/settings_modules/services
 * Admin Settings Service Menu Catalog Editor
 *
 * Architectural Role:
 * Comprehensive service menu editor for creating services, defining duration, setting standard/promotional prices, and assigning staff.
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
 * @var array          $services              Active salon services catalog
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'services' ? 'show active' : ''; ?>" id="v-pills-services" role="tabpanel">
    <div class="settings-module-header">
        <div class="settings-module-icon"><i class="fas fa-concierge-bell"></i></div>
        <div>
            <h3 class="settings-module-title">Zoznam služieb</h3>
            <p class="settings-module-desc">Spravujte vašu ponuku služieb pre zákazníkov.</p>
        </div>
        <div class="ms-auto">
            <button type="button" class="btn btn-modern btn-primary btn-sm collapsed" data-bs-toggle="collapse"
                data-bs-target="#collapseAddSvc" id="btnAddSvcToggle">
                <i class="fas fa-plus me-2"></i><span>Pridať službu</span>
            </button>
        </div>
    </div>
    <div class="collapse mb-4" id="collapseAddSvc">
        <div class="card-modern shadow-sm p-4"
            style="border-left: 4px solid #2563eb !important; ">
            <h5 class="fw-bold mb-4" id="serviceFormTitle">Pridať novú službu</h5>
            <div class="row g-3">
                <input type="hidden" name="service_id" id="service_id_field" value="">
                <div class="col-md-6">
                    <label class="small fw-bold">Názov</label>
                    <input type="text" name="svc_name" class="input-modern">
                </div>
                <div class="col-md-6">
                    <label class="small fw-bold">Kategória</label>
                    <select name="svc_category_id" class="form-select">
                        <option value="">Bez kategórie</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="small fw-bold">Cena (€)</label>
                    <input type="number" step="0.01" name="price" class="input-modern">
                </div>
                <div class="col-md-6">
                    <label class="small fw-bold">Trvanie (min)</label>
                    <input type="number" name="duration" class="input-modern">
                </div>
                <div class="col-md-6">
                    <label class="small fw-bold">Max. kapacita (osôb/termín)</label>
                    <input type="number" name="max_capacity" class="input-modern" value="1" min="1">
                </div>
                <div class="col-md-12">
                    <label class="small fw-bold">Popis služby</label>
                    <textarea name="svc_description" class="input-modern" rows="2"></textarea>
                </div>
                <div class="col-md-12">
                    <label class="small fw-bold mb-3 d-block mt-3">Zamestnanci vykonávajúci túto službu</label>
                    <div class="row g-2 px-1">
                        <?php foreach ($employees as $emp): ?>
                            <div class="col-md-4 col-6">
                                <div class="form-check p-2 border rounded-0 bg-opacity-10 mb-0 rounded-1px">
                                    <input class="form-check-input ms-0 me-2 svc-emp-checkbox" type="checkbox"
                                        name="assigned_employees[]" value="<?= $emp['id'] ?>" id="emp_<?= $emp['id'] ?>">
                                    <label class="form-check-label small fw-medium" for="emp_<?= $emp['id'] ?>">
                                        <?= htmlspecialchars($emp['firstname'] . ' ' . $emp['lastname']) ?>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($employees)): ?>
                            <div class="col-12 text-muted small"><i class="fas fa-info-circle me-1"></i> Zatiaľ nemáte
                                žiadnych zamestnancov. <a href="?view=team&group=operation">Pridajte ich v sekcii Tím</a>.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="form-check form-switch mt-1">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_fixed_slot_add_set"
                            name="is_fixed_slot" value="1">
                        <label class="form-check-label small fw-bold text-muted" for="is_fixed_slot_add_set">Fixné
                            termíny (skupinové stretnutia - napr. každú sobotu o 8:00)</label>
                    </div>
                    <div id="fixedSlotsContainer" class="mt-3 p-3 border rounded d-none">
                        <label class="small fw-bold mb-2 d-block">Zoznam termínov</label>
                        <div id="slotsList">
                            <!-- Slots will be added here -->
                        </div>
                        <button type="button" class="btn btn-sm btn-modern-outline mt-2" id="btnAddFixedSlot">
                            <i class="fas fa-plus me-1"></i> Pridať termín
                        </button>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="form-check form-switch mt-1">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_addon_add_set"
                            name="is_addon" value="1">
                        <label class="form-check-label small fw-bold text-muted" for="is_addon_add_set">Toto je
                            doplnková služba (Addon)</label>
                    </div>
                </div>
                <div class="col-12 text-end mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-light px-4 fw-bold me-2 rounded-1px" id="btnCancelServiceEdit"
                        style="display:none;">Zrušiť</button>
                    <button type="submit" name="add_service" value="1" id="btnSubmitService"
                        class="btn btn-modern px-4 fw-bold rounded-1px">Uložiť</button>
                </div>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle border">
            <thead>
                <tr>
                    <th>Služba</th>
                    <th>Cena</th>
                    <th>Trvanie</th>
                    <th>Kapacita</th>
                    <th class="text-end">Akcie</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($services)): ?>
                    <tr>
                        <td colspan="4" class="text-center py-4 text-muted">Zatiaľ ste nepridali žiadne služby.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($services as $s): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($s['name']) ?> <br>
                                <small
                                    class="text-muted fw-normal"><?= htmlspecialchars($s['category_name'] ?: 'Nezaradené') ?></small>
                                <?php if (!empty($s['is_fixed_slot'])): ?>
                                    <br><span class="badge bg-primary-subtle text-primary border-primary border-opacity-25 mt-1"
                                        style="font-size: 0.65rem;">FIXNÉ TERMÍNY</span>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format($s['price'], 2, ',', ' ') ?> €</td>
                            <td><?= $s['duration'] ?> min</td>
                            <td><span class="badge border"><?= $s['max_capacity'] ?? 1 ?> osôb</span></td>
                            <td class="text-end">
                                <?php $assigned_emps = $employee_services_map[$s['id']] ?? []; ?>
                                <button type="button" class="btn btn-sm btn-modern-outline me-1 btn-edit-service"
                                    data-id="<?= $s['id'] ?>" data-name="<?= htmlspecialchars($s['name']) ?>"
                                    data-category="<?= $s['category_id'] ?>" data-price="<?= $s['price'] ?>"
                                    data-duration="<?= $s['duration'] ?>" data-capacity="<?= $s['max_capacity'] ?>"
                                    data-description="<?= htmlspecialchars($s['description'] ?? '') ?>"
                                    data-isfixed="<?= !empty($s['is_fixed_slot']) ? 1 : 0 ?>"
                                    data-isaddon="<?= !empty($s['is_addon']) ? 1 : 0 ?>"
                                    data-employees='<?= json_encode($assigned_emps) ?>'>
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if (!empty($s['is_fixed_slot'])): ?>
                                    <button type="button" class="btn btn-sm btn-modern-outline btn-manage-slots me-1"
                                        data-id="<?= $s['id'] ?>" data-name="<?= htmlspecialchars($s['name']) ?>">
                                        <i class="fas fa-calendar-alt me-1"></i> Termíny
                                    </button>
                                <?php endif; ?>
                                <button type="submit" name="delete_service" value="<?= $s['id'] ?>"
                                    class="btn btn-sm btn-outline-danger js-confirm-delete"
                                    data-confirm="Naozaj chcete odstrániť túto službu?">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php if (!empty($s['is_fixed_slot'])): ?>
                            <tr class="slots-row d-none" id="slots-row-<?= $s['id'] ?>">
                                <td colspan="5" class="p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0 fw-bold">Správa termínov pre: <?= htmlspecialchars($s['name']) ?></h6>
                                        <button type="button" class="btn btn-sm btn-modern btn-add-slot-row"
                                            data-id="<?= $s['id'] ?>">
                                            <i class="fas fa-plus me-1"></i> Pridať
                                        </button>
                                    </div>
                                    <div class="row g-2" id="slots-container-<?= $s['id'] ?>">
                                        <?php
                                        $s_slots = $fixed_slots_map[$s['id']] ?? [];
                            foreach ($s_slots as $slot):
                                $days = [1 => 'Pondelok', 2 => 'Utorok', 3 => 'Streda', 4 => 'Štvrtok', 5 => 'Piatok', 6 => 'Sobota', 7 => 'Nedeľa'];
                                ?>
                                            <div class="col-md-4 slot-item">
                                                <div class="input-group input-group-sm shadow-none">
                                                    <select name="fixed_slot_day[<?= $s['id'] ?>][]"
                                                        class="form-select border-primary border-opacity-25" style="background:#fff">
                                                        <?php foreach ($days as $di => $dn): ?>
                                                            <option value="<?= $di ?>" <?= $slot['day_of_week'] == $di ? 'selected' : '' ?>>
                                                                <?= $dn ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <input type="time" name="fixed_slot_time[<?= $s['id'] ?>][]"
                                                        class="input-modern border-primary border-opacity-25"
                                                        value="<?= substr($slot['start_time'], 0, 5) ?>" style="background:#fff">
                                                    <button type="button" class="btn btn-outline-danger btn-remove-slot"><i
                                                            class="fas fa-times"></i></button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (!isset($has_custom_branding) || !$has_custom_branding): ?>
        <div class="card-modern shadow-sm mt-5 border-0 bg-primary bg-opacity-10 p-0" style=" overflow: hidden;">
            <div class="row g-0 align-items-center">
                <div class="col-md-8 p-4 p-md-5">
                    <div class="d-inline-block bg-primary text-white small fw-bold px-3 py-1 rounded-pill mb-3">
                        <i class="fas fa-rocket me-1"></i> NEXT GEN UPGRADE
                    </div>
                    <h3 class="fw-bold text-dark mb-3">Pripravení na rast?</h3>
                    <p class="text-muted mb-4" style="font-size: 1.05rem;">
                        Odomknite plný potenciál vášho biznisu so Starter alebo Pro balíkom. Získajte prístup k <strong>neobmedzeným službám</strong>, pokročilému manažmentu tímu, vlastnému brandingu a štatistikám, ktoré vám pomôžu rásť rýchlejšie.
                    </p>
                    <a href="?view=subscription" class="btn btn-primary px-4 py-2 fw-bold rounded-3 shadow-sm">
                        Preskúmať prémiové funkcie <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
                <div class="col-md-4 d-none d-md-flex justify-content-center">
                    <i class="fas fa-chart-line text-primary opacity-25" style="font-size: 8rem; transform: rotate(15deg);"></i>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>