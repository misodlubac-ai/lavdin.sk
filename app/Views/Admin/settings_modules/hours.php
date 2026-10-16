<?php

/**
 * View: Admin/settings_modules/hours
 * Admin Settings Weekly Operating Hours
 *
 * Architectural Role:
 * Weekly salon opening hours schedule editor specifying standard operating intervals, lunch breaks, and weekend availability.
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
 * @var array          $hours                 Weekly operating hours matrix
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'hours' ? 'show active' : ''; ?>" id="v-pills-hours" role="tabpanel">
    <div class="settings-section-head d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <div class="icon-spec m-0"><i class="fas fa-clock"></i></div>
            <div>
                <h4>Otváracie hodiny</h4>
                <p class="section-desc mb-0">Nastavte čas, kedy je váš salón otvorený.</p>
            </div>
        </div>
        <button type="button" class="btn btn-outline-primary btn-sm copy-hours-btn">
            <i class="fas fa-copy"></i> Hromadne kopírovať z pondelka
        </button>
    </div>

    <div class="hours-subform-wrapper">
        <?php
        if (!isset($days)) {
            $days = [1 => 'Pondelok', 2 => 'Utorok', 3 => 'Streda', 4 => 'Štvrtok', 5 => 'Piatok', 6 => 'Sobota', 7 => 'Nedeľa'];
        }
foreach ($days as $day_num => $day_name):
    $h = $hours_data[$day_num] ?? null;
    $is_open = $h ? !$h['is_closed'] : true;
    $day_short = mb_substr($day_name, 0, 2);
    ?>
        <div class="hour-row px-3 py-2 mb-2 d-flex align-items-center gap-3 shadow-sm">
            <!-- Day and Toggle -->
            <div class="day-row-header d-flex align-items-center gap-2">
                <div class="day-name-text fw-bold">
                    <?= $day_name ?>
                </div>
                <div class="form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" name="hours[<?= $day_num ?>][open]"
                        <?= $is_open ? 'checked' : '' ?> style="cursor: pointer; transform: translateY(-2px);">
                </div>
            </div>

            <!-- Times Container -->
            <div class="times-container d-flex align-items-center gap-3 flex-grow-1">
                <!-- Opening Hours -->
                <div class="time-section">
                    <div class="section-icon icon-open" title="Otváracie hodiny">
                        <i class="far fa-clock"></i>
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <input type="time" class="input-modern input-modern-sm bg-transparent time-input-compact"
                            name="hours[<?= $day_num ?>][start]"
                            value="<?= $h ? date('H:i', strtotime($h['open_time'])) : '09:00' ?>">
                        <span class="text-muted opacity-50">-</span>
                        <input type="time" class="input-modern input-modern-sm bg-transparent time-input-compact"
                            name="hours[<?= $day_num ?>][end]"
                            value="<?= $h ? date('H:i', strtotime($h['close_time'])) : '17:00' ?>">
                    </div>
                </div>

                <!-- Break Hours -->
                <div class="time-section time-break">
                    <div class="section-icon icon-break" title="Pauza">
                        <i class="fas fa-coffee"></i>
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <input type="time" class="input-modern input-modern-sm bg-transparent time-input-compact"
                            name="hours[<?= $day_num ?>][break_start]"
                            value="<?= ($h && isset($h['break_start']) && $h['break_start']) ? date('H:i', strtotime($h['break_start'])) : '' ?>">
                        <span class="text-muted opacity-50">-</span>
                        <input type="time" class="input-modern input-modern-sm bg-transparent time-input-compact"
                            name="hours[<?= $day_num ?>][break_end]"
                            value="<?= ($h && isset($h['break_end']) && $h['break_end']) ? date('H:i', strtotime($h['break_end'])) : '' ?>">
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>