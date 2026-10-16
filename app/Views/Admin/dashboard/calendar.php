<?php

/**
 * View: Admin/dashboard/calendar
 * Admin Dashboard Mini Calendar Widget
 *
 * Architectural Role:
 * Mini appointment calendar overview showing today's bookings, open time slots, and employee shifts.
 *
 * Layout Mode:
 * Partial sub-template included within Admin/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/Admin/index.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $calendar_data         Daily booking schedule data
 */
?>
<div class="row mt-4">
    <div class="col-12">
        <div>
            <div class="p-4 d-flex flex-wrap gap-3 justify-content-between align-items-center border-bottom"
                style="border-color: var(--color-border) !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center"
                        style="width: 44px; height: 44px;  background: rgba(59,130,246,0.1); color: #3b82f6;">
                        <i class="far fa-calendar-alt fs-5"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1"
                            style="color: var(--color-text-main); font-family: var(--font-heading); font-size: 1.15rem; letter-spacing: -0.01em;">
                            Kalendár rezervácií</h5>
                        <span style="font-size: 0.85rem; color: var(--color-text-muted); font-weight: 500;">Vizuálny
                            prehľad termínov</span>
                    </div>
                </div>
                <a href="/admin/book_manual"
                    class="btn btn-lavdin-primary shadow-sm px-3 py-2 d-flex align-items-center gap-2"
                    style=" font-size: 0.9rem;">
                    <i class="fas fa-plus"></i>
                    <span class="fw-bold">Pridať termín</span>
                </a>
            </div>
            <div id="adminSmartCalendar" class="w-100"></div>
        </div>
    </div>
</div>