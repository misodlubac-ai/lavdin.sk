<?php

/**
 * View: Modals/global/Admin_dashboard_modals
 * Global Admin Dashboard Action Modals
 *
 * Architectural Role:
 * Quick action modals for booking walk-in appointments, launching quick setup, and adding services from any admin page.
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
<!-- ══ MODALS ROOT ══ -->

<div class="modal fade" id="addNoticeModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow-lg"
            style=" background: var(--color-bg-card, #fff);">
            <div class="modal-header border-bottom py-3 px-4" style="border-color: var(--color-border) !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center"
                        style="width: 36px; height: 36px;  background: rgba(59,130,246,0.1); color: var(--pm-blue, #3b82f6);">
                        <i class="fas fa-plus"></i>
                    </div>
                    <h5 class="modal-title fw-bold mb-0" style="color: var(--color-text-main); font-size: 1.05rem;">
                        Pridať nový oznam</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="addNoticeForm">
                    <div class="mb-4">
                        <label class="form-label fw-bold mb-2"
                            style="font-size: 0.85rem; color: var(--color-text-main); letter-spacing: 0.3px;">Názov
                            oznamu</label>
                        <input type="text" name="title" class="form-control" placeholder="Napr. Sviatky, Novinka..."
                            required
                            style=" border: 1px solid var(--color-border); background: var(--color-bg-subtle, #f8f9fa); padding: 10px 14px; font-size: 0.9rem;">
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold mb-2"
                            style="font-size: 0.85rem; color: var(--color-text-main); letter-spacing: 0.3px;">Text
                            oznamu</label>
                        <textarea name="content" class="form-control" rows="4"
                            placeholder="Napíšte podrobnosti pre tím..." required
                            style=" border: 1px solid var(--color-border); background: var(--color-bg-subtle, #f8f9fa); padding: 10px 14px; font-size: 0.9rem; resize: vertical;"></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold mb-2"
                            style="font-size: 0.85rem; color: var(--color-text-main); letter-spacing: 0.3px;">Typ
                            oznamu</label>
                        <select name="type" class="form-select"
                            style=" border: 1px solid var(--color-border); background: var(--color-bg-subtle, #f8f9fa); padding: 10px 14px; font-size: 0.9rem;">
                            <option value="info">Informácia (Modrá)</option>
                            <option value="warning">Upozornenie (Oranžová)</option>
                            <option value="danger">Dôležité (Červená)</option>
                        </select>
                    </div>
                    <div class="d-flex justify-content-end gap-2 pt-2">
                        <button type="button" class="btn px-4 py-2 fw-bold" data-bs-dismiss="modal"
                            style=" border: 1px solid var(--color-border); background: var(--color-bg-card); color: var(--color-text-muted); font-size: 0.9rem;">Zrušiť</button>
                        <button type="submit" class="btn btn-lavdin-primary px-4 py-2 fw-bold"
                            style=" font-size: 0.9rem;">Uložiť oznam</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Day Reservations Modal -->
<div class="modal fade" id="dayReservationsModal" tabindex="-1" aria-labelledby="dayReservationsModalLabel"
    aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content shadow-lg"
            style=" background: var(--color-bg-card, #fff);">
            <div class="modal-header border-bottom py-3 px-4" style="border-color: var(--color-border) !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center"
                        style="width: 36px; height: 36px;  background: rgba(59,130,246,0.1); color: var(--pm-blue, #3b82f6);">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <h5 class="modal-title fw-bold mb-0" id="dayReservationsModalLabel"
                        style="color: var(--color-text-main); font-size: 1.05rem;">
                        Rezervácie na: <span id="selectedDateDisplay" style="color: var(--pm-blue, #3b82f6);"></span>
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div id="reservationsLoading" class="text-center py-4 d-none">
                    <div class="skeleton-box" style="height: 60px; margin-bottom: 10px;"></div>
                    <div class="skeleton-box" style="height: 60px; margin-bottom: 10px;"></div>
                    <div class="skeleton-box" style="height: 60px; margin-bottom: 10px;"></div>
                </div>
                <div id="reservationsList" class="reservation-grid"></div>
            </div>
        </div>
    </div>
</div>
