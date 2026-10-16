
class RegistrationWizardManager {
  constructor() {
    this.state = {
      role: "client",
      currentStep: 1,
      data: {
        category: null,
        subcategory: null,
      },
    };

    this.validationRules = {
      email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
      phone: /^(\+421|00421|0)?\d{9}$/,
      zip: /^\d{5}$/,
    };

    this.init();
  }

  generateId() {
    return Math.random().toString(36).substr(2, 9);
  }

  debounce(func, wait) {
    let timeout;
    return function (...args) {
      clearTimeout(timeout);
      timeout = setTimeout(() => func.apply(this, args), wait);
    };
  }

  setRole(role) {
    this.state.role = role;
    const views = {
      client: "view-customer",
      company: "view-company",
    };

    Object.values(views).forEach((id) => {
      const el = document.getElementById(id);
      if (el) el.classList.remove("active");
    });

    const activeView = document.getElementById(views[role]);
    if (activeView) activeView.classList.add("active");

    if (role === "company") {
      this.goToStep(1);
    }
  }

  goToStep(step) {
    document.querySelectorAll(".company-step").forEach((el) => {
      el.classList.remove("active");
    });
    const s = document.getElementById(`cstep-${step}`);
    if (s) {
      s.classList.add("active");
      this.state.currentStep = step;
    }

    document.querySelectorAll(".step-indicator").forEach((el, index) => {
      if (index < step) el.classList.add("active");
      else el.classList.remove("active");
    });

    const progress = document.getElementById("company-progress");
    if (progress) {
      progress.style.width = `${((step - 1) / 2) * 100}%`;
    }
    
    // Focus first input
    if (s) {
      const firstInput = s.querySelector('input:not([type="hidden"])');
      if (firstInput) firstInput.focus();
    }
  }

  validateStep(stepIndex) {
    const step = document.getElementById(`cstep-${stepIndex}`);
    if (!step) return true;
    let isValid = true;
    let firstInvalid = null;
    
    step.querySelectorAll("[required]").forEach((input) => {
      if (!this.validateField(input)) {
        isValid = false;
        firstInvalid = firstInvalid || input;
      }
    });
    
    if (stepIndex === 1) {
        const catChecked = document.getElementById("intent_catalog")?.checked;
        const bookChecked = document.getElementById("intent_booking")?.checked;
        const webChecked = document.getElementById("intent_website")?.checked;
        if (!catChecked && !bookChecked && !webChecked) {
            isValid = false;
            Swal.fire({
                icon: "warning",
                title: "Výber produktov",
                text: "Musíte vybrať aspoň jeden produkt (Profil v Katalógu, Online Rezervácie alebo Webová Stránka)."
            });
            return false;
        }

        if (!this.state.data.category || !this.state.data.subcategory || this.state.data.subcategory.trim() === '') {
            isValid = false;
            Swal.fire({ icon: "warning", title: "Upozornenie", text: "Prosím, vyberte kategóriu a podkategóriu." });
            return false;
        }
    }

    if (stepIndex === 2) {
        const cPass = document.getElementById("company_password");
        const cPassConfirm = document.getElementById("company_password_confirm");
        if (cPass && !this.validateField(cPass)) {
            isValid = false;
            firstInvalid = firstInvalid || cPass;
        }
        if (cPassConfirm && !this.validateField(cPassConfirm)) {
            isValid = false;
            firstInvalid = firstInvalid || cPassConfirm;
        }
    }
    
    if (!isValid && firstInvalid) {
        firstInvalid.scrollIntoView({ behavior: "smooth", block: "center" });
        firstInvalid.focus();
        if (typeof Swal !== "undefined") {
            Swal.fire({
                icon: "warning",
                title: "Neúplné alebo nesprávne údaje",
                text: "Prosím, skontrolujte vyznačené polia a heslo pred pokračovaním k ďalšiemu kroku.",
                confirmButtonColor: "#2563eb",
            });
        }
    }
    return isValid;
  }

  validateAll() {
    const views = { client: "view-customer", company: "view-company" };
    const viewEl = document.getElementById(views[this.state.role] || "view-customer");
    if (!viewEl) return true;

    const inputs = viewEl.querySelectorAll("input[required], select[required], textarea[required]");
    let isValid = true;
    let firstInvalid = null;

    inputs.forEach((input) => {
      if (!this.validateField(input)) {
        isValid = false;
        firstInvalid = firstInvalid || input;
      }
    });

    if (firstInvalid) {
      firstInvalid.scrollIntoView({ behavior: "smooth", block: "center" });
      firstInvalid.focus();
    }

    return isValid;
  }

