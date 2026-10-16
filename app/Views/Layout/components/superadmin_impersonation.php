<?php

/**
 * View: Layout/components/superadmin_impersonation
 * Superadmin Impersonation Notice Bar
 *
 * Architectural Role:
 * High-visibility warning banner fixed at the top of the screen when a superadmin is actively impersonating another user or salon.
 *
 * Layout Mode:
 * Layout component partial included in Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage() when $is_impersonating is true.
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $is_impersonating      Whether active session is an impersonation session
 */
$csrf = $_SESSION['csrf_token'] ?? null;
$companyId = (!empty($company_id)) ? intval($company_id) : null;
$isAndroid = (!empty($is_android_app) && $is_android_app);
if (!empty($is_unimpersonated_superadmin) && isset($company_id)):
    if (!empty($is_tenant_page)):
        ?>
<div class="<?= $isAndroid ? 'android-impersonate-wrapper' : 'footer-st-5' ?>"
    <?= $isAndroid ? 'style="position: fixed; right: 0; bottom: 85px; z-index: 99;"' : '' ?>>
    <form method="POST" action="" <?= $isAndroid ? 'style="margin: 0;"' : '' ?>>
        <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="fast_impersonate_company_id"
            value="<?= $companyId ?>">
        <?php if ($isAndroid): ?>
        <button type="submit" class="btn btn-danger shadow-lg"
            style=" padding: 12px 18px; border: none; display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-user-secret" style="font-size: 1.25rem; margin: 0; color: white;"></i>
        </button>
        <?php else: ?>
        <button type="submit" class="btn btn-danger shadow-lg fw-bold footer-st-6">
            <i class="fas fa-user-secret me-2"></i>Ovládnuť
        </button>
        <?php endif; ?>
    </form>
</div>
<?php endif; endif; ?>