<?php

/**
 * View: Public/Marketing/newsletter_unsubscribe
 * Newsletter Unsubscribe Confirmation
 *
 * Architectural Role:
 * Confirmation view presented when a subscriber clicks an email newsletter opt-out link.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MarketingController::newsletterUnsubscribe() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $email                 Unsubscribed recipient email address
 */
?>
<div class="container py-5">
    <div class="mx-auto" style="max-width: 550px;">
        <div class="text-center mb-4">
            <a href="/" class="d-inline-block mb-4">
                <img src="/assets/images/brand/lavdin.webp?v=<?= APP_VERSION; ?>" alt="Lavdin" height="32" width="110"
                    loading="lazy">
            </a>
        </div>

        <?php if ($error): ?>
        <!-- Error State -->
        <div class="card shadow-sm">
            <div class="card-body p-5 text-center">
                <div
                    style="width: 80px; height: 80px; margin: 0 auto 24px; background: #fef2f2;  display: flex; align-items: center; justify-content: center; font-size: 2rem;">
                    ⚠️
                </div>
                <h3 class="fw-bold mb-3">Neplatný odkaz</h3>
                <p class="text-muted mb-4"><?= htmlspecialchars($error) ?></p>
                <a href="/" class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm">
                    <i class="fas fa-home me-2"></i> Späť na hlavnú stránku
                </a>
            </div>
        </div>

        <?php elseif ($success): ?>
        <!-- Success State -->
        <div class="card shadow-sm">
            <div class="card-body p-5 text-center">
                <div
                    style="width: 80px; height: 80px; margin: 0 auto 24px; background: #f0fdf4;  display: flex; align-items: center; justify-content: center; font-size: 2rem;">
                    ✅
                </div>
                <h3 class="fw-bold mb-3">Úspešne odhlásený</h3>
                <p class="text-muted mb-2">Email <strong><?= htmlspecialchars($masked_email) ?></strong> bol úspešne
                    odhlásený z nášho newslettera.</p>
                <p class="text-muted small mb-4">Už vám nebudeme posielať žiadne novinky ani marketingové e-maily z
                    newslettera.</p>
                <a href="/" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-bold">
                    <i class="fas fa-home me-2"></i> Späť na hlavnú stránku
                </a>
            </div>
        </div>

        <?php elseif ($already_unsubscribed): ?>
        <!-- Already Unsubscribed State -->
        <div class="card shadow-sm">
            <div class="card-body p-5 text-center">
                <div
                    style="width: 80px; height: 80px; margin: 0 auto 24px; background: #eff6ff;  display: flex; align-items: center; justify-content: center; font-size: 2rem;">
                    📭
                </div>
                <h3 class="fw-bold mb-3">Už ste odhlásení</h3>
                <p class="text-muted mb-4">Email <strong><?= htmlspecialchars($masked_email) ?></strong> už nie je
                    prihlásený na odber newslettera.</p>
                <a href="/" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-bold">
                    <i class="fas fa-home me-2"></i> Späť na hlavnú stránku
                </a>
            </div>
        </div>

        <?php else: ?>
        <!-- Confirmation State -->
        <div class="card shadow-sm">
            <div class="card-body p-5 text-center">
                <div
                    style="width: 80px; height: 80px; margin: 0 auto 24px; background: #fff7ed;  display: flex; align-items: center; justify-content: center; font-size: 2rem;">
                    📧
                </div>
                <h3 class="fw-bold mb-3">Odhlásiť sa z newslettera?</h3>
                <p class="text-muted mb-4">Chystáte sa odhlásiť email
                    <strong><?= htmlspecialchars($masked_email) ?></strong> z nášho newslettera. Po odhlásení vám už
                    nebudeme posielať novinky a ponuky.</p>

                <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center">
                    <a href="<?= htmlspecialchars($_SERVER['REQUEST_URI'] . '&confirmed') ?>"
                        class="btn btn-danger rounded-pill px-4 py-2 fw-bold shadow-sm">
                        <i class="fas fa-times-circle me-2"></i> Áno, odhlásiť
                    </a>
                    <a href="/" class="btn btn-outline-secondary rounded-pill px-4 py-2 fw-bold">
                        <i class="fas fa-arrow-left me-2"></i> Nie, zrušiť
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>