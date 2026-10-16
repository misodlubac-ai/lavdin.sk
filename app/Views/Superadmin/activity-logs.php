<?php



/**
 * View: Superadmin/activity-logs
 * Superadmin Security & Activity Logs
 *
 * Architectural Role:
 * Platform-wide audit log tracker monitoring administrative mutations, login events, and security exceptions.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminActivityLogsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $logs                  Paginated audit trail log entries
 * @var string         $current_csrf_token    CSRF protection token
 * @var int            $page                  Context variable
 * @var int            $total_pages           Context variable
 */
?>
<div class="container-fluid pt-4 mt-lg-3 mt-2 pb-5 dash-fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="/superadmin/index" class="text-decoration-none small fw-bold text-primary">
                <i class="fas fa-chevron-left me-1"></i> Späť na dashboard
            </a>
            <h2 class="fw-bold mt-2">Systémové logy</h2>
        </div>
        <button type="button" id="clearLogsBtn" class="btn btn-outline-danger btn-sm">
            <i class="fas fa-trash-alt me-2"></i> Premazať logy
        </button>
    </div>

    <div class="card glass-card border-0 shadow-sm overflow-hidden" >
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.9rem;">
                <thead class="">
                    <tr>
                        <th class="ps-4">ID</th>
                        <th>Užívateľ</th>
                        <th>Akcia</th>
                        <th>Detaily</th>
                        <th>IP Adresa / Agent</th>
                        <th>Dátum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5">Žiadne záznamy.</td>
                    </tr>
                    <?php else:
                        foreach ($logs as $log): ?>
                    <tr>
                        <td class="ps-4 text-muted small">
                            #<?= $log['id']; ?>
                        </td>
                        <td>
                            <span class="fw-bold"><?= htmlspecialchars(string: $log['username'] ?? 'Host'); ?></span>
                            <div class="text-muted" style="font-size: 0.7rem;">ID:
                                <?= $log['user_id'] ?? 'N/A'; ?>
                            </div>
                        </td>
                        <td><span class="badge bg-primary bg-opacity-10 text-primary px-3 rounded-pill">
                                <?= htmlspecialchars(string: $log['action']); ?></span>
                        </td>
                        <td>
                            <div class="small text-truncate" style="max-width: 250px;"
                                title="<?= htmlspecialchars(string: $log['details'] ?? ''); ?>">
                                <?= htmlspecialchars(string: $log['details'] ?? '-'); ?>
                            </div>
                        </td>
                        <td>
                            <div class="small fw-bold">
                                <?= htmlspecialchars(string: $log['ip_address'] ?? '0.0.0.0'); ?>
                            </div>
                            <div class="text-muted text-truncate" style="max-width: 150px; font-size: 0.7rem;">
                                <?= htmlspecialchars(string: $log['user_agent'] ?? '-'); ?>
                            </div>
                        </td>
                        <td class="small">
                            <?= date(format: 'd.m.Y H:i:s', timestamp: strtotime(datetime: $log['created_at'])); ?>
                        </td>
                    </tr>
                    <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="card-footer border-0 py-4">
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center mb-0">
                    <?php
                        $start = max(1, $page - 2);
            $end = min($total_pages, $page + 2);
            if ($start > 1): ?>
                    <li class="page-item"><a class="page-link" href="?page=1">1</a></li>
                    <li class="page-item disabled"><span class="page-link">...</span></li>
                    <?php endif;
            for ($i = $start; $i <= $end; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?= $i; ?>"><?= $i; ?></a>
                    </li>
                    <?php endfor;
            if ($end < $total_pages): ?>
                    <li class="page-item disabled"><span class="page-link">...</span></li>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $total_pages; ?>"><?= $total_pages; ?></a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>