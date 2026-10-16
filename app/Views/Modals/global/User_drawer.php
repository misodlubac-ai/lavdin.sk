<?php

/**
 * View: Modals/global/User_drawer
 * Global User Mobile Offcanvas Drawer
 *
 * Architectural Role:
 * Slide-out navigation and account drawer providing user menu options on mobile viewport devices.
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
 * @var bool           $is_logged_in          User login state
 */
?>
<!-- User Detail Drawer -->
<div class="um-drawer-overlay" id="drawerOverlay"></div>
<div class="um-drawer" id="userDrawer">
    <div class="um-drawer-header">
        <h5 class="fw-bold mb-0"><i class="fas fa-user-circle me-2 text-primary"></i>Detail používateľa</h5>
        <button class="um-drawer-close"><i class="fas fa-times"></i></button>
    </div>
    <div class="um-drawer-body" id="drawerContent">
        <div class="um-loading">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
    </div>
</div>