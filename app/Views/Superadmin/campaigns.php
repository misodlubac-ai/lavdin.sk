<?php



/**
 * View: Superadmin/campaigns
 * Superadmin Email & SMS Marketing Campaigns
 *
 * Architectural Role:
 * Platform-level broadcast campaign manager for creating and scheduling mass announcements and marketing broadcasts.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminCampaignsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Superadmin_campaigns_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $campaigns             Marketing campaign records
 * @var string         $current_csrf_token    CSRF protection token
 * @var string         $view_mode             Context variable
 * @var string         $email_folder          Context variable
 * @var array          $settings              Context variable
 * @var int            $total_sent            Context variable
 * @var int            $total_emails_opened   Context variable
 * @var int            $total_failed          Context variable
 * @var int            $total_skipped         Context variable
 * @var int            $total_json_records    Context variable
 * @var array          $recent_logs           Context variable
 * @var array          $json_files_data       Context variable
 * @var string         $smtp_accounts_json_content Context variable
 * @var string         $flash                 Context variable
 * @var array          $sent_emails           Context variable
 * @var array          $all_users             Context variable
 * @var array|string   $view_email            Context variable
 */
?>
<style>
.json-result-item {
    padding: 8px 12px;
    border-radius: 6px;
    cursor: pointer;
    border-bottom: 1px solid rgba(0,0,0,0.06);
    background: #ffffff;
    margin-bottom: 4px;
    transition: background 0.15s ease, transform 0.1s ease;
}
.json-result-item:hover {
    background: #eef5ff;
    transform: translateX(2px);
}
.json-result-item:last-child {
    border-bottom: none;
    margin-bottom: 0;
}
</style>
<div class="container-fluid page-container-standard dash-fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <div>
            <h1 class="h3 fw-bolder mb-1"><i class="fas fa-bullhorn text-primary me-2"></i>Komunikácia & Kampane</h1>
            <p class="text-muted mb-0 opacity-75">Správa hromadných e-mailov a automatizovaných kampaní.</p>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
    <div class="alert alert-info border-0 shadow-sm"><i class="fas fa-info-circle me-2"></i>
        <?= htmlspecialchars($flash) ?>
    </div>
    <?php endif; ?>

    <ul class="nav nav-tabs mb-4" id="campaignsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $view_mode === 'auto' ? 'active fw-bold' : 'text-muted' ?>" href="?view=auto">
                <i class="fas fa-robot me-2"></i> Automatizácia
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $view_mode === 'email' ? 'active fw-bold' : 'text-muted' ?>"
                href="?view=email&folder=sent">
                <i class="fas fa-paper-plane me-2"></i> Odoslané E-maily
            </a>
        </li>
    </ul>

    <?php if ($view_mode === 'auto'): ?>
    <div class="row g-4">
        <!-- Štatistiky -->
        <div class="col-12">
            <div class="row g-3">
                <div class="col-md-3">
                    <div class="card glass-card card-success h-100 border-start border-4 border-success">
                        <div class="card-body">
                            <div class="text-muted small fw-semibold mb-1 text-uppercase">Úspešne odoslané</div>
                            <div class="h4 fw-bold text-success mb-0">
                                <?= number_format($total_sent, 0, ',', ' ') ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card glass-card card-info h-100 border-start border-4 border-info">
                        <div class="card-body">
                            <div class="text-muted small fw-semibold mb-1 text-uppercase">Otvorené e-maily</div>
                            <div class="h4 fw-bold text-info mb-0">
                                <?= number_format($total_emails_opened ?? 0, 0, ',', ' ') ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card glass-card card-danger h-100 border-start border-4 border-danger">
                        <div class="card-body">
                            <div class="text-muted small fw-semibold mb-1 text-uppercase">Zlyhalo / Chyby</div>
                            <div class="h4 fw-bold text-danger mb-0">
                                <?= number_format($total_failed, 0, ',', ' ') ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card glass-card card-warning h-100 border-start border-4 border-warning">
                        <div class="card-body">
                            <div class="text-muted small fw-semibold mb-1 text-uppercase">Preskočené</div>
                            <div class="h4 fw-bold text-warning mb-0">
                                <?= number_format($total_skipped, 0, ',', ' ') ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Nastavenia Kampane -->
        <div class="col-md-6">
            <div class="card glass-card border-0 h-100">
                <div class="card-header bg-transparent pt-4 pb-0 border-0">
                    <h5 class="fw-bold"><i class="fas fa-cogs me-2 text-primary"></i> Nastavenia Cron Kampane</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                        <input type="hidden" name="action" value="save_settings">

                        <div class="form-check form-switch fs-5 mb-3">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active"
                                <?= !empty($settings['is_active']) ? 'checked' : '' ?>>
                            <label class="form-check-label fs-6 fw-bold" for="is_active">Kampaň je aktívna</label>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted small fw-semibold">Počet e-mailov v jednej dávke
                                (Cron)</label>
                            <input type="number" name="batch_size" class="form-control"
                                value="<?= htmlspecialchars($settings['batch_size'] ?? 10) ?>" min="1" max="100">
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted small fw-semibold">Vlastný text do e-mailu (podporuje
                                HTML)</label>
                            <textarea name="custom_email_body" class="form-control"
                                rows="4"><?= htmlspecialchars($settings['custom_email_body'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label text-muted small fw-semibold mb-0"><i class="fas fa-server me-1"></i> SMTP Účty (Rotácia)</label>
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" id="btn_add_smtp" style="font-size: 0.75rem;"><i class="fas fa-plus me-1"></i> Pridať účet</button>
                            </div>
                            <div class="table-responsive mb-2" style="max-height: 220px;">
                                <table class="table table-sm table-bordered align-middle mb-0" style="font-size: 0.8rem;">
                                    <thead>
                                        <tr class="table-light">
                                            <th>Host</th>
                                            <th>Používateľ</th>
                                            <th>Heslo</th>
                                            <th style="width: 70px;">Port</th>
                                            <th style="width: 75px;">Sec</th>
                                            <th style="width: 35px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="smtp_tbody">
                                        <!-- Rendered dynamically by superadmin_campaigns.js -->
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-end">
                                <a class="small text-decoration-none" data-bs-toggle="collapse" href="#rawSmtpCollapse" role="button" aria-expanded="false" style="font-size: 0.75rem;">
                                    <i class="fas fa-code me-1"></i> Zobraziť raw JSON
                                </a>
                            </div>
                            <div class="collapse mt-2" id="rawSmtpCollapse">
                                <textarea name="smtp_accounts_json" id="smtp_accounts_json" class="form-control font-monospace form-control-sm" rows="3"
                                    placeholder="[ {&quot;host&quot;: &quot;...&quot;, &quot;user&quot;: &quot;...&quot;} ]"><?= htmlspecialchars($smtp_accounts_json_content) ?></textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm">Uložiť nastavenia</button>
                    </form>

                    <hr class="my-4">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                        <input type="hidden" name="action" value="run_manual">
                        <button type="submit" class="btn btn-outline-warning w-100 js-confirm-cron"><i class="fas fa-play me-2"></i>
                            Spustiť Cron Manuálne</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Single Email & JSON Upload -->
        <div class="col-md-6">
            <div class="card glass-card border-0 mb-4">
                <div class="card-header bg-transparent pt-4 pb-0 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="fas fa-envelope-open-text me-2 text-primary"></i> Odoslať jednotlivo (Claim Profil)</h5>
                    <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" id="btnToggleJsonSearch" style="font-size: 0.78rem;">
                        <i class="fas fa-search me-1"></i> Vyhľadať v JSON
                    </button>
                </div>
                <div class="card-body p-4">
                    <!-- JSON Search Dropdown Panel -->
                    <div id="jsonSearchPanel" class="mb-3 p-3 bg-light rounded border shadow-sm" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-bold text-dark"><i class="fas fa-database me-1 text-primary"></i> Databáza firiem z kampaní</span>
                            <button type="button" class="btn-close btn-sm" onclick="document.getElementById('jsonSearchPanel').style.display='none'"></button>
                        </div>
                        <input type="text" id="jsonSearchInput" class="form-control form-control-sm mb-2"
                            placeholder="Zadajte názov, mesto alebo kategóriu..." autocomplete="off">
                        <div id="jsonSearchResults" class="border rounded  p-1" style="max-height: 180px; overflow-y: auto;">
                            <div class="p-2 text-muted text-center small">Začnite písať pre vyhľadávanie v JSON súboroch...</div>
                        </div>
                    </div>

                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                        <input type="hidden" name="action" value="run_manual_single">

                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small text-muted mb-0" style="font-size: 0.75rem;">Názov firmy *</label>
                                <input type="text" name="new_company_name" class="form-control form-control-sm"
                                    placeholder="Názov firmy" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted mb-0" style="font-size: 0.75rem;">E-mail firmy *</label>
                                <input type="email" name="to_email" class="form-control form-control-sm"
                                    placeholder="firma@domena.sk" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted mb-0" style="font-size: 0.75rem;">Kategória</label>
                                <input type="text" name="new_company_category" class="form-control form-control-sm"
                                    placeholder="Kaderníctvo, Barber...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted mb-0" style="font-size: 0.75rem;">Telefón</label>
                                <input type="text" name="new_company_phone" class="form-control form-control-sm"
                                    placeholder="+421 900 000 000">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted mb-0" style="font-size: 0.75rem;">Mesto</label>
                                <input type="text" name="new_company_city" class="form-control form-control-sm"
                                    placeholder="Mesto">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted mb-0" style="font-size: 0.75rem;">Ulica a číslo</label>
                                <input type="text" name="new_company_street" class="form-control form-control-sm"
                                    placeholder="Hlavná 12">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted mb-0" style="font-size: 0.75rem;">Webová stránka</label>
                                <input type="text" name="new_company_web" class="form-control form-control-sm"
                                    placeholder="https://...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted mb-0" style="font-size: 0.75rem;">Subdoména / Slug</label>
                                <input type="text" name="new_company_slug" class="form-control form-control-sm"
                                    placeholder="napr. salon-krasy">
                            </div>
                            <div class="col-12">
                                <label class="form-label small text-muted mb-0" style="font-size: 0.75rem;">Logo firmy (voliteľné)</label>
                                <input type="file" name="company_logo" class="form-control form-control-sm" accept="image/*">
                            </div>
                        </div>

                        <!-- Collapsible Opening Hours -->
                        <div class="mb-3 pt-1">
                            <div class="d-flex justify-content-between align-items-center">
                                <a class="small text-decoration-none fw-semibold" data-bs-toggle="collapse" href="#hoursCollapse" role="button" aria-expanded="false" style="font-size: 0.78rem;">
                                    <i class="fas fa-clock me-1 text-primary"></i> Otváracie hodiny (voliteľné)
                                </a>
                                <button type="button" class="btn btn-link btn-xs p-0 text-primary small text-decoration-none" id="btnCopyHours" style="font-size: 0.75rem;">
                                    <i class="fas fa-copy me-1"></i> Kopírovať Po na Ut–Pi
                                </button>
                            </div>
                            <div class="collapse mt-2" id="hoursCollapse">
                                <div class="bg-light p-2 rounded border" style="font-size: 0.78rem;">
                                    <?php
                                    $weekdays = [1 => 'Pondelok', 2 => 'Utorok', 3 => 'Streda', 4 => 'Štvrtok', 5 => 'Piatok', 6 => 'Sobota', 7 => 'Nedeľa'];
        foreach ($weekdays as $num => $dayName):
            ?>
                                    <div class="row g-1 align-items-center mb-1">
                                        <div class="col-4 fw-medium text-muted"><?= $dayName ?>:</div>
                                        <div class="col-4">
                                            <input type="text" name="vendor_hours[<?= $num ?>][open_time]" class="form-control form-control-sm text-center py-0" style="font-size: 0.75rem;" placeholder="08:00">
                                        </div>
                                        <div class="col-4">
                                            <input type="text" name="vendor_hours[<?= $num ?>][close_time]" class="form-control form-control-sm text-center py-0" style="font-size: 0.75rem;" placeholder="17:00">
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold shadow-sm">
                            <i class="fas fa-paper-plane me-1"></i> Odoslať aktivačný e-mail
                        </button>
                    </form>
                </div>
            </div>

            <div class="card glass-card border-0">
                <div class="card-header bg-transparent pt-4 pb-0 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="fas fa-file-code me-2 text-primary"></i> Databáza JSON</h5>
                    <span class="badge bg-primary bg-opacity-10 text-primary fw-bold" style="font-size: 0.78rem;">
                        <?= number_format($total_json_records ?? 0, 0, ',', ' ') ?> kontaktov
                    </span>
                </div>
                <div class="card-body p-4">
                    <form method="POST" enctype="multipart/form-data" class="mb-3">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                        <input type="hidden" name="action" value="upload_json">
                        <div class="input-group input-group-sm">
                            <input type="file" name="json_file" class="form-control" accept=".json" required>
                            <button class="btn btn-outline-success" type="submit">Nahrať</button>
                        </div>
                    </form>

                    <div class="table-responsive" style="max-height: 200px;">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Súbor</th>
                                    <th>Záznamov</th>
                                    <th>Akcia</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($json_files_data)): ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Žiadne nahraté súbory</td>
                                </tr>
                                <?php else: foreach ($json_files_data as $jf): ?>
                                <tr>
                                    <td class="small fw-bold">
                                        <?= htmlspecialchars($jf['name']) ?>
                                    </td>
                                    <td class="small">
                                        <?= $jf['count'] ?>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline confirm-delete-form"
                                            data-confirm-text="Zmazať tento JSON súbor?">
                                            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                            <input type="hidden" name="action" value="delete_json">
                                            <input type="hidden" name="filename"
                                                value="<?= htmlspecialchars($jf['name']) ?>">
                                            <button type="submit" class="btn btn-sm text-danger p-0"><i
                                                    class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Posledné logy -->
        <div class="col-12">
            <div class="card glass-card border-0">
                <div class="card-header bg-transparent pt-4 pb-0 border-0">
                    <h5 class="fw-bold"><i class="fas fa-list me-2 text-primary"></i> Posledné Logy Automatizácie</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.9rem;">
                            <thead>
                                <tr>
                                    <th class="ps-4">Dátum</th>
                                    <th>Firma / Príjemca</th>
                                    <th>E-mail</th>
                                    <th>Súbor</th>
                                    <th>Stav</th>
                                    <th class="pe-4">Chyba</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_logs)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4">Zatiaľ žiadne záznamy v logu.</td>
                                </tr>
                                <?php else: foreach ($recent_logs as $log): ?>
                                <tr>
                                    <td class="ps-4 text-muted">
                                        <?= date('d.m.Y H:i', strtotime($log['sent_at'] ?? 'now')) ?>
                                    </td>
                                    <td class="fw-bold">
                                        <?= htmlspecialchars($log['company_name'] ?? '') ?>
                                    </td>
                                    <td><?= htmlspecialchars($log['email_address']) ?>
                                    </td>
                                    <td class="text-muted small">
                                        <?= htmlspecialchars($log['json_file']) ?>
                                    </td>
                                    <td>
                                        <?php if ($log['status'] === 'sent'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success">Odoslané</span>
                                        <?php elseif ($log['status'] === 'skipped'): ?>
                                        <span class="badge bg-warning bg-opacity-10 text-warning">Preskočené</span>
                                        <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger">Chyba</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-danger small pe-4">
                                        <?= htmlspecialchars($log['error_message'] ?? '-') ?>
                                    </td>
                                </tr>
                                <?php endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php elseif ($view_mode === 'email'): ?>

    <?php if ($email_folder === 'view' && $view_email): ?>
    <div class="card glass-card border-0 mb-4">
        <div class="card-header bg-transparent pt-4 border-bottom">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">Predmet:
                    <?= htmlspecialchars($view_email['subject']) ?>
                </h5>
                <a href="?view=email&folder=sent" class="btn btn-sm btn-light"><i class="fas fa-arrow-left me-1"></i>
                    Späť</a>
            </div>
            <div class="mt-2 text-muted small">
                <strong>Príjemca:</strong>
                <?= htmlspecialchars($view_email['recipient_email']) ?>
                <br>
                <strong>Dátum:</strong>
                <?= date('d.m.Y H:i:s', strtotime($view_email['created_at'])) ?>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="p-4 border rounded" style="min-height: 300px;">
                <?= $view_email['body'] ?? $view_email['body_html'] ?? '' ?>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="row g-4">
        <div class="col-md-3">
            <div class="card glass-card border-0">
                <div class="card-body p-3">
                    <button class="btn btn-primary w-100 mb-3 fw-bold shadow-sm" data-bs-toggle="modal"
                        data-bs-target="#composeEmailModal">
                        <i class="fas fa-pen me-2"></i> Nová správa
                    </button>
                    <div class="list-group list-group-flush border-0">
                        <a href="?view=email&folder=sent"
                            class="list-group-item list-group-item-action border-0 <?= $email_folder === 'sent' ? 'active rounded bg-primary text-white' : '' ?>">
                            <i class="fas fa-paper-plane me-2"></i> Odoslané
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <div class="card glass-card border-0">
                <div class="card-header bg-transparent pt-4 pb-0 border-0">
                    <h5 class="fw-bold">Odoslaná pošta</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4">Príjemca</th>
                                    <th>Predmet</th>
                                    <th>Dátum</th>
                                    <th class="pe-4 text-end">Akcia</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($sent_emails)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">Zatiaľ žiadne odoslané e-maily.
                                    </td>
                                </tr>
                                <?php else: foreach ($sent_emails as $email): ?>
                                <tr>
                                    <td class="ps-4 fw-bold">
                                        <?= htmlspecialchars($email['recipient_email']) ?>
                                    </td>
                                    <td>
                                        <a href="?view=email&folder=view&id=<?= $email['id'] ?>"
                                            class="text-decoration-none text-dark fw-semibold">
                                            <?= htmlspecialchars($email['subject']) ?>
                                        </a>
                                    </td>
                                    <td class="text-muted small">
                                        <?= date('d.m. H:i', strtotime($email['created_at'] ?? 'now')) ?>
                                        <?php if (!empty($email['opened_at'])): ?>
                                        <span class="badge bg-info ms-2"
                                            title="Otvorené: <?= date('d.m. H:i', strtotime($email['opened_at'])) ?>"><i
                                                class="fas fa-envelope-open me-1"></i> Otvorené</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <form method="POST" class="d-inline confirm-delete-form"
                                            data-confirm-text="Zmazať tento e-mail z histórie?">
                                            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                            <input type="hidden" name="action" value="delete_email">
                                            <input type="hidden" name="email_id" value="<?= $email['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-light text-danger"><i
                                                    class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach;
    endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <?php endif; ?>

    <?php endif; ?>
</div>



<?php include dirname(__DIR__) . '/Modals/Superadmin_campaigns_modals.php'; ?>
