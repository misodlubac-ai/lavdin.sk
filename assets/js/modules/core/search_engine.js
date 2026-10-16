/**
 * Global Search Engine Modal Controller
 * Consolidates to Bootstrap 5 Modal API for consistent open/close/shortcut behaviour.
 * Ensures clean UI interactions, keyboard shortcuts, and hides floating widgets when open.
 */
;(function () {
  'use strict'

  function initSearchEngineModal () {
    const modalEl = document.getElementById('searchEngineModal')
    if (!modalEl) return

    function getModalInstance () {
      if (window.bootstrap && window.bootstrap.Modal) {
        return window.bootstrap.Modal.getOrCreateInstance(modalEl)
      }
      return null
    }

    function hideFloatingWidgets () {
      const widgets = document.querySelectorAll(
        '.support-fab, #supportFab, .support-chat-window, #supportWindow, .help-trigger-wrapper, #startLavdinTutorialBtn'
      )
      widgets.forEach(w => {
        w.style.setProperty('display', 'none', 'important')
      })
    }

    function restoreFloatingWidgets () {
      const widgets = document.querySelectorAll(
        '.support-fab, #supportFab, .support-chat-window, #supportWindow, .help-trigger-wrapper, #startLavdinTutorialBtn'
      )
      widgets.forEach(w => {
        w.style.removeProperty('display')
      })
    }

    function openSearchModal () {
      hideFloatingWidgets()
      const inst = getModalInstance()
      if (inst) {
        inst.show()
      } else {
        // Fallback if bootstrap is still loading
        modalEl.classList.add('show')
        modalEl.style.display = 'block'
        document.body.classList.add('modal-open')
      }
    }

    function closeSearchModal () {
      const inst = getModalInstance()
      if (inst) {
        inst.hide()
      } else {
        modalEl.classList.remove('show')
        modalEl.style.display = 'none'
        document.body.classList.remove('modal-open')
      }
      restoreFloatingWidgets()
    }

    // Expose helpers globally
    window.openSearchEngineModal = openSearchModal
    window.closeSearchEngineModal = closeSearchModal

    // Platform detection: Mac Cmd vs PC Ctrl
    const isMac =
      (navigator.platform && /Mac|iP[ao]d|iPhone/i.test(navigator.platform)) ||
      (navigator.userAgentData &&
        navigator.userAgentData.platform === 'macOS')
    if (isMac) {
      const modEl = document.getElementById('seKbdMod')
      if (modEl) modEl.textContent = '⌘'
      const triggerHints = document.querySelectorAll('.trigger-hint')
      triggerHints.forEach(th => {
        if (th.textContent.includes('Ctrl+K') || th.textContent.includes('Ctrl + K')) {
          th.textContent = '⌘K'
        }
      })
    }

    // Modal lifecycle events
    if (!modalEl._searchEventsBound) {
      modalEl._searchEventsBound = true

      modalEl.addEventListener('show.bs.modal', function () {
        hideFloatingWidgets()
      })

      modalEl.addEventListener('shown.bs.modal', function () {
        hideFloatingWidgets()
        const searchInput = modalEl.querySelector('#seSearchInput') || modalEl.querySelector('input[name="q"]')
        if (searchInput) {
          searchInput.focus()
          if (typeof searchInput.select === 'function') {
            searchInput.select()
          }
        }
      })

      modalEl.addEventListener('hidden.bs.modal', function () {
        restoreFloatingWidgets()
        if (typeof window.cleanupModalState === 'function') {
          window.cleanupModalState()
        }
      })
    }

    // Reset button handler
    const resetBtn = document.getElementById('seResetBtn')
    if (resetBtn && !resetBtn._resetBound) {
      resetBtn._resetBound = true
      resetBtn.addEventListener('click', function (e) {
        e.preventDefault()
        const form = document.getElementById('classicSearchForm')
        if (form) {
          form.reset()
          const qInput = document.getElementById('seSearchInput')
          if (qInput) qInput.value = ''
          const locInput = document.getElementById('seFilterLoc')
          if (locInput) locInput.value = ''
          const catSelect = document.getElementById('seFilterCat')
          if (catSelect) catSelect.value = 'all'
          const ratingSelect = document.getElementById('seFilterRating')
          if (ratingSelect) ratingSelect.value = '0'
          const sortSelect = document.getElementById('seFilterSort')
          if (sortSelect) sortSelect.value = 'relevance'
          const checkboxes = form.querySelectorAll('input[type="checkbox"]')
          checkboxes.forEach(cb => { cb.checked = false })
          if (qInput) qInput.focus()
        }
      })
    }

    // Global keyboard shortcut: Cmd/Ctrl + K
    if (!window._searchGlobalHandlersSetUpdated) {
      window._searchGlobalHandlersSetUpdated = true

      document.addEventListener('keydown', function (e) {
        if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) {
          const target = e.target
          if (
            target &&
            (target.isContentEditable ||
              (target.tagName === 'TEXTAREA' && target !== document.getElementById('seSearchInput')))
          ) {
            return
          }
          e.preventDefault()
          const isOpen =
            modalEl.classList.contains('show') ||
            modalEl.style.display === 'block'
          if (isOpen) {
            closeSearchModal()
          } else {
            openSearchModal()
          }
        }
      })

      // Global trigger delegation for any search buttons
      document.addEventListener('click', function (e) {
        const trigger = e.target.closest(
          '#openSearchEngine, [data-lv-search="catalog"], [data-lv-search="spotlight"], [data-bs-target="#searchEngineModal"]'
        )
        if (trigger) {
          e.preventDefault()
          openSearchModal()
        }
      })
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSearchEngineModal)
  } else {
    initSearchEngineModal()
  }
})()
