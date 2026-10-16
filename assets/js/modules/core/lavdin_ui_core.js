/**
 * Lavdin UI Core
 * ─────────────────────────────────────────────
 * Global configuration, prototype overrides, and core UI bindings.
 * SPA-Safe: Built to handle DOM replacements without memory leaks.
 */

// ─── 1. GLOBAL CONFIGURATION ───
function initLavdinConfig () {
  const el = document.getElementById('lavdinGlobalConfig')
  if (!el) return

  window.LAVDIN_NONCE = el.getAttribute('data-nonce') || ''
  window.IS_LOGGED_IN = el.getAttribute('data-logged-in') === 'true'
  window.USER_ROLE = el.getAttribute('data-user-role') || ''

  // Simplified boolean assignment
  window.LAVDIN_FORCE_DARK_THEME = el.getAttribute('data-force-dark') === 'true'
  window.LAVDIN_FORCE_LIGHT_THEME =
    el.getAttribute('data-force-light') === 'true'

  if (el.hasAttribute('data-pusher-key')) {
    window.LAVDIN_PUSHER = {
      key: el.getAttribute('data-pusher-key'),
      cluster: el.getAttribute('data-pusher-cluster'),
      channel: el.getAttribute('data-pusher-channel'),
      notificationsChannel: el.getAttribute(
        'data-pusher-notifications-channel'
      ),
      beamsInstanceId: el.getAttribute('data-pusher-beams-instance-id') || null,
      userId: el.getAttribute('data-user-id') || null,
      companyId: el.getAttribute('data-company-id') || null
    }
  }
}

// ─── 1.5 GLOBAL UI HELPERS ───
window.LavdinHelpers = {
  escapeHtml: function (unsafe) {
    if (!unsafe) return ''
    return String(unsafe)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;')
  },

  showAlert: function (id, msg, type) {
    const el = document.getElementById(id)
    if (!el) return
    const icon =
      type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'
    const color = type === 'success' ? '#3b82f6' : '#ef4444'
    const bg =
      type === 'success' ? 'rgba(59,130,246,0.08)' : 'rgba(239,68,68,0.08)'
    const safeMsg = window.LavdinHelpers.escapeHtml(msg)
    el.innerHTML = `<div class="d-flex align-items-center gap-2 p-3 mb-3" style="background:${bg};border:1px solid ${color}22;border-radius: 3px;">
      <i class="fas ${icon}" style="color:${color}"></i>
      <span class="fw-bold small" style="color:${color}">${safeMsg}</span>
  </div>`
    el.style.display = 'block'
    setTimeout(() => {
      el?.style && (el.style.opacity = '0')
      setTimeout(() => {
        if (el) {
          el.style.display = 'none'
          el.style.opacity = '1' // Line 430 (The ProblemMaker)
        }
      }, 400)
    }, 5000)
  },

  clearErrors: function (form) {
    if (!form) return
    form.querySelectorAll('input').forEach(i => (i.style.borderColor = ''))
    form.querySelectorAll('.invalid-feedback').forEach(f => {
      f.textContent = ''
      f.style.display = 'none'
    })
  },

  showFieldErrors: function (errors, prefix = '') {
    Object.entries(errors).forEach(([field, msg]) => {
      const errEl = document.getElementById('err_' + prefix + field)
      // Also handle the password variations handled in some scripts
      const inputId =
        prefix +
        field
          .replace('current_password', 'pw_current')
          .replace('new_password', 'pw_new')
          .replace('confirm_password', 'pw_confirm')
      const input = document.getElementById(inputId)
      if (errEl) {
        errEl.textContent = msg
        errEl.style.display = 'block'
      }
      if (input) input.style.borderColor = '#ef4444'
    })
  },

  setBtnLoading: function (btn, loading) {
    if (!btn) return
    const text = btn.querySelector('.btn-text'),
      spinner = btn.querySelector('.btn-spinner')
    btn.disabled = loading
    if (text) text.classList.toggle('d-none', loading)
    if (spinner) spinner.classList.toggle('d-none', !loading)
  },

  apiCall: async function (url, action, data) {
    const csrf =
      document.querySelector('meta[name="csrf-token"]')?.content ||
      '' ||
      document.querySelector('meta[name="csrf-token"]')?.content ||
      '' ||
      document.querySelector('meta[name="csrf-token"]')?.content ||
      '' ||
      ''
    const body = { action, csrf_token: csrf, ...data }
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
    })
    return res.json()
  }
}

