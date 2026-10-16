<?php



/**
 * View: Admin/reservations
 * Master Reservations Queue & Audit
 *
 * Architectural Role:
 * Comprehensive booking records manager supporting status filtering (confirmed, pending, cancelled, completed), date searches, and export.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminReservationsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/global/Admin_reservation_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $reservations          Filtered reservation records list
 * @var array          $stats                 Reservation status summary counts
 * @var string         $active_filter         Selected reservation status filter
 * @var bool           $auto_confirm          Automatic booking confirmation status
 * @var string         $current_csrf_token    CSRF protection token
 * @var string         $search                Context variable
 * @var string         $date_from             Context variable
 * @var string         $date_to               Context variable
 */
?>
<div class="container-fluid page-container-standard dash-fade-in">
    <!-- Topbar -->
    <div class="res-topbar">
        <div>
            <h2 class="res-title"><i class="fas fa-calendar-alt text-primary"></i> Rezervácie</h2>
            <p class="res-subtitle">Tu nájdete všetky vaše rezervácie.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="book_manual" class="res-action-btn res-action-success">
                <i class="fas fa-calendar-plus"></i> Vytvoriť rezerváciu manuálne
            </a>
            <a href="?export=csv&<?= htmlspecialchars($_SERVER['QUERY_STRING'] ?? ''); ?>" target="_blank" data-no-ajax
                class="res-action-btn">
                <i class="fas fa-file-export"></i> Exportovať do CSV
            </a>
        </div>
    </div>
    <?php if ((string) $auto_confirm === '1'): ?>
    <div class="alert alert-success d-flex align-items-center py-2 px-3 mb-4 shadow-sm rounded-3 border-start border-4 border-primary" role="alert">
        <i class="fas fa-bolt text-success me-3 fs-4"></i>
        <div>
            <strong class="text-success">Automatické potvrdzovanie je ZAPNUTÉ.</strong><br>
            <span class="small opacity-75">Nové rezervácie od zákazníkov sú okamžite schválené.</span>
        </div>
        <a href="settings?view=booking" class="btn btn-sm btn-success ms-auto fw-bold rounded-2">
            Nastavenia
        </a>
    </div>
    <?php else: ?>
    <div class="alert alert-warning d-flex align-items-center py-2 px-3 mb-4 shadow-sm rounded-3 border-start border-4 border-warning" role="alert">
        <i class="fas fa-hand-paper text-warning me-3 fs-4"></i>
        <div>
            <strong class="text-warning">Automatické potvrdzovanie je VYPNUTÉ.</strong><br>
            <span class="small opacity-75">Nové rezervácie padajú do stavu "Čaká na potvrdenie" a musíte ich schváliť
                manuálne.</span>
        </div>
        <a href="settings?view=booking" class="btn btn-sm btn-warning ms-auto fw-bold rounded-2">
            Zapnúť
        </a>
    </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
    <!-- UPDATE 2 [BKG-027]: backend validation feedback also covers direct URLs where the JS submit guard is bypassed. -->
    <div class="alert alert-danger mb-4" role="alert">
        <?= htmlspecialchars($error_msg); ?></div>
    <?php endif; ?>
    <!-- Stats Grid -->
    <div class="res-stats-grid">
        <?php
        $stat_defs = [
            'pending' => ['label' => 'Čaká na potvrdenie', 'icon' => 'fa-hourglass-half', 'color' => '#3b82f6', 'bg' => '#fef3c7'],
            'confirmed' => ['label' => 'Potvrdené', 'icon' => 'fa-check-circle', 'color' => '#3b82f6', 'bg' => '#d1fae5'],
            'cancelled' => ['label' => 'Zrušené', 'icon' => 'fa-times-circle', 'color' => '#ef4444', 'bg' => '#fee2e2'],
            'paid' => ['label' => 'Zaplatené', 'icon' => 'fa-credit-card', 'color' => '#3b82f6', 'bg' => '#dbeafe'],
        ];
