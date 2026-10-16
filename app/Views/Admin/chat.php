<?php



/**
 * View: Admin/chat
 * Tenant Customer Chat & Support Hub
 *
 * Architectural Role:
 * Direct real-time messaging console enabling salon managers and staff to converse with clients regarding appointments and services.
 *
 * Layout Mode:
 * Layout/master.php (with $is_chat_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminChatController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $active_user           Active conversation user name
 * @var string         $dashboard_link        URL link back to dashboard
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="chat-reborn-container <?= $active_user ? 'crm-active' : ''; ?>" id="chShell"
    style="display: grid !important; opacity: 1 !important; visibility: visible !important;">
    <!-- Sidebar (Grid Column 1) -->
    <div class="chat-sidebar" id="rebornSidebar">
        <div class="chat-sidebar-header">
            <div class="chat-sidebar-header-top">
                <span class="page-title"><i class="fas fa-comments" style="color:var(--chat-blue);"></i> Inbox
                    správ</span>
                <button type="button" class="header-icon-btn d-lg-none" id="closeSidebarBtn">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="chat-search-wrapper">
                <i class="fas fa-search chat-search-icon"></i>
                <input type="text" class="chat-search-input" id="searchContacts" placeholder="Vyhľadať chat, správy..."
                    autocomplete="off">
            </div>
        </div>
        <div class="contact-list" id="contactsWrap">
            <div class="chat-loading-msg"><i class="fas fa-circle-notch fa-spin"></i> Načítavam...</div>
        </div>
    </div>

    <!-- Main Header (Grid Column 2, Row 1) -->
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
                <div class="recipient-name text-muted">Vyberte zákazníka</div>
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
            <button type="button" class="header-icon-btn text-primary d-none d-xl-inline-block" id="toggleCrmBtn"
                title="Zobraziť detaily zákazníka" style="<?= !$active_user ? 'display:none;' : ''; ?>">
                <i class="fas fa-info-circle"></i>
            </button>
            <button type="button" class="header-icon-btn" id="openSearchBtn" title="Nájsť ľudí">
                <i class="fas fa-search-plus"></i>
            </button>
            <a href="<?= $dashboard_link; ?>" class="header-icon-btn" title="Dashboard">
                <i class="fas fa-home"></i>
            </a>
        </div>
    </header>

    <!-- Messages Area (Grid Column 2, Row 2) -->
    <div class="messages-wrapper" id="msgsWrap">
        <?php if (!$active_user): ?>
        <div class="chat-empty-state">
            <i class="far fa-comments chat-empty-icon" style="color:var(--chat-blue); opacity:0.8;"></i>
            <h3 style="font-weight: 700; font-size: 1.2rem; margin-bottom:0.5rem;">Žiadna aktívna konverzácia</h3>
            <p style="margin-bottom: 20px;">Vyberte klienta z panela vľavo alebo vyhľadajte nových ľudí.</p>
            <button type="button" class="chat-empty-btn" id="emptySearchBtn">
                <i class="fas fa-search"></i> Vyhľadať klientov
            </button>
        </div>
        <?php else: ?>
        <div class="chat-loading-msg" id="msgsLoader"><i class="fas fa-circle-notch fa-spin"></i> Načítavam správy...
        </div>
        <?php endif; ?>
    </div>

    <!-- Input Area with Quick Canned Responses (Grid Column 2, Row 3) -->
    <div class="input-area" style="position: relative;">
        <div id="typingIndicator" class="typing-indicator d-none">
            <div class="typing-dots">
                <span></span><span></span><span></span>
            </div>
            <span class="typing-text">Zákazník píše...</span>
        </div>

        <div class="quick-replies-container" style="margin-right: 8px;">
            <button type="button" class="quick-reply-btn" id="quickReplyBtn">
                <i class="far fa-comment-dots"></i> <span>Šablóny</span>
            </button>
            <div class="quick-replies-dropdown" id="quickReplyDropdown">
                <div class="quick-reply-item" data-text="Dobrý deň! Ako Vám môžeme dnes pomôcť?">👋 Uvítanie</div>
                <div class="quick-reply-item"
                    data-text="Dobrý deň, Vaša rezervácia bola úspešne prijatá a potvrdená. Tešíme sa na Vás!">✅
                    Potvrdenie termínu</div>
                <div class="quick-reply-item"
                    data-text="Dobrý deň, chceli by sme Vás požiadať o presun termínu, nakoľok nám vznikla kolízia. Vyhovoval by Vám iný čas?">
                    📅 Zmena termínu</div>
                <div class="quick-reply-item"
                    data-text="Dobrý deň, v tento deň máme bohužiaľ plne obsadené. Môžete si vybrať z iných voľných termínov na našej stránke.">
                    ❌ Nedostupnosť</div>
                <div class="quick-reply-item"
                    data-text="Ďakujeme za návštevu a skvelú spoluprácu! Prajeme Vám pekný deň.">✨ Poďakovanie</div>
            </div>
        </div>

        <form class="input-container" id="chatForm" style="flex: 1; position: relative;">
            <div id="attachmentPreview" class="attachment-preview" style="position: absolute; bottom: 100%; left: 0; right: 0; padding: 10px; display: flex; gap: 10px; overflow-x: auto; background: var(--bg-color); border-top: 1px solid var(--border-color);"></div>
            <button type="button" class="action-button d-sm-flex" id="attachBtn" <?= !$active_user ? 'disabled' : ''; ?> title="Priložiť súbor">
                <i class="fas fa-paperclip"></i>
            </button>
            <input type="file" id="fileAttachment" class="d-none" multiple>

            <div class="input-wrapper" style="flex: 1; position: relative; display: flex; align-items: center;">
                <input type="text" id="chatInput"
                    placeholder="<?= $active_user ? 'Napíšte správu...' : 'Vyberte konverzáciu...'; ?>"
                    <?= !$active_user ? 'disabled' : ''; ?> autocomplete="off" maxlength="2000" style="padding-right: 45px;">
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

    <!-- CRM RIGHT PANEL (Grid Column 3, Rows 1-3) -->
    <div style="display: none !important;" class="chat-crm-sidebar" id="crmSidebar">
        <!-- Loaded dynamically via AJAX -->
    </div>
</div>