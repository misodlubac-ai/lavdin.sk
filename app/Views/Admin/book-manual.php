<?php



/**
 * View: Admin/book-manual
 * Manual Appointment Booking Desk
 *
 * Architectural Role:
 * Receptionist appointment entry interface for booking walk-in and telephone clients with service, staff, and date selection.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminReservationsController::manual() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var iterable|object $services              Available salon services
 * @var iterable|object $employees             Active staff specialists
 * @var string         $current_csrf_token    CSRF protection token
 */
?>

<div class="container-fluid page-container-standard dash-fade-in">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div>
                <div>
                    <h2 class="fw-bold m-0">Manuálna rezervácia</h2>
                    <p class="text-muted">Vytvorte novú rezerváciu alebo zablokujte čas v kalendári.</p>
                </div>
                <a class="btn btn-primary-custom" style="display: flex; align-items: center; margin: 20px 0; gap: 10px;"
                    href="reservations">
                    <i class="fas fa-arrow-left me-2"></i> Späť na zoznam
                </a>
            </div>

            <?php if ($success_msg ?? false): ?>
            <div class="alert alert-success d-flex align-items-center mb-4 shadow-sm"
                style="background: #ecfdf5; color: #065f46; border-left: 4px solid #3b82f6 !important;">
                <i class="fas fa-check-circle me-3 fs-4"></i>
                <div><?= $success_msg; ?></div>
            </div>
            <?php endif; ?>

            <?php if ($error_msg ?? false): ?>
            <div class="alert alert-danger d-flex align-items-center mb-4 shadow-sm"
                style="background: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444 !important;">
                <i class="fas fa-exclamation-circle me-3 fs-4"></i>
                <div><?= $error_msg; ?></div>
            </div>
            <?php endif; ?>

            <div class="booking-card">
                <form method="POST" id="manualBookingForm">
                    <?php csrf_field(); ?>

                    <!-- 1. Customer Selection -->
                    <div class="form-section-title">
                        <i class="fas fa-user-circle"></i> Údaje o zákazníkovi
                    </div>

                    <?php if (!empty($recent_customers)): ?>
                    <div class="mb-4">
                        <label class="form-label small text-muted fw-bold">Rýchly výber z nedávnych:</label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($recent_customers as $c): ?>
                            <div class="customer-pill" data-fn="<?= htmlspecialchars($c['first_name']); ?>"
                                data-ln="<?= htmlspecialchars($c['last_name']); ?>"
                                data-em="<?= htmlspecialchars($c['email']); ?>"
                                data-ph="<?= htmlspecialchars($c['phone']); ?>">
                                <?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']); ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <label class="form-label">Meno</label>
                            <input type="text" name="first_name" id="first_name" class="form-control"
                                placeholder="napr. Ján" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Priezvisko</label>
                            <input type="text" name="last_name" id="last_name" class="form-control"
                                placeholder="napr. Novák" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">E-mail</label>
                            <input type="email" name="email" id="email" class="form-control"
                                placeholder="jan@example.com">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Telefón</label>
                            <input type="text" name="phone" id="phone" class="form-control" placeholder="+421...">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="isBlocked">
                                <label class="form-check-label fw-bold text-primary" for="isBlocked">Zablokovať tento
                                    čas (bez zákazníka)</label>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Service & Employee -->
                    <div class="form-section-title">
                        <i class="fas fa-concierge-bell"></i> Služba a personál
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Služba</label>
                            <select name="service_id" id="service_id" class="form-select" required>
                                <option value="">Vyberte službu...</option>
                                <?php foreach ($services as $s): ?>
                                <option value="<?= $s['id']; ?>" data-duration="<?= $s['duration']; ?>"
                                    data-price="<?= $s['price']; ?>">
                                    <?= htmlspecialchars($s['name']); ?> (<?= $s['duration']; ?> min,
                                    <?= number_format($s['price'], 2, ',', ' '); ?> €)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Zamestnanec</label>
                            <select name="employee_id" class="form-select" required>
                                <option value="">Vyberte zamestnanca...</option>
                                <?php foreach ($employees as $e):
                                    $empName = trim($e['firstname'] . ' ' . $e['lastname']);
                                    if (empty($empName)) {
                                        $empName = 'Neznámy zamestnanec (ID: ' . $e['id'] . ')';
                                    }
                                    ?>
                                <option value="<?= $e['id']; ?>">
                                    <?= htmlspecialchars($empName); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- 3. Date & Time -->
                    <div class="form-section-title">
                        <i class="fas fa-calendar-alt"></i> Termín a trvanie
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Dátum(y) <span class="text-muted small">(oddelené čiarkou, napr.
                                    10.05.2026)</span></label>
                            <input type="text" name="dates" class="form-control" placeholder="DD.MM.RRRR, DD.MM.RRRR..."
                                required id="datePicker">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Čas začiatku</label>
                            <input type="time" name="time" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Trvanie (v minútach)</label>
                            <input type="number" name="duration" id="duration" class="form-control" value="60" required>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Stav rezervácie</label>
                            <select name="status" class="form-select">
                                <option value="confirmed" selected>Potvrdená</option>
                                <option value="pending">Čaká na potvrdenie</option>
                                <option value="blocked">Zablokovaný čas</option>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100 py-2 fs-5 shadow-sm">
                                <i class="fas fa-save me-2"></i> Vytvoriť rezerváciu
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>