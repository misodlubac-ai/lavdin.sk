if (!window._unsubscribeEventsBound) {
  window._unsubscribeEventsBound = true
  document.addEventListener('submit', function (e) {
    if (e.target.classList.contains('js-confirm-submit')) {
      const msg = e.target.dataset.confirmMsg
      if (msg && !confirm(msg)) {
        e.preventDefault()
      }
    }
  })
}