foreach ($stat_defs as $key => $def):
    $isActive = ($active_filter === $key);
    ?>
        <a href="?status=<?= $key; ?>" class="res-stat-card reveal-up <?= $isActive ? 'active' : ''; ?>"
            style="transition-delay: <?= array_search($key, array_keys($stat_defs)) * 0.05; ?>s">
            <div class="res-stat-icon" style="background:<?= $def['bg']; ?>;color:<?= $def['color']; ?>;">
                <i class="fas <?= $def['icon']; ?>"></i>
            </div>
            <div>
                <div class="res-stat-val" data-stat-key="<?= $key; ?>">
                    <?= $stats[$key]; ?></div>
                <div class="res-stat-lbl">
                    <?= $def['label']; ?></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Pills & Filters -->
    <div class="res-pills">
        <a href="reservations" class="res-pill <?= $active_filter === '' ? 'active' : ''; ?>">Všetky
            rezervácie</a>
        <a href="?status=pending" class="res-pill <?= $active_filter === 'pending' ? 'active' : ''; ?>">Čaká
            (<span data-stat-pill="pending"><?= $stats['pending'] ?? 0; ?></span>)</a>
        <a href="?status=confirmed" class="res-pill <?= $active_filter === 'confirmed' ? 'active' : ''; ?>">Potvrdené
            (<span data-stat-pill="confirmed"><?= $stats['confirmed'] ?? 0; ?></span>)</a>
        <a href="?status=paid" class="res-pill <?= $active_filter === 'paid' ? 'active' : ''; ?>">Zaplatené
            (<span data-stat-pill="paid"><?= $stats['paid'] ?? 0; ?></span>)</a>
        <!-- UPDATE 2 [TXT-002]: cancelled uses the same live count pattern as the other reservation states. -->
        <a href="?status=cancelled" class="res-pill <?= $active_filter === 'cancelled' ? 'active' : ''; ?>">Zrušené
            (<span data-stat-pill="cancelled"><?= $stats['cancelled'] ?? 0; ?></span>)</a>
        <a href="?status=waitlist" class="res-pill <?= $active_filter === 'waitlist' ? 'active' : ''; ?>"
            style="<?= $active_filter === 'waitlist' ? 'background: #6366f1; color: white; border-color: #6366f1;' : '' ?>"><i
                class="fas fa-list me-1"></i> Čakacia listina (<span
                data-stat-pill="waitlist"><?= $stats['waitlist'] ?? 0; ?></span>)</a>
    </div>

    <div class="res-filters">
        <form method="GET" class="res-filter-row">
            <?php if ($active_filter): ?>
            <input type="hidden" name="status" value="<?= htmlspecialchars($active_filter); ?>">
            <?php endif; ?>
            <div class="res-input-group flex-2">
                <label class="res-label"><i class="fas fa-search me-1"></i> Zákazník alebo Email</label>
                <input type="text" name="search" class="res-input" placeholder="Zadajte meno..."
                    value="<?= htmlspecialchars($search); ?>">
            </div>
            <div class="res-input-group">
                <label class="res-label"><i class="far fa-calendar-alt me-1"></i> Od Dátumu</label>
                <input type="date" name="date_from" class="res-input" value="<?= htmlspecialchars($date_from); ?>"
                    max="<?= htmlspecialchars($date_to); ?>">
            </div>
            <div class="res-input-group">
                <label class="res-label"><i class="far fa-calendar-alt me-1"></i> Do Dátumu</label>
                <input type="date" name="date_to" class="res-input" value="<?= htmlspecialchars($date_to); ?>"
                    min="<?= htmlspecialchars($date_from); ?>">
            </div>
            <div class="res-input-group flex-0">
                <button type="submit" class="res-action-btn primary btn-filter"><i class="fas fa-filter"></i>
                    Filtrovať</button>
            </div>
        </form>
    </div>

    <!-- Data Layouts -->
    <?php if (empty($reservations)): ?>
    <div class="res-empty-state">
        <div class="d-inline-flex align-items-center justify-content-center mb-4">
            <i class="far fa-calendar-times fa-2x"></i>
        </div>
        <h4 class="fw-bold mb-2" style="font-family: 'Outfit', sans-serif;">Nenašli sa žiadne rezervácie</h4>
        <p class="text-muted mb-4 mx-auto" style="max-width: 350px;">Podľa zadaných filtrov neboli nájdené žiadne údaje.
        </p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <?php if ($active_filter || $search || $date_from || $date_to): ?>
            <a href="reservations" class="btn btn-primary px-4 shadow-sm rounded-3"><i
                    class="fas fa-times me-2"></i>Zrušiť filtre</a>
            <?php endif; ?>
            <a href="book_manual" class="btn btn-outline-secondary px-4 rounded-3"><i
                    class="fas fa-plus me-2"></i>Nový termín</a>
        </div>
    </div>
    <?php else: ?>


    <!-- Pre-process reservations for UI -->
    <?php
    foreach ($reservations as &$res) {
        if ($active_filter === 'waitlist') {
            $res['status_class'] = 'badge-pending';
            $res['status_text'] = 'Čaká na miesto';
            $res['status_icon'] = 'fa-clock';
            if ($res['status'] === 'notified') {
                $res['status_class'] = 'badge-confirmed';
                $res['status_text'] = 'Oboznámený';
                $res['status_icon'] = 'fa-envelope';
            }
            $res['avatarLtr'] = mb_substr(mb_strtoupper((string) ($res['full_name'] ?? '*')), 0, 1);
            $res['display_name'] = $res['full_name'];
        } else {
            $res['status_class'] = 'badge-pending';
            $res['status_text'] = 'Čaká';
            $res['status_icon'] = 'fa-hourglass-start';
            if ($res['status'] === 'confirmed') {
                $res['status_class'] = 'badge-confirmed';
                $res['status_text'] = 'Potvrdené';
                $res['status_icon'] = 'fa-check';
            } elseif ($res['status'] === 'paid') {
                $res['status_class'] = 'badge-paid';
                $res['status_text'] = 'Zaplatené';
                $res['status_icon'] = 'fa-check-double';
            } elseif ($res['status'] === 'cancelled') {
                $res['status_class'] = 'badge-cancelled';
                $res['status_text'] = 'Zrušené';
                $res['status_icon'] = 'fa-times';
            }
            $res['avatarLtr'] = mb_substr(mb_strtoupper((string) ($res['first_name'] ?? '*')), 0, 1);
            $res['display_name'] = $res['full_name'] ?? trim(($res['first_name'] ?? '') . ' ' . ($res['last_name'] ?? ''));
        }
    }
        unset($res);

        if (!function_exists('render_res_actions')) {
            function render_res_actions(array $res, string $active_filter): string
            {
                ob_start();
                ?>
    <div class="res-action-group" data-action-group="<?= $res['id']; ?>">
        <?php if ($active_filter === 'waitlist'): ?>
        <button type="button" class="res-btn-icon success action-btn" data-action="notify-waitlist"
            data-id="<?= $res['id']; ?>" data-confirm="Chcete informovať tohto zákazníka o voľnom termíne?"
            title="Oboznámiť zákazníka emailom">
            <i class="fas fa-bell"></i>
        </button>
        <button type="button" class="res-btn-icon danger action-btn" data-action="delete-waitlist"
            data-id="<?= $res['id']; ?>" data-confirm="Naozaj chcete vymazať tohto zákazníka z čakacej listiny?"
            title="Vymazať z čakacej listiny">
            <i class="fas fa-trash-alt"></i>
        </button>
        <?php else: ?>
        <?php if ($res['status'] === 'pending'): ?>
        <button type="button" class="res-btn-icon success action-btn" data-action="confirm" data-id="<?= $res['id']; ?>"
            data-confirm="Naozaj chcete potvrdiť túto rezerváciu?" title="Potvrdiť rezerváciu">
            <i class="fas fa-check"></i>
        </button>
        <?php endif; ?>
        <?php if ($res['status'] === 'confirmed' || $res['status'] === 'pending'): ?>
        <button type="button" class="res-btn-icon action-btn" data-action="pay" data-id="<?= $res['id']; ?>"
            data-confirm="Naozaj chcete označiť túto rezerváciu ako ZAPLATENÚ?" title="Označiť ako zaplatené"
            style="color: #3b82f6; background: rgba(59, 130, 246, 0.1);">
            <i class="fas fa-credit-card"></i>
        </button>
        <?php endif; ?>
        <?php if ($res['status'] !== 'cancelled'): ?>
        <button type="button" class="res-btn-icon danger-outline action-btn" data-action="cancel"
            data-id="<?= $res['id']; ?>" data-confirm="Naozaj chcete zrušiť túto rezerváciu?" title="Zrušiť rezerváciu">
            <i class="fas fa-times"></i>
        </button>
        <?php endif; ?>
        <button type="button" class="res-btn-icon danger action-btn" data-action="delete" data-id="<?= $res['id']; ?>"
            data-confirm="Naozaj chcete VYMAZAŤ túto rezerváciu? Táto akcia je nevratná." title="Vymazať z databázy">
            <i class="fas fa-trash-alt"></i>
        </button>
        <button type="button" class="res-btn-icon open-reservation-note" data-id="<?= $res['id']; ?>"
            data-note="<?= htmlspecialchars((string) ($res['admin_note'] ?? '')); ?>" title="Poznámka k rezervácii"
            style="<?= !empty($res['admin_note']) ? 'color: #3b82f6 !important; background: rgba(59, 130, 246, 0.1) !important;' : '' ?>">
            <i class="fas fa-sticky-note"></i>
        </button>
        <?php endif; ?>
    </div>
    <?php
                return ob_get_clean();
            }
        }
