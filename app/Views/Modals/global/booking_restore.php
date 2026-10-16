<?php

/**
 * View: Modals/global/booking_restore
 * Abandoned Booking Session Restore Prompt
 *
 * Architectural Role:
 * Gentle modal reminder prompting returning visitors to resume an in-progress unconfirmed booking session.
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
?>


<!-- PERSISTENT SIDE CARD FOR BOOKING RESTORE -->
<div class="draft-toast" id="draftToast">
    <div class="event-side-card">
        <button class="ev-close-circle" id="draftDismiss" aria-label="Zatvoriť"><i class="fas fa-times"></i></button>
        <div class="ev-body">
            <div class="ev-icon-wrap">
                <i class="fas fa-bookmark"></i>
            </div>
            <h5 class="ev-title">Pokračovať v rezervácii?</h5>
            <p class="ev-desc">Našli sme vašu nedokončenú rezerváciu. Chcete v nej pokračovať tam, kde ste prestali?</p>
            <button class="ev-btn" id="draftRestore">
                <i class="fas fa-redo-alt"></i> Pokračovať
            </button>
        </div>
    </div>
</div>