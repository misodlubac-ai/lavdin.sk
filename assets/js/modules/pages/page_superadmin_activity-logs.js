document.addEventListener('click', function (e) {
  const clearLogsBtn = e.target.closest('#clearLogsBtn');
  if (clearLogsBtn) {
    if (
      confirm(
        'Naozaj chcete premazať všetky systémové logy? Táto akcia je nevratná.'
      )
    ) {
      const formData = new FormData()
      formData.append('action', 'clear_logs')
      formData.append(
        'csrf_token',
        document.querySelector('meta[name="csrf-token"]')?.content ||
          window.csrfToken ||
          window.csrf_token ||
          window.csrf ||
          ''
      )

      fetch('', {
        method: 'POST',
        body: formData
      })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            alert('Systémové logy boli úspešne premazané.')
            window.location.reload()
          } else {
            alert(
              'Chyba pri premazávaní logov: ' + (data.error || 'Neznáma chyba')
            )
          }
        })
        .catch(err => {
          alert('Chyba siete pri premazávaní logov.')
          console.error(err)
        })
    }
  }
});

