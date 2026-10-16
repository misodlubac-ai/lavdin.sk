<?php

/**
 * View: Superadmin/email-tester
 * Superadmin Email Deliverability Testing Tool
 *
 * Architectural Role:
 * Administrative testing utility allowing superadmins to render and dispatch test emails to verify SMTP deliverability.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminEmailTesterController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $templates             Available transactional email templates
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<style <?= $armor ?? ''; ?>>
:root {
    --glass-bg: var(--color-bg-card, var(--bs-card-bg, #ffffff));
    --glass-border: var(--color-border, var(--bs-border-color, rgba(0, 0, 0, 0.1)));
    --card-radius: 12px;
}

.tester-card {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    border-radius: var(--card-radius);
    transition: all 0.3s ease;
    overflow: hidden;
}

.page-hero-gradient {
    background: var(--glass-bg);
    border-radius: 0;
    padding: 2rem;
    margin-bottom: 2rem;
    border: 1px solid var(--glass-border);
}

.output-console {
    background: #1a1a2e;
    color: #e2e8f0;
    font-family: 'JetBrains Mono', 'Fira Code', monospace;
    font-size: 0.85rem;
    line-height: 1.6;
    padding: 20px;
    max-height: 400px;
    overflow-y: auto;
    border-radius: var(--card-radius);
    white-space: pre-wrap;
    box-shadow: inset 0 2px 10px rgba(0, 0, 0, 0.5);
}
</style>

<div class="container-fluid pt-4 mt-lg-3 mt-2 pb-5 dash-fade-in" style="min-height: 80vh;">
    <!-- Hero -->
    <div
        class="page-hero-gradient d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 shadow-sm rounded-3 mx-2 mx-md-0">
        <div>
            <a href="/superadmin/index" class="text-decoration-none small fw-bold text-primary mb-2 d-inline-block">
                <i class="fas fa-arrow-left me-1"></i> Späť na dashboard
            </a>
            <h2 class="fw-bolder mt-1 display-6" style="letter-spacing: -0.5px;">
                <i class="fas fa-bug text-danger me-2"></i>Email & Cron Tester
            </h2>
            <p class="text-muted mb-0">Ladiace nástroje pre testovanie e-mailových šablón, SMTP pripojenia a ručné
                spustenie cron jobov.</p>
        </div>
    </div>

    <div class="px-2 px-md-0">
        <?= $flash ?>

        <!-- Top Section: SMTP Status & Email Sender -->
        <div class="row g-4 mb-5">

            <!-- SMTP Checker -->
            <div class="col-lg-4">
                <div class="tester-card h-100 p-4 d-flex flex-column">
                    <h5 class="fw-bold mb-3"><i class="fas fa-network-wired text-info me-2"></i>SMTP Diagnostika</h5>
                    <p class="text-muted small mb-4">Otestuje, či sa server dokáže pripojiť na konfigurovaný SMTP
                        hostiteľ
                        (<?= defined('SMTP_HOST') ? SMTP_HOST : 'Nenastavené'; ?>:<?= defined('SMTP_PORT') ? SMTP_PORT : 'Nenastavené'; ?>).
                    </p>

                    <?php if ($smtp_status !== null): ?>
                    <div class="alert <?= $smtp_status['success'] ? 'alert-success' : 'alert-danger' ?> small">
                        <i class="fas <?= $smtp_status['success'] ? 'fa-check-circle' : 'fa-times-circle' ?> me-2"></i>
                        <?= $smtp_status['message'] ?>
                    </div>
                    <?php endif; ?>

                    <form method="POST" class="mt-auto">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="tester_action" value="test_smtp">
                        <button type="submit" class="btn btn-outline-info w-100 fw-bold">
                            <i class="fas fa-plug me-2"></i>Otestovať Spojenie
                        </button>
                    </form>
                </div>
            </div>

            <!-- Email Tester -->
            <div class="col-lg-8">
                <div class="tester-card h-100 p-4">
                    <h5 class="fw-bold mb-3"><i class="fas fa-envelope-open-text text-primary me-2"></i>Test Šablón</h5>
                    <p class="text-muted small mb-4">Vyberte šablónu a odošlite ju s falošnými dátami na Váš testovací
                        e-mail.</p>

                    <form method="POST" class="row g-3">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="tester_action" value="test_email">

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Šablóna</label>
                            <select name="email_template" class="form-select border-0" required>
                                <option value="welcome">Základná Uvítacia (welcome)</option>
                                <option value="activation">Aktivácia účtu (activation)</option>
                                <option value="password_reset">Obnova hesla (password_reset)</option>
                                <option value="claim_business">Nárok na prevádzku (claim_business)</option>
                                <option value="appointment_reminder">Pripomenutie termínu (appointment_reminder)
                                </option>
                                <option value="follow_up">Po návšteve / Recenzia (follow_up)</option>
                                <option value="win_back">Win-back Kampaň (win_back)</option>
                                <option value="birthday">Narodeniny (birthday)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Testovací E-mail</label>
                            <input type="email" name="test_email_address" class="form-control border-0"
                                placeholder="vas@email.sk" required>
                        </div>
                        <div class="col-12 mt-4 text-end">
                            <button type="submit" class="btn btn-primary px-4 fw-bold">
                                <i class="fas fa-paper-plane me-2"></i>Odoslať Test
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Bottom Section: Cron execution & Data Mocking -->
        <div class="row g-4 mb-4">

            <div class="col-lg-4">
                <h5 class="fw-bold mb-3"><i class="fas fa-cogs text-warning me-2"></i>Ručné Spustenie Cron Úloh</h5>
                <div class="tester-card h-100 p-4 mb-4">
                    <p class="text-muted small mb-4">Tieto skripty zvyčajne bežia na pozadí (každú hodinu/deň). Môžete
                        ich spustiť manuálne pre otestovanie hromadného odosielania.</p>
                    <form method="POST" class="d-flex flex-column gap-3">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="tester_action" value="test_cron">

                        <button type="submit" name="cron_script" value="cron_appointment_reminders.php"
                            class="btn btn-outline-warning text-start fw-bold text-dark">
                            <i class="fas fa-clock me-2"></i> Pripomenutia Termínov
                        </button>
                        <button type="submit" name="cron_script" value="cron_post_visit_followup.php"
                            class="btn btn-outline-warning text-start fw-bold text-dark">
                            <i class="fas fa-star me-2"></i> Po Návšteve (Recenzie)
                        </button>
                        <button type="submit" name="cron_script" value="cron_winback_campaign.php"
                            class="btn btn-outline-warning text-start fw-bold text-dark">
                            <i class="fas fa-heart-broken me-2"></i> Win-back Kampane
                        </button>
                        <button type="submit" name="cron_script" value="cron_birthday_greetings.php"
                            class="btn btn-outline-warning text-start fw-bold text-dark">
                            <i class="fas fa-birthday-cake me-2"></i> Narodeninové Blahoželania
                        </button>
                        <button type="submit" name="cron_script" value="cron_email_campaign.php"
                            class="btn btn-outline-warning text-start fw-bold text-dark">
                            <i class="fas fa-bullhorn me-2"></i> Jednorazové Kampane
                        </button>
                    </form>
                </div>

                <h5 class="fw-bold mb-3"><i class="fas fa-magic text-success me-2"></i>Mock Dáta (Simulácia)</h5>
                <div class="tester-card h-100 p-4">
                    <p class="text-muted small mb-4">Vygeneruje falošné testovacie dáta do databázy na overenie procesov
                        a cronov.</p>
                    <form method="POST" class="d-flex flex-column gap-3">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="tester_action" value="mock_data">

                        <button type="submit" name="mock_type" value="registration"
                            class="btn btn-outline-success text-start fw-bold text-dark">
                            <i class="fas fa-building me-2"></i> Simulovať Registráciu Firmy
                        </button>
                        <button type="submit" name="mock_type" value="appointment"
                            class="btn btn-outline-success text-start fw-bold text-dark">
                            <i class="fas fa-calendar-plus me-2"></i> Simulovať Rezerváciu
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-8">
                <h5 class="fw-bold mb-3"><i class="fas fa-terminal text-muted me-2"></i>Konzola</h5>
                <div class="tester-card h-100 p-0 position-relative">
                    <div
                        class="card-header bg-transparent border-bottom p-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-muted"><i class="fas fa-file-code me-2"></i>Výstup Skriptu</h6>
                    </div>
                    <?php if ($cron_output): ?>
                    <div class="output-console m-3"><?= htmlspecialchars($cron_output) ?></div>
                    <?php else: ?>
                    <div
                        class="p-5 text-center text-muted d-flex flex-column align-items-center justify-content-center h-100">
                        <i class="fas fa-code fs-1 opacity-25 mb-3"></i>
                        <p>Tu sa zobrazí výstup po spustení Cron scriptu.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>