;(function () {
  'use strict'

  function initLavdinBookManual () {
    const form = document.getElementById('manualBookingForm')
    if (!form || form.dataset.initialized) return
    form.dataset.initialized = '1'

    // Cache DOM elements (scoped to form where possible to avoid SPA ID collisions)
    const els = {
      firstName:
        form.querySelector('#first_name') ||
        document.getElementById('first_name'),
      lastName:
        form.querySelector('#last_name') ||
        document.getElementById('last_name'),
      email: form.querySelector('#email') || document.getElementById('email'),
      phone: form.querySelector('#phone') || document.getElementById('phone'),
      isBlocked:
        form.querySelector('#isBlocked') ||
        document.getElementById('isBlocked'),
      status: form.querySelector('[name="status"]'),
      serviceId:
        form.querySelector('#service_id') ||
        document.getElementById('service_id'),
      duration:
        form.querySelector('#duration') || document.getElementById('duration'),
      datePicker:
        form.querySelector('#datePicker') ||
        document.getElementById('datePicker')
    }

    // Cleanup global/stale event listeners from previous initializations (SPA navigation)
    if (window._lavdinManualBookAbortController) {
      window._lavdinManualBookAbortController.abort()
    }
    window._lavdinManualBookAbortController = new AbortController()
    const { signal } = window._lavdinManualBookAbortController

    function fillCustomer (f, l, e, p) {
      if (els.firstName) els.firstName.value = f
      if (els.lastName) els.lastName.value = l
      if (els.email) els.email.value = e
      if (els.phone) els.phone.value = p
      if (els.isBlocked) {
        els.isBlocked.checked = false
        toggleBlocked(els.isBlocked)
      }
    }

    function toggleBlocked (cb) {
      const isChecked = cb.checked

      const fieldUpdates = [
        { el: els.firstName, blockedValue: 'Zablokovaný' },
        { el: els.lastName, blockedValue: 'Termín' },
        { el: els.email, blockedValue: 'blocked@lavdin.sk' },
        { el: els.phone, blockedValue: '' }
      ]

      fieldUpdates.forEach(({ el, blockedValue }) => {
        if (!el) return

        if (isChecked) {
          if (blockedValue) el.value = blockedValue
          el.readOnly = true
          el.style.background = 'var(--color-bg-subtle, #f1f5f9)'
        } else {
          if (el.value === blockedValue && blockedValue !== '') {
            el.value = ''
          }
          el.readOnly = false
          el.style.background = ''
        }
      })

      if (els.status) {
        els.status.value = isChecked ? 'blocked' : 'confirmed'
      }
    }

    function updateServiceInfo (sel) {
      const opt = sel.options[sel.selectedIndex]
      if (opt && opt.value && els.duration) {
        els.duration.value = opt.getAttribute('data-duration') || ''
      }
    }

    // Customer pill click events using event delegation (improves performance & handles dynamic pills)
    document.addEventListener(
      'click',
      e => {
        const t = e.target.closest('.customer-pill')
        if (t) {
          fillCustomer(
            t.getAttribute('data-fn') || '',
            t.getAttribute('data-ln') || '',
            t.getAttribute('data-em') || '',
            t.getAttribute('data-ph') || ''
          )
        }
      },
      { signal }
    )

    if (els.isBlocked) {
      els.isBlocked.addEventListener(
        'change',
        e => {
          toggleBlocked(e.target)
        },
        { signal }
      )
    }

    if (els.status) {
      els.status.addEventListener(
        'change',
        e => {
          if (els.isBlocked) {
            els.isBlocked.checked = e.target.value === 'blocked'
            toggleBlocked(els.isBlocked)
          }
        },
        { signal }
      )
    }

    // Update Service Info event
    if (els.serviceId) {
      els.serviceId.addEventListener(
        'change',
        e => updateServiceInfo(e.target),
        { signal }
      )
    }

    // Current date as default if empty
    if (els.datePicker && !els.datePicker.value) {
      const today = new Date()
      const dd = String(today.getDate()).padStart(2, '0')
      const mm = String(today.getMonth() + 1).padStart(2, '0')
      const yyyy = today.getFullYear()
      els.datePicker.value = `${dd}.${mm}.${yyyy}`
    }
  }

  window.initLavdinBookManual = initLavdinBookManual

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initLavdinBookManual)
  } else {
    window.initLavdinBookManual()
  }

  window.addEventListener('lavdin:pageLoaded', window.initLavdinBookManual)
})()