  validateField(input) {
    const rawVal = input.value || "";
    const val = rawVal.trim();
    const type = input.type;
    const id = input.id;
    let isValid = true;
    let errorMsg = "";
    let approvedMsg = "V poriadku";

    const isPasswordField = id === "cust-pass" || id === "company_password";
    const isConfirmPasswordField = id === "cust-pass-confirm" || id === "company_password_confirm";

    if (!val && input.hasAttribute("required") && input.type !== "checkbox") {
      isValid = false;
      errorMsg = "Toto pole je povinné";
    } else if (val) {
      if (isPasswordField) {
        if (/\s/.test(rawVal)) {
          isValid = false;
          errorMsg = "Heslo nesmie obsahovať medzery";
        } else if (val.length < 8) {
          isValid = false;
          errorMsg = "Heslo musí mať aspoň 8 znakov";
        } else if (!/[A-Za-z]/.test(val) || !/[0-9]/.test(val)) {
          isValid = false;
          errorMsg = "Heslo musí obsahovať aspoň jedno písmeno a jedno číslo";
        } else {
          isValid = true;
          approvedMsg = "Heslo spĺňa bezpečnostné požiadavky";
        }

        // Trigger validation on confirm field if it already has text
        const confirmId = id === "cust-pass" ? "cust-pass-confirm" : "company_password_confirm";
        const confirmEl = document.getElementById(confirmId);
        if (confirmEl && confirmEl.value.length > 0) {
          this.validateField(confirmEl);
        }
      } else if (isConfirmPasswordField) {
        const primaryId = id === "cust-pass-confirm" ? "cust-pass" : "company_password";
        const primaryEl = document.getElementById(primaryId);
        const primaryVal = primaryEl ? primaryEl.value : "";
        if (val !== primaryVal) {
          isValid = false;
          errorMsg = "Heslá sa nezhodujú";
        } else if (val.length < 8) {
          isValid = false;
          errorMsg = "Heslo musí mať aspoň 8 znakov";
        } else {
          isValid = true;
          approvedMsg = "Heslá sa zhodujú";
        }
      } else if (type === "email" || id === "company_email" || id === "cust-email") {
        if (!this.validationRules.email.test(val)) {
          isValid = false;
          errorMsg = "Neplatný formát emailu";
        } else {
          approvedMsg = "Platný email";
        }
      } else if (type === "tel" || id === "contact_phone" || id === "cust-phone") {
        if (!this.validationRules.phone.test(val.replace(/\s+/g, ""))) {
          isValid = false;
          errorMsg = "Neplatné telefónne číslo";
        } else {
          approvedMsg = "Platné telefónne číslo";
        }
      } else if (id === "contact_zip") {
        if (!this.validationRules.zip.test(val.replace(/\s+/g, ""))) {
          isValid = false;
          errorMsg = "PSČ musí mať 5 číslic";
        } else {
          approvedMsg = "Platné PSČ";
        }
      } else if (id === "company_domain") {
        if (!/^[a-z0-9-]+$/.test(val)) {
          isValid = false;
          errorMsg = "Iba malé písmená, čísla a pomlčka";
        } else {
          approvedMsg = "Subdoména je v poriadku";
        }
      } else {
        approvedMsg = "V poriadku";
      }
    } else if (id === "company_domain" && !val && !input.hasAttribute("required")) {
      input.dataset.asyncInvalid = "false";
    }

    if (input.dataset.asyncInvalid === "true") {
      isValid = false;
      errorMsg = input.dataset.asyncError || "Chyba overenia";
    }

    this.showFeedback(input, isValid, isValid ? approvedMsg : errorMsg);
    return isValid;
  }

  showFeedback(input, isValid, message) {
    const hasVal = input.value && input.value.trim().length > 0;
    input.classList.toggle("is-invalid", !isValid && isValid !== null);
    input.classList.toggle("is-valid", isValid === true && hasVal);
    
    const container = input.closest('div[class*="col-"]') || input.closest('div.position-relative') || input.parentElement;
    let feedbackEl = container ? container.querySelector(".form-text, .invalid-feedback, .valid-feedback, .validation-msg") : null;
    
    if (!feedbackEl && container) {
      feedbackEl = document.createElement("div");
      feedbackEl.className = "validation-msg form-text small text-muted mt-1";
      const targetParent = input.closest(".input-group") || input;
      targetParent.insertAdjacentElement("afterend", feedbackEl);
    }

    if (feedbackEl) {
        if (!isValid && isValid !== null) {
            feedbackEl.innerHTML = `<i class="fas fa-exclamation-circle me-1"></i>${message || "Neplatná hodnota"}`;
            feedbackEl.className = "validation-msg invalid-feedback d-block small mt-1 fw-bold text-danger";
        } else if (isValid === null) {
            feedbackEl.innerHTML = `<i class="fas fa-spinner fa-spin me-1"></i>${message || "Kontrolujem..."}`;
            feedbackEl.className = "validation-msg form-text d-block small mt-1 fw-bold text-info";
        } else if (isValid && hasVal) {
            feedbackEl.innerHTML = `<i class="fas fa-check-circle me-1"></i>${message || "V poriadku"}`;
            feedbackEl.className = "validation-msg valid-feedback d-block small mt-1 fw-medium text-success";
        } else {
            if (feedbackEl.hasAttribute('data-default-text')) {
                feedbackEl.innerHTML = feedbackEl.getAttribute('data-default-text');
            } else {
                feedbackEl.textContent = "";
            }
            feedbackEl.className = "validation-msg form-text small text-muted";
        }
    }
  }

