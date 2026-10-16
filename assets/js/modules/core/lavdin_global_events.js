document.addEventListener('DOMContentLoaded', () => {
  document.body.classList.add('js-enabled')
  if (window.LavdinUI) {
    LavdinUI.initReveals()
    LavdinUI.initHeader()
    LavdinUI.checkAuthRedirect()
  }
  if (window.LavdinTheme) LavdinTheme.init()
  if (typeof window.initHelpTriggers === 'function') window.initHelpTriggers()
})

window.addEventListener('lavdin:pageLoaded', () => {
  if (window.LavdinUI) {
    LavdinUI.initReveals()
    LavdinUI.initHeader()
  }
  if (window.LavdinTheme) LavdinTheme.init()
  if (typeof window.initHelpTriggers === 'function') window.initHelpTriggers()
})

window.addEventListener('pageshow', e => {
  document.body.classList.add('js-enabled')
  if (e.persisted) {
    if (window.LavdinTransitions) LavdinTransitions.hideLoader()
    if (window.LavdinUI) LavdinUI.initReveals()
  }
})

// ─── SPA-SAFE GLOBAL DELEGATION ───
if (!window._lavdinGlobalUIBound) {
  window._lavdinGlobalUIBound = true

  document.addEventListener('click', t => {
    if (
      t.target.closest(
        '.tour-popover, .tour-overlay, .tour-spotlight-hole, .tour-close-btn'
      )
    )
      return

    // Close custom modals when clicking backdrop
    if (t.target.matches('.custom-modal, .search-engine-overlay')) {
      if (typeof window.closeModal === 'function') window.closeModal(t.target)
    }

    // Sidebar toggles
    const sidebarTrigger = t.target.closest(
      '#sidebarToggle, #sidebarToggleMobile, #sidebarCloseBtn, #nav-toggle, [data-sidebar-toggle]'
    )
    if (sidebarTrigger) {
      t.preventDefault()
      t.stopPropagation()
      if (window.LavdinUI) LavdinUI.toggleSidebar(false)
      return
    }

    // Sidebar mask click
    if (
      'sidebarMask' === t.target.id ||
      'nav-backdrop' === t.target.id ||
      t.target.closest('#nav-close')
    ) {
      if (window.LavdinUI) LavdinUI.toggleSidebar(true)
      return
    }

    const themeToggle = t.target.closest(
      '#themeToggleBtn, #themeToggleBtnGuest, #mobileThemeToggleBtn, #mobileHeaderThemeToggleBtn, #mobileNavThemeToggleBtn, .theme-toggle-container'
    )
    if (themeToggle && window.LAVDIN && window.LAVDIN.IS_TENANT_PAGE) {
      t.preventDefault()
      t.stopImmediatePropagation()
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'warning',
          title: 'Upozornenie',
          text: 'Na stránkach s vlastným dizajnom je zmena režimu vypnutá',
          confirmButtonText: 'Rozumiem',
          confirmButtonColor: 'var(--bs-primary, #2563eb)'
        })
      } else if (typeof window.LavdinToast !== 'undefined') {
        window.LavdinToast.warning(
          'Na stránkach s vlastným dizajnom je zmena režimu vypnutá'
        )
      } else {
        alert('Na stránkach s vlastným dizajnom je zmena režimu vypnutá')
      }
      return
    }

    const n = t.target.closest(
      'button, a, .nav__link, .theme-icon-container, #nav-toggle, #themeToggleBtn, .admin-stat-card, #openSearchEngine'
    )

    // Close sidebar when clicking nav links
    if (
      n &&
      (n.matches('.nav__link') ||
        n.matches('.nav-link') ||
        n.matches('.dashboard-sidebar-brand'))
    ) {
      if (window.LavdinUI) LavdinUI.toggleSidebar(true)
    }

    // Close sidebar outside click
    const i = document.querySelector('.dashboard-sidebar-show'),
      d = document.querySelector('.nav-open, .show-menu'),
      a =
        document.getElementById('sidebar') ||
        document.getElementById('editModeSidebar'),
      e =
        document.getElementById('lavdin-nav-menu') ||
        document.getElementById('main-nav')

    if (i && a && !a.contains(t.target)) {
      if (window.LavdinUI) LavdinUI.toggleSidebar(true)
    } else if (
      d &&
      e &&
      !e.contains(t.target) &&
      !t.target.closest('#header')
    ) {
      if (window.LavdinUI) LavdinUI.toggleSidebar(true)
    }

    // Handle specific buttons
    if (n) {
      if (n.matches('.booking-auth-required')) {
        t.preventDefault()
        t.stopPropagation()
        if (window.LavdinUI) LavdinUI.toggleSidebar(true)
        if (typeof window.openModal === 'function')
          window.openModal('loginModal')
      } else if ('openSearchEngine' === n.id) {
        if (t.target.closest('.command-filters')) return
        t.preventDefault()
        const searchModal = document.getElementById('searchEngineModal')
        const searchInput = document.querySelector('input[name="q"]')
        if (searchModal) {
          const bsModal = bootstrap.Modal.getOrCreateInstance(searchModal)
          bsModal.show()
          if (searchInput) {
            searchModal.addEventListener('shown.bs.modal', () => {
              searchInput.focus()
            }, { once: true })
          }
        }
      } else if ('closeSearchEngine' === n.id || 'searchEngineModal' === n.id) {
        if (typeof window.closeModal === 'function')
          window.closeModal('searchEngineModal')
      } else if (n.hasAttribute('data-modal-close')) {
        if (typeof window.closeModal === 'function')
          window.closeModal(n.getAttribute('data-modal-close'))
      } else if (
        n.classList.contains('btn-favorite') ||
        n.classList.contains('wishlist-btn') ||
        n.classList.contains('btn-contact')
      ) {
        t.preventDefault()
        const actionType =
          n.classList.contains('btn-favorite') ||
          n.classList.contains('wishlist-btn')
            ? 'favorite'
            : 'contact'
        const companyId =
          n.dataset.companyId ||
          new URLSearchParams(window.location.search).get('id') ||
          new URLSearchParams(window.location.search).get('company_id') ||
          (typeof window.APP_COMPANY_ID !== 'undefined'
            ? window.APP_COMPANY_ID
            : null)
        if (companyId && window.LavdinSocial) {
          LavdinSocial.handleActionClick(n, actionType, companyId)
        } else if (
          !window.IS_LOGGED_IN &&
          typeof window.openModal === 'function'
        ) {
          window.openModal('loginModal')
        }
      } else if (
        'addReviewBtn' === n.id ||
        'openReviewModalBtn' === n.id ||
        n.classList.contains('openReviewModalBtn')
      ) {
        t.preventDefault()
        if (!window.IS_LOGGED_IN) {
          if (typeof window.openModal === 'function')
            window.openModal('loginModal')
          return
        }
        if (typeof window.openModal === 'function')
          window.openModal('review-modal')
      }

      if (!t.defaultPrevented && window.LavdinTransitions) {
        LavdinTransitions.handleIntercept(t)
      }
    }
  })

  document.addEventListener('submit', e => {
    if ('heroLoginForm' === e.target.id && window.LavdinAuth) {
      LavdinAuth.handleClientLogin(e)
    }
  })

  document.addEventListener('change', e => {
    if (e.target && e.target.id === 'lavdin-language-selector') {
      const url = '/api/app/set-locale?locale=' + e.target.value;
      if (typeof window.loadPage === 'function') {
        window.loadPage(url);
      } else {
        window.location.href = url;
      }
    }
  })
}
