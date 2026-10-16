<?php


/**
 * View: Superadmin/users
 * Superadmin Global User Accounts Directory
 *
 * Architectural Role:
 * Platform-wide user management directory with role filters, impersonation triggers, verification, and suspension tools.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminUsersController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Superadmin_users_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $users                 Registered platform user accounts
 * @var string         $current_csrf_token    CSRF protection token
 * @var array          $user_stats            Context variable
 */
?>
<div class="container-fluid page-container-standard dash-fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <div>
            <h1 class="h3 fw-bolder mb-1"><i class="fas fa-users text-primary me-2"></i>Správa Užívateľov</h1>
            <p class="text-muted mb-0 opacity-75">Prehľad a manažment všetkých používateľských účtov v systéme.</p>
        </div>
        <div>
            <button class="btn btn-primary shadow-sm" id="btnCreateUser">
                <i class="fas fa-plus me-2"></i> Pridať užívateľa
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
                        <?= number_format($user_stats['total'] ?? 0, 0, ',', ' ') ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card glass-card card-success h-100 border-start border-4 border-success">
                <div class="card-body text-center p-3 card-body-content card-modern-content">
                    <div class="text-muted small fw-semibold mb-1 text-uppercase" style="letter-spacing: 1px;">Dnes
                        registrovaní</div>
                    <div class="h4 fw-bold text-success mb-0 fs-3">
                        +<?= number_format($user_stats['today'] ?? 0, 0, ',', ' ') ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card glass-card card-warning h-100 border-start border-4 border-warning">
                <div class="card-body text-center p-3 card-body-content card-modern-content">
                    <div class="text-muted small fw-semibold mb-1 text-uppercase" style="letter-spacing: 1px;">Neoverení
                    </div>
                    <div class="h4 fw-bold text-warning mb-0 fs-3">
                        <?= number_format($user_stats['unverified'] ?? 0, 0, ',', ' ') ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card glass-card card-danger h-100 border-start border-4 border-danger">
                <div class="card-body text-center p-3 card-body-content card-modern-content">
                    <div class="text-muted small fw-semibold mb-1 text-uppercase" style="letter-spacing: 1px;">
                        Pozastavení</div>
                    <div class="h4 fw-bold text-danger mb-0 fs-3">
                        <?= number_format($user_stats['suspended'] ?? 0, 0, ',', ' ') ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card glass-card border-0 mb-4">
        <div class="card-header bg-transparent border-bottom pt-4 pb-3">
            <div class="row g-3 align-items-center">
                <div class="col-12 col-md-4">
                    <div class="input-group">
                        <span class="input-group-text border-end-0 text-muted">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" id="usersSearch" class="form-control border-start-0"
                            placeholder="Hľadať užívateľa...">
                    </div>
                </div>
                <div class="col-12 col-md-8 d-flex justify-content-md-end gap-2 flex-wrap">
                    <select id="roleFilter" class="form-select w-auto">
                        <option value="all">Všetky roly</option>
                        <option value="superadmin">Superadmin</option>
                        <option value="company_admin">Company Admin</option>
                        <option value="employee">Zamestnanec</option>
                        <option value="user">Užívateľ</option>
                    </select>
                    <select id="statusFilter" class="form-select w-auto">
                        <option value="all">Všetky stavy</option>
                        <option value="active">Aktívni</option>
                        <option value="suspended">Pozastavení</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="usersTable">
                    <thead>
                        <tr>
                            <th class="ps-4">
                                <div class="form-check m-0">
                                    <input class="form-check-input" type="checkbox" id="selectAllUsers">
                                </div>
                            </th>
                            <th>Užívateľ</th>
                            <th>Rola / Kontakt</th>
                            <th>Spoločnosť</th>
                            <th>Stav</th>
                            <th class="text-end pe-4">Akcie</th>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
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
                <div class="d-none d-md-block text-muted small" id="usersPaginationInfo"></div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="usersPagination">
                        <!-- Pagination injected via JS -->
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<div id="usersBulkActions"
    style="display: none; position: fixed; bottom: 0; left: var(--ld-sidebar-width, 0px); width: calc(100% - var(--ld-sidebar-width, 0px)); text-align: center; z-index: 1050; padding: 12px 24px; background: rgba(30, 41, 59, 0.95); backdrop-filter: blur(10px);  box-shadow: 0 -5px 25px rgba(0,0,0,0.3); border-top: 1px solid rgba(255,255,255,0.1); transition: all 0.3s ease;">
    <button class="btn btn-sm btn-outline-danger btn-light me-2 rounded-pill fw-bold px-3" id="btnBulkDelete"><i
            class="fas fa-trash me-1"></i> Zmazať vybrané</button>
    <button class="btn btn-sm btn-outline-warning btn-light rounded-pill fw-bold px-3" id="btnBulkSuspend"><i
            class="fas fa-ban me-1"></i> Pozastaviť vybrané</button>
</div>

<?php include dirname(__DIR__) . '/Modals/Superadmin_users_modals.php'; ?>