  async submitRegistration(type, btn) {
    if (!this.validateAll()) {
      Swal.fire({
        icon: "warning",
        title: "Upozornenie",
        text: "Prosím, opravte chyby vo formulári pred pokračovaním.",
      });
      return;
    }

    const btnHtml = btn.innerHTML;
    let payload;

    if (type === "user" || type === "client") {
      const pass = document.getElementById("cust-pass");
      const passConfirm = document.getElementById("cust-pass-confirm");
      if (passConfirm && pass.value !== passConfirm.value) {
        return Swal.fire({ icon: "warning", title: "Upozornenie", text: "Heslá sa nezhodujú." });
      }
      if (!document.getElementById("cust-terms").checked) {
        return Swal.fire({
          icon: "warning",
          title: "Upozornenie",
          text: "Súhlaste s podmienkami.",
        });
      }
      payload = {
        csrf_token: document.querySelector('meta[name="csrf-token"]')?.content || "",
        type: "user",
        firstname: document.getElementById("cust-fname").value.trim(),
        lastname: document.getElementById("cust-lname").value.trim(),
        email: document.getElementById("cust-email").value.trim(),
        phone: (document.getElementById("cust-phone")?.value || "").replace(/\s+/g, ""),
        password: document.getElementById("cust-pass").value,
        legal_acceptance: { platform_terms: document.getElementById("cust-terms").checked },
      };
    } else {
      const cPass = document.getElementById("company_password");
      const cPassConfirm = document.getElementById("company_password_confirm");
      if (cPassConfirm && cPass.value !== cPassConfirm.value) {
        return Swal.fire({ icon: "warning", title: "Upozornenie", text: "Heslá sa nezhodujú." });
      }
      if (!document.getElementById("comp-terms").checked) {
        return Swal.fire({
          icon: "warning",
          title: "Upozornenie",
          text: "Súhlaste s podmienkami.",
        });
      }
      payload = {
        type: "company",
        csrf_token: document.querySelector('meta[name="csrf-token"]')?.content || "",
        company: {
          name: document.getElementById("company_name").value,
          domain: document.getElementById("company_domain").value,
          email: document.getElementById("company_email").value,
          password: document.getElementById("company_password").value,
        },
        contact: {
          firstname: document.getElementById("contact_firstname").value,
          lastname: document.getElementById("contact_lastname").value,
          street: document.getElementById("contact_street").value,
          city: document.getElementById("contact_city").value,
          zip: document.getElementById("contact_zip").value,
          phone: document.getElementById("contact_phone").value,
        },
        active_modules: {
          catalog_listing: document.getElementById("intent_catalog")?.checked ? 1 : 0,
          booking: document.getElementById("intent_booking")?.checked ? 1 : 0,
          website: document.getElementById("intent_website")?.checked ? 1 : 0,
        },
        description: document.getElementById("company-desc")?.value ?? "",
        category: this.state.data.category ?? "",
        subcategory: this.state.data.subcategory ?? "",
        marketing_source: document.getElementById("marketing_source")?.value ?? "",
        billing_plan: document.querySelector('input[name="billing_plan"]:checked')?.value || "starter",
        verify_method: document.querySelector('input[name="verify_method"]:checked')?.value || "card",
        legal_acceptance: {
          platform_terms: document.getElementById("comp-terms").checked,
          business_terms: document.getElementById("comp-terms").checked,
          dpa: document.getElementById("comp-terms").checked,
        },
      };
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Spracovávam...';

    try {
      const res = await fetch("/api/auth/register", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-Requested-With": "XMLHttpRequest",
        },
        body: JSON.stringify(payload),
      });

      const data = await res.json();
      if (data.success) {
        
        if (data.data?.gtm_event) {
          const gtmRole = data.data.gtm_event.role === 'company' ? 'company_admin' : 'user';
          if (window.GTM && typeof window.GTM.registrationSuccess === 'function') {
              window.GTM.registrationSuccess(gtmRole, data.data.gtm_event.user_id);
          } else {
              window.dataLayer = window.dataLayer || [];
              window.dataLayer.push({
                  event: data.data.gtm_event.role === 'company' ? 'provider_registration_success' : 'customer_registration_success',
                  user_id: data.data.gtm_event.user_id
              });
          }
          if (typeof fbq === 'function') {
              fbq('track', 'CompleteRegistration');
          }
        }

        const proceed = () => {
          if (data.data?.redirect) {
            window.location.href = data.data.redirect;
          } else {
            Swal.fire({
              icon: "success",
              title: "Úspech!",
              text: "Registrácia prebehla úspešne.",
            }).then(() => {
              window.location.href = "/login";
            });
          }
        };

        if (data.data?.gtm_event) {
          setTimeout(proceed, 500);
        } else {
          proceed();
        }
      } else {
        btn.disabled = false;
        btn.innerHTML = btnHtml;
        Swal.fire({
          icon: "error",
          title: "Chyba registrácie",
          text: data.error || "Vyskytla sa neznáma chyba.",
        });
      }
    } catch (error) {
      btn.disabled = false;
      btn.innerHTML = btnHtml;
      Swal.fire({
        icon: "error",
        title: "Chyba",
        text: "Nepodarilo sa spojiť so serverom.",
      });
    }
  }

  initEvents() {
    const categories = [
        { id: 'beauty', icon: 'fa-spa', label: 'Beauty & Wellness', 
          subcats: ['Kaderníctvo', 'Kozmetika', 'Manikúra a Pedikúra', 'Masáže', 'Wellness a SPA', 'Solárium', 'Laminácia obočia/mihalníc'] },
        { id: 'health', icon: 'fa-user-md', label: 'Zdravie & Medicína',
          subcats: ['Zubná ambulancia', 'Fyzioterapia', 'Psychológ', 'Dentálna hygiena', 'Očná optika', 'Veterinár', 'Alternatívna medicína'] },
        { id: 'auto', icon: 'fa-car', label: 'Auto & Moto',
          subcats: ['Autoservis', 'Pneuservis', 'Ručná autoumyváreň', 'Detailing', 'STK / EK', 'Autopožičovňa'] },
        { id: 'fitness', icon: 'fa-dumbbell', label: 'Fitness & Šport',
          subcats: ['Osobný tréner', 'Joga a Pilates', 'Fitness centrum', 'Skupinové cvičenia', 'Bojové umenia', 'Tenisové/Squash kurty'] },
        { id: 'crafts', icon: 'fa-tools', label: 'Remeslá & Služby',
          subcats: ['Elektrikár', 'Inštalatér', 'Hodinový manžel', 'Upratovacie služby', 'Záhradník', 'Maliar', 'Zámočník'] },
        { id: 'pets', icon: 'fa-paw', label: 'Zvieratá',
          subcats: ['Psí salón', 'Výcvik psov', 'Venčenie psov', 'Hotel pre psov'] },
        { id: 'consulting', icon: 'fa-comments', label: 'Konzultácie a Právo',
          subcats: ['Právnik / Advokát', 'Účtovník', 'Finančný poradca', 'Kariérny poradca', 'Kouč', 'Prekladateľ'] },
        { id: 'other', icon: 'fa-ellipsis-h', label: 'Iné', subcats: [] }
    ];

    const allFlatSubcats = categories.flatMap(c => c.subcats).concat([
        'Fotograf', 'Kameraman', 'Krajčírstvo', 'Požičovňa šiat', 'Doučovanie', 'Hudobná škola', 'IT servis', 'Tattoo a Piercing'
    ]);

    const catGrid = document.getElementById('categoryGrid');
    if (catGrid) {
        const subcatSection = document.getElementById('subcategorySection');
        const subcatGrid = document.getElementById('subcategoryGrid');
        const otherSection = document.getElementById('otherInputSection');
        const otherInput = document.getElementById('otherInput');
        const dropdown = document.getElementById('autocompleteDropdown');
        const self = this;

        categories.forEach(cat => {
            const div = document.createElement('div');
            div.className = "col-6 col-md-4 col-lg-3";
            div.innerHTML = `
                <input type="radio" class="btn-check industry-check" name="industry_opt" id="ind_${cat.id}" value="${cat.id}" autocomplete="off">
                <label class="btn btn-outline-primary text-wrap w-100 h-100 p-3 rounded-4 shadow-sm d-flex flex-column align-items-center justify-content-center hover-elevate" for="ind_${cat.id}">
                    <i class="fas ${cat.icon} fa-2x mb-2"></i>
                    <span class="small fw-bold text-center">${cat.label}</span>
                </label>
            `;
            catGrid.appendChild(div);

            div.querySelector('input').addEventListener('change', (e) => {
                const selectedCategory = categories.find(c => c.id === e.target.value);
                self.state.data.category = selectedCategory.label;
                self.state.data.subcategory = null;

                subcatSection.classList.remove('d-none');
                subcatGrid.innerHTML = '';
                otherSection.classList.add('d-none');
                if(otherInput) otherInput.value = '';

                if (selectedCategory.id === 'other') {
                    document.getElementById('subcatTitle').innerText = "Aké je vaše zameranie?";
                    otherSection.classList.remove('d-none');
                    if(otherInput) {
                        otherInput.focus();
                        // Trigger input event to show dropdown immediately for "other"
                        otherInput.dispatchEvent(new Event('input'));
                    }
                } else {
                    document.getElementById('subcatTitle').innerText = `Konkrétne zameranie pre "${selectedCategory.label}":`;
                    
                    selectedCategory.subcats.forEach((sub, idx) => {
                        const template = document.createElement('template');
                        template.innerHTML = `
                            <input type="radio" class="btn-check subcat-check" name="sub_cat" id="sub_${idx}" value="${sub}" autocomplete="off">
                            <label class="btn btn-outline-primary rounded-3 btn-sm fw-medium px-3 py-1 shadow-sm mb-1" for="sub_${idx}">
                                ${sub}
                            </label>
                        `;
                        const elements = template.content.childNodes;
                        const input = elements[1];
                        subcatGrid.appendChild(template.content);

                        document.getElementById(`sub_${idx}`).addEventListener('change', (ev) => {
                            self.state.data.subcategory = ev.target.value;
                            otherSection.classList.add('d-none');
                        });
                    });

                    const otherTemplate = document.createElement('template');
                    otherTemplate.innerHTML = `
                        <input type="radio" class="btn-check subcat-check" name="sub_cat" id="sub_other" value="custom_other" autocomplete="off">
                        <label class="btn btn-outline-primary rounded-3 btn-sm fw-medium px-3 py-1 shadow-sm mb-1" for="sub_other">
                            <i class="fas fa-plus me-1"></i> Iné / Nenašiel som
                        </label>
                    `;
                    subcatGrid.appendChild(otherTemplate.content);

                    document.getElementById('sub_other').addEventListener('change', () => {
                        self.state.data.subcategory = null;
                        otherSection.classList.remove('d-none');
                        if(otherInput) otherInput.focus();
                    });
                }
            });
        });

        if (otherInput) {
            otherInput.addEventListener('input', (e) => {
                const val = e.target.value.toLowerCase().trim();
                dropdown.innerHTML = '';
                
                if (val.length > 0) {
                    const matches = allFlatSubcats.filter(s => s.toLowerCase().includes(val));
                    if (matches.length > 0) {
                        dropdown.classList.remove('d-none');
                        matches.slice(0, 5).forEach(match => {
                            const item = document.createElement('div');
                            item.className = "px-3 py-2 text-dark border-bottom dropdown-item" + " cursor-pointer";
                            item.style.cursor = 'pointer';
                            item.style.backgroundColor = '#ffffff';
                            const regex = new RegExp(`(${val})`, "gi");
                            item.innerHTML = match.replace(regex, "<span class='fw-bold text-primary'>$1</span>");
                            
                            item.addEventListener('click', () => {
                                otherInput.value = match;
                                self.state.data.subcategory = match;
                                dropdown.classList.add('d-none');
                            });
                            item.addEventListener('mouseenter', () => item.style.backgroundColor = '#f8f9fa');
                            item.addEventListener('mouseleave', () => item.style.backgroundColor = '#ffffff');
                            dropdown.appendChild(item);
                        });
                    } else {
                        dropdown.classList.add('d-none');
                    }
                    self.state.data.subcategory = e.target.value;
                } else {
                    dropdown.classList.add('d-none');
                    self.state.data.subcategory = null;
                }
            });

            document.addEventListener('click', (e) => {
                if (otherSection && !otherSection.contains(e.target)) {
                    dropdown.classList.add('d-none');
                }
            });
        }
    }

    document.querySelectorAll(".role-btn").forEach((btn) => {
      btn.addEventListener("click", () => {
        const role = btn.dataset.role;
        const splash = document.getElementById("role-selection-splash");
        const segmented = document.getElementById("top-segmented-control");

        if (splash && segmented) {
          splash.style.opacity = "0";
          setTimeout(() => {
            splash.style.display = "none";
            segmented.style.display = "flex";
            const map = {
              client: "type-customer",
              company: "type-company",
            };
            const rb = document.getElementById(map[role]);
            if (rb) rb.checked = true;
            this.setRole(role);
            if (window.history && window.history.replaceState) {
              const url = new URL(window.location.href);
              url.searchParams.set("type", role);
              window.history.replaceState({}, document.title, url.toString());
            }
          }, 300);
        } else {
          this.setRole(role);
        }
      });
    });
    
    const backBtn = document.getElementById("btn-back-to-roles");
    if (backBtn) {
        backBtn.addEventListener("click", () => {
            const splash = document.getElementById("role-selection-splash");
            const segmented = document.getElementById("top-segmented-control");
            
            if (splash && segmented) {
                segmented.style.display = "none";
                splash.style.display = "block";
                document.querySelectorAll('.view-content').forEach(el => el.classList.remove('active'));
                setTimeout(() => {
                    splash.style.opacity = "1";
                }, 50);
                if (window.history && window.history.replaceState) {
                  const url = new URL(window.location.href);
                  url.searchParams.delete("type");
                  url.searchParams.delete("role");
                  url.searchParams.delete("account_type");
                  window.history.replaceState({}, document.title, url.toString());
                }
            }
        });
    }

    document.querySelectorAll('input[name="account_type"]').forEach((radio) => {
      radio.addEventListener("change", (e) => {
        if (e.target.checked) {
            const val = e.target.value === "client" ? "client" : "company";
            this.setRole(val);
            if (window.history && window.history.replaceState) {
              const url = new URL(window.location.href);
              url.searchParams.set("type", val);
              window.history.replaceState({}, document.title, url.toString());
            }
        }
      });
    });

    document.body.addEventListener("click", (e) => {
      const target = e.target;

      if (target.closest(".c-next")) {
        const nextStep = parseInt(target.closest(".c-next").dataset.next);
        if (this.validateStep(this.state.currentStep)) this.goToStep(nextStep);
      } else if (target.closest(".c-prev")) {
        const prevStep = parseInt(target.closest(".c-prev").dataset.prev);
        this.goToStep(prevStep);
      } else if (target.closest(".btn-finish-reg")) {
        if (
          this.state.role === "company" &&
          !this.validateStep(this.state.currentStep)
        ) return;
        
        this.submitRegistration(
          target.closest(".btn-finish-reg").dataset.type,
          target.closest(".btn-finish-reg"),
        );
      }
    });

    document.querySelectorAll('input[name="billing_plan"]').forEach((radio) => {
      radio.addEventListener("change", (e) => {
        const choiceDiv = document.getElementById("free-tier-verification-choice");
        if (choiceDiv) {
          if (e.target.value === "free") {
            choiceDiv.style.display = "block";
            const vmEmail = document.getElementById("vm_email");
            if (vmEmail) vmEmail.checked = true;
          } else {
            choiceDiv.style.display = "none";
            const vmCard = document.getElementById("vm_card");
            if (vmCard) vmCard.checked = true;
          }
        }
      });
    });

    document
      .querySelectorAll('.form-control, input[type="password"], input[type="email"], input[type="tel"]')
      .forEach((input) => {
        // Save original default text on form-text
        const container = input.closest('div[class*="col-"]') || input.closest('div.position-relative') || input.parentElement;
        const feedback = container.querySelector(".form-text");
        if (feedback) {
            feedback.setAttribute('data-default-text', feedback.innerHTML);
        }
      
        input.addEventListener("input", () => {
          input.dataset.asyncInvalid = "false";
          this.validateField(input);
        });
        input.addEventListener("blur", () => this.validateField(input));
      });

    document.querySelectorAll('input[type="email"]').forEach((input) => {
      input.addEventListener(
        "input",
        this.debounce(async (e) => {
          const target = e.target;
          if (target.value && this.validationRules.email.test(target.value)) {
            this.showFeedback(target, null, "Kontrolujem...");
            try {
              const res = await fetch("/api/auth/check-email?email=" + encodeURIComponent(target.value.trim()), {
                  headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" }
              });
              const data = await res.json();
              target.dataset.asyncInvalid = data.success && data.data?.available ? "false" : "true";
              target.dataset.asyncError = data.error || "Email sa už používa";
              this.validateField(target);
            } catch (err) {}
          }
        }, 400),
      );
    });

    // Product Intent Checkboxes & Subdomain Requirement Toggle
    const intentCheckboxes = [
      document.getElementById("intent_catalog"),
      document.getElementById("intent_booking"),
      document.getElementById("intent_website")
    ].filter(Boolean);

    const updateSubdomainRequirement = () => {
      const webIntent = document.getElementById("intent_website");
      const domainEl = document.getElementById("company_domain");
      const starEl = document.getElementById("subdomain_required_star");
      const helpEl = document.getElementById("subdomain_help");

      if (!domainEl) return;

      const isWebsiteChecked = webIntent ? webIntent.checked : true;
      if (isWebsiteChecked) {
        domainEl.setAttribute("required", "required");
        if (starEl) {
          starEl.className = "text-danger subdomain-required-indicator";
          starEl.textContent = "*";
        }
        const reqText = '<i class="fas fa-info-circle me-1"></i>Odkaz pre vašu vlastnú webstránku a rezervácie.';
        if (helpEl) {
          helpEl.innerHTML = reqText;
          helpEl.setAttribute("data-default-text", reqText);
        }
      } else {
        domainEl.removeAttribute("required");
        domainEl.dataset.asyncInvalid = "false";
        domainEl.classList.remove("is-invalid");
        if (starEl) {
          starEl.className = "text-muted fw-normal small ms-1";
          starEl.textContent = "(Voliteľné)";
        }
        const optText = '<i class="fas fa-info-circle me-1"></i>Ak nevyplníte, odkaz sa vygeneruje automaticky z názvu firmy pre profil a rezervácie.';
        if (helpEl) {
          helpEl.innerHTML = optText;
          helpEl.setAttribute("data-default-text", optText);
        }
        if (!domainEl.value.trim()) {
          this.showFeedback(domainEl, true, "");
        }
      }
    };

    intentCheckboxes.forEach((cb) => {
      cb.addEventListener("change", (e) => {
        const anyChecked = intentCheckboxes.some((c) => c.checked);
        if (!anyChecked) {
          e.target.checked = true;
          Swal.fire({
            icon: "warning",
            title: "Upozornenie",
            text: "Musí zostať aktivovaný aspoň jeden produkt.",
          });
          return;
        }

        if (cb.id === "intent_website") {
          updateSubdomainRequirement();
        }
      });
    });

    updateSubdomainRequirement();

    const domainInput = document.getElementById("company_domain");
    if (domainInput) {
      domainInput.addEventListener("input", function() {
          const start = this.selectionStart;
          const end = this.selectionEnd;
          this.value = this.value.toLowerCase();
          this.setSelectionRange(start, end);
      });
      domainInput.addEventListener(
        "input",
        this.debounce(async (e) => {
          const target = e.target;
          const val = target.value.trim();
          if (!val) {
            target.dataset.asyncInvalid = "false";
            target.classList.remove("is-invalid");
            if (!target.hasAttribute("required")) {
              this.showFeedback(target, true, "");
            }
            return;
          }
          if (this.validateField(target)) {
            this.showFeedback(target, null, "Kontrolujem...");
            try {
              const res = await fetch("/api/company/check-subdomain?domain=" + encodeURIComponent(val), {
                  headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" }
              });
              const data = await res.json();
              target.dataset.asyncInvalid = data.success && data.data?.available ? "false" : "true";
              target.dataset.asyncError = data.error || "Obsadené";
              this.validateField(target);
            } catch (err) {
              console.warn("Subdomain check failed:", err);
              this.showFeedback(target, true, "Dostupné");
            }
          }
        }, 400),
      );
    }

    this.applyUrlQueryParams();

    // Password strength meter
    ["cust-pass", "company_password"].forEach((passId) => {
        const passInput = document.getElementById(passId);
        if (passInput) {
            passInput.addEventListener("input", function () {
                const confirmId = passId === "cust-pass" ? "cust-pass-confirm" : "company_password_confirm";
                const confirmInput = document.getElementById(confirmId);
                if (confirmInput && confirmInput.value) {
                    RegistrationWizard.instance?.validateField(confirmInput);
                }
                const val = this.value;
                const container = this.closest('div[class*="col-"]') || this.closest('div.position-relative') || this.parentElement;
                const meter = container.querySelector(".password-strength-meter");
                const bar = container.querySelector(".password-strength-bar");
                const text = container.querySelector(".password-strength-text");
                
                if (!val) {
                    if (meter) meter.style.display = "none";
                    if (text) text.style.display = "none";
                    return;
                }
                
                if (meter) meter.style.display = "block";
                if (text) text.style.display = "block";
                
                let strength = 0;
                if (val.length >= 8) strength++;
                if (/[A-Za-z]/.test(val) && /[0-9]/.test(val)) strength++;
                if (/[A-Z]/.test(val) && /[^A-Za-z0-9]/.test(val)) strength++;
                if (val.length >= 10) strength++;

                let color = "#ef4444";
                let width = "25%";
                let lbl = "Slabé";

                if (strength === 2) {
                    color = "#eab308";
                    width = "50%";
                    lbl = "Dobré";
                } else if (strength === 3) {
                    color = "#3b82f6";
                    width = "75%";
                    lbl = "Silné";
                } else if (strength >= 4) {
                    color = "#22c55e";
                    width = "100%";
                    lbl = "Veľmi silné";
                }

                if (bar) {
                    bar.style.width = width;
                    bar.style.backgroundColor = color;
                }
                if (text) {
                    text.textContent = lbl;
                    text.style.color = color;
                }
            });
        }
    });
  }

  applyUrlQueryParams() {
    const params = new URLSearchParams(window.location.search);
    const gSetup = window.LAVDIN?.google_setup;

    if (!params.toString() && !gSetup) {
      return;
    }

    // 1. Role / Type / Account Type
    const roleParam = (params.get("type") || params.get("role") || params.get("account_type") || "").toLowerCase().trim();
    const isCompany = ["company", "firm", "firma", "business", "podnikatel", "provider", "admin"].includes(roleParam)
      || params.has("subdomain") || params.has("domain") || params.has("plan") || params.has("billing_plan")
      || params.has("product") || params.has("products") || params.has("module")
      || params.get("google") === "1" || Boolean(gSetup && (gSetup.role === "company" || gSetup.role === "company_admin" || gSetup.email));

    const isClient = ["client", "customer", "user", "zakaznik", "pouzivatel", "používateľ"].includes(roleParam);

    const splash = document.getElementById("role-selection-splash");
    const segmented = document.getElementById("top-segmented-control");

    if (isCompany) {
      if (splash) splash.style.display = "none";
      if (segmented) segmented.style.display = "flex";
      const rb = document.getElementById("type-company");
      if (rb) rb.checked = true;
      this.setRole("company");
    } else if (isClient) {
      if (splash) splash.style.display = "none";
      if (segmented) segmented.style.display = "flex";
      const rb = document.getElementById("type-customer");
      if (rb) rb.checked = true;
      this.setRole("client");
    }

    // 2. Product Intents (Modules)
    const productParam = (params.get("product") || params.get("products") || params.get("module") || params.get("intent") || "").toLowerCase().trim();
    if (productParam && productParam !== "all") {
      const prods = productParam.split(",").map(p => p.trim());
      const catCheck = document.getElementById("intent_catalog");
      const bookCheck = document.getElementById("intent_booking");
      const webCheck = document.getElementById("intent_website");

      if (catCheck && bookCheck && webCheck) {
        catCheck.checked = prods.includes("catalog") || prods.includes("katalog") || prods.includes("profile");
        bookCheck.checked = prods.includes("booking") || prods.includes("rezervacie") || prods.includes("rezervacia");
        webCheck.checked = prods.includes("website") || prods.includes("web") || prods.includes("subdomain");

        // Guarantee at least one product is checked
        if (!catCheck.checked && !bookCheck.checked && !webCheck.checked) {
          catCheck.checked = true;
          bookCheck.checked = true;
          webCheck.checked = true;
        }

        // Trigger requirement update (e.g. subdomain required or optional)
        catCheck.dispatchEvent(new Event("change"));
        bookCheck.dispatchEvent(new Event("change"));
        webCheck.dispatchEvent(new Event("change"));
      }
    }

    // 3. Subdomain / Domain
    const domainInput = document.getElementById("company_domain");
    const subdomain = (params.get("subdomain") || params.get("domain") || "").toLowerCase().trim();
    if (subdomain && domainInput) {
      domainInput.value = subdomain;
      domainInput.dispatchEvent(new Event("input"));
    }

    // 4. Company Name / Name
    const nameVal = params.get("name") || params.get("company_name") || params.get("company") || params.get("business_name");
    const nameInput = document.getElementById("company_name");
    if (nameVal && nameInput) {
      nameInput.value = nameVal.trim();
      nameInput.dispatchEvent(new Event("input"));
    }

    // 5. Email
    const emailVal = params.get("email") || (gSetup ? gSetup.email : null);
    if (emailVal) {
      const compEmail = document.getElementById("company_email");
      const custEmail = document.getElementById("cust-email");
      if (compEmail) {
        compEmail.value = emailVal.trim();
        compEmail.dispatchEvent(new Event("input"));
      }
      if (custEmail) {
        custEmail.value = emailVal.trim();
        custEmail.dispatchEvent(new Event("input"));
      }
    }

    // 6. First & Last Names
    const fnameVal = params.get("firstname") || params.get("first_name") || params.get("fname") || (gSetup ? gSetup.firstname : null);
    const lnameVal = params.get("lastname") || params.get("last_name") || params.get("lname") || (gSetup ? gSetup.lastname : null);

    if (fnameVal) {
      const compFname = document.getElementById("contact_firstname");
      const custFname = document.getElementById("cust-fname");
      if (compFname) compFname.value = fnameVal.trim();
      if (custFname) custFname.value = fnameVal.trim();
    }
    if (lnameVal) {
      const compLname = document.getElementById("contact_lastname");
      const custLname = document.getElementById("cust-lname");
      if (compLname) compLname.value = lnameVal.trim();
      if (custLname) custLname.value = lnameVal.trim();
    }

    // 7. Phone
    const phoneVal = params.get("phone") || params.get("tel") || params.get("telephone");
    if (phoneVal) {
      const compPhone = document.getElementById("contact_phone");
      const custPhone = document.getElementById("cust-phone");
      if (compPhone) {
        compPhone.value = phoneVal.trim();
        compPhone.dispatchEvent(new Event("input"));
      }
      if (custPhone) {
        custPhone.value = phoneVal.trim();
        custPhone.dispatchEvent(new Event("input"));
      }
    }

    // 8. Address: Street, City, Zip
    const streetVal = params.get("street") || params.get("address");
    const cityVal = params.get("city");
    const zipVal = params.get("zip") || params.get("psc");
    const streetInput = document.getElementById("contact_street");
    const cityInput = document.getElementById("contact_city");
    const zipInput = document.getElementById("contact_zip");

    if (streetVal && streetInput) streetInput.value = streetVal.trim();
    if (cityVal && cityInput) cityInput.value = cityVal.trim();
    if (zipVal && zipInput) {
      zipInput.value = zipVal.trim();
      zipInput.dispatchEvent(new Event("input"));
    }

    // 9. Plan / Billing Plan
    const planVal = (params.get("plan") || params.get("billing_plan") || params.get("tier") || "").toLowerCase().trim();
    if (planVal) {
      const planRadio = document.querySelector(`input[name="billing_plan"][value="${planVal}"]`);
      if (planRadio) {
        planRadio.checked = true;
        planRadio.dispatchEvent(new Event("change"));
      }
    }

    // 10. Marketing Source / Source / UTM Source
    const sourceVal = (params.get("source") || params.get("marketing_source") || params.get("utm_source") || "").toLowerCase().trim();
    const sourceSelect = document.getElementById("marketing_source");
    if (sourceVal && sourceSelect) {
      let matched = "";
      if (sourceVal.includes("google")) matched = "google";
      else if (sourceVal.includes("face") || sourceVal.includes("fb") || sourceVal.includes("insta")) matched = "facebook";
      else if (sourceVal.includes("tik")) matched = "tiktok";
      else if (sourceVal.includes("recom") || sourceVal.includes("znami") || sourceVal.includes("koleg")) matched = "recommendation";
      else matched = "other";

      if (matched) {
        sourceSelect.value = matched;
      }
    }

    // 11. Category & Subcategory
    const catVal = params.get("category");
    if (catVal) {
      const indInput = document.querySelector(`input[name="industry_opt"][value="${catVal}"]`)
        || Array.from(document.querySelectorAll('input[name="industry_opt"]')).find(r => {
          const lbl = r.nextElementSibling?.textContent?.toLowerCase() || "";
          return lbl.includes(catVal.toLowerCase());
        });
      if (indInput) {
        indInput.checked = true;
        indInput.dispatchEvent(new Event("change"));

        const subcatVal = params.get("subcategory");
        if (subcatVal) {
          setTimeout(() => {
            const subInput = Array.from(document.querySelectorAll('input[name="sub_cat"]')).find(r => {
              return (r.value || "").toLowerCase() === subcatVal.toLowerCase();
            });
            if (subInput) {
              subInput.checked = true;
              subInput.dispatchEvent(new Event("change"));
            } else {
              const otherInp = document.getElementById("otherInput");
              if (otherInp) {
                otherInp.value = subcatVal;
                this.state.data.subcategory = subcatVal;
              }
            }
          }, 60);
        }
      }
    }

    // 12. Wizard Step
    const stepVal = parseInt(params.get("step") || "1", 10);
    if (stepVal >= 2 && stepVal <= 3 && isCompany) {
      setTimeout(() => this.goToStep(stepVal), 100);
    }
  }

  init() {
    this.initEvents();
  }
}

let RegistrationWizard = null;
if (typeof RegistrationWizard === "undefined" || RegistrationWizard === null) {
  RegistrationWizard = {
    instance: null,
    init: () => {
      if (!RegistrationWizard.instance) {
        RegistrationWizard.instance = new RegistrationWizardManager();
      }
    }
  };
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", RegistrationWizard.init);
} else {
  RegistrationWizard.init();
}
