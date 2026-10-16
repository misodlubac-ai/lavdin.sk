<?php

/**
 * View: Admin/settings_modules/modules
 * Admin Settings Optional Feature Modules
 *
 * Architectural Role:
 * Feature module switchboard configuring retail eshop, courses academy, live chat, and loyalty module enablement.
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
 * @var array          $active_modules        Feature module active states
 * @var string         $current_csrf_token    CSRF protection token
 */
use App\Core\Classes\Database;

/**
 * @var string $active_view
 */

if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
}

$row = Database::getInstance()->fetchRow(
    "SELECT active_modules, billing_plan, subscription_status FROM companies WHERE id = ?",
    [$company_id ?? false]
);
$plan = strtolower($row['billing_plan'] ?? '');
$status = strtolower($row['subscription_status'] ?? '');
$is_ultimate = ($plan === 'ultimate');
$is_trial = ($status === 'trial');

if (!$is_ultimate && !$is_trial && empty($is_superadmin_real)) {
    return;
}

$has_unlimited = ($is_ultimate || !empty($is_superadmin_real));

$activeModules = json_decode($row['active_modules'] ?? '{}', true) ?: [];
$modules_list = [
    'manage_employees' => ['icon' => 'fa-users', 'name' => 'Tím & Zamestnanci', 'desc' => 'Spravujte svoj tím, ich kalendáre a služby.', 'is_wip' => false],
    'manage_courses' => ['icon' => 'fa-graduation-cap', 'name' => 'Kurzy & Vzdelávanie', 'desc' => 'Vytvárajte a predávajte online kurzy.', 'is_wip' => true],
    'manage_products' => ['icon' => 'fa-box-open', 'name' => 'E-shop (Produkty)', 'desc' => 'Predávajte fyzické a digitálne produkty.', 'is_wip' => true],
    'view_marketing' => ['icon' => 'fa-bullhorn', 'name' => 'Marketing', 'desc' => 'Emailingové kampane a newslettery.', 'is_wip' => false],
];
?>
<div class="tab-pane <?= $active_view === 'modules' ? 'show active' : ''; ?>" id="v-pills-modules" role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-toggle-on"></i></div>
        <h4>Moduly a Rozšírenia</h4>
    </div>

    <?php if ($has_unlimited): ?>
    <p class="text-muted mb-4">Ako používateľ Ultimate plánu si môžete prispôsobiť svoj pracovný priestor a skryť
        funkcie, ktoré nevyužívate.</p>
    <?php else: ?>
    <div class="alert border-0 shadow-sm mb-4"
        style="background: rgba(59, 130, 246, 0.05); border-left: 4px solid #3b82f6 !important;">
        <h6 class="fw-bold mb-1 text-primary"><i class="fas fa-rocket me-2"></i> Boostnutá Skúšobná Verzia</h6>
        <p class="mb-0 small text-muted">Vyberte si až 3 prémiové funkcie, ktoré chcete vyskúšať úplne zadarmo počas
            vašej skúšobnej verzie.</p>
    </div>
    <?php endif; ?>

    <div class="row g-4" id="modules-container" data-max="<?= $has_unlimited ? 99 : 3 ?>">
        <?php foreach ($modules_list as $key => $mod_info):
            if ($has_unlimited) {
                $isActive = empty($row['active_modules']) ? true : (isset($activeModules[$key]) ? (bool)$activeModules[$key] : true);
            } else {
                $isActive = isset($activeModules[$key]) ? (bool)$activeModules[$key] : false;
            }
            $isWip = !empty($mod_info['is_wip']);
            ?>
        <div class="col-md-6">
            <div class="card h-100"
                style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); <?= $isWip ? 'opacity: 0.6; cursor: not-allowed;' : '' ?>"
                <?= $isWip ? 'title="Táto funkcia sa momentálne pripravuje (Work in Progress)." data-bs-toggle="modal" data-bs-target="#wipModal"' : '' ?>>
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="p-3 <?= $isWip ? 'text-muted' : 'text-primary' ?> rounded" style="background: rgba(59, 130, 246, 0.1);">
                        <i class="fas <?= $mod_info['icon'] ?> fs-4"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="mb-1 fw-bold <?= $isWip ? 'text-muted' : '' ?>">
                            <?= $mod_info['name'] ?>
                            <?php if ($isWip): ?>
                                <span class="badge bg-warning text-dark ms-2" style="font-size: 0.6rem;">WIP</span>
                            <?php endif; ?>
                        </h6>
                        <p class="mb-0 small text-muted"><?= $mod_info['desc'] ?></p>
                    </div>
                    <div class="form-check form-switch ms-auto" style="font-size: 1.5rem;">
                        <input class="form-check-input <?= !$isWip ? 'module-checkbox' : '' ?>" type="checkbox"
                            <?= !$isWip ? 'name="active_modules[' . $key . ']"' : '' ?> value="1" <?= ($isActive && !$isWip) ? 'checked' : '' ?> <?= $isWip ? 'disabled' : '' ?>>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

