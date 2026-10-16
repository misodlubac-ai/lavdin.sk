<?php

/**
 * View: Admin/support_inbox
 * Tenant Customer Support Inbox
 *
 * Architectural Role:
 * Customer communication inbox managing support inquiries submitted by clients via the public storefront contact form.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSupportInboxController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $inquiries             Client inquiry message threads
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="support-inbox-layout">
    <div class="support-container">
        <!-- Sidebar: Conversation List -->
        <div class="support-sidebar">
            <div class="support-sidebar-header">
                <h2 class="support-title">Live Podpora</h2>

                <div class="support-filters">
                    <button class="support-filter-btn active" data-filter="open">Otvorené</button>
                    <button class="support-filter-btn" data-filter="closed">Uzavreté</button>
                </div>

                <div class="support-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="supportSearch" placeholder="Hľadať konverzáciu...">
                </div>
            </div>

            <div class="support-list" id="supportList">
                <!-- Conversations will be loaded here -->
                <div class="support-loading">
                    <i class="fas fa-circle-notch fa-spin"></i> Načítavam...
                </div>
            </div>
        </div>

        <!-- Main: Chat Thread -->
        <div class="support-thread">
            <!-- Empty State -->
            <div class="support-empty-state" id="supportEmptyState">
                <div class="icon-circle">
                    <i class="fas fa-headset"></i>
                </div>
                <h3>Žiadna konverzácia nie je vybraná</h3>
                <p>Vyberte konverzáciu zo zoznamu vľavo pre zobrazenie správ a odpovedanie.</p>
            </div>

            <!-- Active Thread Header -->
            <div class="support-thread-header" id="supportThreadHeader" style="display: none;">
                <div class="support-thread-info">
                    <button class="support-mobile-back" id="btnMobileBack">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <div class="visitor-avatar">
                        <span id="threadAvatar">?</span>
                    </div>
                    <div>
                        <h3 id="threadName">Návštevník</h3>
                        <div class="thread-meta">
                            <span id="threadEmail"></span>
                            <span class="dot-sep">&bull;</span>
                            <span id="threadLocation" title="URL stránky"></span>
                        </div>
                    </div>
                </div>
                <div class="support-thread-actions">
                    <button class="btn-action close-thread" id="btnToggleStatus" title="Uzavrieť konverzáciu">
                        <i class="fas fa-check-circle"></i> <span>Uzavrieť</span>
                    </button>
                </div>
            </div>

            <!-- Messages -->
            <div class="support-thread-messages" id="supportThreadMessages" style="display: none;">
                <!-- Messages will be loaded here -->
            </div>

            <!-- Input Area -->
            <div class="support-thread-input" id="supportThreadInput" style="display: none;">
                <div class="input-wrapper">
                    <textarea id="supportReplyBox" placeholder="Napíšte odpoveď..." rows="1"
                        maxlength="5000"></textarea>
                    <button class="btn-send" id="supportSendReply" disabled>
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
                <div class="input-footer">
                    <span><kbd>Enter</kbd> pre odoslanie, <kbd>Shift</kbd> + <kbd>Enter</kbd> pre nový riadok</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Global CSRF Token for AJAX -->
<meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">