// ─── 1.6 GLOBAL TOAST ───
window.LavdinToast = {
  show: function (message, type = 'info') {
    const containerId = 'lavdin-toast-container'
    let container = document.getElementById(containerId)
    if (!container) {
      container = document.createElement('div')
      container.id = containerId
      container.style.position = 'fixed'
      container.style.bottom = '20px'
      container.style.right = '20px'
      container.style.zIndex = '9999'
      container.style.display = 'flex'
      container.style.flexDirection = 'column'
      container.style.gap = '10px'
      document.body.appendChild(container)
    }

    const toast = document.createElement('div')
    let bgColor = '#3b82f6' // info (blue)
    if (type === 'success') bgColor = '#10b981' // green
    else if (type === 'error') bgColor = '#ef4444' // red
    else if (type === 'warning') bgColor = '#f59e0b' // orange

    toast.style.background = bgColor
    toast.style.color = '#fff'
    toast.style.padding = '12px 20px'
    toast.style.borderRadius = '8px'
    toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)'
    toast.style.fontFamily = 'Inter, sans-serif'
    toast.style.fontSize = '14px'
    toast.style.fontWeight = '500'
    toast.style.opacity = '0'
    toast.style.transform = 'translateY(20px)'
    toast.style.transition = 'all 0.3s ease'
    toast.innerText = message

    container.appendChild(toast)

    // Animate in
    setTimeout(() => {
      toast.style.opacity = '1'
      toast.style.transform = 'translateY(0)'
    }, 10)

    // Animate out
    setTimeout(() => {
      toast.style.opacity = '0'
      toast.style.transform = 'translateY(20px)'
      setTimeout(() => {
        toast.remove()
      }, 300)
    }, 3000)
  },
  success: function (msg) {
    this.show(msg, 'success')
  },
  error: function (msg) {
    this.show(msg, 'error')
  },
  warning: function (msg) {
    this.show(msg, 'warning')
  },
  showInfo: function (msg) {
    this.show(msg, 'info')
  },
  info: function (msg) {
    this.show(msg, 'info')
  }
}

// ─── 2. PROTOTYPE OVERRIDES (SPA-SAFE) ───
;(function () {
  'use strict'

  // CRITICAL: Prevent wrapping the prototype multiple times during AJAX swaps
  if (window._lavdinTimeFormatEnforced) return
  window._lavdinTimeFormatEnforced = true

  const originalToLocaleTimeString = Date.prototype.toLocaleTimeString
  const originalToLocaleString = Date.prototype.toLocaleString

  const enforce24h = (options = {}) => {
    if (options.hour12 === undefined) options.hour12 = false
    return options
  }

  Date.prototype.toLocaleTimeString = function (locales = 'sk-SK', options) {
    return originalToLocaleTimeString.call(this, locales, enforce24h(options))
  }

  Date.prototype.toLocaleString = function (locales = 'sk-SK', options) {
    return originalToLocaleString.call(this, locales, enforce24h(options))
  }
})()

// ─── 3. SERVICE WORKER ───
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/sw.js').catch(err => {
      console.warn('SW registration failed:', err)
    })
  })
}

