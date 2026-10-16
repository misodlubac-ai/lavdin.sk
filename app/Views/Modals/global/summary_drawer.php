<?php

/**
 * View: Modals/global/summary_drawer
 * Live Cart Summary Offcanvas Drawer
 *
 * Architectural Role:
 * Slide-out cart drawer showing selected treatments or retail products without interrupting user browsing.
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
<div class="b-floating-summary shadow d-lg-none" id="bFloatingSummary" style="display: block;">
    <div class="b-floating-header" id="bFloatingHeader" style="cursor:pointer;">
        <span class="b-floating-title" id="mob-step">Krok 1 z 4</span>
        <span id="mob-price" style="font-weight: bold; margin-left: auto; margin-right: 15px;">--</span>
        <i class="fas fa-chevron-up b-floating-toggle" id="bFloatingToggle"></i>
    </div>
    <div class="b-floating-body d-none" id="bFloatingBody">
        <div class="b-floating-item d-flex justify-content-between mb-2">
            <span class="text-muted"><i class="fas fa-map-marker-alt me-2"></i>Lokalita</span>
            <strong id="mob-sum-company" >Nevybrané</strong>
        </div>
        <div class="b-floating-item d-flex justify-content-between mb-2">
            <span class="text-muted"><i class="fas fa-spa me-2"></i>Služba</span>
            <div class="text-end">
                <strong id="mob-sum-service" >Nevybrané</strong>
                <div id="mob-sum-addons" class="small text-primary mt-1 d-none"></div>
            </div>
        </div>
        <div class="b-floating-item d-flex justify-content-between mb-2">
            <span class="text-muted"><i class="fas fa-user-tie me-2"></i>Pracovník</span>
            <strong id="mob-sum-employee" >Nevybrané</strong>
        </div>
        <div class="b-floating-item d-flex justify-content-between mb-2">
            <span class="text-muted"><i class="far fa-calendar-alt me-2"></i>Termín</span>
            <strong id="mob-sum-datetime" >Nevybrané</strong>
        </div>

        <div class="summary-row d-none" id="mob-sum-discount-row"
            style="margin-top: 15px; border-top: 1px dashed rgba(0,0,0,0.08); padding-top: 15px;">
            <div class="d-flex align-items-center mb-2" style="color: #3b82f6;">
                <i class="fas fa-ticket-alt me-2"></i>
                <h6 style="color: #3b82f6; font-weight: 700; margin-bottom: 0;">Zľava</h6>
            </div>
            <div class="text-end w-100">
                <strong id="mob-sum-discount" style="color: #3b82f6;">-0.00 €</strong>
            </div>
        </div>

        <div class="mt-3 pt-3 border-top d-flex justify-content-between align-items-center">
            <span class="fw-bold text-uppercase" style="font-size: 0.8rem;">Odhad</span>
            <span class="fs-4 fw-bolder" id="mob-sum-total">--</span>
        </div>
    </div>
</div>