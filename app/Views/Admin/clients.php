<?php

/**
 * View: Admin/clients
 * Tenant Client CRM Directory
 *
 * Architectural Role:
 * Comprehensive client management CRM directory displaying visit counts, lifetime revenue, contact details, tags, and booking history.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminClientsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Admin_clients_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $clients               List of tenant client records
 * @var array          $stats                 Client demographic and retention statistics
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container-fluid page-container-standard dash-fade-in">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="fw-bold mb-0" style="font-family:'Outfit',sans-serif;">
            <i class="fas fa-users text-primary me-2"></i>Moji klienti
        </h1>
        <div class="text-muted fw-bold">Spolu: <?php $cnt = count($clients ?? []);
        echo $cnt; ?> <?php if ($cnt === 1) {
            echo 'klient';
        } elseif ($cnt >= 2 && $cnt <= 4) {
            echo 'klienti';
        } else {
            echo 'klientov';
        } ?></div>
    </div>

    <div class="card shadow-md"
        style=" overflow: hidden; background: var(--color-bg-card, #fff);">
        <?php if (!($clients ?? false)): ?>
            <div class="text-center py-5"><i class="fas fa-users fa-3x mb-3 text-muted" style="opacity:0.3;"></i>
                <h6 class="text-muted">Zatiaľ žiadni klienti</h6>
                <p class="small text-muted">Vaši klienti sa tu zobrazia po prvej rezervácii.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" >
                    <thead>
                        <tr>
                            <th class="fw-bold small text-muted text-uppercase py-3 ps-4">Zákazník</th>
                            <th class="fw-bold small text-muted text-uppercase py-3">Kontakt</th>
                            <th class="fw-bold small text-muted text-uppercase py-3">Status</th>
                            <th class="fw-bold small text-muted text-uppercase py-3 text-center">Rezervácie</th>
                            <th class="fw-bold small text-muted text-uppercase py-3">Posledná aktivita</th>
                            <th class="fw-bold small text-muted text-uppercase py-3 text-end pe-4">Akcie</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clients as $key => $c): ?>
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div
                                            style="width:40px;height:40px;background:linear-gradient(135deg, rgba(59,130,246,0.1), rgba(59,130,246,0.2));display:flex;align-items:center;justify-content:center;font-weight:bold;color:var(--color-primary);">
                                            <?= mb_strtoupper(mb_substr($c['name'], 0, 1)); ?>
                                        </div>
                                        <span class="fw-bold fs-6"
                                            style="color: var(--color-text-main);"><?= htmlspecialchars($c['name']); ?></span>
                                    </div>
                                </td>
                                <td class="small">
                                    <?= !empty($c['phone']) ? '<i class="fas fa-phone me-1"></i>' . htmlspecialchars($c['phone']) : ''; ?>
                                    <?= (!empty($c['phone']) && !empty($c['email'])) ? '<br>' : ''; ?>
                                    <?= !empty($c['email']) ? '<i class="fas fa-envelope me-1"></i>' . htmlspecialchars($c['email']) : ''; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $c['status'][1]; ?> bg-opacity-10 text-<?= $c['status'][1]; ?>"
                                        style=" padding: 6px 10px;">
                                        <i class="fas <?= $c['status'][2]; ?> me-1"></i><?= $c['status'][0]; ?>
                                    </span>
                                </td>
                                <td class="text-center fw-bold fs-5">
                                    <?= $c['total_bookings']; ?></td>
                                <td class="small">
                                    <?= date('d.m.Y H:i', strtotime($c['last_booking'])); ?></td>
                                <td class="text-end pe-4">
                                    <button type="button"
                                        class="btn btn-sm fw-bold open-client-note <?= !empty($c['admin_note']) ? 'text-success' : 'text-warning'; ?>"
                                        data-client-key="<?= htmlspecialchars((string) $key); ?>"
                                        data-note="<?= htmlspecialchars((string) ($c['admin_note'] ?? '')); ?>"
                                        style=" background: <?= !empty($c['admin_note']) ? 'rgba(59, 130, 246, 0.1) !important;' : 'rgba(59, 130, 246, 0.1) !important;'; ?> color: <?= !empty($c['admin_note']) ? '#3b82f6 !important;' : '#3b82f6 !important;'; ?> text-decoration: none; border:none;">
                                        <i class="fas fa-sticky-note me-1"></i>Poznámka
                                    </button>
                                    <?php
                                    // UPDATE 2 [CLIENT-001]: never generate ?search= with an empty identifier, which would expose the unfiltered reservation list.
                                    $clientSearch = trim((string) ($c['email'] ?? '')) ?: (trim((string) ($c['phone'] ?? '')) ?: trim((string) ($c['name'] ?? '')));
                            ?>
                                    <?php if ($clientSearch !== ''): ?>
                                        <a href="<?= PANEL_URL; ?>/admin/reservations?search=<?= urlencode($clientSearch); ?>"
                                            class="btn btn-sm fw-bold text-primary"
                                            style=" background: rgba(59,130,246,0.1); text-decoration: none;">
                                            <i class="fas fa-clipboard-list me-1"></i>Rezervácie
                                        </a>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm fw-bold text-muted" disabled title="Klient nemá identifikátor pre filtrovanie rezervácií.">
                                            <i class="fas fa-clipboard-list me-1"></i>Rezervácie
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include dirname(__DIR__) . '/Modals/Admin_clients_modals.php';
