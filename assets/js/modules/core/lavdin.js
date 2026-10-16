;(() => {
  'use strict'
  const root = document.querySelector('.lavdin-campaign')
  if (!root) return
  const COMPARISON =
    '<div class="lnd-table-scroll" tabindex="0" role="region" aria-label="Porovnanie balíkov"><table><thead><tr><th scope="col">Funkcia</th><th scope="col">FREE</th><th scope="col">STARTER</th><th scope="col">PRO</th><th scope="col">ULTIMATE</th></tr></thead><tbody><tr><th scope="row">Firemný profil vo vyhľadávači</th><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td></tr><tr><th scope="row">Zobrazovanie služieb</th><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td></tr><tr><th scope="row">Online rezervačný systém</th><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td></tr><tr><th scope="row">E-mail potvrdenia rezervácie</th><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td></tr><tr><th scope="row">Rezervácie / mesiac</th><td>30</td><td>100</td><td>Neobmedzene</td><td>Neobmedzene</td></tr><tr><th scope="row">E-mail pripomienky</th><td><span class="lnd-no">×</span> Nie</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td></tr><tr><th scope="row">E-mail spätnej väzby po rezervácii</th><td><span class="lnd-no">×</span> Nie</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td></tr><tr><th scope="row">Galéria</th><td><span class="lnd-no">×</span> Nie</td><td>Malá galéria</td><td>Veľká galéria</td><td>Neobmedzená galéria</td></tr><tr><th scope="row">Zamestnanci</th><td>—</td><td>1</td><td>Neobmedzene</td><td>Neobmedzene</td></tr><tr><th scope="row">Individuálny kalendár zamestnancov</th><td><span class="lnd-no">×</span> Nie</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td></tr><tr><th scope="row">Vlastná webová subdoména</th><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td></tr><tr><th scope="row">Vlastný web</th><td><span class="lnd-no">×</span> Nie</td><td><span class="lnd-no">×</span> Nie</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td></tr><tr><th scope="row">Počet prevádzok</th><td>1</td><td>1</td><td>1</td><td>Viac prevádzok</td></tr><tr><th scope="row">Štatistiky</th><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td></tr><tr><th scope="row">Hromadné udalosti / skupinové rezervácie</th><td><span class="lnd-no">×</span> Nie</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td></tr><tr><th scope="row">Predaj produktov</th><td><span class="lnd-no">×</span> Nie</td><td><span class="lnd-no">×</span> Nie</td><td><span class="lnd-yes">✓</span> Áno</td><td><span class="lnd-yes">✓</span> Áno</td></tr><tr><th scope="row">Pozícia vo vyhľadávači</th><td>Základná</td><td>Vyššia</td><td>Ešte vyššia</td><td>Najvyššia</td></tr><tr><th scope="row">Vlastná doména</th><td><span class="lnd-no">×</span> Nie</td><td><span class="lnd-no">×</span> Nie</td><td><span class="lnd-no">×</span> Nie</td><td><span class="lnd-yes">✓</span> Áno</td></tr></tbody></table></div><p class="lnd-note">ⓘ Neobmedzená galéria = marketingové označenie, technicky môže byť chránená fair-use limitmi.</p>'
  const cfg = window.LAVDIN_CONFIG || {}
  const dialog = root.querySelector('.lnd-dialog')
  const heading = dialog.querySelector('h2')
  const content = dialog.querySelector('.lnd-dialog-body')
  const el = (tag, text) => {
    const n = document.createElement(tag)
    if (text !== undefined) n.textContent = text
    return n
  }
  const norm = s =>
    String(s)
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase()
  function show (title, body) {
    heading.textContent = title
    content.replaceChildren(...body)
    dialog.showModal()
  }
  function safeUrl (raw) {
    try {
      if (!raw) return null
      const u = new URL(raw, document.baseURI)
      return ['http:', 'https:'].includes(u.protocol) ? u : null
    } catch {
      return null
    }
  }
  function action (type, target) {
    const detail = {
      type,
      plan: target?.dataset.plan || 'free',
      name: target?.dataset.name || ''
    }
    const evt = new CustomEvent('lavdin:action', {
      detail,
      bubbles: true,
      cancelable: true
    })
    if (!root.dispatchEvent(evt)) return
    if (typeof cfg.onAction === 'function' && cfg.onAction(detail) === true)
      return
    const u = safeUrl(cfg.routes?.[type])
    if (u) {
      if (type === 'register') u.searchParams.set('plan', detail.plan)
      if (detail.name) u.searchParams.set('name', detail.name)
      location.assign(u.href)
      return
    }
    show(
      detail.name ||
        {
          register: 'Pridať firmu zadarmo',
          login: 'Prihlásiť sa',
          blog: 'Blog'
        }[type] ||
        'Lavdin',
      [
        el(
          'p',
          'Toto tlačidlo je pripravené na napojenie na Lavdin. V ukážke sa nevytvára účet, rezervácia ani objednávka.'
        )
      ]
    )
  }
  root.addEventListener('click', e => {
    const b = e.target.closest('[data-action]')
    if (b) {
      e.preventDefault()
      action(b.dataset.action, b)
    }
    const fav = e.target.closest('.lnd-favorite')
    if (fav) {
      const yes = fav.getAttribute('aria-pressed') !== 'true'
      fav.setAttribute('aria-pressed', String(yes))
      fav.textContent = yes ? '♥' : '♡'
    }
    const menu = e.target.closest('.lnd-menu')
    if (menu) {
      const open = menu.getAttribute('aria-expanded') !== 'true'
      menu.setAttribute('aria-expanded', String(open))
      menu
        .closest('nav')
        .querySelector('.lnd-navlinks')
        ?.classList.toggle('is-open', open)
    }
    const preview = e.target.closest('[data-preview]')
    if (preview) {
      const photo = preview.querySelector('img')
      const full = photo.cloneNode()
      full.removeAttribute('srcset')
      full.removeAttribute('sizes')
      show(preview.dataset.title, [full])
    }
    const toggle = e.target.closest('[data-toggle="porovnanie"]')
    if (toggle) {
      const slot = toggle
        .closest('.lnd-pricing')
        .querySelector('.lnd-comparison-slot')
      slot.hidden = !slot.hidden
      toggle.setAttribute('aria-expanded', String(!slot.hidden))
      toggle.textContent = slot.hidden
        ? '▥　Porovnať plány →'
        : 'Skryť porovnanie ↑'
      if (!slot.childNodes.length) slot.innerHTML = COMPARISON
    }
    if (e.target.closest('.lnd-navlinks a')) {
      const nav = e.target.closest('nav')
      nav.querySelector('.lnd-navlinks').classList.remove('is-open')
      nav.querySelector('.lnd-menu')?.setAttribute('aria-expanded', 'false')
    }
  })
  dialog
    .querySelector('.lnd-close')
    .addEventListener('click', () => dialog.close())
  dialog.addEventListener('click', e => {
    if (e.target === dialog) {
      const r = dialog.getBoundingClientRect()
      if (
        e.clientX < r.left ||
        e.clientX > r.right ||
        e.clientY < r.top ||
        e.clientY > r.bottom
      )
        dialog.close()
    }
  })
  root.querySelectorAll('.lnd-catalog').forEach(c => {
    const form = c.querySelector('form'),
      cards = [...c.querySelectorAll('.lnd-company')]
    const select = c.querySelector('.lnd-category-select')
    function mapped (category) {
      return (
        {
          Masáže: 'Zdravie',
          Fitness: 'Šport',
          Barber: 'Krása',
          Kaderníctvo: 'Krása',
          Reštaurácie: 'Stravovanie'
        }[category] || category
      )
    }
    function filter () {
      const q = norm(form.elements.query.value)
      const category = select.value
      const min = Number(c.querySelector('.lnd-rating-filter').value)
      let count = 0
      cards.forEach(card => {
        const keep =
          norm(card.dataset.name + ' ' + card.dataset.category).includes(q) &&
          (!category || mapped(card.dataset.category) === category) &&
          Number(card.dataset.rating) >= min
        card.hidden = !keep
        if (keep) count++
      })
      c.querySelector('.lnd-result-count').textContent =
        'Nájdených ' + count + ' výsledkov'
      c.querySelector('.lnd-no-results').hidden = count !== 0
      c.querySelectorAll('button[data-category]').forEach(b =>
        b.setAttribute('aria-pressed', String(b.dataset.category === category))
      )
    }
    form.addEventListener('submit', e => {
      e.preventDefault()
      filter()
    })
    form.elements.query.addEventListener('input', filter)
    select.addEventListener('change', filter)
    c.querySelector('.lnd-rating-filter').addEventListener('change', filter)
    c.querySelectorAll('button[data-category]').forEach(b =>
      b.addEventListener('click', () => {
        select.value = b.dataset.category
        filter()
      })
    )
    c.querySelector('.lnd-reset').addEventListener('click', () => {
      form.reset()
      select.value = ''
      c.querySelector('.lnd-rating-filter').value = '0'
      filter()
    })
    c.querySelector('.lnd-sort').addEventListener('change', e => {
      const a = [...cards]
      if (e.target.value === 'rating')
        a.sort((a, b) => Number(b.dataset.rating) - Number(a.dataset.rating))
      if (e.target.value === 'name')
        a.sort((a, b) => a.dataset.name.localeCompare(b.dataset.name, 'sk'))
      a.forEach(x => c.querySelector('.lnd-catalog-cards').append(x))
    })
    c.applyQuery = q => {
      form.elements.query.value = q
      filter()
    }
  })
  root.querySelectorAll('.lnd-hero-search').forEach(f =>
    f.addEventListener('submit', e => {
      e.preventDefault()
      const c = root.querySelector('.lnd-catalog')
      if (c) {
        c.applyQuery(f.elements.q.value)
        c.scrollIntoView({ behavior: 'auto' })
      } else
        show('Vyhľadávanie', [
          el('p', 'Vyhľadávanie je pripravené na napojenie na katalóg Lavdin.')
        ])
    })
  )
  root.querySelectorAll('[data-query]').forEach(b =>
    b.addEventListener('click', () => {
      const f = root.querySelector('.lnd-hero-search')
      f.elements.q.value = b.dataset.query
      f.requestSubmit()
    })
  )
  root.querySelectorAll('.lnd-contact-form').forEach(form => {
    const field = form.elements.description
    field.addEventListener(
      'input',
      () =>
        (form.querySelector('.lnd-counter').textContent =
          field.value.length + '/500')
    )
    form.elements.existing.addEventListener(
      'change',
      () =>
        (form.elements.website.required =
          form.elements.existing.value === 'yes')
    )
    form.addEventListener('submit', async e => {
      e.preventDefault()
      if (!form.reportValidity()) return
      const status = form.querySelector('.lnd-form-status')
      if (typeof cfg.submitInquiry !== 'function') {
        status.textContent =
          'Ukážka formulára: odosielanie zatiaľ nie je pripojené. Požiadavka nebola odoslaná.'
        return
      }
      const button = form.querySelector('button[type=submit]')
      button.disabled = true
      status.textContent = 'Odosielanie…'
      try {
        const result = await cfg.submitInquiry(
          Object.fromEntries(new FormData(form))
        )
        if (!result || result.ok !== true) throw Error('not confirmed')
        status.textContent = 'Požiadavka bola úspešne odoslaná.'
        form.reset()
        form.querySelector('.lnd-counter').textContent = '0/500'
        form.elements.website.required = false
      } catch {
        status.textContent =
          'Požiadavku sa nepodarilo odoslať. Skúste to znova.'
      } finally {
        button.disabled = false
      }
    })
  })
})()