?>

    <!-- 1. Desktop Table -->
    <div class="res-table-wrap">
        <table class="res-table">
            <thead>
                <tr>
                    <th>Zákazník</th>
                    <th>Rezervácia (Služba / Čas)</th>
                    <th>Stav</th>
                    <th class="text-end">Cena</th>
                    <th class="text-end">Akcie</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $res): ?>
                <tr class="res-tr reveal-up" data-row-id="<?= $res['id']; ?>">
                    <td>
                        <div class="res-user">
                            <div class="res-avatar">
                                <?= htmlspecialchars($res['avatarLtr']); ?>
                            </div>
                            <div>
                                <div class="res-user-name">
                                    <?= htmlspecialchars($res['display_name']); ?>
                                </div>
                                <div class="res-user-meta"><i class="fas fa-envelope res-meta-icon"></i>
                                    <?= htmlspecialchars($res['email']); ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="res-service-name">
                            <?= htmlspecialchars($res['service_name']); ?>
                        </div>
                        <div class="res-date-meta">
                            <i class="far fa-calendar-alt text-primary"></i> <strong
                                class="res-date-val"><?= !empty($res['date']) ? lavdin_date_format($res['date']) : 'Neurčené'; ?></strong>
                            <span class="res-date-sep">|</span>
                            <i class="far fa-clock text-primary"></i> <strong
                                class="res-date-val"><?= !empty($res['start_time']) ? date('H:i', strtotime($res['start_time'])) : '--:--'; ?></strong>
                        </div>
                    </td>
                    <td>
                        <span class="badge-premium <?= $res['status_class']; ?>" data-status-label="<?= $res['id']; ?>">
                            <i class="fas <?= $res['status_icon']; ?>"></i>
                            <?= $res['status_text']; ?>
                        </span>
                    </td>
                    <td class="text-end res-price-val">
                        <?= number_format($res['total_price'], 2, ',', ' '); ?>
                        €
                    </td>
                    <td class="text-end">
                        <?= render_res_actions($res, $active_filter); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- 2. Mobile Cards -->
    <div class="res-mobile-wrap">
        <?php foreach ($reservations as $res): ?>
        <div class="res-card reveal-up" data-row-id="<?= $res['id']; ?>">
            <div class="res-card-header">
                <div class="res-user">
                    <div class="res-avatar">
                        <?= htmlspecialchars($res['avatarLtr']); ?>
                    </div>
                    <div>
                        <div class="res-user-name">
                            <?= htmlspecialchars($res['display_name']); ?>
                        </div>
                        <div class="res-user-meta"><i class="fas fa-envelope res-meta-icon"></i>
                            <?= htmlspecialchars($res['email']); ?>
                        </div>
                    </div>
                </div>
                <span class="badge-premium <?= $res['status_class']; ?>" data-status-label="<?= $res['id']; ?>">
                    <i class="fas <?= $res['status_icon']; ?>"></i>
                    <?= $res['status_text']; ?>
                </span>
            </div>
            <div class="res-card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="res-service-name">
                        <?= htmlspecialchars($res['service_name']); ?>
                    </div>
                    <div class="res-price-val">
                        <?= number_format($res['total_price'], 2, ',', ' '); ?>
                        €</div>
                </div>
                <div class="res-date-meta">
                    <i class="far fa-calendar-alt text-primary"></i> <strong
                        class="res-date-val"><?= !empty($res['date']) ? lavdin_date_format($res['date']) : 'Neurčené'; ?></strong>
                    <span class="res-date-sep">|</span>
                    <i class="far fa-clock text-primary"></i> <strong
                        class="res-date-val"><?= !empty($res['start_time']) ? date('H:i', strtotime($res['start_time'])) : '--:--'; ?></strong>
                </div>
            </div>
            <div class="res-card-footer">
                <?= render_res_actions($res, $active_filter); ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>