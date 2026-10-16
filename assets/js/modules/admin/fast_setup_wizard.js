(() => {
  let c = 1,
    o = 6,
    d = "/admin/settings_post_handler?ajax=1";

  const STEP_LABELS = {
    1: 'Profil',
    2: 'Obsah',
    3: 'Hodiny',
    4: 'Služby',
    5: 'Tím',
    6: 'Nastavenia'
  };

  function getActiveSteps() {
    const bookingCb = document.getElementById('fs_intent_booking');
    const catalogCb = document.getElementById('fs_intent_catalog');
    const websiteCb = document.getElementById('fs_intent_website');

    const hasBooking = bookingCb ? bookingCb.checked : (window.LAVDIN?.FS_MODULES?.booking ?? true);
    const hasCatalog = catalogCb ? catalogCb.checked : (window.LAVDIN?.FS_MODULES?.catalog_listing ?? true);
    const hasWebsite = websiteCb ? websiteCb.checked : (window.LAVDIN?.FS_MODULES?.website ?? true);

    if (hasCatalog && !hasBooking && !hasWebsite) {
      return [1, 3]; // 2-minute business card setup!
    }
    const steps = [1];
    if (hasWebsite) {
      steps.push(2);
    }
    steps.push(3);
    if (hasBooking || hasWebsite) {
      steps.push(4);
    }
    if (hasBooking) {
      steps.push(5);
    }
    if (hasWebsite || hasBooking) {
      steps.push(6);
    }
    return steps;
  }

  function l() {
    var e = document.querySelector('input[name="csrf_token"]');
    return e ? e.value : (document.querySelector('meta[name="csrf-token"]')?.content || '') || "";
  }
  function i(e, t) {
    let a = document.getElementById("fsToast");
    var s = document.getElementById("fsToastMsg");
    a &&
      s &&
      ((a.className = "fs-toast " + (t || "success")),
      (s.textContent = e),
      a.classList.add("show"),
      setTimeout(() => a.classList.remove("show"), 3e3));
  }

  function renderProgressTrack() {
    const track = document.getElementById("fsProgressTrack");
    if (!track) return;

    const activeSteps = getActiveSteps();
    const currentIdx = activeSteps.indexOf(c);

    track.innerHTML = "";

    activeSteps.forEach((stepNum, idx) => {
      if (idx > 0) {
        const conn = document.createElement("div");
        conn.className = "fs-step-connector";
        conn.id = "fsConn" + stepNum;
        if (currentIdx >= idx) {
          conn.classList.add("filled");
        }
        track.appendChild(conn);
      }

      const stepDiv = document.createElement("div");
      stepDiv.className = "fs-progress-step";
      stepDiv.dataset.step = stepNum;
      stepDiv.id = "fsProg" + stepNum;

      if (idx < currentIdx) {
        stepDiv.classList.add("completed");
      } else if (idx === currentIdx) {
        stepDiv.classList.add("active");
      }

      const dot = document.createElement("div");
      dot.className = "fs-step-dot";
      dot.textContent = String(idx + 1);

      const label = document.createElement("span");
      label.className = "fs-step-label";
      label.textContent = (stepNum === 1 && activeSteps.length === 2) ? "Vizitka" : (STEP_LABELS[stepNum] || ("Krok " + (idx + 1)));

      stepDiv.appendChild(dot);
      stepDiv.appendChild(label);

      stepDiv.addEventListener("click", () => {
        const targetStep = parseInt(stepDiv.dataset.step);
        const targetIdx = activeSteps.indexOf(targetStep);
        if (targetIdx !== -1 && targetIdx <= currentIdx) {
          m(targetStep);
          v();
        }
      });

      track.appendChild(stepDiv);
    });
  }

  function m(t) {
    const activeSteps = getActiveSteps();
    if (!activeSteps.includes(t)) {
      if (t > Math.max(...activeSteps)) {
        u();
        return;
      }
      t = activeSteps[0] || 1;
    }

    c = t;
    document.querySelectorAll(".fs-step-card").forEach((e) => {
      e.classList.remove("active");
      e.style.display = "none";
    });

    const stepCard = document.getElementById("fsStep" + t);
    if (stepCard) {
      stepCard.style.display = "block";
      stepCard.classList.remove("active");
      stepCard.offsetWidth;
      stepCard.classList.add("active");
    }

    renderProgressTrack();

    const hero = document.querySelector(".fs-hero");
    if (hero) hero.scrollIntoView({ behavior: "smooth", block: "start" });
  }

  function u() {
    const activeSteps = getActiveSteps();
    const bookingCb = document.getElementById('fs_intent_booking');
    const catalogCb = document.getElementById('fs_intent_catalog');
    const websiteCb = document.getElementById('fs_intent_website');

    const hasBooking = bookingCb ? bookingCb.checked : (window.LAVDIN?.FS_MODULES?.booking ?? true);
    const hasCatalog = catalogCb ? catalogCb.checked : (window.LAVDIN?.FS_MODULES?.catalog_listing ?? true);
    const hasWebsite = websiteCb ? websiteCb.checked : (window.LAVDIN?.FS_MODULES?.website ?? true);
    const isCatalogOnly = hasCatalog && !hasBooking && !hasWebsite;

    document.querySelectorAll(".fs-step-card").forEach((e) => {
      e.classList.remove("active");
      e.style.display = "none";
    });

    const completeCard = document.getElementById("fsComplete");
    if (completeCard) {
      completeCard.style.display = "block";
      completeCard.classList.add("active");
    }

    // Complete all dots and connectors in track
    document.querySelectorAll(".fs-progress-step").forEach((step) => {
      step.classList.remove("active");
      step.classList.add("completed");
    });
    document.querySelectorAll(".fs-step-connector").forEach((conn) => {
      conn.classList.add("filled");
    });

    // Adapt celebration heading and links
    const titleEl = document.querySelector(".fs-completion-title");
    const descEl = document.querySelector(".fs-completion-desc");
    const urlTextEl = document.getElementById("fsCelebrationUrlText");
    const previewBtn = document.querySelector(".fs-completion-links a[target='_blank']");
    const subInput = document.getElementById("fsSubdomainInput") || document.querySelector('input[name="subdomain"]');
    const slug = (subInput && subInput.value.trim()) || "mojastranka";

    if (isCatalogOnly) {
      if (titleEl) titleEl.textContent = "Váš profil v katalógu je online! 🎉";
      if (descEl) descEl.textContent = "Výborne! Váš firemný profil v katalógu Lavdin je pripravený pre zákazníkov.";
      if (urlTextEl) urlTextEl.textContent = "lavdin.sk/podnik/" + slug;
      if (previewBtn) {
        previewBtn.href = "/podnik/" + slug;
        previewBtn.innerHTML = '<i class="fas fa-external-link-alt me-2"></i> Zobraziť profil v katalógu';
      }
    } else if (!hasWebsite && hasBooking) {
      if (titleEl) titleEl.textContent = "Váš rezervačný systém je online! 🎉";
      if (descEl) descEl.textContent = "Výborne! Vaša online rezervačná stránka je pripravená na prijímanie termínov.";
      if (urlTextEl) urlTextEl.textContent = "lavdin.sk/book/" + slug;
      if (previewBtn) {
        previewBtn.href = "/book/" + slug;
        previewBtn.innerHTML = '<i class="fas fa-external-link-alt me-2"></i> Zobraziť rezervačnú stránku';
      }
    } else {
      if (titleEl) titleEl.textContent = "Vaša stránka je online! 🎉";
      if (descEl) descEl.textContent = "Výborne! Vaša nová webstránka je pripravená reprezentovať vaše podnikanie.";
      if (urlTextEl) urlTextEl.textContent = slug + ".lavdin.sk";
      if (previewBtn) {
        previewBtn.href = "https://" + slug + ".lavdin.sk";
        previewBtn.innerHTML = '<i class="fas fa-external-link-alt me-2"></i> Zobraziť stránku';
      }
    }

    const hero = document.querySelector(".fs-hero");
    if (hero) hero.scrollIntoView({ behavior: "smooth", block: "start" });

    triggerCelebration();
  }
  
  function triggerCelebration() {
    // Generate QR Code if placeholder exists
    const qrPlaceholder = document.getElementById('fsQrCodePlaceholder');
    const companyUrl = document.getElementById('fsCelebrationUrlText')?.textContent?.trim() || window.location.host;
    const finalUrl = 'https://' + companyUrl;
    
    if (qrPlaceholder && !qrPlaceholder.innerHTML) {
      // Basic SVG QR Code generator (fallback/simple version)
      // Since we don't have a full library, we'll use a placeholder or simple representation
      // In a real app, you'd use a lightweight library or API
      qrPlaceholder.innerHTML = `<img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(finalUrl)}" class="fs-qr-svg" alt="QR Code">`;
    }
    
    // Confetti effect
    const canvas = document.getElementById('fsConfettiCanvas');
    if (canvas) {
      const ctx = canvas.getContext('2d');
      canvas.width = canvas.offsetWidth;
      canvas.height = canvas.offsetHeight;
      
      const pieces = [];
      const colors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'];
      
      for (let i = 0; i < 100; i++) {
        pieces.push({
          x: canvas.width / 2,
          y: canvas.height / 2 + 100,
          vx: (Math.random() - 0.5) * 20,
          vy: (Math.random() - 1) * 20 - 5,
          size: Math.random() * 10 + 5,
          color: colors[Math.floor(Math.random() * colors.length)],
          rotation: Math.random() * 360,
          rotationSpeed: (Math.random() - 0.5) * 10
        });
      }
      
      function animate() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        let active = false;
        
        pieces.forEach(p => {
          p.x += p.vx;
          p.y += p.vy;
          p.vy += 0.5; // gravity
          p.rotation += p.rotationSpeed;
          
          if (p.y < canvas.height) {
            active = true;
            ctx.save();
            ctx.translate(p.x, p.y);
            ctx.rotate(p.rotation * Math.PI / 180);
            ctx.fillStyle = p.color;
            ctx.fillRect(-p.size/2, -p.size/2, p.size, p.size);
            ctx.restore();
          }
        });
        
        if (active) requestAnimationFrame(animate);
      }
      
      animate();
    }
  }
  async function p(t) {
    t = document.getElementById("fsForm" + t);
    if (!t) return !0;
    t = new FormData(t);
    try {
      var a = await (
        await fetch(d, {
          method: "POST",
          headers: { "X-Requested-With": "XMLHttpRequest" },
          body: t,
        })
      ).text();
      let e;
      try {
        e = JSON.parse(a);
      } catch (e) {
        return (
          console.warn("Fast Setup: Non-JSON response from server", a),
          i("Uložené", "success"),
          !0
        );
      }
      return e.success
        ? (i(e.message || "Uložené", "success"), !0)
        : (i(e.error || "Chyba pri ukladaní", "error"), !1);
    } catch (e) {
      return (
        console.error("Fast Setup save error:", e),
        i("Chyba pripojenia", "error"),
        !1
      );
    }
  }
  async function f() {
    var e = document.getElementById("fsNewCatName"),
      t = e ? e.value.trim() : "";
    if (t) {
      var a = new FormData();
      (a.append("csrf_token", l()),
        a.append("add_category", "1"),
        a.append("cat_name", t));
      try {
        var s = await (
          await fetch(d, {
            method: "POST",
            headers: { "X-Requested-With": "XMLHttpRequest" },
            body: a,
          })
        ).json();
        if (s.success) {
            i("Kategória pridaná", "success");
            e.value = "";
            var catList = document.getElementById("fsCategoryList");
            if (catList && s.category_id) {
                var span = document.createElement("span");
                span.className = "fs-cat-chip";
                span.dataset.id = s.category_id;
                span.textContent = t + " ";
                var icon = document.createElement("i");
                icon.className = "fas fa-times remove-cat";
                icon.dataset.id = s.category_id;
                span.appendChild(icon);
                catList.appendChild(span);
            }
            var selectCat = document.getElementById("fsSvcCat");
            if (selectCat && s.category_id) {
                var option = document.createElement("option");
                option.value = s.category_id;
                option.text = t;
                selectCat.appendChild(option);
            }
        } else {
            i(s.error || "Chyba", "error");
        }
      } catch (e) {
        i("Chyba pripojenia", "error");
      }
    }
  }
  function v() {
    try {
      sessionStorage.setItem("fs_current_step", c);
    } catch (e) {}
  }
  function updateAdaptiveUi() {
    const activeSteps = getActiveSteps();
    const bookingCb = document.getElementById('fs_intent_booking');
    const catalogCb = document.getElementById('fs_intent_catalog');
    const websiteCb = document.getElementById('fs_intent_website');

    const hasBooking = bookingCb ? bookingCb.checked : (window.LAVDIN?.FS_MODULES?.booking ?? true);
    const hasCatalog = catalogCb ? catalogCb.checked : (window.LAVDIN?.FS_MODULES?.catalog_listing ?? true);
    const hasWebsite = websiteCb ? websiteCb.checked : (window.LAVDIN?.FS_MODULES?.website ?? true);
    const isCatalogOnly = hasCatalog && !hasBooking && !hasWebsite;

    // Website fields & preview
    document.querySelectorAll('.js-fs-website-field').forEach((el) => {
      el.style.display = hasWebsite ? '' : 'none';
    });
    const webPreview = document.getElementById('fsWebsitePreviewContainer') || document.querySelector('.js-fs-website-preview');
    if (webPreview) {
      webPreview.style.display = hasWebsite ? '' : 'none';
    }
    const formCol = document.getElementById('fsForm1Col') || document.querySelector('.js-fs-form-col');
    if (formCol) {
      formCol.className = hasWebsite ? 'col-md-7 pe-md-4 js-fs-form-col' : 'col-12 js-fs-form-col';
    }

    // Subdomain labels & inputs
    const subLabel = document.getElementById('fsSubdomainLabel');
    const subSuffix = document.getElementById('fsSubdomainSuffix');
    const subHelp = document.getElementById('fsSubdomainHelp');
    const subInput = document.getElementById('fsSubdomainInput');

    if (subLabel) subLabel.textContent = hasWebsite ? 'Subdoména' : 'URL identifikátor (Slug)';
    if (subSuffix) subSuffix.style.display = hasWebsite ? '' : 'none';
    if (subHelp) subHelp.textContent = hasWebsite ? 'Adresa vašej webstránky' : 'Identifikátor pre váš profil v katalógu a rezervačnú stránku';
    if (subInput) {
      if (hasWebsite) {
        subInput.setAttribute('required', 'required');
      } else {
        subInput.removeAttribute('required');
      }
    }

    // Booking fields
    document.querySelectorAll('.js-fs-booking-field').forEach((el) => {
      el.style.display = hasBooking ? '' : 'none';
    });

    // Step 3 Finish button vs Pokracovat / Preskocit
    const skipStep3 = document.querySelector('.js-fs-skip-step3') || document.querySelector('.fs-skip-btn[data-step="3"]');
    const nextStep3 = document.querySelector('.js-fs-next-step3') || document.querySelector('.fs-next-btn[data-step="3"]');
    const finishStep3 = document.querySelector('.js-fs-finish-step3') || document.querySelector('.fs-finish-btn[data-step="3"]');
    const finishInput3 = document.getElementById('fsStep3Finish');

    if (skipStep3) skipStep3.style.display = isCatalogOnly ? 'none' : '';
    if (nextStep3) nextStep3.style.display = isCatalogOnly ? 'none' : '';
    if (finishStep3) finishStep3.style.display = isCatalogOnly ? '' : 'none';
    if (finishInput3) finishInput3.value = isCatalogOnly ? '1' : '0';

    // Settings step card
    const step6Card = document.getElementById('fsStep6');
    if (step6Card) {
      if (!hasWebsite && !hasBooking) {
        step6Card.style.display = 'none';
      }
    }

    // If current step is no longer active, navigate to active step
    if (!activeSteps.includes(c)) {
      m(activeSteps[0] || 1);
    } else {
      renderProgressTrack();
    }
  }

  function attachIntentListeners() {
    ['fs_intent_booking', 'fs_intent_catalog', 'fs_intent_website'].forEach((id) => {
      const cb = document.getElementById(id);
      if (cb && !cb._intentBound) {
        cb._intentBound = true;
        cb.addEventListener('change', (e) => {
          const bookingCb = document.getElementById('fs_intent_booking');
          const catalogCb = document.getElementById('fs_intent_catalog');
          const websiteCb = document.getElementById('fs_intent_website');

          if (!bookingCb || !catalogCb || !websiteCb) return;

          // Invariant guard: At least 1 product must remain active!
          if (!bookingCb.checked && !catalogCb.checked && !websiteCb.checked) {
            e.target.checked = true;
            i("Musíte mať zvolený aspoň jeden produkt.", "error");
            return;
          }

          updateAdaptiveUi();
        });
      }
    });
  }

  function setupLogoPreview() {
    const logoInput = document.getElementById("fsAboutLogo");
    if (logoInput && !logoInput._bound) {
      logoInput._bound = true;
      logoInput.addEventListener("change", (e) => {
        const file = e.target.files && e.target.files[0];
        if (file) {
          const previewImg = document.getElementById("fsLogoPreview");
          const placeholder = document.getElementById("fsLogoPlaceholder");
          const reader = new FileReader();
          reader.onload = (re) => {
            if (previewImg) {
              previewImg.src = re.target.result;
              previewImg.style.display = "block";
            }
            if (placeholder) {
              placeholder.style.display = "none";
            }
          };
          reader.readAsDataURL(file);
        }
      });
    }
  }

  function setupCategorySync() {
    const catSelect = document.getElementById("fsCategory");
    if (catSelect && !catSelect._boundPreview) {
      catSelect._boundPreview = true;
      catSelect.addEventListener("change", (e) => {
        const preCat = document.getElementById("fsPreviewCategory");
        if (preCat) {
          preCat.innerHTML = '<i class="fas fa-tag"></i> ' + (e.target.value || 'Služba');
        }
      });
    }
  }

  function e() {
    if (!window._fsEventsBound) {
        window._fsEventsBound = true;
        document.addEventListener("click", async (e) => {
            const btnFinish = e.target.closest(".fs-finish-btn");
            if (btnFinish) {
                e.preventDefault();
                const stepIdx = parseInt(btnFinish.dataset.step) || c || 6;
                btnFinish.disabled = true;
                btnFinish.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Dokončujem...';

                const form = document.getElementById("fsForm" + stepIdx);
                if (form) {
                    let finishInput = form.querySelector('input[name="finish_fast_setup"]');
                    if (!finishInput) {
                        finishInput = document.createElement('input');
                        finishInput.type = 'hidden';
                        finishInput.name = 'finish_fast_setup';
                        form.appendChild(finishInput);
                    }
                    finishInput.value = '1';

                    let fsModeInput = form.querySelector('input[name="fs_mode"]');
                    if (!fsModeInput) {
                        fsModeInput = document.createElement('input');
                        fsModeInput.type = 'hidden';
                        fsModeInput.name = 'fs_mode';
                        form.appendChild(fsModeInput);
                    }
                    fsModeInput.value = '1';
                }

                await p(stepIdx);
                btnFinish.disabled = false;
                btnFinish.innerHTML = '<i class="fas fa-rocket me-2"></i> Dokončiť nastavenie';
                u();
                try {
                    sessionStorage.removeItem("fs_current_step");
                } catch (err) {}
                return;
            }

            const btnNext = e.target.closest(".fs-next-btn");
            if (btnNext) {
                e.preventDefault();
                const stepIdx = parseInt(btnNext.dataset.step);
                btnNext.disabled = true;
                btnNext.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Ukladám...';
                const success = await p(stepIdx);
                btnNext.disabled = false;
                btnNext.innerHTML = 'Pokračovať <i class="fas fa-arrow-right"></i>';
                if (success) {
                    const activeSteps = getActiveSteps();
                    const currentIdx = activeSteps.indexOf(stepIdx);
                    if (currentIdx !== -1 && currentIdx + 1 < activeSteps.length) {
                        m(activeSteps[currentIdx + 1]);
                        v();
                    } else {
                        u();
                    }
                }
                return;
            }

            const btnPrev = e.target.closest(".fs-prev-btn");
            if (btnPrev) {
                e.preventDefault();
                const stepIdx = parseInt(btnPrev.dataset.step);
                const activeSteps = getActiveSteps();
                const currentIdx = activeSteps.indexOf(stepIdx);
                if (currentIdx > 0) {
                    m(activeSteps[currentIdx - 1]);
                    v();
                }
                return;
            }

            const btnSkip = e.target.closest(".fs-skip-btn");
            if (btnSkip) {
                e.preventDefault();
                const stepIdx = parseInt(btnSkip.dataset.step);
                const activeSteps = getActiveSteps();
                const currentIdx = activeSteps.indexOf(stepIdx);
                if (currentIdx !== -1 && currentIdx + 1 < activeSteps.length) {
                    m(activeSteps[currentIdx + 1]);
                    v();
                } else {
                    u();
                }
                return;
            }
        });
    }
    var e = document.getElementById("fsAddCatBtn"),
      e =
        (e &&
          e.addEventListener("click", (e) => {
            (e.preventDefault(), f());
          }),
        document.getElementById("fsNewCatName")),
      e =
        (e &&
          e.addEventListener("keydown", (e) => {
            "Enter" === e.key && (e.preventDefault(), f());
          }),
        document.getElementById("fsAddSvcBtn")),
      e =
        (e &&
          e.addEventListener("click", (e) => {
            (e.preventDefault(),
              (async () => {
                var e = document.getElementById("fsSvcName")?.value.trim(),
                  t = document.getElementById("fsSvcCat")?.value,
                  a = document.getElementById("fsSvcDuration")?.value,
                  s = document.getElementById("fsSvcPrice")?.value;
                if (e) {
                  var r = new FormData();
                  (r.append("csrf_token", l()),
                    r.append("add_service", "1"),
                    r.append("svc_name", e),
                    r.append("svc_category_id", t || ""),
                    r.append("duration", a || "30"),
                    r.append("price", s || "0"));
                  try {
                    var n = await (
                      await fetch(d, {
                        method: "POST",
                        headers: { "X-Requested-With": "XMLHttpRequest" },
                        body: r,
                      })
                    ).json();
                    if (n.success) {
                        i("Služba pridaná", "success");
                        document.getElementById("fsSvcName").value = "";
                        var svcList = document.getElementById("fsServiceList");
                        if (svcList && n.service_id) {
                            var selectCat = document.getElementById("fsSvcCat");
                            var catName = "Nezaradené";
                            if (t && selectCat.options[selectCat.selectedIndex]) {
                                catName = selectCat.options[selectCat.selectedIndex].text;
                            }
                            
                            var div = document.createElement("div");
                            div.className = "fs-service-item";
                            div.dataset.id = n.service_id;
                            
                            var safeName = e.replace(/</g, "&lt;").replace(/>/g, "&gt;");
                            var safeCatName = catName.replace(/</g, "&lt;").replace(/>/g, "&gt;");
                            var safeDur = (a || "30").replace(/</g, "&lt;").replace(/>/g, "&gt;");
                            var safePrice = parseFloat(s || "0").toFixed(2);
                            
                            div.innerHTML = '<div class="fs-service-icon"><i class="fas fa-cut"></i></div>' +
                                '<div class="fs-service-info">' +
                                    '<div class="fs-service-name">' + safeName + '</div>' +
                                    '<div class="fs-service-meta">' + safeCatName + ' • ' + safeDur + ' min • ' + safePrice + ' €</div>' +
                                '</div>' +
                                '<div class="fs-service-actions">' +
                                    '<button class="btn btn-sm btn-outline-danger fs-delete-svc" data-id="' + n.service_id + '"><i class="fas fa-trash"></i></button>' +
                                '</div>';
                            svcList.appendChild(div);
                        }
                    } else {
                        i(n.error || "Chyba", "error");
                    }
                  } catch (e) {
                    i("Chyba pripojenia", "error");
                  }
                } else i("Zadajte názov služby", "error");
              })());
          }),
        document.getElementById("fsAddEmpBtn"));
    e &&
      e.addEventListener("click", (e) => {
        (e.preventDefault(),
          (async () => {
            var e = document.getElementById("fsEmpFname")?.value.trim(),
              t = document.getElementById("fsEmpLname")?.value.trim(),
              a = document.getElementById("fsEmpEmail")?.value.trim();
            if (e) {
              var s = new FormData();
              (s.append("csrf_token", l()),
                s.append("Employee::add", "1"),
                s.append("emp_firstname", e),
                s.append("emp_lastname", t || ""),
                s.append("emp_email", a || ""),
                s.append("emp_is_active", "1"));
              try {
                var r = await (
                  await fetch(d, {
                    method: "POST",
                    headers: { "X-Requested-With": "XMLHttpRequest" },
                    body: s,
                  })
                ).json();
                r.success
                  ? (i("Zamestnanec pridaný", "success"), location.reload())
                  : i(r.error || "Chyba", "error");
              } catch (e) {
                i("Chyba pripojenia", "error");
              }
            } else i("Zadajte meno", "error");
          })());
      });
    let a = document.getElementById("fsSoloSwitch"),
      s = document.getElementById("fsTeamPanel");
    (a &&
      s &&
      a.addEventListener("change", () => {
        s.style.display = a.checked ? "none" : "block";
      }),
      document.querySelectorAll(".fs-quick-template").forEach((a) => {
        a.addEventListener("click", (e) => {
          e.preventDefault();
          {
            e = a.dataset.template;
            var t = document.querySelectorAll(".fs-hour-row");
            let s = {
              standard: {
                days: [1, 2, 3, 4, 5],
                open: "09:00",
                close: "17:00",
              },
              extended: {
                days: [1, 2, 3, 4, 5, 6],
                open: "08:00",
                close: "20:00",
              },
              allweek: {
                days: [1, 2, 3, 4, 5, 6, 7],
                open: "10:00",
                close: "22:00",
              },
            }[e];
            s &&
              (t.forEach((e, t) => {
                var t = t + 1,
                  a = e.querySelector(".fs-hour-toggle"),
                  e = e.querySelectorAll('input[type="time"]'),
                  t = s.days.includes(t);
                (a && (a.checked = t),
                  e[0] && (e[0].value = s.open),
                  e[1] && (e[1].value = s.close));
              }),
              document
                .querySelectorAll(".fs-quick-template")
                .forEach((e) => e.classList.remove("active")),
              (t = document.querySelector(
                `.fs-quick-template[data-template="${e}"]`,
              )) && t.classList.add("active"),
              i("Šablóna aplikovaná", "success"));
          }
        });
      }),
      document.querySelectorAll(".fs-copy-hours-btn").forEach((btn) => {
        btn.addEventListener("click", (e) => {
          e.preventDefault();
          var rows = document.querySelectorAll(".fs-hour-row");
          if (rows.length === 0) return;
          var mondayRow = rows[0];
          var isOpen = mondayRow.querySelector(".fs-hour-toggle").checked;
          var inputs = mondayRow.querySelectorAll('input[type="time"]');
          var start = inputs[0] ? inputs[0].value : "09:00";
          var end = inputs[1] ? inputs[1].value : "17:00";
          
          rows.forEach((row, i) => {
            if (i > 0 && i < 5) { // Tue(1) to Fri(4)
              var toggle = row.querySelector(".fs-hour-toggle");
              var rowInputs = row.querySelectorAll('input[type="time"]');
              if (toggle) toggle.checked = isOpen;
              if (rowInputs[0]) rowInputs[0].value = start;
              if (rowInputs[1]) rowInputs[1].value = end;
            }
          });
          i("Hodiny z pondelka boli skopírované na utorok - piatok", "success");
        });
      }),
      document.querySelectorAll(".fs-theme-card").forEach((a) => {
        a.addEventListener("click", () => {
          return (
            (e = a.dataset.theme),
            document
              .querySelectorAll(".fs-theme-card")
              .forEach((e) => e.classList.remove("selected")),
            (t = document.querySelector(`.fs-theme-card[data-theme="${e}"]`)) &&
              t.classList.add("selected"),
            void (
              (t = document.getElementById("fsThemeInput")) && (t.value = e)
            )
          );
          var e, t;
        });
      }));
      
      if (!window._fsDocumentClickBound) {
        window._fsDocumentClickBound = true;
        document.addEventListener("click", (e) => {
          var t = e.target.closest(".fs-delete-svc"),
            t =
              (t &&
                (e.preventDefault(),
                confirm("Naozaj chcete odstrániť túto službu?")) &&
                (async (e) => {
                  var t,
                    a = new FormData();
                  (a.append("csrf_token", l()), a.append("delete_service", e));
                  try {
                    (
                      await (
                        await fetch(d, {
                          method: "POST",
                          headers: { "X-Requested-With": "XMLHttpRequest" },
                          body: a,
                        })
                      ).json()
                    ).success &&
                      (i("Služba odstránená", "success"),
                      (t = document.querySelector(
                        `.fs-service-item[data-id="${e}"]`,
                      ))) &&
                      t.remove();
                  } catch (e) {
                    i("Chyba", "error");
                  }
                })(t.dataset.id),
              e.target.closest(".fs-delete-emp")),
            t =
              (t &&
                (e.preventDefault(),
                confirm("Naozaj chcete odstrániť tohto zamestnanca?")) &&
                (async (e) => {
                  var t,
                    a = new FormData();
                  (a.append("csrf_token", l()),
                    a.append("Employee::delete_action", e));
                  try {
                    (
                      await (
                        await fetch(d, {
                          method: "POST",
                          headers: { "X-Requested-With": "XMLHttpRequest" },
                          body: a,
                        })
                      ).json()
                    ).success &&
                      (i("Zamestnanec odstránený", "success"),
                      (t = document.querySelector(
                        `.fs-emp-card[data-id="${e}"]`,
                      ))) &&
                      t.remove();
                  } catch (e) {
                    i("Chyba", "error");
                  }
                })(t.dataset.id),
              e.target.closest(".remove-cat"));
          t &&
            (e.preventDefault(), confirm("Odstrániť kategóriu?")) &&
            (async (e) => {
              var t = new FormData();
              (t.append("csrf_token", l()), t.append("delete_category", e));
              try {
                var a = await (
                  await fetch(d, {
                    method: "POST",
                    headers: { "X-Requested-With": "XMLHttpRequest" },
                    body: t,
                  })
                ).json();
                a.success
                  ? (i("Kategória odstránená", "success"), location.reload())
                  : i(a.error || "Kategória obsahuje služby", "error");
              } catch (e) {
                i("Chyba", "error");
              }
            })(t.dataset.id);
        });
      }
    attachIntentListeners();
    setupLogoPreview();
    setupCategorySync();
    updateAdaptiveUi();

    try {
      const n = sessionStorage.getItem("fs_current_step");
      const activeSteps = getActiveSteps();
      if (n) {
        const r = parseInt(n);
        if (activeSteps.includes(r)) {
          m(r);
        } else {
          m(activeSteps[0] || 1);
        }
      } else {
        m(activeSteps[0] || 1);
      }
    } catch (err) {
      m(getActiveSteps()[0] || 1);
    }
    
    setupLivePreview();
  }
  
  function setupLivePreview() {
    const nameInput = document.querySelector('input[name="company_name"]');
    const descInput = document.querySelector('textarea[name="hero_description"]');
    const subInput = document.querySelector('input[name="subdomain"]');
    const cityInput = document.querySelector('input[name="city"]');
    
    const preTitle = document.getElementById('fsPreviewTitle');
    const preDesc = document.getElementById('fsPreviewDesc');
    const preUrl = document.getElementById('fsPreviewUrl');
    const preCity = document.getElementById('fsPreviewCity');
    
    if (nameInput && preTitle) {
      nameInput.addEventListener('input', (e) => {
        preTitle.textContent = e.target.value;
      });
    }
    if (descInput && preDesc) {
      descInput.addEventListener('input', (e) => {
        preDesc.textContent = e.target.value;
      });
    }
    if (subInput && preUrl) {
      subInput.addEventListener('input', (e) => {
        preUrl.textContent = (e.target.value || 'mojastranka') + '.lavdin.sk';
      });
    }
    if (cityInput && preCity) {
      cityInput.addEventListener('input', (e) => {
        preCity.innerHTML = '<i class="fas fa-map-marker-alt"></i> ' + (e.target.value || 'Mesto');
      });
    }
    
    // Copy URL handler
    const copyBtn = document.getElementById('fsCopyUrlBtn');
    if (copyBtn) {
      copyBtn.addEventListener('click', () => {
        const urlText = document.getElementById('fsCelebrationUrlText')?.textContent?.trim();
        if (urlText) {
          navigator.clipboard.writeText('https://' + urlText)
            .then(() => {
              const originalHtml = copyBtn.innerHTML;
              copyBtn.innerHTML = '<i class="fas fa-check text-success"></i> Skopírované';
              setTimeout(() => {
                copyBtn.innerHTML = originalHtml;
              }, 2000);
            })
            .catch(err => {
              console.error('Could not copy text: ', err);
            });
        }
      });
    }
  }
  
  window.getActiveSteps = getActiveSteps;
  window.updateAdaptiveUi = updateAdaptiveUi;
  window.initFastSetupWizard = e;

  "loading" === document.readyState
    ? document.addEventListener("DOMContentLoaded", window.initFastSetupWizard)
    : window.initFastSetupWizard();
    
  window.addEventListener('lavdin:pageLoaded', window.initFastSetupWizard);
})();
