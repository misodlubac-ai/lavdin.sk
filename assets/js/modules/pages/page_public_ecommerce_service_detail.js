document.addEventListener('DOMContentLoaded', function () {
  const mobileCta = document.getElementById('mobileCta')
  const mainBtn = document.getElementById('mainBookingButton')
  if (mobileCta && mainBtn && 'IntersectionObserver' in window) {
    const ctaObs = new IntersectionObserver(
      entries => {
        entries.forEach(e => {
          if (e.isIntersecting) {
            mobileCta.classList.add('hidden')
          } else {
            mobileCta.classList.remove('hidden')
          }
        })
      },
      {
        threshold: 0
      }
    )
    ctaObs.observe(mainBtn)
  }
})
