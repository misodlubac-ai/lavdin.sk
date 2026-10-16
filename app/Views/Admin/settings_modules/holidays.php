<?php

/**
 * View: Admin/settings_modules/holidays
 * Admin Settings Holidays & Salon Closures
 *
 * Architectural Role:
 * Holiday calendar configuration module managing state public holidays, vacation closures, and temporary blackout dates.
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
 * @var array          $holidays              Configured holiday closure date ranges
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'holidays' ? 'show active' : ''; ?>" id="v-pills-holidays" role="tabpanel">
    <div class="settings-module-header">
        <div class="settings-module-icon"><i class="fas fa-plane-departure"></i></div>
        <div>
            <h3 class="settings-module-title">Dovolenky a voľno</h3>
            <p class="settings-module-desc">Plánovanie voľných dní pre personál alebo celú prevádzku.</p>
        </div>
    </div>
    <div class="card-modern mb-4">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="small fw-bold">Týka sa</label>
                <!-- UPDATE 2 [HOL-002]: unique field name prevents collision with employee_id fields from other settings modules. -->
                <select name="holiday_employee_id" class="form-select">
                    <option value="">Celá prevádzka</option>
                    <?php foreach ($employees as $e): ?>
                        <option value="<?= $e['id'] ?>">
                            <?= htmlspecialchars($e['firstname'] . ' ' . $e['lastname']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="small fw-bold">Od</label>
                <input type="date" name="start_date" class="input-modern" required>
            </div>
            <div class="col-md-3">
                <label class="small fw-bold">Do</label>
                <input type="date" name="end_date" class="input-modern" required>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" name="add_holiday" value="1"
                    class="btn btn-modern w-100 fw-bold rounded-1px">Pridať</button>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover border">
            <thead >
                <tr>
                    <th>Od - Do</th>
                    <th>Týka sa</th>
                    <th class="text-end">Akcie</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($holidays)): ?>
                    <tr>
                        <td colspan="3" class="text-center py-4 text-muted">Zatiaľ nie sú naplánované žiadne dovolenky.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($holidays as $ho): ?>
                        <tr>
                            <td><?= lavdin_date_format($ho['start_date']) ?> -
                                <?= lavdin_date_format($ho['end_date']) ?>
                            </td>
                            <td><?= $ho['employee_id'] ? htmlspecialchars($ho['firstname'] . ' ' . $ho['lastname']) : 'Celá prevádzka' ?>
                            </td>
                            <td class="text-end">
                                <button type="submit" name="delete_holiday" value="<?= $ho['id'] ?>"
                                    class="btn btn-sm btn-outline-danger" data-confirm="Naozaj chcete zmazať túto dovolenku?"><i
                                        class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>