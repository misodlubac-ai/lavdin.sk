<?php

/**
 * View: Modals/global/company_event
 * Salon Special Event Booking Modal
 *
 * Architectural Role:
 * Modal booking dialogue for group workshops, promotional launch evenings, and salon masterclasses.
 *
 * Layout Mode:
 * Global modal partial.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
use App\Models\Media;

/**
 * Company Event Notification Component
 * Persistent Side Card Only (Removed Aggressive Modal)
 */

if (!defined('IN_LAVDIN')) {
    exit;
}
if (!isset($company_id) || empty($company_id)) {
    return;
}

global $is_logged_in;
$now = date('Y-m-d H:i:s');
$event = null;

try {
    $event = Database::getInstance()->fetchRow("
        SELECT * FROM company_events 
        WHERE company_id = ? 
        AND is_active = 1 
        AND start_date <= ? 
        AND end_date >= ? 
        ORDER BY start_date DESC 
        LIMIT 1
    ", [$company_id, $now, $now]);
} catch (Throwable $e) {
    error_log("Company Event Error: " . $e->getMessage());
    return;
}

if (!$event) {
    return;
}

$event_id = (int) $event['id'];
$event_title = e($event['title']);
$event_description = nl2br(e($event['description']));
$event_image = !empty($event['image_path']) ? Media::getCompanyUrl($event['image_path'], '') : '';
?>



<div class="event-side-card-wrap">
    <div id="EventSideCard" class="event-side-card">
        <button class="ev-close-circle" id="closeSideCardBtn"><i class="fas fa-times"></i></button>

        <?php if ($event_image): ?>
            <div class="ev-img-box">
                <img src="<?= $event_image; ?>" alt="">
                <span class="ev-badge">Aktuálna udalosť</span>
            </div>
        <?php endif; ?>

        <div class="ev-body">
            <div id="sideCardContent">
                <h5 class="ev-title"><?= $event_title; ?></h5>
                <div class="ev-desc"><?= $event_description; ?></div>

                <?php if ($event['allow_reservations']): ?>
                    <button class="ev-btn" id="sideCardShowResBtn">Rezervovať miesto</button>
                <?php endif; ?>
            </div>

            <!-- Reservation Form (Inside Side Card) -->
            <div id="sideCardResForm" class="ev-res-form">
                <h6 class="fw-bold mb-3" style="font-size: 0.85rem;">Rýchla rezervácia</h6>
                <?php if (!$is_logged_in): ?>
                    <div class="mb-2">
                        <input type="text" id="s_res_name" class="form-control form-control-sm" 
                            placeholder="Vaše meno">
                    </div>
                    <div class="mb-2">
                        <input type="email" id="s_res_email" class="form-control form-control-sm"
                             placeholder="Váš email">
                    </div>
                <?php endif; ?>
                <div class="mb-2">
                    <textarea id="s_res_notes" class="form-control form-control-sm" rows="2"
                        style=" font-size: 0.75rem;" placeholder="Poznámka..."></textarea>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-light btn-sm w-50" 
                        id="sideCardBackBtn">Späť</button>
                    <button class="ev-btn btn-sm w-50" id="sideCardSubmitBtn" data-event-id="<?= $event_id; ?>" data-company-id="<?= $company_id; ?>" data-logged-in="<?= $is_logged_in ? 'true' : 'false'; ?>">Odoslať</button>
                </div>
            </div>

            <div id="sideCardSuccess" class="ev-success">
                <i class="fas fa-check-circle text-success fa-2x mb-2"></i>
                <h6 class="fw-bold">Rezervácia odoslaná!</h6>
                <button class="ev-btn mt-3" id="sideCardCloseSuccessBtn">Zatvoriť</button>
            </div>
        </div>
    </div>
</div>