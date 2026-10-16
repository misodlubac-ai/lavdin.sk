/**
 * LAVDIN Support Chat Widget — Visitor Side
 * Self-contained floating chat head for guest visitors.
 * Handles session management, polling, real-time Pusher updates, and state persistence.
 */
(function () {
    'use strict';

    // ── Config ───────────────────────────────────────────────────────
    const API_SEND = '/api/support/send';
    const API_FETCH = '/api/support/fetch';
    const POLL_INTERVAL_ACTIVE = 5000;   // 5s when chat is open
    const POLL_INTERVAL_IDLE = 30000;    // 30s when minimized
    const SESSION_KEY = 'lavdin_support_sid';
    const STATE_KEY = 'lavdin_support_state';
    const NAME_KEY = 'lavdin_support_name';
    const EMAIL_KEY = 'lavdin_support_email';

    let sessionId = '';
    let pollTimer = null;
    let maxTs = 0;
    let isOpen = false;
    let hasSentFirst = false;
    let unreadCount = 0;
    let pusherChannel = null;

    // ── Helpers ──────────────────────────────────────────────────────
    function esc(str) {
        if (!str) return '';
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function getCookie(name) {
        const m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : '';
    }

    function setCookie(name, value, days) {
        const d = new Date();
        d.setTime(d.getTime() + days * 86400000);
        document.cookie = name + '=' + encodeURIComponent(value) + ';expires=' + d.toUTCString() + ';path=/;SameSite=Lax';
    }

    // ── Session Management ───────────────────────────────────────────
    function initSession() {
        sessionId = getCookie(SESSION_KEY) || sessionStorage.getItem(SESSION_KEY) || '';
        if (!sessionId) {
            sessionId = 'sp_' + Math.random().toString(36).substring(2, 10) + Date.now().toString(36);
            setCookie(SESSION_KEY, sessionId, 7);
            sessionStorage.setItem(SESSION_KEY, sessionId);
        }
    }

    // ── State Persistence ────────────────────────────────────────────
    function saveState() {
        try {
            sessionStorage.setItem(STATE_KEY, JSON.stringify({
                hasSentFirst,
                isOpen,
                name: document.getElementById('supportPreName')?.value || sessionStorage.getItem(NAME_KEY) || '',
                email: document.getElementById('supportPreEmail')?.value || sessionStorage.getItem(EMAIL_KEY) || '',
            }));
        } catch (e) { }
    }

    function loadState() {
        try {
            const s = JSON.parse(sessionStorage.getItem(STATE_KEY) || '{}');
            hasSentFirst = s.hasSentFirst || false;
            return s;
        } catch (e) { return {}; }
    }

    // ── Build Widget DOM ─────────────────────────────────────────────
    function buildWidget() {
        const styleBlock = document.createElement('style');
        styleBlock.textContent = `.support-fab .fab-icon-chat,.support-fab .fab-icon-close{position:absolute;transition:all 0.3s cubic-bezier(0.16,1,0.3,1)}.support-fab .fab-icon-close{opacity:0;transform:rotate(-90deg) scale(0.5)}.support-fab.open .fab-icon-chat{opacity:0;transform:rotate(90deg) scale(0.5)}.support-fab.open .fab-icon-close{opacity:1;transform:rotate(0deg) scale(1)}.support-fab-badge{display:none;position:absolute;top:-4px;right:-4px;min-width:22px;height:22px;background:#ef4444;color:white;font-size:0.7rem;font-weight:800;border-radius:11px;align-items:center;justify-content:center;padding:0 6px;border:2px solid white;box-shadow:0 2px 8px rgba(239,68,68,0.4)}.support-fab-badge.visible{display:flex}`;
        document.head.appendChild(styleBlock);

        // FAB button
        const fab = document.createElement('button');
        fab.className = 'support-fab';
        fab.id = 'supportFab';
        fab.setAttribute('aria-label', 'Otvoriť podporu');
        fab.innerHTML = `
            <i class="fas fa-comment-dots fab-icon-chat"></i>
            <i class="fas fa-times fab-icon-close"></i>
            <span class="support-fab-badge" id="supportBadge">0</span>
        `;

        // Chat window
        const win = document.createElement('div');
        win.className = 'support-chat-window';
        win.id = 'supportWindow';
        win.innerHTML = `
            <div class="support-chat-header">
                <div class="support-chat-header-top">
                    <div class="support-chat-avatar">
                        <img src="/favicon.png" alt="Lavdin">
                    </div>
                    <div>
                        <div class="support-chat-title">Lavdin Podpora</div>
                        <div class="support-chat-subtitle">
                            <span class="online-dot"></span> Zvyčajne odpovieme do pár minút
                        </div>
                    </div>
                    <button type="button" class="support-chat-close" id="supportChatCloseBtn" aria-label="Zavrieť">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div id="supportPrechat" class="support-prechat">
                <div class="support-prechat-intro">
                    👋 <strong>Ahoj!</strong> Máte otázku alebo potrebujete pomoc?<br>
                    Napíšte nám a ozveme sa vám čo najskôr.
                </div>
                <div>
                    <label for="supportPreName">Vaše meno</label>
                    <input type="text" id="supportPreName" placeholder="napr. Ján" maxlength="100" autocomplete="given-name">
                </div>
                <div>
                    <label for="supportPreEmail">E-mail (voliteľný)</label>
                    <input type="email" id="supportPreEmail" placeholder="jan@example.com" maxlength="255" autocomplete="email">
                </div>
                <div>
                    <label for="supportPreMsg">Vaša správa</label>
                    <textarea id="supportPreMsg" placeholder="Napíšte svoju otázku..." maxlength="2000"></textarea>
                </div>
                <div class="support-hp-field">
                    <label for="supportHoneypot" style="position:absolute; width:1px; height:1px; overflow:hidden;">Honeypot</label>
                    <input type="text" id="supportHoneypot" tabindex="-1" autocomplete="off">
                </div>
                <button type="button" class="support-prechat-submit" id="supportPreSubmit">
                    <i class="fas fa-paper-plane"></i> Odoslať správu
                </button>
            </div>
            <div id="supportMessages" class="support-messages" style="display:none;">
                <div class="support-welcome-msg">
                    <i class="fas fa-comment-dots"></i>
                    Vaša konverzácia sa zobrazí tu
                </div>
            </div>
            <div id="supportTyping" class="support-typing">
                <span></span><span></span><span></span>
            </div>
            <div id="supportInputArea" class="support-input-area" style="display:none;">
                <input type="text" id="supportInput" placeholder="Napíšte správu..." maxlength="2000" autocomplete="off">
                <button type="button" class="support-input-send" id="supportSendBtn" disabled>
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
            <div class="support-powered">
                Podpora od <a href="https://${location.hostname}" target="_blank">Lavdin</a>
            </div>
        `;

        document.body.appendChild(fab);
        document.body.appendChild(win);

        const img = win.querySelector('.support-chat-avatar img');
        if (img) {
            img.addEventListener('error', function() {
                this.parentElement.innerHTML = '💬';
            });
        }

        return { fab, win };
    }

    // ── Toggle Chat ──────────────────────────────────────────────────
    function toggleChat() {
        const fab = document.getElementById('supportFab');
        const win = document.getElementById('supportWindow');
        if (!fab || !win) return;
        
        isOpen = !isOpen;

        fab.classList.toggle('open', isOpen);
        win.classList.toggle('open', isOpen);

        if (isOpen) {
            win.style.setProperty('display', 'flex', 'important');
            win.style.setProperty('z-index', '2147483647', 'important');
            win.style.setProperty('opacity', '1', 'important');
            win.style.setProperty('visibility', 'visible', 'important');
            resetPoll(POLL_INTERVAL_ACTIVE);
            if (hasSentFirst) {
                scrollToBottom();
                const input = document.getElementById('supportInput');
                if (input) setTimeout(() => input.focus(), 350);
            } else {
                const nameInput = document.getElementById('supportPreName');
                if (nameInput) setTimeout(() => nameInput.focus(), 350);
            }
            // Clear unread
            unreadCount = 0;
            updateBadge();
        } else {
            if (win) {
                win.style.setProperty('display', 'none', 'important');
            }
            resetPoll(POLL_INTERVAL_IDLE);
        }
        saveState();
    }

    // ── Send First Message (Pre-chat) ────────────────────────────────
    async function sendFirstMessage() {
        const nameEl = document.getElementById('supportPreName');
        const emailEl = document.getElementById('supportPreEmail');
        const msgEl = document.getElementById('supportPreMsg');
        const btn = document.getElementById('supportPreSubmit');
        const hp = document.getElementById('supportHoneypot');

        const name = nameEl?.value?.trim() || '';
        const email = emailEl?.value?.trim() || '';
        const msg = msgEl?.value?.trim() || '';

        if (!msg) {
            msgEl?.focus();
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Odosielam...';

        try {
            const fd = new FormData();
            fd.append('message', msg);
            fd.append('visitor_name', name);
            fd.append('visitor_email', email);
            fd.append('session_id', sessionId);
            fd.append('page_url', location.href);
            fd.append('website_url', hp?.value || ''); // honeypot

            // Detect company_id from page if on tenant subdomain
            const companyMeta = document.querySelector('meta[name="company-id"]');
            if (companyMeta) fd.append('company_id', companyMeta.content);

            const res = await fetch(API_SEND, { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                // Save session_id from server if different
                if (data.data && data.data.session_id) {
                    sessionId = data.data.session_id;
                    setCookie(SESSION_KEY, sessionId, 7);
                    sessionStorage.setItem(SESSION_KEY, sessionId);
                }

                sessionStorage.setItem(NAME_KEY, name);
                sessionStorage.setItem(EMAIL_KEY, email);

                hasSentFirst = true;
                switchToChat();
                appendMessage({ message: msg, sender_type: 'visitor', date: (data.data && data.data.created_at) || new Date().toLocaleTimeString('sk-SK', { hour: '2-digit', minute: '2-digit' }) });
                saveState();
                initPusher();
            } else {
                alert(data.error || data.message || 'Chyba pri odosielaní.');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Odoslať správu';
            }
        } catch (e) {
            console.error('Support send error:', e);
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane"></i> Odoslať správu';
        }
    }

    // ── Switch from Pre-chat to Chat View ────────────────────────────
    function switchToChat() {
        const prechat = document.getElementById('supportPrechat');
        const messages = document.getElementById('supportMessages');
        const inputArea = document.getElementById('supportInputArea');

        if (prechat) prechat.style.display = 'none';
        if (messages) {
            messages.style.display = 'flex';
            messages.innerHTML = ''; // clear welcome msg
        }
        if (inputArea) inputArea.style.display = 'flex';
    }

    // ── Send Message (Chat mode) ─────────────────────────────────────
    async function sendMessage() {
        const input = document.getElementById('supportInput');
        const btn = document.getElementById('supportSendBtn');
        const msg = input?.value?.trim() || '';

        if (!msg) return;

        btn.disabled = true;
        input.value = '';

        try {
            const fd = new FormData();
            fd.append('message', msg);
            fd.append('visitor_name', sessionStorage.getItem(NAME_KEY) || '');
            fd.append('visitor_email', sessionStorage.getItem(EMAIL_KEY) || '');
            fd.append('session_id', sessionId);
            fd.append('page_url', location.href);
            fd.append('website_url', ''); // honeypot empty

            const companyMeta = document.querySelector('meta[name="company-id"]');
            if (companyMeta) fd.append('company_id', companyMeta.content);

            const res = await fetch(API_SEND, { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                appendMessage({
                    message: msg,
                    sender_type: 'visitor',
                    date: (data.data && data.data.created_at) || new Date().toLocaleTimeString('sk-SK', { hour: '2-digit', minute: '2-digit' }),
                    id: data.data ? data.data.message_id : undefined
                });
            } else {
                input.value = msg; // restore on error
                console.warn('Support send failed:', data.message);
            }
        } catch (e) {
            input.value = msg;
            console.error('Support send error:', e);
        }

        btn.disabled = false;
        input.focus();
    }

    // ── Append Message to Chat ───────────────────────────────────────
    function appendMessage(msg, skipScroll = false) {
        const container = document.getElementById('supportMessages');
        if (!container) return;

        const div = document.createElement('div');
        div.className = 'support-msg ' + (msg.sender_type || 'visitor');
        if (msg.id) div.dataset.id = msg.id;
        div.innerHTML = esc(msg.message).replace(/\n/g, '<br>') +
            '<span class="support-msg-time">' + esc(msg.date || '') + '</span>';

        container.appendChild(div);
        if (!skipScroll) scrollToBottom();
    }

    // ── Scroll to Bottom ─────────────────────────────────────────────
    function scrollToBottom() {
        const container = document.getElementById('supportMessages');
        if (container) {
            requestAnimationFrame(() => {
                container.scrollTop = container.scrollHeight;
            });
        }
    }

    // ── Polling for new messages ─────────────────────────────────────
    async function pollMessages() {
        if (!hasSentFirst || !sessionId) return;

        try {
            const url = `${API_FETCH}?mode=visitor&session_id=${encodeURIComponent(sessionId)}&since_ts=${maxTs}`;
            const res = await fetch(url);
            const data = await res.json();

            if (data.success && data.data && data.data.messages?.length > 0) {
                const container = document.getElementById('supportMessages');
                const existingIds = new Set();
                container?.querySelectorAll('[data-id]').forEach(el => existingIds.add(el.dataset.id));

                let newAdminMsgs = 0;
                let addedAny = false;

                data.data.messages.forEach(msg => {
                    if (!existingIds.has(String(msg.id))) {
                        appendMessage(msg, true);
                        addedAny = true;
                        if (msg.sender_type === 'admin') newAdminMsgs++;
                    }
                });
                
                if (addedAny) scrollToBottom();

                if (data.data.max_ts > maxTs) maxTs = data.data.max_ts;

                // Notify if new admin messages while chat is closed
                if (newAdminMsgs > 0 && !isOpen) {
                    unreadCount += newAdminMsgs;
                    updateBadge();
                    playNotifSound();
                }
            }
        } catch (e) {
            // silent fail on poll
        }
    }

    function resetPoll(interval) {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(pollMessages, interval);
    }

    // ── Load existing messages on restore ────────────────────────────
    async function loadExistingMessages() {
        if (!sessionId) return;

        try {
            const url = `${API_FETCH}?mode=visitor&session_id=${encodeURIComponent(sessionId)}&since_ts=0`;
            const res = await fetch(url);
            const data = await res.json();

            if (data.success && data.data && data.data.messages?.length > 0) {
                hasSentFirst = true;
                switchToChat();

                if (data.data.messages.length > 0) {
                    data.data.messages.forEach(msg => appendMessage(msg, true));
                    scrollToBottom();
                }
                if (data.data.max_ts) maxTs = data.data.max_ts;

                if (data.data.unread_count > 0 && !isOpen) {
                    unreadCount = data.data.unread_count;
                    updateBadge();
                }
            }
        } catch (e) { }
    }

    // ── Badge ────────────────────────────────────────────────────────
    function updateBadge() {
        const badge = document.getElementById('supportBadge');
        if (!badge) return;

        if (unreadCount > 0) {
            badge.textContent = unreadCount > 9 ? '9+' : unreadCount;
            badge.classList.add('visible');
        } else {
            badge.classList.remove('visible');
        }
    }

    // ── Notification Sound ───────────────────────────────────────────
    function playNotifSound() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.frequency.setValueAtTime(800, ctx.currentTime);
            osc.frequency.setValueAtTime(600, ctx.currentTime + 0.1);
            gain.gain.setValueAtTime(0.1, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.3);
            osc.start(ctx.currentTime);
            osc.stop(ctx.currentTime + 0.3);
        } catch (e) { }
    }

    // ── Pusher Real-time ─────────────────────────────────────────────
    function initPusher() {
        if (!window.Pusher || !window.LAVDIN_PUSHER?.key || pusherChannel) return;

        try {
            const pusher = window.lavdinGlobalPusher || new Pusher(window.LAVDIN_PUSHER.key, {
                cluster: window.LAVDIN_PUSHER.cluster,
                forceTLS: true
            });

            pusherChannel = pusher.subscribe('support-' + sessionId);
            pusherChannel.bind('admin_reply', function (data) {
                const container = document.getElementById('supportMessages');
                const existingIds = new Set();
                container?.querySelectorAll('[data-id]').forEach(el => existingIds.add(el.dataset.id));

                if (!existingIds.has(String(data.id))) {
                    appendMessage(data);

                    if (!isOpen) {
                        unreadCount++;
                        updateBadge();
                        playNotifSound();
                    }
                }
            });
        } catch (e) {
            console.warn('Support Pusher init failed:', e);
        }
    }

    // ── Dynamic Visibility ───────────────────────────────────────────
    function updateVisibility() {
        const fab = document.getElementById('supportFab');
        const win = document.getElementById('supportWindow');
        const path = window.location.pathname;
        
        // Treat search/map pages as landing pages too if they show the map
        const isLanding = path === '/' || path === '/index' || path === '/kampan-1' || path === '' || path.includes('/search') || path.includes('/prevadzky');

        if (!isLanding || window.DISABLE_SUPPORT_CHAT) {
            if (fab) fab.style.display = 'none';
            if (win) win.style.setProperty('display', 'none', 'important');
            if (isOpen) toggleChat();
        } else {
            if (fab) fab.style.display = 'flex';
            if (win) {
                if (isOpen) {
                    win.style.setProperty('display', 'flex', 'important');
                } else {
                    win.style.setProperty('display', 'none', 'important');
                }
            }
        }
    }

    // ── Initialize ───────────────────────────────────────────────────
    function init() {
        initSession();

        const { fab } = buildWidget();
        const state = loadState();

        // Bind events
        fab.addEventListener('click', toggleChat);
        document.getElementById('supportChatCloseBtn')?.addEventListener('click', toggleChat);

        document.getElementById('supportPreSubmit')?.addEventListener('click', sendFirstMessage);

        // Pre-chat textarea Enter key
        document.getElementById('supportPreMsg')?.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendFirstMessage();
            }
        });

        // Chat input
        const chatInput = document.getElementById('supportInput');
        const sendBtn = document.getElementById('supportSendBtn');

        chatInput?.addEventListener('input', function () {
            sendBtn.disabled = !this.value.trim();
        });

        chatInput?.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        sendBtn?.addEventListener('click', sendMessage);

        // Restore name/email from session
        const nameInput = document.getElementById('supportPreName');
        const emailInput = document.getElementById('supportPreEmail');
        if (nameInput && sessionStorage.getItem(NAME_KEY)) {
            nameInput.value = sessionStorage.getItem(NAME_KEY);
        }
        if (emailInput && sessionStorage.getItem(EMAIL_KEY)) {
            emailInput.value = sessionStorage.getItem(EMAIL_KEY);
        }

        // Check for existing conversation and restore
        loadExistingMessages().then(() => {
            if (hasSentFirst) {
                initPusher();
                resetPoll(POLL_INTERVAL_IDLE);
            }
        });

        // Initial visibility check
        updateVisibility();

        // Bind AJAX navigation events
        window.addEventListener('lavdin:pageLoaded', updateVisibility);
        window.addEventListener('popstate', updateVisibility);
    }

    // ── Boot ─────────────────────────────────────────────────────────
    const bootWidget = () => {
        if (window.requestIdleCallback) {
            requestIdleCallback(init, { timeout: 2000 });
        } else {
            setTimeout(init, 500);
        }
    };

    if (document.readyState === 'complete') {
        bootWidget();
    } else {
        window.addEventListener('load', bootWidget);
    }
})();
