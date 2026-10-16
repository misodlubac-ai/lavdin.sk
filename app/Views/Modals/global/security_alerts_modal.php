<?php

/**
 * View: Modals/global/security_alerts_modal
 * Account Security Exception Alert Dialog
 *
 * Architectural Role:
 * Security alert dialog displayed upon detection of suspicious logins, unverified IP addresses, or failed 2FA attempts.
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
<!-- Security Alerts Modal -->
<div class="security-modal-overlay" id="securityAlertsModal">
    <div class="security-modal-content">
        <div class="security-modal-header">
            <h4>
                <div class="security-icon-bg"><i class="fas fa-shield-alt"></i></div>
                Bezpečnostné upozornenie
            </h4>
        </div>
        <div class="security-modal-body" id="securityAlertsContainer">
            <!-- Alerts injected here -->
        </div>
        <div class="security-modal-footer">
            <button type="button" class="btn btn-light fw-bold" id="dismissSecurityAlertsBtn">Rozumiem</button>
            <a href="/admin/settings?view=personal#v-pills-personal" class="btn btn-danger fw-bold"
                id="secureAccountBtn">Zabezpečiť účet</a>
        </div>
    </div>
</div>