// ─── 4. CORE UI MODULE ───
window.LavdinUI = (() => {
  // Flag to prevent multiple window-level scroll listeners
  let isHeaderScrollBound = false
  let revealObserver = null

  const toggleSidebar = (forceClose = false) => {
    const sidebar =
      document.getElementById('sidebar') ||
      document.getElementById('editModeSidebar')
    const backdrop =
      document.getElementById('sidebarMask') ||
      document.getElementById('nav-backdrop')
    const navMenu =
      document.getElementById('lavdin-nav-menu') ||
      document.getElementById('main-nav')
    const navToggle = document.getElementById('nav-toggle')
    const sidebarToggleMobile = document.getElementById('sidebarToggleMobile')
    const sidebarToggle = document.getElementById('sidebarToggle')

    if (sidebar) {
      const isOpen =
        sidebar.classList.contains('show') ||
        sidebar.classList.contains('dashboard-sidebar-show')

      if (forceClose || isOpen) {
        // CLOSE
        sidebar.classList.remove('show', 'dashboard-sidebar-show')
        if (backdrop) backdrop.classList.remove('show', 'active')
        document.body.classList.remove('sidebar-open')
        document.documentElement.style.overflow = ''

        if (sidebarToggleMobile) sidebarToggleMobile.classList.remove('active')
        if (sidebarToggle) sidebarToggle.classList.remove('active')
        if (navToggle) navToggle.classList.remove('active')
      } else {
        // OPEN
        sidebar.classList.add('show', 'dashboard-sidebar-show')
        if (backdrop) backdrop.classList.add('show', 'active')
        document.body.classList.add('sidebar-open')
        document.documentElement.style.overflow = 'hidden'

        if (sidebarToggleMobile) sidebarToggleMobile.classList.add('active')
        if (sidebarToggle) sidebarToggle.classList.add('active')
        if (navToggle) navToggle.classList.add('active')
      }
    } else if (navMenu) {
      const isOpen =
        navMenu.classList.contains('show-menu') ||
        navMenu.classList.contains('nav-open')

      if (forceClose || isOpen) {
        // CLOSE
        navMenu.classList.remove('show-menu', 'nav-open')
        navMenu.classList.add('nav-close')
        if (backdrop) backdrop.classList.remove('show', 'active')

        if (navToggle) {
          navToggle.setAttribute('aria-expanded', 'false')
          navToggle.classList.remove('active')
        }
        document.documentElement.style.overflow = ''
      } else {
        // OPEN
        navMenu.classList.add('show-menu', 'nav-open')
        navMenu.classList.remove('nav-close')
        if (backdrop) backdrop.classList.add('active')

        if (navToggle) {
          navToggle.setAttribute('aria-expanded', 'true')
          navToggle.classList.add('active')
        }
        document.documentElement.style.overflow = 'hidden'
      }
    }
  }

  return {
    toggleSidebar: toggleSidebar,

    initReveals: () => {
      if (!revealObserver) {
        revealObserver = new IntersectionObserver(
          (entries, obs) => {
            entries.forEach(entry => {
              if (entry.isIntersecting) {
                let delay = parseInt(entry.target.dataset.delay || 0, 10)

                if (!delay) {
                  const classNameStr =
                    typeof entry.target.className === 'string'
                      ? entry.target.className
                      : entry.target.className.baseVal || ''
                  const match = classNameStr.match(/animate-delay-(\d+)/)
                  if (match) delay = parseInt(match[1], 10)
                }

                const revealAction = () => {
                  entry.target.classList.add('active', 'revealed')
                }

                if (delay > 0) {
                  setTimeout(revealAction, delay)
                } else {
                  requestAnimationFrame(() =>
                    requestAnimationFrame(revealAction)
                  )
                }

                obs.unobserve(entry.target)
              }
            })
          },
          { threshold: 0.08, rootMargin: '0px 0px -40px 0px' }
        )
      }

      const targetSelector =
        '.reveal:not(.active), .reveal-up:not(.active), .reveal-down:not(.active), .reveal-left:not(.active), .reveal-right:not(.active)'
      document
        .querySelectorAll(targetSelector)
        .forEach(el => revealObserver.observe(el))
    },

    initHeader: () => {
      // Scroll progress for the unified lv-header (public pages only)
      const updateProgress = header => {
        if (!header || !header.classList.contains('lv-header--public')) return
        const max = document.documentElement.scrollHeight - window.innerHeight
        const progress = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0
        header.style.setProperty('--lv-progress', progress.toFixed(4))
      }

      // Adaptive tone for transparent (overlay) headers: sample what's underneath
      const detectTone = header => {
        if (!header) return
        if (!header.classList.contains('lv-header--overlay')) {
          header.classList.remove('is-on-dark')
          return
        }
        if (header.classList.contains('sticky') || !document.elementsFromPoint) return
        const y = header.getBoundingClientRect().bottom + 6
        const target = document
          .elementsFromPoint(window.innerWidth / 2, y)
          .find(el => !header.contains(el))
        let dark = false
        for (let node = target; node && node.nodeType === 1; node = node.parentElement) {
          const cs = window.getComputedStyle(node)
          const m = cs.backgroundColor.match(/rgba?\(([^)]+)\)/)
          if (m) {
            const p = m[1].split(/[\s,\/]+/).filter(Boolean).map(parseFloat)
            const alpha = p.length > 3 ? p[3] : 1
            if (alpha >= 0.5) {
              dark = (0.2126 * p[0] + 0.7152 * p[1] + 0.0722 * p[2]) / 255 < 0.45
              break
            }
          }
          if (cs.backgroundImage && cs.backgroundImage.indexOf('url(') !== -1) {
            dark = true
            break
          }
        }
        header.classList.toggle('is-on-dark', dark)
      }

      // Setup the window listener exactly once, regardless of AJAX DOM swaps
      if (!isHeaderScrollBound) {
        let ticking = false

        window.addEventListener(
          'scroll',
          () => {
            if (!ticking) {
              ticking = true
              requestAnimationFrame(() => {
                const header = document.getElementById('header')
                if (header && !header.classList.contains('header-dashboard')) {
                  header.classList.toggle('sticky', window.scrollY >= 5)
                }
                updateProgress(header)
                if (window.scrollY < 5) detectTone(header)
                ticking = false
              })
            }
          },
          { passive: true }
        )

        window.addEventListener('resize', () => detectTone(document.getElementById('header')), { passive: true })
        window.addEventListener('load', () => detectTone(document.getElementById('header')))
        window.addEventListener('lavdin:pageLoaded', () => {
          const header = document.getElementById('header')
          updateProgress(header)
          detectTone(header)
        })

        isHeaderScrollBound = true
      }

      // Trigger update immediately for initial load state
      const header = document.getElementById('header')
      if (header && !header.classList.contains('header-dashboard')) {
        header.classList.toggle('sticky', window.scrollY >= 5)
      }
      updateProgress(header)
      detectTone(header)

      // Platform-aware shortcut hint (⌘K on Apple devices)
      if (/Mac|iPhone|iPad/i.test(navigator.platform || navigator.userAgent || '')) {
        document.querySelectorAll('[data-lv-kbd]').forEach(k => {
          k.textContent = '⌘K'
        })
      }
    },

    checkAuthRedirect: () => {
      if (new URLSearchParams(window.location.search).has('auth_redirect')) {
        if (typeof window.openModal === 'function')
          window.openModal('authInfoModal')
      }
    }
  }
})()

