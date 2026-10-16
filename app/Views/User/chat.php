<?php

/**
 * View: User/chat
 * Customer Direct Chat Interface
 *
 * Architectural Role:
 * Real-time client-to-salon messaging conversation view for appointment queries and customer support.
 *
 * Layout Mode:
 * Layout/master.php via View::renderPage('User/chat').
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserIndexController::chat() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/global/chat_modal.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $active_user           Display name of active chat recipient
 * @var string         $current_csrf_token    CSRF protection token
 */
 global $active_user, $dashboard_link; ?>
<div class="chat-reborn-container" id="chShell"
    style="display: grid !important; opacity: 1 !important; visibility: visible !important;">
    <!-- Sidebar -->
    <div class="chat-sidebar" id="rebornSidebar">
        <div class="chat-sidebar-header">
            <div class="chat-sidebar-header-top">
                <span class="page-title"><i class="fas fa-comments" style="color:var(--chat-blue);"></i> Moje
                    Správy</span>
                <button type="button" class="header-icon-btn d-lg-none" id="closeSidebarBtn">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="chat-search-wrapper">
                <i class="fas fa-search chat-search-icon"></i>
                <input type="text" class="chat-search-input" id="searchContacts"
                    placeholder="Vyhľadať firmy alebo správy..." autocomplete="off">
            </div>
        </div>
        <div class="contact-list" id="contactsWrap">
            <div class="chat-loading-msg"><i class="fas fa-circle-notch fa-spin"></i> Načítavam...</div>
        </div>
    </div>

    <!-- Main Content -->
    <header class="chat-header">
        <div style="display:flex; align-items:center; gap: 10px; min-width:0;">
            <button type="button" class="header-icon-btn d-lg-none" id="openSidebarBtn">
                <i class="fas fa-users"></i>
            </button>
            <div class="recipient-info <?= !$active_user ? 'd-none' : ''; ?>" id="hdrInfo" style="min-width:0;">
                <img src="/assets/images/avatars/prof1.png" class="recipient-avatar" id="hdrAvatar" alt="">
                <div style="min-width:0;">
                    <div class="recipient-name" id="hdrName"><?= htmlspecialchars($active_user); ?></div>
                    <div class="contact-status" id="hdrStatus" style="font-size:0.75rem;">Načítavam...</div>
                </div>
            </div>
            <div class="recipient-info <?= $active_user ? 'd-none' : ''; ?>" id="hdrEmpty">
                <div class="recipient-name text-muted">Vyberte konverzáciu</div>
            </div>
        </div>
        <div class="header-right">
            <button type="button" class="header-icon-btn" id="toggleContactBtn" title="Pridať do kontaktov"
                style="display:none;">
                <i class="fas fa-user-plus"></i>
            </button>
            <button type="button" class="header-icon-btn" id="refreshBtn" title="Obnoviť"
                style="<?= !$active_user ? 'display:none;' : ''; ?>">
                <i class="fas fa-sync-alt"></i>
            </button>
            <button type="button" class="header-icon-btn" id="openSearchBtn" title="Nájsť ľudí">
                <i class="fas fa-search-plus"></i>
            </button>
            <a href="<?= $dashboard_link; ?>" class="header-icon-btn" title="Môj Dashboard">
                <i class="fas fa-home"></i>
            </a>
        </div>
    </header>

    <!-- Messages Area -->
    <div class="messages-wrapper" id="msgsWrap">
        <?php if (!$active_user): ?>
            <div class="chat-empty-state">
                <i class="far fa-comments chat-empty-icon" style="color:var(--chat-blue); opacity:0.8;"></i>
                <h3 style="font-weight: 700; font-size: 1.2rem; margin-bottom:0.5rem;">Žiadna konverzácia</h3>
                <p style="margin-bottom: 20px;">Vyberte firmu z ponuky vľavo alebo vyhľadajte nových ľudí.</p>
                <button type="button" class="chat-empty-btn" id="emptySearchBtn">
                    <i class="fas fa-search"></i> Vyhľadať firmy
                </button>
            </div>
        <?php else: ?>
            <div class="chat-loading-msg" id="msgsLoader"><i class="fas fa-circle-notch fa-spin"></i> Načítavam správy...
            </div>
        <?php endif; ?>
    </div>

    <!-- Input Area -->
    <div class="input-area" style="position: relative;">
        <div id="typingIndicator" class="typing-indicator d-none">
            <div class="typing-dots">
                <span></span><span></span><span></span>
            </div>
            <span class="typing-text">Niekto píše...</span>
        </div>
        
        <form style="width:100%;" class="input-container" id="chatForm">
            <div id="attachmentPreview" class="attachment-preview" style="position: absolute; bottom: 100%; left: 0; right: 0; padding: 10px; display: flex; gap: 10px; overflow-x: auto; background: var(--bg-color); border-top: 1px solid var(--border-color);"></div>
            <button type="button" class="action-button d-sm-flex" id="attachBtn" <?= !$active_user ? 'disabled' : ''; ?> title="Priložiť súbor">
                <i class="fas fa-paperclip"></i>
            </button>
            <input type="file" id="fileAttachment" class="d-none" multiple>
            
            <div class="input-wrapper" style="flex: 1; position: relative; display: flex; align-items: center;">
                <input type="text" id="chatInput"
                    placeholder="<?= $active_user ? 'Napíšte správu...' : 'Vyberte konverzáciu...'; ?>" <?= !$active_user ? 'disabled' : ''; ?> autocomplete="off" maxlength="2000" style="padding-right: 45px;">
                <button type="button" class="emoji-button" id="emojiBtn" <?= !$active_user ? 'disabled' : ''; ?> title="Pridať emoji">
                    <i class="far fa-smile"></i>
                </button>
                <div id="emojiPicker" class="emoji-picker d-none">
                    <span class="emoji-item">😀</span>
                    <span class="emoji-item">😂</span>
                    <span class="emoji-item">🥰</span>
                    <span class="emoji-item">😎</span>
                    <span class="emoji-item">🙏</span>
                    <span class="emoji-item">👍</span>
                    <span class="emoji-item">🎉</span>
                    <span class="emoji-item">❤️</span>
                </div>
            </div>

            <button type="submit" class="send-button" id="sendBtn" <?= !$active_user ? 'disabled' : ''; ?>
                title="Odoslať">
                <i class="fas fa-paper-plane"></i>
            </button>
        </form>
    </div>
</div>