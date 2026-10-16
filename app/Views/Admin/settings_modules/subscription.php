<?php

/**
 * View: Admin/settings_modules/subscription
 * Admin Settings Subscription Plan & Upgrades
 *
 * Architectural Role:
 * Subscription tier comparison and upgrade module presenting Free, Pro, and Business plans with Stripe checkout triggers.
 *
 * Layout Mode:
 * Partial settings module included in Admin/settings.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings.php
 * - Modals: app/Views/Modals/Admin_settings_modules_subscription_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $company               Tenant business entity details
 * @var int            $company_id            Tenant business ID
 * @var string         $company_plan          Current active plan tier
 * @var array|null     $subscription          Active subscription record
 * @var string         $current_csrf_token    CSRF protection token
 */
if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
}

/**
 * @var string $subscription_status
 * @var string $active_view
 * @var string $cancel_at_period_end
 * @var array $trial_info
 * @var string $trial_ends_at
 * @var string $plan
 */
$freePlan = \App\Core\Plans::getPlan('free');
$starterPlan = \App\Core\Plans::getPlan('starter');
$proPlan = \App\Core\Plans::getPlan('pro');
$ultimatePlan = \App\Core\Plans::getPlan('ultimate');
?>

<div class="tab-pane <?= $active_view === 'subscription' ? 'show active' : ''; ?>" id="v-pills-subscription"
    role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-crown"></i></div>
        <div>
            <h4>Predplatné Lavdin</h4>
            <p class="section-desc mb-0">Správa vášho predplatného a fakturácie platformy.</p>
        </div>
    </div>

    <div class="card-modern mb-4"
        style="background: var(--color-bg-card, #ffffff); border: 1px solid var(--color-border, rgba(0,0,0,0.05)) !important; ">
        <div class="row align-items-center">
            <div class="col-md-8">
                <div class="d-flex align-items-center mb-1">
                    <h5 class="fw-bold mb-0">Aktuálny Stav:</h5>
                    <?php if ($subscription_status === 'active'): ?>
                    <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 ms-3"
                        style="font-size: 0.75rem;"><i class="fas fa-check-circle me-1"></i>
                        Aktívne</span>
                    <?php elseif ($subscription_status === 'trial' && !($trial_info['trial_expired'] ?? false)): ?>
                    <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 ms-3"
                        style="font-size: 0.75rem;"><i class="fas fa-clock me-1"></i> Skúšobná
                        verzia (Trial)</span>
                    <?php elseif ($subscription_status === 'trial' && ($trial_info['trial_expired'] ?? false)): ?>
                    <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 ms-3"
                        style="font-size: 0.75rem;"><i class="fas fa-times-circle me-1"></i>
                        Skúšobná verzia vypršala</span>
                    <?php elseif ($subscription_status === 'cancelled'): ?>
                    <span class="badge bg-warning bg-opacity-10 text-warning px-3 py-2 ms-3"
                        style="font-size: 0.75rem;"><i class="fas fa-ban me-1"></i>
                        Zrušené</span>
                    <?php else: ?>
                    <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 ms-3"
                        style="font-size: 0.75rem;"><i class="fas fa-times-circle me-1"></i>
                        Neaktívne</span>
                    <?php endif; ?>
                </div>
                <div class="mt-3">
                    <p class="text-muted small mb-0" style="line-height: 1.6;">
                        Váš balík: <span class="fw-bold">Lavdin <?= ucfirst($plan); ?></span><br>
                    </p>
                    <?php if ($plan === 'free'): ?>
                    <div class="mt-2 p-2 px-3 bg-secondary bg-opacity-10 rounded d-inline-block">
                        <span class="text-muted fw-bold small"><i class="fas fa-lock me-1"></i> Prémiové funkcie (Témy,
                            Galéria, Vlastné sekcie) sú zamknuté.</span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($trial_info['is_manual_grant']) && !empty($trial_info['manual_tier_ends_at'])): ?>
                    <div class="mt-2 p-2 px-3 bg-info bg-opacity-10 rounded d-inline-block">
                        <span class="text-info fw-bold small"><i class="fas fa-gift me-1"></i> Manuálne udelené predplatné: aktívne do
                            <?= date('d.m.Y', strtotime($trial_info['manual_tier_ends_at'])); ?> (ostáva <?= $trial_info['manual_days_left']; ?> dní)</span>
                    </div>
                    <?php endif; ?>
                    <?php if ($subscription_status === 'active' && !empty($next_billing_date)): ?>
                    <div
                        class="mt-2 p-2 px-3 <?= $cancel_at_period_end ? 'bg-warning text-dark' : 'bg-success text-success' ?> bg-opacity-10 rounded d-inline-block">
                        <span class="fw-bold small">
                            <?php if ($cancel_at_period_end): ?>
                            <i class="fas fa-exclamation-triangle me-1"></i> Predplatné vyprší:
                            <?= date('d.m.Y', strtotime($next_billing_date)); ?>
                            <?php else: ?>
                            <i class="fas fa-calendar-check me-1"></i> Ďalšia platba:
                            <?= date('d.m.Y', strtotime($next_billing_date)); ?>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    <?php if ($subscription_status === 'trial' && $trial_ends_at && !($trial_info['trial_expired'] ?? false)): ?>
                    <div class="mt-2 p-2 px-3 bg-primary bg-opacity-10 rounded d-inline-block">
                        <span class="text-primary fw-bold small"><i class="fas fa-hourglass-half me-1"></i> Skúšobná
                            doba končí:
                            <?= date('d.m.Y', strtotime($trial_ends_at)); ?> (ostáva
                            <?= $trial_info['days_left']; ?> dní)</span>
                    </div>
                    <?php elseif ($subscription_status === 'trial' && ($trial_info['trial_expired'] ?? false)): ?>
                    <div class="mt-2 p-2 px-3 bg-danger bg-opacity-10 rounded d-inline-block">
                        <span class="text-danger fw-bold small"><i class="fas fa-exclamation-triangle me-1"></i>
                            Skúšobná
                            doba skončila:
                            <?= date('d.m.Y', strtotime($trial_ends_at)); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($subscription_status === 'cancelled'): ?>
                    <div class="mt-2 p-2 px-3 bg-warning bg-opacity-10 rounded d-inline-block">
                        <span class="text-warning fw-bold small"><i class="fas fa-info-circle me-1"></i> Predplatné bolo
                            zrušené. Prístup k funkciám je obmedzený.</span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <?php if ($subscription_status === 'active'): ?>
                <a href="?action=init_billing_portal" data-no-ajax class="btn btn-modern fw-bold px-4 py-2 shadow-sm"
                    style="font-size: 14px;
                        display: flex; flex-wrap: wrap;  
                        background: linear-gradient(135deg, #2563eb, #1e40af); border: none;">
                    <i class="fas fa-external-link-alt me-2"></i> Spravovať na Stripe
                </a>
                <?php else: ?>
                <a href="#plans-section" class="btn btn-modern fw-bold px-4 py-2 shadow-sm" style="font-size: 14px;
                        display: flex; flex-wrap: wrap;  
                        background: linear-gradient(135deg, #2563eb, #1e40af); border: none;">
                    <i class="fas fa-arrow-up me-2"></i> Vybrať Predplatné
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- UPDATE 1: existing plan selection is preserved; only the legal link/context before a paid action is added. -->
    <h5 class="fw-bold mt-5 mb-2" id="plans-section">Dostupné Balíky</h5>
    <p class="small text-muted mb-4">
        Pred aktiváciou plateného plánu sú dostupné <a href="/legal/business" target="_blank">Obchodné podmienky pre firmy</a>. 
        <br><strong>Platené balíky sú automaticky obnovované každý mesiac. Predplatné môžete kedykoľvek zrušiť v nastaveniach.</strong>
    </p>
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-4 mb-5">
        <!-- Free Plan -->
        <div class="col">
            <div class="card h-100 border shadow-sm" >
                <?php if ($plan === 'free'): ?><div class="card-header bg-secondary text-white text-center fw-bold py-2"
                    >Váš aktuálny plán</div><?php endif; ?>
                <div class="card-body d-flex flex-column text-center p-4">
                    <h4 class="fw-bold mb-1">Free</h4>
                    <div class="h3 fw-bold mb-1 text-dark"><?= $freePlan['price'] ?> &euro;</div>
                    <div class="text-muted small mb-2">/ mesiac</div>
                    <p class="text-muted small mb-4">Pre sólo freelancerov</p>
                    <ul class="list-unstyled text-start small mb-auto mx-auto w-100" style="max-width: 90%;">
                        <li class="mb-2"><i class="fas fa-check text-secondary me-2"></i>
                            <?= $freePlan['max_bookings'] ?> rezervácií mesačne</li>
                        <li class="mb-2"><i class="fas fa-check text-secondary me-2"></i>
                            <?= $freePlan['max_employees'] ?> zamestnanec</li>
                        <li class="mb-2"><i class="fas fa-check text-secondary me-2"></i> Katalógový profil</li>
                    </ul>
                    <div class="mt-4 pt-3 border-top">
                        <?php if ($plan === 'free'): ?>
                        <button class="btn btn-outline-secondary w-100 fw-bold" disabled>Aktuálny plán</button>
                        <?php else: ?>
                        <button type="button" class="btn btn-outline-secondary w-100 fw-bold cancel-sub-btn">Prejsť na
                            Free</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Starter Plan -->
        <div class="col">
            <div class="card h-100 border <?= $plan === 'starter' ? 'border-primary shadow' : 'shadow-sm' ?>"
                >
                <?php if ($plan === 'starter'): ?><div
                    class="card-header bg-primary text-white text-center fw-bold py-2"
                    >Váš aktuálny plán</div><?php endif; ?>
                <div class="card-body d-flex flex-column text-center p-4">
                    <h4 class="fw-bold mb-1">Starter</h4>
                    <div class="h3 fw-bold mb-1 text-dark"><?= $starterPlan['price'] ?> &euro;</div>
                    <div class="text-muted small mb-2">/ mesiac bez DPH</div>
                    <p class="text-muted small mb-4">Pre malých podnikateľov</p>
                    <ul class="list-unstyled text-start small mb-auto mx-auto w-100" style="max-width: 90%;">
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>
                            <?= $starterPlan['max_bookings'] === -1 ? 'Neobmedzené' : $starterPlan['max_bookings'] ?>
                            rezervácie</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Max.
                            <?= $starterPlan['max_employees'] === -1 ? 'neobmedzení' : $starterPlan['max_employees'] ?>
                            zamestnanci</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Vlastná subdoména a dizajn</li>
                    </ul>
                    <div class="mt-4 pt-3 border-top">
                        <?php if ($plan === 'starter' && $subscription_status === 'active'): ?>
                        <button class="btn btn-outline-secondary w-100 fw-bold" disabled>Aktuálny plán</button>
                        <?php else: ?>
                        <a href="?action=init_billing&plan=starter" data-no-ajax
                            class="btn btn-outline-primary w-100 fw-bold">Prejsť na platbu</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pro Plan -->
        <div class="col">
            <div class="card h-100 border <?= $plan === 'pro' ? 'border-primary shadow' : 'border-primary shadow-sm' ?>"
                >
                <?php if ($plan === 'pro'): ?><div class="card-header bg-primary text-white text-center fw-bold py-2"
                    >Váš aktuálny plán</div><?php else: ?><div
                    class="card-header bg-primary bg-opacity-10 text-primary text-center fw-bold py-2"
                    >Najobľúbenejší</div><?php endif; ?>
                <div class="card-body d-flex flex-column text-center p-4">
                    <h4 class="fw-bold mb-1 text-primary">Pro</h4>
                    <div class="h3 fw-bold mb-1 text-primary"><?= $proPlan['price'] ?> &euro;</div>
                    <div class="text-muted small mb-2">/ mesiac bez DPH</div>
                    <p class="text-muted small mb-4">Pre rastúce salóny a tímy</p>
                    <ul class="list-unstyled text-start small mb-auto mx-auto w-100" style="max-width: 90%;">
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Všetko zo Starter</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Max.
                            <?= $proPlan['max_employees'] === -1 ? 'neobmedzení' : $proPlan['max_employees'] ?>
                            zamestnancov</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> E-commerce / Produkty</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Marketing a Analytika</li>
                    </ul>
                    <div class="mt-4 pt-3 border-top">
                        <?php if ($plan === 'pro' && $subscription_status === 'active'): ?>
                        <button class="btn btn-outline-secondary w-100 fw-bold" disabled>Aktuálny plán</button>
                        <?php else: ?>
                        <a href="?action=init_billing&plan=pro" data-no-ajax
                            class="btn btn-primary w-100 fw-bold">Prejsť na platbu</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ultimate Plan -->
        <div class="col">
            <div
                class="card h-100 border <?= $plan === 'ultimate' ? 'border-warning shadow' : 'border-warning shadow-sm' ?>">
                <?php if ($plan === 'ultimate'): ?><div
                    class="card-header bg-warning text-dark text-center fw-bold py-2"
                    >Váš aktuálny plán</div><?php endif; ?>
                <div class="card-body d-flex flex-column text-center p-4">
                    <h4 class="fw-bold mb-1 text-warning">Ultimate <i class="fas fa-crown"></i></h4>
                    <div class="h3 fw-bold mb-1 text-warning"><?= $ultimatePlan['price'] ?> &euro;</div>
                    <div class="text-muted small mb-2">/ mesiac bez DPH</div>
                    <p class="text-muted small mb-4">Pre veľké siete a akadémie</p>
                    <ul class="list-unstyled text-start small mb-auto mx-auto w-100" style="max-width: 90%;">
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Všetko z Pro</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>
                            <?= $ultimatePlan['max_employees'] === -1 ? 'Neobmedzení' : ('Max. ' . $ultimatePlan['max_employees']) ?>
                            zamestnanci</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Kurzy a Vzdelávanie</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> VIP podpora 24/7</li>
                    </ul>
                    <div class="mt-4 pt-3 border-top">
                        <?php if ($plan === 'ultimate' && $subscription_status === 'active'): ?>
                        <button class="btn btn-outline-secondary w-100 fw-bold" disabled>Aktuálny plán</button>
                        <?php else: ?>
                        <a href="?action=init_billing&plan=ultimate" data-no-ajax
                            class="btn btn-warning w-100 fw-bold">Vybrať Ultimate</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($subscription_status === 'active'): ?>
    <!-- Cancel Subscription Section -->
    <div class="mt-4 pt-4 border-top">
        <div class="card-modern p-4"
            style=" background: var(--color-bg-card, #ffffff); border: 1px solid var(--color-border, rgba(0,0,0,0.05)) !important;">
                <div class="d-flex align-items-start gap-3">
                    <div class="flex-shrink-0"
                        style="width: 40px; height: 40px;  background: #fef2f2; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-exclamation-triangle text-danger"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="fw-bold mb-1">Zrušiť predplatné</h6>
                        <p class="text-muted small mb-0">Po zrušení predplatného stratíte prístup ku všetkým prémiovým
                            funkciám na konci aktuálneho fakturačného obdobia. Verejná stránka a rezervácie budú
                            pozastavené.</p>
                    </div>
                    <button type="button"
                        class="btn btn-outline-danger btn-sm fw-bold flex-shrink-0 px-3 cancel-sub-btn"
                        style=" white-space: nowrap;">
                        <i class="fas fa-times me-1"></i> Zrušiť
                    </button>
                </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__, 2) . '/Modals/Admin_settings_modules_subscription_modals.php'; ?>