// ─── 5. GLOBAL MODAL & HELP BINDINGS ───
window.openModal = function (modalId) {
  const el = document.getElementById(modalId)
  if (!el) return

  el.classList.add('active')
  if (
    el.classList.contains('custom-modal') ||
    el.classList.contains('search-engine-overlay')
  ) {
    el.style.display = 'flex'
  }

  document.body.classList.add('modal-open')
  document.documentElement.style.overflow = 'hidden'

  if (el.classList.contains('modal') && window.bootstrap?.Modal) {
    try {
      const bsModal = window.bootstrap.Modal.getOrCreateInstance(el)
      if (bsModal) bsModal.show()
    } catch (e) {
      console.warn('LAVDIN: Failed to show modal via JS', e)
    }
  }
}

window.cleanupModalState = function () {
  const hasOpenModals = !!document.querySelector(
    '.modal.active, .modal.show, .custom-modal.active, .search-engine-overlay.active, .review-modal.active, .pm-lightbox.active'
  )
  const hasOpenSidebar = !!document.querySelector(
    '.dashboard-sidebar-show, .nav-open, .show-menu'
  )

  if (!hasOpenModals && !hasOpenSidebar) {
    document.body.classList.remove('modal-open')
    document.body.style.overflow = ''
    document.body.style.paddingRight = ''
    document.documentElement.style.overflow = ''
    document.documentElement.style.overflowX = 'hidden'

    // Only aggressively clean backdrops if none are supposed to be open
    document.querySelectorAll('.modal-backdrop').forEach(bg => bg.remove())
  }
}

window.closeModal = function (target) {
  const el =
    typeof target === 'string' ? document.getElementById(target) : target
  if (!el) return

  const isBsModal = el.classList.contains('modal')
  el.classList.remove('active')

  if (isBsModal && window.bootstrap?.Modal) {
    try {
      const bsModal =
        window.bootstrap.Modal.getInstance(el) ||
        window.bootstrap.Modal.getOrCreateInstance(el)
      if (bsModal) bsModal.hide()
    } catch (e) {
      console.warn('LAVDIN: Failed to hide modal via JS', e)
    }
  } else {
    el.classList.remove('show')
  }

  // Handle custom display fade-outs
  if (
    el.classList.contains('custom-modal') ||
    el.classList.contains('search-engine-overlay') ||
    el.classList.contains('review-modal')
  ) {
    el.style.opacity = '0'
    setTimeout(() => {
      if (!el.classList.contains('active')) {
        el.style.display = 'none'
        el.style.opacity = ''
      }
    }, 300)
  }

  // Check if any other modals are still open before restoring scroll.
  // We use 400ms to safely wait for Bootstrap's native 300ms transition to finish completely.
  setTimeout(window.cleanupModalState, 400)
}

