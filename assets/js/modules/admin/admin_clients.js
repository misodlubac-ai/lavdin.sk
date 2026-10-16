;(function () {
  'use strict'

  function initClientNotes () {
    // Cleanup global event listeners to prevent memory leaks and unnecessary processing in SPAs
    if (window._lavdinClientNotesAbortController) {
      window._lavdinClientNotesAbortController.abort()
    }
    window._lavdinClientNotesAbortController = new AbortController()
    const { signal } = window._lavdinClientNotesAbortController

    void 'Lavdin Clients Logic Initialized'

    document.addEventListener(
      'click',
      function (e) {
        // --- 1. Open Note Modal ---
        const noteBtn = e.target.closest('.open-client-note')
        if (noteBtn) {
          e.preventDefault()
          const keyInput = document.getElementById('clientNoteKey')
          const noteInput = document.getElementById('clientNoteText')

          const noteVal = noteBtn.getAttribute('data-note') || ''

          if (keyInput) keyInput.value = noteBtn.getAttribute('data-client-key')
          if (noteInput) noteInput.value = noteVal

          // Toggle Create vs View Mode
          const createMode = document.getElementById('clientNoteCreateMode')
          const viewMode = document.getElementById('clientNoteViewMode')
          const displayEl = document.getElementById('clientNoteDisplay')
          const saveBtnEl = document.getElementById('saveClientNoteBtn')
          const deleteBtnEl = document.getElementById('deleteClientNoteBtn')

          if (noteVal.trim() !== '') {
            // View Mode
            if (createMode) createMode.style.display = 'none'
            if (viewMode) viewMode.style.display = 'block'
            if (displayEl) displayEl.textContent = noteVal
            if (saveBtnEl) saveBtnEl.style.display = 'none'
            if (deleteBtnEl) deleteBtnEl.style.display = 'inline-block'
          } else {
            // Create Mode
            if (createMode) createMode.style.display = 'block'
            if (viewMode) viewMode.style.display = 'none'
            if (saveBtnEl) saveBtnEl.style.display = 'inline-block'
            if (deleteBtnEl) deleteBtnEl.style.display = 'none'
          }

          const modalEl = document.getElementById('clientNoteModal')
          if (modalEl) {
            try {
              const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl)
              modal.show()
            } catch (err) {
              console.error('LAVDIN: Failed to show client note modal', err)
            }
          }
        }

        // --- 2. Save Note ---
        const saveBtn = e.target.closest('#saveClientNoteBtn')
        if (saveBtn) {
          e.preventDefault()
          const formEl = document.getElementById('clientNoteForm')
          if (!formEl) return

          const formData = new FormData(formEl)
          const originalText = saveBtn.innerHTML
          saveBtn.innerHTML =
            '<i class="fas fa-spinner fa-spin"></i> Ukladá sa...'
          saveBtn.disabled = true

          fetch('/api/crm/update-client-note', {
            method: 'POST',
            body: formData
          })
            .then(res => res.json())
            .then(data => {
              if (data.success) {
                const keyInput = document.getElementById('clientNoteKey')
                const noteInput = document.getElementById('clientNoteText')
                const triggerBtns = document.querySelectorAll(
                  `.open-client-note[data-client-key="${keyInput.value}"]`
                )

                triggerBtns.forEach(triggerBtn => {
                  triggerBtn.setAttribute('data-note', noteInput.value)
                  if (noteInput.value.trim() !== '') {
                    triggerBtn.style.setProperty(
                      'color',
                      '#10b981',
                      'important'
                    )
                    triggerBtn.style.setProperty(
                      'background',
                      'rgba(16, 185, 129, 0.1)',
                      'important'
                    )
                  } else {
                    triggerBtn.style.setProperty(
                      'color',
                      '#f59e0b',
                      'important'
                    )
                    triggerBtn.style.setProperty(
                      'background',
                      'rgba(245, 158, 11, 0.1)',
                      'important'
                    )
                  }
                })

                const modalEl = document.getElementById('clientNoteModal')
                if (modalEl) {
                  const modal = window.bootstrap.Modal.getInstance(modalEl)
                  if (modal) modal.hide()
                }

                let msg =
                  data.data && data.data.message
                    ? data.data.message
                    : 'Poznámka bola uložená'
                if (typeof showToast === 'function') showToast(msg, 'success')
                else alert(msg)
              } else {
                alert(
                  data.error || data.message || 'Chyba pri ukladaní poznámky'
                )
              }
            })
            .catch(err => {
              console.error(err)
              alert('Nastala chyba pri komunikácii so serverom.')
            })
            .finally(() => {
              saveBtn.innerHTML = originalText
              saveBtn.disabled = false
            })
        }

        // --- 3. Delete Note ---
        const deleteBtn = e.target.closest('#deleteClientNoteBtn')
        if (deleteBtn) {
          e.preventDefault()
          if (!confirm('Naozaj chcete vymazať túto poznámku?')) return

          const keyInput = document.getElementById('clientNoteKey')
          const formEl = document.getElementById('clientNoteForm')
          if (!formEl || !keyInput) return

          const formData = new FormData(formEl)
          formData.set('note', '') // Send empty note to delete

          const originalText = deleteBtn.innerHTML
          deleteBtn.innerHTML =
            '<i class="fas fa-spinner fa-spin"></i> Vymazáva sa...'
          deleteBtn.disabled = true

          fetch('/api/crm/update-client-note', {
            method: 'POST',
            body: formData
          })
            .then(res => res.json())
            .then(data => {
              if (data.success) {
                const triggerBtns = document.querySelectorAll(
                  `.open-client-note[data-client-key="${keyInput.value}"]`
                )
                triggerBtns.forEach(triggerBtn => {
                  triggerBtn.setAttribute('data-note', '')
                  triggerBtn.style.setProperty('color', '#f59e0b', 'important')
                  triggerBtn.style.setProperty(
                    'background',
                    'rgba(245, 158, 11, 0.1)',
                    'important'
                  )
                })

                const modalEl = document.getElementById('clientNoteModal')
                if (modalEl) {
                  const modal = window.bootstrap.Modal.getInstance(modalEl)
                  if (modal) modal.hide()
                }

                if (typeof showToast === 'function')
                  showToast('Poznámka bola vymazaná', 'success')
                else alert('Poznámka bola vymazaná')
              } else {
                alert(
                  data.error || data.message || 'Chyba pri vymazávaní poznámky'
                )
              }
            })
            .catch(err => {
              console.error(err)
              alert('Nastala chyba pri komunikácii so serverom.')
            })
            .finally(() => {
              deleteBtn.innerHTML = originalText
              deleteBtn.disabled = false
            })
        }
      },
      { signal }
    )
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initClientNotes)
  } else {
    initClientNotes()
  }
  // Optional integration with dynamic loaders if any
  window.addEventListener('lavdin:pageLoaded', initClientNotes)
})()
