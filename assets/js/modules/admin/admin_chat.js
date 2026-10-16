;(function () {
  'use strict'

  function initLavdinAdminChat () {
    const shell = document.getElementById('chShell')
    if (!shell) return

    // Cache globally used DOM elements
    const els = {
      sidebar: document.getElementById('crmSidebar'),
      toggleCrmBtn: document.getElementById('toggleCrmBtn'),
      quickReplyDropdown: document.getElementById('quickReplyDropdown'),
      chatInput: document.getElementById('chatInput'),
      hdrName: document.getElementById('hdrName')
    }

    function escapeHtml (text) {
      if (!text) return ''
      return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;')
    }

    // Load user CRM stats dynamically via AJAX
    async function loadCrmData (username) {
      if (!els.sidebar) return

      // Abort previous fetch to prevent race conditions when switching chats quickly
      if (window._currentCrmFetchController) {
        window._currentCrmFetchController.abort()
      }
      window._currentCrmFetchController = new AbortController()
      const { signal: fetchSignal } = window._currentCrmFetchController

      try {
        const response = await fetch(
          `/api/crm/get-user?username=${encodeURIComponent(username)}`,
          { signal: fetchSignal }
        )
        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`)
        }
        const data = await response.json()

        if (data.success) {
          const { user, stats, appointments } = data.data

          let appointmentsHtml = ''
          if (appointments?.length > 0) {
            appointmentsHtml = `
                        <div class="crm-section">
                            <div class="crm-section-title"><i class="far fa-calendar-alt"></i> Posledné termíny</div>
                            <div style="display: flex; flex-direction: column; gap: 8px;">
                                ${appointments
                                  .map(
                                    apt => `
                                    <div class="crm-appointment-item" style="background: rgba(0,0,0,0.02); padding: 8px; border-radius: 3px; font-size: 0.75rem;">
                                        <div class="fw-bold text-truncate">${escapeHtml(
                                          apt.service_name
                                        )}</div>
                                        <div class="d-flex justify-content-between text-muted mt-1" style="font-size: 0.7rem;">
                                            <span>${
                                              apt.date
                                            } ${apt.start_time.substring(
                                      0,
                                      5
                                    )}</span>
                                            <span class="fw-bold ${
                                              apt.status === 'confirmed' ||
                                              apt.status === 'paid'
                                                ? 'text-success'
                                                : apt.status === 'cancelled'
                                                ? 'text-danger'
                                                : 'text-warning'
                                            }">
                                                ${
                                                  apt.status === 'paid'
                                                    ? 'Zaplatené'
                                                    : apt.status === 'confirmed'
                                                    ? 'Potvrdené'
                                                    : apt.status === 'cancelled'
                                                    ? 'Zrušené'
                                                    : 'Čaká'
                                                }
                                            </span>
                                        </div>
                                    </div>
                                `
                                  )
                                  .join('')}
                            </div>
                        </div>
                    `
          }

          els.sidebar.innerHTML = `
                    <div class="d-flex justify-content-end d-xl-none mb-2">
                        <button class="btn btn-sm btn-light border close-crm-mobile" style="border-radius: 50%; width: 32px; height: 32px; padding: 0; display: flex; align-items: center; justify-content: center;"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="text-center mb-4">
                        <div class="sidebar-user-avatar m-auto mb-2 d-flex align-items-center justify-content-center fw-bold bg-primary" style="width: 60px; height: 60px; font-size: 1.5rem;">
                            ${escapeHtml(
                              user.firstname.charAt(0).toUpperCase()
                            )}
                        </div>
                        <h5 class="fw-bold mb-1" style="font-size: 1rem;">${escapeHtml(
                          user.firstname
                        )} ${escapeHtml(user.lastname)}</h5>
                        <span class="badge  text-secondary border small">Zákazník</span>
                    </div>
                    
                    <!-- Contact details -->
                    <div class="crm-section">
                        <div class="crm-section-title"><i class="fas fa-info-circle"></i> Kontaktné údaje</div>
                        <div style="font-size: 0.8rem; display: flex; flex-direction: column; gap: 8px;">
                            <div>
                                <span class="text-muted block" style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Email</span>
                                <div class="fw-semibold text-truncate">${escapeHtml(
                                  user.email
                                )}</div>
                            </div>
                            ${
                              user.phone
                                ? `
                                <div>
                                    <span class="text-muted block" style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Telefón</span>
                                    <div class="fw-semibold">${escapeHtml(
                                      user.phone
                                    )}</div>
                                </div>
                            `
                                : ''
                            }
                            <div>
                                <span class="text-muted block" style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Registrácia</span>
                                <div class="fw-semibold">${escapeHtml(
                                  user.created_at
                                )}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Booking analytics -->
                    <div class="crm-section">
                        <div class="crm-section-title"><i class="fas fa-chart-line"></i> História rezervácií</div>
                        <div class="crm-stat-grid mb-3">
                            <div class="crm-stat-box">
                                <div class="crm-stat-num">${stats.total}</div>
                                <div class="crm-stat-lbl">Celkovo</div>
                            </div>
                            <div class="crm-stat-box">
                                <div class="crm-stat-num text-success">${
                                  stats.confirmed + stats.paid
                                }</div>
                                <div class="crm-stat-lbl">Úspešné</div>
                            </div>
                            <div class="crm-stat-box">
                                <div class="crm-stat-num text-warning">${
                                  stats.pending
                                }</div>
                                <div class="crm-stat-lbl">Čakajúce</div>
                            </div>
                            <div class="crm-stat-box">
                                <div class="crm-stat-num text-danger">${
                                  stats.cancelled
                                }</div>
                                <div class="crm-stat-lbl">Zrušené</div>
                            </div>
                        </div>
                        ${
                          stats.revenue !== '0,00'
                            ? `
                            <div class="crm-stat-box crm-revenue-box p-2 mb-2 d-flex align-items-center justify-content-between" style="border: 1px solid rgba(16,185,129,0.15); background: rgba(16,185,129,0.02);">
                                <span class="small fw-bold text-muted">Hodnota zákazníka</span>
                                <span class="fw-extrabold text-success" style="font-size: 0.95rem;">${stats.revenue} €</span>
                            </div>
                        `
                            : ''
                        }
                    </div>

                    <!-- Appointments list -->
                    ${appointmentsHtml}

                    <!-- CRM Quick Notes -->
                    <div class="crm-section mt-auto">
                        <div class="crm-section-title"><i class="far fa-edit"></i> Interné poznámky</div>
                        <textarea class="crm-note-area" id="crmNotes" placeholder="Napíšte si poznámky o tomto zákazníkovi (uložia sa automaticky)..."></textarea>
                    </div>
                    
                    <!-- Quick Actions -->
                    ${
                      (window.LAVDIN_ROLE &&
                        window.LAVDIN_ROLE !== 'employee') ||
                      (!window.LAVDIN_ROLE &&
                        !window.location.pathname.startsWith('/employee') &&
                        !window.location.pathname.startsWith('/chat'))
                        ? `
                    <div class="d-grid gap-2 mt-2">
                        <a href="/admin/book_manual?email=${encodeURIComponent(
                          user.email
                        )}&first_name=${encodeURIComponent(
                            user.firstname
                          )}&last_name=${encodeURIComponent(
                            user.lastname
                          )}&phone=${encodeURIComponent(
                            user.phone || ''
                          )}" class="btn btn-primary btn-sm py-2" style="font-size: 0.75rem; border-radius: 3px; font-weight: 700;">
                            <i class="fas fa-calendar-plus me-1"></i> Nová manuálna rezervácia
                        </a>
                    </div>
                    `
                        : ''
                    }
                `

          // We no longer auto-open the CRM sidebar
          // els.sidebar.style.display = 'flex';
          // shell.classList.add('crm-active');
          if (els.toggleCrmBtn) els.toggleCrmBtn.style.display = 'inline-block'

          // Handle notes auto-save
          const notesArea = document.getElementById('crmNotes')
          if (notesArea) {
            const noteKey = `crm_note_${username}`
            const storedNote = localStorage.getItem(noteKey)
            if (storedNote) {
              notesArea.value = storedNote
            }
            notesArea.addEventListener('input', e => {
              localStorage.setItem(noteKey, e.target.value)
            })
          }
        } else {
          hideCrm()
        }
      } catch (error) {
        if (error.name === 'AbortError') return // Ignore intentionally aborted requests
        console.error('Error loading CRM details:', error)
        hideCrm()
      }
    }

    function hideCrm () {
      if (els.sidebar) els.sidebar.style.display = 'none'
      shell.classList.remove('crm-active')
      if (els.toggleCrmBtn) els.toggleCrmBtn.style.display = 'none'
    }

    // Cleanup global event listeners to prevent stale closures and memory leaks in SPAs
    if (window._lavdinAdminChatAbortController) {
      window._lavdinAdminChatAbortController.abort()
    }
    window._lavdinAdminChatAbortController = new AbortController()
    const { signal: eventSignal } = window._lavdinAdminChatAbortController

    // Canned reply logic & Sidebar toggles
    document.addEventListener(
      'click',
      e => {
        const target = e.target

        if (target.closest('#quickReplyBtn')) {
          e.stopPropagation()
          if (els.quickReplyDropdown) {
            els.quickReplyDropdown.style.display =
              els.quickReplyDropdown.style.display === 'block'
                ? 'none'
                : 'block'
          }
          return
        }

        const quickReplyItem = target.closest('.quick-reply-item')
        if (quickReplyItem) {
          if (els.chatInput) {
            els.chatInput.value =
              quickReplyItem.dataset.text ||
              quickReplyItem.getAttribute('data-text')
            els.chatInput.focus()
          }
          if (els.quickReplyDropdown)
            els.quickReplyDropdown.style.display = 'none'
          return
        }

        if (els.quickReplyDropdown)
          els.quickReplyDropdown.style.display = 'none'

        // CRM Sidebar toggle
        if (target.closest('#toggleCrmBtn')) {
          if (els.sidebar) {
            const isHidden =
              els.sidebar.style.display === 'none' ||
              els.sidebar.style.display === ''
            els.sidebar.style.display = isHidden ? 'flex' : 'none'
            shell.classList.toggle('crm-active', isHidden)
          }
          return
        }

        // Recipient Info click toggles CRM
        if (target.closest('#hdrInfo')) {
          if (els.toggleCrmBtn) els.toggleCrmBtn.click()
        }

        // Mobile close button
        if (target.closest('.close-crm-mobile')) {
          hideCrm()
        }
      },
      { signal: eventSignal }
    )

    if (window._chatReborn) {
      window._chatReborn.destroy()
    }

    const activeUser = els.hdrName ? els.hdrName.textContent.trim() : null
    const csrfToken =
      document.querySelector('meta[name="csrf-token"]')?.content ||
      '' ||
      document.querySelector('meta[name="csrf-token"]')?.content ||
      '' ||
      document.querySelector('meta[name="csrf-token"]')?.content ||
      ''

    window._chatReborn = new ChatReborn({
      activeUser: activeUser || null,
      fetch: '/api/messages/fetch',
      send: '/api/messages/send',
      users: '/api/user/users-data',
      csrf: csrfToken
    })
    window._chatReborn.init()

    // Load initial CRM data if a contact is active
    if (activeUser && !activeUser.startsWith('support_')) {
      loadCrmData(activeUser)
    }

    // Wrap switchChat to dynamically load CRM info via AJAX
    const origSwitch = window._chatReborn.switchChat
    window._chatReborn.switchChat = function (
      username,
      displayName,
      push = true
    ) {
      origSwitch.call(window._chatReborn, username, displayName, push)

      if (username && username.startsWith('support_')) {
        hideCrm()
        return
      }

      // Fetch and update CRM details asynchronously
      loadCrmData(username)

      // Show the info button in header
      if (els.toggleCrmBtn) els.toggleCrmBtn.style.display = 'inline-block'
    }

    window._adminChatInitialized = true
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLavdinAdminChat)
  } else {
    initLavdinAdminChat()
  }

  window.addEventListener('lavdin:pageLoaded', initLavdinAdminChat)
})()
