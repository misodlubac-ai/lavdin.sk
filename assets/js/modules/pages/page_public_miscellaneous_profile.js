document.addEventListener('DOMContentLoaded', function () {
  if (typeof bootstrap !== 'undefined') {
    var modalEl = document.getElementById('redirectModal')
    if (modalEl) {
      var myModal = new bootstrap.Modal(modalEl)
      myModal.show()
    }
  }
})
