<?php



/**
 * View: Superadmin/support-inbox
 * Superadmin Global Support Ticket Inbox
 *
 * Architectural Role:
 * Customer and tenant support ticket queue providing conversation thread management and response tooling.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminSupportInboxController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $threads               Support conversation inquiry threads
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container-fluid page-container-standard p-0 m-0" style="height: calc(100vh - 60px); overflow: hidden;">
    <div class="row g-0 h-100">
        <!-- Sidebar: Zoznam konverzácií -->
        <div class="col-md-4 col-lg-3 border-end h-100 d-flex flex-column">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="fas fa-inbox text-primary me-2"></i> Podpora</h5>
                <span class="badge bg-danger rounded-pill">0 nových</span>
            </div>

            <div class="p-2 border-bottom">
                <div class="input-group input-group-sm">
                    <span class="input-group-text border-end-0 text-muted"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" placeholder="Hľadať konverzáciu...">
                </div>
            </div>

            <div class="flex-grow-1 overflow-auto" id="conversationList">
                <div class="text-center text-muted p-5 mt-5">
                    <i class="fas fa-comments fs-1 mb-3 opacity-25"></i>
                    <p class="small">Zatiaľ nemáte žiadne aktívne konverzácie s klientmi.</p>
                </div>
            </div>
        </div>

        <!-- Hlavný panel: Chat -->
        <div class="col-md-8 col-lg-9 h-100 d-flex flex-column">
            <!-- Hlavička chatu -->
            <div class="p-3 border-bottom shadow-sm d-flex justify-content-between align-items-center" id="chatHeader"
                style="display: none !important;">
                <div class="d-flex align-items-center">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3"
                        style="width: 40px; height: 40px; font-weight: bold;" id="chatAvatar">
                        ?
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0" id="chatUserName">Vyberte konverzáciu</h6>
                        <small class="text-success" id="chatUserStatus"><i class="fas fa-circle"
                                style="font-size: 8px;"></i> Online</small>
                    </div>
                </div>
                <div>
                    <button class="btn btn-sm btn-outline-secondary me-2"><i class="fas fa-info-circle"></i> Info o
                        klientovi</button>
                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-times"></i> Uzavrieť ticket</button>
                </div>
            </div>

            <!-- Prázdny stav -->
            <div class="flex-grow-1 d-flex justify-content-center align-items-center flex-column" id="chatEmptyState">
                <div class=" p-4 rounded-circle shadow-sm mb-4">
                    <i class="fas fa-paper-plane text-primary fs-1"></i>
                </div>
                <h4 class="fw-bold text-muted">Centrum podpory</h4>
                <p class="text-muted">Vyberte konverzáciu zo zoznamu na ľavej strane pre začatie chatu.</p>
            </div>

            <!-- Zoznam správ -->
            <div class="flex-grow-1 overflow-auto p-4 d-none" id="chatMessages" style="background-color: #f8f9fa;">
                <!-- Messages will be injected here -->
            </div>

            <!-- Panel na písanie -->
            <div class="p-3 border-top d-none" id="chatInputArea">
                <div class="input-group">
                    <button class="btn btn-light border" type="button" title="Priložiť súbor"><i
                            class="fas fa-paperclip text-muted"></i></button>
                    <textarea class="form-control" placeholder="Napíšte správu klientovi..." rows="1"
                        style="resize: none;" id="chatInputMessage"></textarea>
                    <button class="btn btn-primary px-4 fw-bold" type="button" id="chatSendBtn"><i
                            class="fas fa-paper-plane me-2"></i> Odoslať</button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Odoberieme padding pre hlavný kontajner ak je to chat page */
.page-container-standard {
    padding: 0 !important;
    margin: 0 !important;
    max-width: 100% !important;
}
</style>
