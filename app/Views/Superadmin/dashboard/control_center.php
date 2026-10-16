<?php

/**
 * View: Superadmin/dashboard/control_center
 * Superadmin Dashboard Quick Operations Control Center
 *
 * Architectural Role:
 * Operational control widget allowing one-click toggles for maintenance mode, registration locks, and cache flushes.
 *
 * Layout Mode:
 * Partial sub-template included within Superadmin/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/Superadmin/index.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $system_state          System operational flags and status
 */
?>
<!-- Control Center -->
<div class="mb-5 dash-fade-in" style="animation-delay: 0.2s;">
    <h4 class="fw-bold mb-4 d-flex align-items-center" style="color: var(--color-text-main);">
        <div class="sa-qa-icon bg-primary bg-opacity-10 text-primary me-3 rounded-circle shadow-sm d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
            <i class="fas fa-th-large"></i>
        </div>
        Control Center
    </h4>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4">
        <!-- Users -->
        <div class="col">
            <a href="/superadmin/users" class="card h-100 sa-glass-card sa-control-card text-decoration-none">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="sa-cc-icon bg-primary bg-opacity-10 text-primary shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-users fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="color: var(--color-text-main);">Užívatelia</h6>
                        <div class="small text-muted">Správa účtov a oprávnení</div>
                    </div>
                </div>
            </a>
        </div>
        
        <!-- Companies -->
        <div class="col">
            <a href="/superadmin/companies" class="card h-100 sa-glass-card sa-control-card text-decoration-none">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="sa-cc-icon bg-info bg-opacity-10 text-info shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-building fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="color: var(--color-text-main);">Firmy</h6>
                        <div class="small text-muted">Správa tenantov</div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Roles -->
        <div class="col">
            <a href="/superadmin/roles" class="card h-100 sa-glass-card sa-control-card text-decoration-none">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="sa-cc-icon bg-danger bg-opacity-10 text-danger shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-user-shield fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="color: var(--color-text-main);">Roly a Práva</h6>
                        <div class="small text-muted">Definícia privilégií</div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Categories -->
        <div class="col">
            <a href="/superadmin/categories" class="card h-100 sa-glass-card sa-control-card text-decoration-none">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="sa-cc-icon bg-success bg-opacity-10 text-success shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-list fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="color: var(--color-text-main);">Kategórie</h6>
                        <div class="small text-muted">Správa kategórií firiem</div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Global Settings -->
        <div class="col">
            <a href="/superadmin/settings" class="card h-100 sa-glass-card sa-control-card text-decoration-none">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="sa-cc-icon bg-secondary bg-opacity-10 text-secondary shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-cogs fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="color: var(--color-text-main);">Nastavenia</h6>
                        <div class="small text-muted">Globálne nastavenia</div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Analytics -->
        <div class="col">
            <a href="/superadmin/analytics" class="card h-100 sa-glass-card sa-control-card text-decoration-none">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="sa-cc-icon shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="background: rgba(111, 66, 193, 0.1); color: #6f42c1; width: 50px; height: 50px;">
                        <i class="fas fa-chart-line fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="color: var(--color-text-main);">Analytika</h6>
                        <div class="small text-muted">Detailné štatistiky</div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Campaigns -->
        <div class="col">
            <a href="/superadmin/campaigns" class="card h-100 sa-glass-card sa-control-card text-decoration-none">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="sa-cc-icon bg-warning bg-opacity-10 text-warning shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-bullhorn fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="color: var(--color-text-main);">Kampane</h6>
                        <div class="small text-muted">Marketing a zľavy</div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Tenant Preview -->
        <div class="col">
            <!-- UPDATE 2 [Superadmin – Náhľad Tenanta]: tenant_preview is POST-only; route the dashboard card to company selection until a dedicated selector submits POST data. -->
            <a href="/superadmin/companies" class="card h-100 sa-glass-card sa-control-card text-decoration-none">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="sa-cc-icon shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="background: rgba(32, 201, 151, 0.1); color: #20c997; width: 50px; height: 50px;">
                        <i class="fas fa-eye fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="color: var(--color-text-main);">Náhľad Tenanta</h6>
                        <div class="small text-muted">Testovanie z pohľadu firmy</div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Support Inbox -->
        <div class="col">
            <a href="/superadmin/support_inbox" class="card h-100 sa-glass-card sa-control-card text-decoration-none">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="sa-cc-icon bg-primary bg-opacity-10 text-primary shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-headset fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="color: var(--color-text-main);">Podpora</h6>
                        <div class="small text-muted">Centrum pomoci pre klientov</div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Diagnostics -->
        <div class="col">
            <a href="/superadmin/debug" class="card h-100 sa-glass-card sa-control-card text-decoration-none">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="sa-cc-icon bg-danger bg-opacity-10 text-danger shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-stethoscope fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="color: var(--color-text-main);">Diagnostika</h6>
                        <div class="small text-muted">Zdravie systému a logy</div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Email Tester -->
        <div class="col">
            <a href="/superadmin/email_tester" class="card h-100 sa-glass-card sa-control-card text-decoration-none">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="sa-cc-icon bg-info bg-opacity-10 text-info shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-envelope-open-text fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="color: var(--color-text-main);">Email Tester</h6>
                        <div class="small text-muted">Testovanie doručiteľnosti</div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Clear Cache -->
        <div class="col">
            <button type="button" id="btn-clear-cache" class="btn card h-100 w-100 sa-glass-card sa-control-card text-decoration-none text-start p-0 border-0" style="background: transparent;">
                <div class="card-body p-4 d-flex align-items-center gap-3 w-100">
                    <div class="sa-cc-icon bg-warning bg-opacity-10 text-warning shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-broom fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="color: var(--color-text-main);">Vymazať Cache</h6>
                        <div class="small text-muted">Optimalizácia výkonu</div>
                    </div>
                </div>
            </button>
            <input type="hidden" id="sa-csrf-token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
        </div>

    </div>
</div>
