<?php


/**
 * View: Superadmin/debug
 * Superadmin Diagnostics & Runtime Console
 *
 * Architectural Role:
 * System diagnostic dashboard reporting PHP runtime version, loaded extensions, OPcache status, and environment health.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminDebugController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $env_info              Server environment parameters
 * @var string         $current_csrf_token    CSRF protection token
 * @var array          $messages              Context variable
 * @var array          $errors                Context variable
 * @var array|null     $sql_result            Context variable
 * @var array|null     $smtp_status           Context variable
 */
?>
<div class="container-fluid page-container-standard dash-fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Nástroje a Konfigurácia</h1>
            <p class="text-muted mb-0">Pokročilé ladiace nástroje a systémové operácie pre Superadmina.</p>
        </div>
    </div>

    <?php if (!empty($messages)): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4 shadow-sm">
        <ul class="mb-0 ps-3">
            <?php foreach ($messages as $msg): ?>
            <li>
                <?= htmlspecialchars($msg) ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?>
            <li>
                <?= htmlspecialchars($err) ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Impersonation & Simulation -->
        <div class="col-12 col-xl-6">
            <div class="card glass-card h-100">
                <div class="card-header bg-transparent border-bottom pt-4 pb-3">
                    <h5 class="fw-bold mb-0"><i class="fas fa-theater-masks text-primary me-2"></i> Zosobnenie a
                        Simulácia</h5>
                </div>
                <div class="card-body">
                    <form method="POST" class="mb-4">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                        <input type="hidden" name="action" value="impersonate_user_raw">
                        <label class="form-label fw-semibold text-muted small">Prihlásiť sa ako užívateľ (ID)</label>
                        <div class="input-group">
                            <input type="number" name="target_user_id" class="form-control"
                                placeholder="Zadajte ID užívateľa" required>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-sign-in-alt me-1"></i>
                                Zosobniť</button>
                        </div>
                    </form>

                    <form method="POST" class="mb-4">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                        <input type="hidden" name="action" value="simulate_role">
                        <label class="form-label fw-semibold text-muted small">Simulovať rolu v systéme</label>
                        <div class="input-group">
                            <select name="sim_role" class="form-select" required>
                                <option value="" disabled selected>Vyberte rolu...</option>
                                <option value="company_admin">Company Admin</option>
                                <option value="employee">Zamestnanec</option>
                                <option value="user">Bežný Užívateľ</option>
                            </select>
                            <button type="submit" class="btn btn-info text-white"><i class="fas fa-magic me-1"></i>
                                Simulovať</button>
                        </div>
                    </form>

                    <hr class="my-4 opacity-10">

                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                        <input type="hidden" name="action" value="impersonate_fitpower">
                        <div class="d-grid">
                            <button type="submit" class="btn btn-outline-primary fw-semibold"><i
                                    class="fas fa-bolt me-2"></i> Rýchle zosobnenie do "Fitpower"</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- System Operations -->
        <div class="col-12 col-xl-6">
            <div class="card glass-card h-100">
                <div class="card-header bg-transparent border-bottom pt-4 pb-3">
                    <h5 class="fw-bold mb-0"><i class="fas fa-server text-danger me-2"></i> Systémové Operácie</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-column gap-3">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                            <input type="hidden" name="action" value="clear_assets_cache">
                            <div class="d-flex justify-content-between align-items-center rounded p-3">
                                <div>
                                    <h6 class="mb-1 fw-bold text-dark">Vyčistiť Cache</h6>
                                    <div class="small text-muted">Zmaže minifikované JS/CSS súbory, OPcache a
                                        Cloudflare.</div>
                                </div>
                                <button type="submit" class="btn btn-warning shadow-sm"><i
                                        class="fas fa-broom me-1"></i> Vyčistiť</button>
                            </div>
                        </form>

                        <form method="POST" class="js-confirm-submit"
                            data-confirm-msg="Naozaj vyčistiť databázu od tiet/sirôt?">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                            <input type="hidden" name="action" value="clean_orphans">
                            <div class="d-flex justify-content-between align-items-center rounded p-3">
                                <div>
                                    <h6 class="mb-1 fw-bold text-dark">Vyčistiť Siroty</h6>
                                    <div class="small text-muted">Zmaže záznamy (firmy) bez napojených
                                        užívateľov.</div>
                                </div>
                                <button type="submit" class="btn btn-danger shadow-sm">
                                    <i class="fas fa-trash-alt me-1"></i> Prečistiť
                                </button>
                            </div>
                        </form>

                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                            <input type="hidden" name="action" value="toggle_maintenance">
                            <div class="d-flex justify-content-between align-items-center rounded p-3">
                                <div>
                                    <h6 class="mb-1 fw-bold text-dark">Režim údržby</h6>
                                    <div class="small text-muted">Zamedzí prístup do aplikácie pre bežných používateľov.
                                    </div>
                                </div>
                                <?php $is_maint = get_option('maintenance_mode', '0'); ?>
                                <button type="submit"
                                    class="btn <?= $is_maint ? 'btn-danger' : 'btn-outline-danger' ?> shadow-sm">
                                    <i class="fas fa-lock me-1"></i>
                                    <?= $is_maint ? 'Vypnúť údržbu' : 'Zapnúť údržbu' ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- SQL Sandbox -->
        <div class="col-12">
            <div class="card glass-card">
                <div class="card-header bg-dark text-white border-bottom pt-3 pb-3 rounded-top-4">
                    <h5 class="fw-bold mb-0"><i class="fas fa-terminal text-success me-2"></i> Raw SQL Konštruktor</h5>
                </div>
                <div class="card-body p-0">
                    <form method="POST" class="p-4 ">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                        <input type="hidden" name="action" value="run_sql">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark small">SQL Dotaz (Len SELECT / SHOW /
                                EXPLAIN)</label>
                            <textarea name="sql_query" class="form-control font-monospace" rows="4"
                                placeholder="SELECT * FROM users LIMIT 10;"><?= htmlspecialchars($_POST['sql_query'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-dark px-4"><i class="fas fa-play me-2"></i> Spustiť
                            dotaz</button>
                    </form>

                    <?php if ($sql_result !== null): ?>
                    <div class="p-4 border-top">
                        <h6 class="fw-bold mb-3">Výsledok:</h6>
                        <?php if (empty($sql_result)): ?>
                        <div class="alert alert-secondary">Dotaz nevrátil žiadne výsledky.</div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-striped font-monospace small">
                                <thead class="table-dark">
                                    <tr>
                                        <?php foreach (array_keys($sql_result[0]) as $col): ?>
                                        <th>
                                            <?= htmlspecialchars($col) ?>
                                        </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sql_result as $row): ?>
                                    <tr>
                                        <?php foreach ($row as $val): ?>
                                        <td>
                                            <?= htmlspecialchars((string) $val) ?>
                                        </td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