// Ensure that native Bootstrap modal closes (via X button, ESC key, or backdrop) also trigger our scroll cleanup.
document.addEventListener('hidden.bs.modal', function (e) {
  if (e.target) {
    e.target.classList.remove('active')
  }
  window.cleanupModalState()
})

window.initHelpTriggers = function () {
  document.querySelectorAll('.help-trigger').forEach(el => {
    if (!el.dataset.helpBound) {
      el.addEventListener('click', e => {
        e.preventDefault()
        const targetId =
          el.getAttribute('data-bs-target')?.replace('#', '') ||
          'manualHelpModal'

        if (typeof window.openModal === 'function') {
          window.openModal(targetId)
        } else if (window.bootstrap?.Modal) {
          const targetEl = document.getElementById(targetId)
          if (targetEl) {
            try {
              window.bootstrap.Modal.getOrCreateInstance(targetEl).show()
            } catch (e) {
              console.warn('LAVDIN: Failed to show modal via JS', e)
            }
          }
        }
      })
      el.dataset.helpBound = 'true'
    }
  })
}

// ─── 6. AUTO-INITIALIZATION ───
const runUiInit = () => {
  initLavdinConfig()
  window.LavdinUI.initHeader()
  window.LavdinUI.initReveals()
  window.initHelpTriggers()
  window.LavdinUI.checkAuthRedirect()

  // Initialize password toggles securely and efficiently without MutationObserver
  // 1. Mark existing ones first to avoid duplicates
  document.querySelectorAll('.toggle-password-btn').forEach(btn => {
    const input = (btn.closest('.position-relative') || btn.parentElement).querySelector('input');
    if (input) input.classList.add('has-toggle');
  });

  // 2. Wrap any missing ones
  document.querySelectorAll('input[type="password"]:not(.has-toggle)').forEach(input => {
    if (input.classList.contains('no-toggle')) return;
    input.classList.add('has-toggle');
    const wrapper = document.createElement('div');
    wrapper.className = 'position-relative toggle-wrapper w-100';
    input.parentNode.insertBefore(wrapper, input);
    wrapper.appendChild(input);
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-link position-absolute end-0 top-50 translate-middle-y text-muted text-decoration-none shadow-none toggle-password-btn px-3';
    btn.style.zIndex = '5';
    btn.innerHTML = '<i class="fas fa-eye-slash"></i>';
    wrapper.appendChild(btn);
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', runUiInit)
} else {
  runUiInit()
}

// Ensure bindings re-fire gracefully on AJAX page load
window.addEventListener('lavdin:pageLoaded', runUiInit)

// Global Auto-Submit Handler for CSP compliance
document.addEventListener('change', function (e) {
  if (
    e.target &&
    e.target.classList &&
    e.target.classList.contains('auto-submit-input')
  ) {
    if (e.target.form) {
      e.target.form.submit()
    }
  }
})

// Global Remove Parent Row Handler for CSP compliance
document.addEventListener('click', function (e) {
  if (e.target && e.target.closest) {
    const btn = e.target.closest('.btn-remove-parent-row')
    if (btn) {
      const row = btn.closest('.package-service-row')
      if (row) row.remove()
    }

    // Password toggle logic
    const toggleBtn = e.target.closest('.toggle-password-btn')
    if (toggleBtn) {
      e.preventDefault()
      const input = (toggleBtn.closest('.position-relative') || toggleBtn.parentElement).querySelector('input')
      if (input) {
        const isPass = input.type === 'password'
        input.type = isPass ? 'text' : 'password'
        const icon = toggleBtn.querySelector('i')
        if (icon) {
          icon.classList.toggle('fa-eye', !isPass)
          icon.classList.toggle('fa-eye-slash', isPass)
        }
      }
    }
  }
})
