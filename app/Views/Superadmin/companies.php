<?php



/**
 * View: Superadmin/companies
 * Superadmin Multi-Tenant Business Directory
 *
 * Architectural Role:
 * Comprehensive directory of all tenant businesses on the platform with subscription status, subdomain, and management actions.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminCompaniesController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Superadmin_companies_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $companies             Registered tenant company accounts
 * @var array          $stats                 Tenant status summary metrics
 * @var string         $current_csrf_token    CSRF protection token
 * @var array          $company_stats         Context variable
 */
?>
<div class="container-fluid page-container-standard dash-fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <div>
            <h1 class="h3 fw-bolder mb-1"><i class="fas fa-city text-primary me-2"></i>Správa Spoločností</h1>
            <p class="text-muted mb-0 opacity-75">Prehľad všetkých zaregistrovaných prevádzok a ich predplatných.</p>
        </div>
        <div>
            <button class="btn btn-primary shadow-sm" id="btnCreateCompany">
                <i class="fas fa-plus me-2"></i> Pridať spoločnosť
            </button>
        </div>
    </div>

    <!-- Stats summary -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card glass-card card-primary h-100 border-start border-4 border-primary">
                <div class="card-body text-center p-3 card-body-content card-modern-content">
                    <div class="text-muted small fw-semibold mb-1 text-uppercase" style="letter-spacing: 1px;">Spolu
                    </div>
                    <div class="h4 fw-bold text-dark mb-0 fs-3">
                        <?= number_format($company_stats['total'] ?? 0, 0, ',', ' ') ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card glass-card card-success h-100 border-start border-4 border-success">
                <div class="card-body text-center p-3 card-body-content card-modern-content">
                    <div class="text-muted small fw-semibold mb-1 text-uppercase" style="letter-spacing: 1px;">Aktívne
                    </div>
                    <div class="h4 fw-bold text-success mb-0 fs-3">
                        <?= number_format($company_stats['active'] ?? 0, 0, ',', ' ') ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card glass-card card-danger h-100 border-start border-4 border-danger">
                <div class="card-body text-center p-3 card-body-content card-modern-content">
                    <div class="text-muted small fw-semibold mb-1 text-uppercase" style="letter-spacing: 1px;">
                        Pozastavené</div>
                    <div class="h4 fw-bold text-danger mb-0 fs-3">
                        <?= number_format($company_stats['suspended'] ?? 0, 0, ',', ' ') ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card glass-card card-info h-100 border-start border-4 border-info">
                <div class="card-body text-center p-3 card-body-content card-modern-content">
                    <div class="text-muted small fw-semibold mb-1 text-uppercase" style="letter-spacing: 1px;">Dnes
                        registrované</div>
                    <div class="h4 fw-bold text-info mb-0 fs-3">
                        +<?= number_format($company_stats['today'] ?? 0, 0, ',', ' ') ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card glass-card border-0 mb-4">
        <div class="card-header bg-transparent border-bottom pt-4 pb-3">
            <div class="row g-3 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group">
                        <span class="input-group-text border-end-0 text-muted">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" id="companiesSearch" class="form-control border-start-0"
                            placeholder="Hľadať spoločnosť, subdoménu...">
                    </div>
                </div>
                <div class="col-12 col-md-7 d-flex justify-content-md-end gap-2 flex-wrap">
                    <select id="sortFilter" class="form-select w-auto">
                        <option value="newest">Najnovšie</option>
                        <option value="oldest">Najstaršie</option>
                        <option value="alpha">Abecedne (A-Z)</option>
                    </select>
                    <select id="statusFilter" class="form-select w-auto">
                        <option value="all">Všetky stavy</option>
                        <option value="active">Aktívne</option>
                        <option value="suspended">Pozastavené</option>
                        <option value="trial">Trial</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="companiesTable">
                    <thead>
                        <tr>
                            <th class="ps-4">ID</th>
                            <th>Názov / Kategória</th>
                            <th>Subdoména / Kontakt</th>
                            <th>Vlastník</th>
                            <th>Stav / Trial</th>
                            <th>Plán (Tier)</th>
                            <th>Viditeľnosť</th>
                            <th class="text-end pe-4">Akcie</th>
                        </tr>
                    </thead>
                    <tbody id="companiesTableBody">
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <div class="spinner-border spinner-border-sm me-2" role="status"></div> Načítavam
                                dáta...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-transparent border-top py-3 d-flex justify-content-between align-items-center">
                <div class="text-muted small" id="companiesPaginationInfo"></div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="companiesPagination">
                        <!-- Pagination injected via JS -->
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/Modals/Superadmin_companies_modals.php'; ?>