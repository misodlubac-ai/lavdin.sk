<?php

/**
 * View: Admin/settings_modules/events
 * Admin Settings Special Salon Events & Workshops
 *
 * Architectural Role:
 * Group workshop and special salon promotional events scheduler for configuring attendee capacity and ticket pricing.
 *
 * Layout Mode:
 * Partial settings module included in Admin/settings.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $events                Tenant scheduled group events
 * @var string         $current_csrf_token    CSRF protection token
 */
if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
}
$events = Database::getInstance()->fetchAll("SELECT * FROM company_events WHERE company_id = ? ORDER BY start_date DESC", [$company_id]);
$event_ids = array_column($events, 'id');
$event_reservation_counts = [];
if (!empty($event_ids)) {
    $placeholders = implode(',', array_fill(0, count($event_ids), '?'));
    $counts = Database::getInstance()->fetchAll("SELECT event_id, COUNT(*) as cnt FROM event_reservations WHERE event_id IN ($placeholders) GROUP BY event_id", $event_ids);
    foreach ($counts as $c) {
        $event_reservation_counts[$c['event_id']] = $c['cnt'];
    }
}
$hypertext = '';
?>

<div class="tab-pane <?= $active_view === 'events' ? 'show active' : ''; ?>" id="v-pills-events" role="tabpanel">
    <div class="settings-module-header">
        <div class="settings-module-icon"><i class="fas fa-calendar-alt"></i></div>
        <div>
            <h3 class="settings-module-title">Aktívne udalosti & Oznamy</h3>
            <p class="settings-module-desc">Spravujte špeciálne udalosti, ktoré sa zobrazia ako popup na vašej stránke.
            </p>
        </div>
    </div>

    <div class="card-modern p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0">Zoznam udalostí</h5>
            <button type="button" class="btn btn-modern btn-sm" data-bs-toggle="collapse"
                data-bs-target="#collapseAddEvent" id="btnAddEventToggle">
                <i class="fas fa-plus me-1"></i> <span>Pridať udalosť</span>
            </button>
        </div>

        <div class="collapse mb-4" id="collapseAddEvent">
            <div class="p-3 bg-light rounded-3 border">
                <h6 class="fw-bold mb-3">Nová udalosť</h6>
                <div class="row g-3">
                    <div class="col-md-12">
                        <div class="dash-input-group">
                            <label>Názov udalosti</label>
                            <input type="text" name="event_title" class="input-modern"
                                placeholder="Napr. Vianočná akcia -20%">
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="dash-input-group">
                            <label>Popis</label>
                            <textarea name="event_description" class="input-modern" rows="3"
                                placeholder="Detailné informácie o udalosti..."></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dash-input-group">
                            <label>Začiatok</label>
                            <input type="datetime-local" name="event_start" class="input-modern" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dash-input-group">
                            <label>Koniec</label>
                            <input type="datetime-local" name="event_end" class="input-modern" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dash-input-group">
                            <label>Obrázok (nepovinné)</label>
                            <input type="file" name="event_image" class="input-modern">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dash-input-group h-100 d-flex align-items-center">
                            <div class="form-check form-switch mt-4">
                                <input class="form-check-input" type="checkbox" name="event_allow_reservations"
                                    id="eventResSwitch">
                                <label class="form-check-label fw-bold" for="eventResSwitch">Povoliť rezervácie</label>
                            </div>
                        </div>
                    </div>
                    <div id="eventCapacityWrap" class="col-md-12" style="display: none;">
                        <div class="dash-input-group">
                            <label>Maximálna kapacita (0 = neobmedzene)</label>
                            <input type="number" name="event_max_capacity" class="input-modern" value="0">
                        </div>
                    </div>
                    <div class="col-md-12 mt-3">
                        <button type="submit" name="add_event" class="btn btn-modern fw-bold"
                            style="background: linear-gradient(135deg, #2563eb, #2563eb); border: none;  padding: 10px 25px;">
                            Uložiť udalosť
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead >
                    <tr>
                        <th>Udalosť</th>
                        <th>Trvanie</th>
                        <th>Rezervácie</th>
                        <th>Stav</th>
                        <th class="text-end">Akcie</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (empty($events)) {
                        ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Zatiaľ nemáte žiadne udalosti.</td>
                        </tr>
                        <?php
                    } else {
                        foreach ($events as $ev) {
                            $is_active_now = (strtotime($ev['start_date'] ?? '') <= time() && strtotime($ev['end_date'] ?? '') >= time() && ($ev['is_active'] ?? false));
                            $hypertext .= '
                            <tr>
                                <td>
                                    <div class="fw-bold">' . htmlspecialchars($ev['title']) . '</div>
                                    <div class="small text-muted text-truncate" style="max-width: 200px;">
                                        ' . htmlspecialchars($ev['description']) . '
                                    </div>
                                </td>
                                <td class="small">
                                    ' . lavdin_datetime_format($ev['start_date']) . '<br>
                                    ' . lavdin_datetime_format($ev['end_date']) . '
                                </td>
                                <td>';
                            if ($ev['allow_reservations'] ?? 0) {

                                $res_count = $event_reservation_counts[$ev['id']] ?? 0;
                                $hypertext .= '
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold text-primary" style="font-size: 0.8rem; white-space: nowrap;">' . $res_count . ' / </span>
                                            <input type="number" name="event_cap[' . $ev['id'] . ']"
                                                class="input-modern input-modern-sm border-primary border-opacity-10 shadow-none" 
                                                style="width: 55px; height: 32px; background: #f8faff; font-weight: 600;  padding: 2px 5px;"
                                                value="' . ($ev['max_capacity'] ?? 0) . '" min="0">
                                            <button type="submit" name="update_event_cap" value="' . $ev['id'] . '"
                                                class="btn btn-sm btn-modern d-flex align-items-center justify-content-center" 
                                                style="width: 32px; height: 32px;  font-size: 0.75rem;" title="Uložiť">
                                                <i class="fas fa-save"></i>
                                            </button>
                                        </div>';
                            } else {
                                $hypertext .= '<span class="text-muted small">Vypnuté</span>';
                            }
                            $hypertext .= '</td>
                            <td>';
                            if ($is_active_now) {
                                $hypertext .= '<span class="badge" style="background: #f0fdf4; color: #16a34a; border: 1px solid #dcfce7; padding: 5px 10px; ">Prebieha</span>';
                            } elseif (!($ev['is_active'] ?? false)) {
                                $hypertext .= '<span class="badge" style="background: #f8fafc; color: #64748b; border: 1px solid #f1f5f9; padding: 5px 10px; ">Deaktivované</span>';
                            } elseif (strtotime($ev['start_date'] ?? '') > time()) {
                                $hypertext .= '<span class="badge" style="background: #eff6ff; color: #2563eb; border: 1px solid #dbeafe; padding: 5px 10px; ">Plánované</span>';
                            } else {
                                $hypertext .= '<span class="badge" style="background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; padding: 5px 10px; ">Ukončené</span>';
                            }
                            $hypertext .= '</td>
                            <td class="text-end">
                                <button type="submit" name="delete_event" value="' . $ev['id'] . '"
                                    class="btn btn-sm btn-outline-danger js-confirm-delete"
                                    data-confirm="Naozaj chcete vymazať túto udalosť?">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                            </tr>';
                        }
                    }
echo $hypertext; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>