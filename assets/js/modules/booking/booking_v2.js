class LavdinBookingFlow {
  constructor(bookingDataEl) {
    this.bookingDataEl = bookingDataEl;
    this.bookingDataEl.dataset.initialized = "true";

    this.state = {
      companyId: this.bookingDataEl.dataset.companyId || null,
      companyName: this.bookingDataEl.dataset.companyName || "",
      apiBase: this.bookingDataEl.dataset.apiBase || "/api",
      csrf: this.bookingDataEl.dataset.csrf || "",
      maxAdvance: parseInt(this.bookingDataEl.dataset.maxAdvance, 10) || 60,
      currentStep: 2,
      serviceId: this.bookingDataEl.dataset.serviceId || null,
      serviceName: "",
      servicePrice: 0,
      // UPDATE 2 [BOOK-MULTI-001]: retain duration so bulk selections can be rejected before submit as UX protection.
      serviceDuration: 0,
      employeeId: null,
      employeeName: "",
      date: this.bookingDataEl.dataset.date || null,
      time: null,
      addons: [], // array of objects {id, price, name}
      discountAmount: 0,
      discountType: "",
      discountValue: 0,
      couponCode: "",
      userPackageId: null,
      totalPrice: 0,
      times: [], // Array for multi-reservations
      calendarInstance: null,
      noEmployeesAvailable: false,
    };

    if (!this.state.apiBase) return;

    this.isNavigating = false;

    this.cacheElements();
    this.populateUserInfo();
    this.bindGlobalEvents();
    this.checkDraft();
    this.updateStepperUI();
    this.updateSummary();
    this.fetchServices();
  }

  populateUserInfo() {
    if (window.LAVDIN && window.LAVDIN.userInfo) {
      if (this.elements.guestEmail && !this.elements.guestEmail.value) {
        this.elements.guestEmail.value = window.LAVDIN.userInfo.email || "";
      }
      if (this.elements.phoneInput && !this.elements.phoneInput.value) {
        this.elements.phoneInput.value = window.LAVDIN.userInfo.phone || "";
      }
    }
  }

  cacheElements() {
    this.elements = {
      bWrapper: document.getElementById("bWrapper"),
      alerts: document.getElementById("bookingAlerts"),
      progressBar: document.getElementById("progressBar"),
      step2: document.getElementById("step2"),
      step3: document.getElementById("step3"),
      step4: document.getElementById("step4"),
      stepSuccess: document.getElementById("stepSuccess"),
      track2: document.getElementById("tracker-step-2"),
      track3: document.getElementById("tracker-step-3"),
      track4: document.getElementById("tracker-step-4"),
      btnFastRebook: document.getElementById("btnFastRebook"),
      serviceSearch: document.getElementById("serviceSearch"),
      serviceGrid: document.getElementById("serviceGrid"),
      addonsContainer: document.getElementById("addonsContainer"),
      addonsGrid: document.getElementById("addonsGrid"),
      btnNext2: document.getElementById("btnNext2"),
      employeeGrid: document.getElementById("employeeGrid"),
      btnNext3: document.getElementById("btnNext3"),
      smartCalendar: document.getElementById("smartCalendar"),
      slotsContainer: document.getElementById("slotsContainer"),
      bulkBookingToggle: document.getElementById("bulkBookingToggle"),
      guestName: document.getElementById("guestName"),
      guestSurname: document.getElementById("guestSurname"),
      guestEmail: document.getElementById("guestEmail"),
      phoneInput: document.getElementById("phoneInput"),
      guestNote: document.getElementById("guestNote"),
      couponCode: document.getElementById("couponCode"),
      btnApplyCoupon: document.getElementById("btnApplyCoupon"),
      couponFeedback: document.getElementById("couponFeedback"),
      // UPDATE 2 [BOOK-GIFT-001]: cache the actual gift-card input; applyGiftCard reads this element.
      giftCardCode: document.getElementById("giftCardCode"),
      btnApplyGiftCard: document.getElementById("btnApplyGiftCard"),
      giftCardFeedback: document.getElementById("giftCardFeedback"),
      loyaltyPointsToUse: document.getElementById("loyaltyPointsToUse"),
      btnApplyLoyalty: document.getElementById("btnApplyLoyalty"),
      loyaltyFeedback: document.getElementById("loyaltyFeedback"),
      userPackageSelect: document.getElementById("userPackageSelect"),
      packageSelectionContainer: document.getElementById(
        "packageSelectionContainer",
      ),
      // UPDATE 1: no standalone reservation-terms checkbox in v16 stage 1; legal notice is displayed before final CTA.
      hpWebsite: document.getElementById("hpWebsite"),
      btnSubmit: document.getElementById("btnSubmit"),
      sumCompany: document.getElementById("sum-company"),
      sumService: document.getElementById("sum-service"),
      sumAddons: document.getElementById("sum-addons"),
      sumEmployee: document.getElementById("sum-employee"),
      sumDatetime: document.getElementById("sum-datetime"),
      sumTotal: document.getElementById("sum-total"),
      sumDiscountRow: document.getElementById("sum-discount-row"),
      sumDiscount: document.getElementById("sum-discount"),
      successCardService: document.getElementById("sc-service"),
      successCardCompany: document.getElementById("sc-company"),
      successCardEmployee: document.getElementById("sc-employee"),
      successCardDatetime: document.getElementById("sc-datetime"),
      successCardTotal: document.getElementById("sc-total"),
    };
  }

  escapeHTML(str) {
    if (str === null || str === undefined) return "";
    return String(str).replace(
      /[&<>'"]/g,
      (tag) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          "'": "&#39;",
          '"': "&quot;",
        })[tag] || tag,
    );
  }

  formatPrice(price) {
    return Number(price).toFixed(2) + " €";
  }

  showAlert(msg, type = "danger") {
    if (!this.elements.alerts) return;
    this.elements.alerts.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${msg}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>`;
    this.elements.alerts.scrollIntoView({ behavior: "smooth", block: "end" });
  }

  smoothScrollTo(endY, duration = 500) {
    const startY = window.scrollY || window.pageYOffset;
    const distanceY = endY - startY;
    let startTime = null;

    const easeInOutCubic = (t, b, c, d) => {
      t /= d / 2;
      if (t < 1) return (c / 2) * t * t * t + b;
      t -= 2;
      return (c / 2) * (t * t * t + 2) + b;
    };

    const animation = (currentTime) => {
      if (startTime === null) startTime = currentTime;
      const timeElapsed = currentTime - startTime;
      const run = easeInOutCubic(timeElapsed, startY, distanceY, duration);
      window.scrollTo(0, run);
      if (timeElapsed < duration) {
        requestAnimationFrame(animation);
      } else {
        window.scrollTo(0, endY);
      }
    };
    requestAnimationFrame(animation);
  }

  smoothScrollToEl(el, offset = 50, duration = 500) {
    if (!el) return;
    const rect = el.getBoundingClientRect();
    const endY = rect.top + window.pageYOffset - offset;
    this.smoothScrollTo(endY, duration);
  }

  async updateStepperUI() {
    const navToken = Symbol();
    this.currentNavToken = navToken;

    if (this.isNavigating) return;
    this.isNavigating = true;

    const steps = [
      this.elements.step2,
      this.elements.step3,
      this.elements.step4,
      this.elements.stepSuccess,
    ];

    let targetStepEl =
      this.state.currentStep === 2
        ? this.elements.step2
        : this.state.currentStep === 3
          ? this.elements.step3
          : this.state.currentStep === 4
            ? this.elements.step4
            : this.elements.stepSuccess;

    // Find currently visible step based on inline style
    const currentActive = steps.find(
      (el) => el && el.style.display === "block",
    );

    if (this.state.currentStep === 2) {
      if (this.elements.progressBar)
        this.elements.progressBar.style.width = "0%";
      if (this.elements.track2) {
        this.elements.track2.classList.add("active");
        this.elements.track2.classList.remove("completed");
      }
      if (this.elements.track3) {
        this.elements.track3.classList.remove("active", "completed");
      }
      if (this.elements.track4) {
        this.elements.track4.classList.remove("active", "completed");
      }
    } else if (this.state.currentStep === 3) {
      if (this.elements.progressBar)
        this.elements.progressBar.style.width = "calc(50% - 38px)";
      if (this.elements.track2) {
        this.elements.track2.classList.add("completed");
        this.elements.track2.classList.remove("active");
      }
      if (this.elements.track3) {
        this.elements.track3.classList.add("active");
        this.elements.track3.classList.remove("completed");
      }
      if (this.elements.track4) {
        this.elements.track4.classList.remove("active", "completed");
      }
      this.fetchEmployees();
    } else if (this.state.currentStep === 4) {
      if (this.elements.progressBar)
        this.elements.progressBar.style.width = "calc(100% - 76px)";
      if (this.elements.track2) {
        this.elements.track2.classList.add("completed");
        this.elements.track2.classList.remove("active");
      }
      if (this.elements.track3) {
        this.elements.track3.classList.add("completed");
        this.elements.track3.classList.remove("active");
      }
      if (this.elements.track4) {
        this.elements.track4.classList.add("active");
        this.elements.track4.classList.remove("completed");
      }
      this.initCalendar();
    } else if (this.state.currentStep === 5) {
      if (this.elements.progressBar)
        this.elements.progressBar.style.width = "calc(100% - 76px)";
      if (this.elements.track2) {
        this.elements.track2.classList.add("completed");
        this.elements.track2.classList.remove("active");
      }
      if (this.elements.track3) {
        this.elements.track3.classList.add("completed");
        this.elements.track3.classList.remove("active");
      }
      if (this.elements.track4) {
        this.elements.track4.classList.add("completed");
        this.elements.track4.classList.remove("active");
      }
    }

    const mobStep = document.getElementById("mob-step");
    if (mobStep && this.state.currentStep <= 4) {
      mobStep.textContent = `Krok ${this.state.currentStep - 1} z 3`;
    }

    if (currentActive && currentActive !== targetStepEl) {
      currentActive.style.animation = "none";
      currentActive.offsetHeight;
      currentActive.style.animation = "fade-out-down 0.25s ease-in forwards";
      await new Promise((resolve) => setTimeout(resolve, 250));
      currentActive.style.display = "none";
    }

    // Re-evaluate target in case state changed during await (e.g. fetchEmployees auto-skip)
    targetStepEl =
      this.state.currentStep === 2
        ? this.elements.step2
        : this.state.currentStep === 3
          ? this.elements.step3
          : this.state.currentStep === 4
            ? this.elements.step4
            : this.elements.stepSuccess;

    // Force all non-target steps to be hidden
    steps.forEach((el) => {
      if (el && el !== targetStepEl) el.style.display = "none";
    });

    if (targetStepEl) {
      targetStepEl.style.display = "block";
      targetStepEl.style.animation = "none";
      targetStepEl.offsetHeight;
      targetStepEl.style.animation = "";
      if (this.elements.bWrapper) {
        this.smoothScrollToEl(this.elements.bWrapper, 50, 600);
      }
    }

    this.isNavigating = false;
  }

  applyLoyalty() {
    if (this.elements.loyaltyPointsToUse && this.elements.loyaltyFeedback) {
      const points = parseInt(this.elements.loyaltyPointsToUse.value, 10);
      if (!points || isNaN(points) || points <= 0) {
        this.elements.loyaltyFeedback.className =
          "small mt-2 fw-bold text-danger";
        this.elements.loyaltyFeedback.textContent =
          "Zadajte platný počet bodov.";
        this.elements.loyaltyFeedback.classList.remove("d-none");
        return;
      }
      const loyaltyDataAttr = document
        .getElementById("bWrapper")
        .getAttribute("data-loyalty");
      if (loyaltyDataAttr) {
        try {
          const lData = JSON.parse(loyaltyDataAttr);
          if (points < lData.min_points) {
            this.elements.loyaltyFeedback.className =
              "small mt-2 fw-bold text-danger";
            this.elements.loyaltyFeedback.textContent = `Minimálny počet na uplatnenie je ${lData.min_points} bodov.`;
            this.elements.loyaltyFeedback.classList.remove("d-none");
            return;
          }
          if (points > lData.balance) {
            this.elements.loyaltyFeedback.className =
              "small mt-2 fw-bold text-danger";
            this.elements.loyaltyFeedback.textContent = `Nemáte dostatok bodov. Maximum je ${lData.balance}.`;
            this.elements.loyaltyFeedback.classList.remove("d-none");
            return;
          }

          this.elements.loyaltyFeedback.className =
            "small mt-2 fw-bold text-success";
          this.elements.loyaltyFeedback.textContent =
            "Body budú uplatnené pri rekapitulácii.";
          this.elements.loyaltyFeedback.classList.remove("d-none");
          this.updateSummary();
        } catch (e) {}
      }
    }
  }

  updateSummary() {
    if (typeof this.validateForm === "function") this.validateForm();
    if (this.elements.sumCompany)
      this.elements.sumCompany.textContent =
        this.state.companyName || "Nevybrané";
    if (this.elements.sumService)
      this.elements.sumService.textContent =
        this.state.serviceName || "Nevybrané";

    if (this.state.addons.length > 0) {
      const addonsText = this.state.addons
        .map((a) => `+ ${a.name}`)
        .join("<br>");
      if (this.elements.sumAddons) {
        this.elements.sumAddons.innerHTML = addonsText;
        this.elements.sumAddons.classList.remove("d-none");
      }
    } else {
      if (this.elements.sumAddons)
        this.elements.sumAddons.classList.add("d-none");
    }

    if (this.elements.sumEmployee)
      this.elements.sumEmployee.textContent =
        this.state.employeeName || "Nevybrané";

    if (this.elements.sumDatetime) {
      if (this.state.times.length > 0) {
        let dateTimeHtml = this.state.times
          .map((t) => {
            const parts = t.split(" ");
            const dParts = parts[0].split("-");
            return `<strong>${dParts[2]}.${dParts[1]}.${dParts[0]}</strong> o <strong>${parts[1]}</strong>`;
          })
          .join("<br>");
        this.elements.sumDatetime.innerHTML = dateTimeHtml;
      } else if (this.state.date) {
        const parts = this.state.date.split("-");
        this.elements.sumDatetime.textContent = `${parts[2]}.${parts[1]}.${parts[0]}`;
      } else {
        this.elements.sumDatetime.textContent = "Nevybrané";
      }
    }

    this.calculateTotal();
  }

  calculateTotal() {
    let base = Number(this.state.servicePrice) || 0;

    if (this.state.userPackageId) {
      base = 0;
    }

    let addonsTotal = this.state.addons.reduce(
      (sum, addon) => sum + Number(addon.price),
      0,
    );
    let subtotalPerSlot = base + addonsTotal;
    let multiplier = this.state.times.length > 0 ? this.state.times.length : 1;
    let subtotal = subtotalPerSlot * multiplier;

    if (this.state.discountType === "percent") {
      this.state.discountAmount = subtotal * (this.state.discountValue / 100);
    } else if (this.state.discountType === "fixed") {
      this.state.discountAmount = this.state.discountValue;
    }

    if (this.state.discountAmount > subtotal)
      this.state.discountAmount = subtotal;

    let finalPrice = Math.max(0, subtotal - this.state.discountAmount);
    let giftCardAmount = 0;

    if (this.state.giftCardBalance > 0) {
      giftCardAmount = Math.min(this.state.giftCardBalance, finalPrice);
      finalPrice = Math.max(0, finalPrice - giftCardAmount);
    }

    let loyaltyAmount = 0;
    if (
      this.elements.loyaltyPointsToUse &&
      this.elements.loyaltyPointsToUse.value
    ) {
      const points = parseInt(this.elements.loyaltyPointsToUse.value, 10);
      if (points > 0) {
        const loyaltyDataAttr = document
          .getElementById("bWrapper")
          .getAttribute("data-loyalty");
        if (loyaltyDataAttr) {
          try {
            const lData = JSON.parse(loyaltyDataAttr);
            if (points >= lData.min_points && points <= lData.balance) {
              loyaltyAmount = points * lData.discount_per_point;
              if (loyaltyAmount > finalPrice) loyaltyAmount = finalPrice;
              finalPrice = Math.max(0, finalPrice - loyaltyAmount);
            }
          } catch (e) {}
        }
      }
    }

    this.state.totalPrice = finalPrice;

    if (this.state.discountAmount > 0) {
      if (this.elements.sumDiscountRow)
        this.elements.sumDiscountRow.classList.remove("d-none");
      if (this.elements.sumDiscount)
        this.elements.sumDiscount.textContent = `-${this.formatPrice(this.state.discountAmount)}`;
    } else {
      if (this.elements.sumDiscountRow)
        this.elements.sumDiscountRow.classList.add("d-none");
    }

    if (giftCardAmount > 0) {
      let giftCardRow = document.getElementById("sumGiftCardRow");
      if (!giftCardRow) {
        giftCardRow = document.createElement("div");
        giftCardRow.id = "sumGiftCardRow";
        giftCardRow.className =
          "d-flex justify-content-between mb-2 pb-2 border-bottom";
        giftCardRow.innerHTML = `<div class="text-muted">Darčeková poukážka</div><div class="fw-bold text-success" id="sumGiftCardAmount"></div>`;
        if (this.elements.sumTotal && this.elements.sumTotal.parentNode) {
          this.elements.sumTotal.parentNode.parentNode.insertBefore(
            giftCardRow,
            this.elements.sumTotal.parentNode,
          );
        }
      }
      giftCardRow.classList.remove("d-none");
      document.getElementById("sumGiftCardAmount").textContent =
        `-${this.formatPrice(giftCardAmount)}`;
    } else {
      let giftCardRow = document.getElementById("sumGiftCardRow");
      if (giftCardRow) giftCardRow.classList.add("d-none");
    }

    if (loyaltyAmount > 0) {
      let loyaltyRow = document.getElementById("sumLoyaltyRow");
      if (!loyaltyRow) {
        loyaltyRow = document.createElement("div");
        loyaltyRow.id = "sumLoyaltyRow";
        loyaltyRow.className =
          "d-flex justify-content-between mb-2 pb-2 border-bottom";
        loyaltyRow.innerHTML = `<div class="text-muted">Vernostné body</div><div class="fw-bold text-success" id="sumLoyaltyAmount"></div>`;
        if (this.elements.sumTotal && this.elements.sumTotal.parentNode) {
          this.elements.sumTotal.parentNode.parentNode.insertBefore(
            loyaltyRow,
            this.elements.sumTotal.parentNode,
          );
        }
      }
      loyaltyRow.classList.remove("d-none");
      document.getElementById("sumLoyaltyAmount").textContent =
        `-${this.formatPrice(loyaltyAmount)}`;
    } else {
      let loyaltyRow = document.getElementById("sumLoyaltyRow");
      if (loyaltyRow) loyaltyRow.classList.add("d-none");
    }

    if (this.elements.sumTotal)
      this.elements.sumTotal.textContent = this.formatPrice(finalPrice);

    const mobPrice = document.getElementById("mob-price");
    if (mobPrice) mobPrice.textContent = this.formatPrice(finalPrice);
    const mobSumTotal = document.getElementById("mob-sum-total");
    if (mobSumTotal) mobSumTotal.textContent = this.formatPrice(finalPrice);

    this.saveDraft();
  }

  saveDraft() {
    if (!this.state.companyId) return;
    if (this.state.currentStep === 5) {
      localStorage.removeItem(`lavdin_draft_${this.state.companyId}`);
      return;
    }
    const draft = Object.assign({}, this.state);
    delete draft.calendarInstance;
    localStorage.setItem(
      `lavdin_draft_${this.state.companyId}`,
      JSON.stringify(draft),
    );
  }

  checkDraft() {
    const draftJson = localStorage.getItem(
      `lavdin_draft_${this.state.companyId}`,
    );
    if (!draftJson) return;
    try {
      const draft = JSON.parse(draftJson);

      // Do not show draft toast if the interactive tutorial is running
      if (
        localStorage.getItem("lavdin_tutorial_active") === "true" ||
        document.querySelector(".tutorial-popover.active")
      ) {
        return;
      }

      if (draft.currentStep && draft.currentStep > 2 && draft.currentStep < 5) {
        const draftToast = document.getElementById("draftToast");
        if (draftToast) {
          if (draftToast.parentNode !== document.body)
            document.body.appendChild(draftToast);
          draftToast.classList.add("show");

          const btnDismiss = document.getElementById("draftDismiss");
          const btnRestore = document.getElementById("draftRestore");

          if (btnDismiss) {
            btnDismiss.onclick = () => {
              draftToast.classList.remove("show");
              localStorage.removeItem(`lavdin_draft_${this.state.companyId}`);
            };
          }
          if (btnRestore) {
            btnRestore.onclick = async () => {
              draftToast.classList.remove("show");
              localStorage.removeItem(`lavdin_draft_${this.state.companyId}`);

              const currentService = new URLSearchParams(
                window.location.search,
              ).get("service");
              if (
                currentService &&
                currentService !== String(draft.serviceId)
              ) {
                delete draft.serviceId;
                delete draft.serviceName;
                delete draft.servicePrice;
                delete draft.serviceDuration;
                delete draft.addons;
                delete draft.totalPrice;
              }

              Object.assign(this.state, draft);

              if (this.elements.serviceGrid && this.state.serviceId) {
                this.elements.serviceGrid
                  .querySelectorAll(".service-card")
                  .forEach((c) => {
                    if (c.dataset.id == this.state.serviceId)
                      c.classList.add("border-primary", "shadow");
                    else c.classList.remove("border-primary", "shadow");
                  });
              }

              if (this.state.serviceId) {
                await this.fetchAddons(this.state.serviceId);
                if (
                  this.elements.addonsGrid &&
                  this.state.addons &&
                  this.state.addons.length > 0
                ) {
                  this.state.addons.forEach((a) => {
                    const ac = this.elements.addonsGrid.querySelector(
                      `.addon-card[data-id="${a.id}"]`,
                    );
                    if (ac)
                      ac.classList.add(
                        "border-success",
                        "bg-success",
                        "bg-opacity-10",
                      );
                  });
                }
                await this.fetchEmployees();
                if (this.elements.employeeGrid && this.state.employeeId) {
                  const ec = this.elements.employeeGrid.querySelector(
                    `.employee-card[data-id="${this.state.employeeId}"]`,
                  );
                  if (ec) ec.classList.add("border-primary", "shadow");
                }
              }

              this.updateStepperUI();
              if (this.state.date) {
                await this.fetchSlots(this.state.date);
                if (this.state.time) {
                  const tBtn = this.elements.slotsContainer.querySelector(
                    `.slot-btn[data-time="${this.state.time}"]`,
                  );
                  if (tBtn) tBtn.classList.add("active");
                }
              }
              this.updateSummary();
            };
          }
        }
      }
    } catch (e) {}
  }

  async fetchServices() {
    if (!this.state.companyId) return;
    if (this.elements.serviceGrid) {
      this.elements.serviceGrid.innerHTML = Array.from({ length: 4 })
        .map(
          () => `
                <div class="col-12 col-md-6">
                    <div class="ent-skeleton" style="height: 100px; width: 100%; border-radius: 12px;"></div>
                </div>
            `,
        )
        .join("");
    }
    try {
      const res = await fetch(
        `${this.state.apiBase}/company/services?company_id=${this.state.companyId}`,
      );
      const data = await res.json();
      if (data.success && data.data) {
        if (data.data.length === 0) {
          if (this.elements.serviceGrid) {
            this.elements.serviceGrid.innerHTML =
              '<div class="col-12"><div class="alert alert-warning border-0 rounded-3 shadow-sm d-flex align-items-center gap-3 p-4"><i class="fas fa-exclamation-triangle fs-4 text-warning"></i><div><strong>Žiadne služby</strong><br>Tento poskytovateľ momentálne neponúka žiadne služby na rezerváciu online.</div></div></div>';
          }
        } else {
          this.renderServices(data.data);
        }
      }
    } catch (error) {
      console.error("Failed to fetch services", error);
      if (this.elements.serviceGrid) {
        this.elements.serviceGrid.innerHTML =
          '<div class="alert alert-danger">Chyba pri načítaní služieb. Skúste to prosím znova neskôr.</div>';
      }
    }
  }

  renderServices(services) {
    if (!this.elements.serviceGrid) return;
    this.elements.serviceGrid.innerHTML = "";

    services.forEach((svc) => {
      const card = document.createElement("div");
      card.className = "col-12 col-md-6";
      const safeName = this.escapeHTML(svc.name);
      const safeDesc = this.escapeHTML(svc.description);
      card.innerHTML = `
                <div role="radio" tabindex="0" aria-checked="false" class="service-card card h-100 p-3" style="cursor:pointer;" data-id="${svc.id}" data-name="${safeName}" data-price="${svc.price}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0">${safeName}</h6>
                        <span class="text-primary fw-bold">${this.formatPrice(svc.price)}</span>
                    </div>
                    <div class="small text-muted mb-2">${this.escapeHTML(svc.duration)} min</div>
                    ${safeDesc ? `<div class="small text-muted">${safeDesc}</div>` : ""}
                </div>
            `;
      this.elements.serviceGrid.appendChild(card);

      const cardEl = card.querySelector(".service-card");
      cardEl.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") {
          e.preventDefault();
          cardEl.click();
        }
      });
      cardEl.addEventListener("click", () => {
        document
          .querySelectorAll(".service-card")
          .forEach((c) => c.setAttribute("aria-checked", "false"));
        cardEl.setAttribute("aria-checked", "true");
        document
          .querySelectorAll(".service-card")
          .forEach((c) => c.classList.remove("border-primary"));
        cardEl.classList.add("border-primary");

        this.state.serviceId = svc.id;
        this.state.serviceName = svc.name;
        this.state.servicePrice = svc.price;
        // UPDATE 2 [BOOK-MULTI-001]: cache service duration for client-side overlap detection.
        this.state.serviceDuration = parseInt(svc.duration, 10) || 0;
        this.state.addons = [];
        this.state.userPackageId = null;

        // Dynamically pre-fill booking note based on selected service
        if (this.elements.guestNote) {
          const currentNote = this.elements.guestNote.value.trim();
          const isAutoOrEmpty = !currentNote ||
            this.elements.guestNote.dataset.autoPrefilled === "true" ||
            currentNote.startsWith("Dobrý deň, chcem si rezervovať termín na službu:");
          if (isAutoOrEmpty) {
            this.elements.guestNote.value = `Dobrý deň, chcem si rezervovať termín na službu: ${svc.name}.`;
            this.elements.guestNote.dataset.autoPrefilled = "true";
          }
        }

        if (
          window.LAVDIN && window.LAVDIN.userPackages &&
          this.elements.packageSelectionContainer
        ) {
          const applicablePackages = window.LAVDIN.userPackages.filter(
            (p) => p.service_id == svc.id,
          );
          if (applicablePackages.length > 0) {
            this.elements.packageSelectionContainer.classList.remove("d-none");
            let opts = '<option value="">-- Nepoužiť balíček --</option>';
            applicablePackages.forEach((p) => {
              opts += `<option value="${p.user_package_id}">Uplatniť: ${p.package_name} (Zostáva: ${p.remaining}x)</option>`;
            });
            this.elements.userPackageSelect.innerHTML = opts;
            this.elements.userPackageSelect.value = "";
          } else {
            this.elements.packageSelectionContainer.classList.add("d-none");
            this.elements.userPackageSelect.innerHTML =
              '<option value="">-- Nepoužiť balíček --</option>';
            this.elements.userPackageSelect.value = "";
          }
        }

        if (this.elements.btnNext2) this.elements.btnNext2.disabled = false;

        this.updateSummary();
        this.fetchAddons(svc.id).then(() => {
          setTimeout(() => {
            if (
              this.elements.addonsContainer &&
              !this.elements.addonsContainer.classList.contains("d-none")
            ) {
              this.smoothScrollToEl(this.elements.addonsContainer, 80, 500);
            } else if (this.elements.btnNext2) {
              this.smoothScrollToEl(this.elements.btnNext2, 100, 500);
            }
          }, 150);
        });
      });
    });

    if (this.state.serviceId) {
      const preselectedCard = this.elements.serviceGrid.querySelector(
        `.service-card[data-id="${this.state.serviceId}"]`,
      );
      if (preselectedCard) preselectedCard.click();
    }
  }

  async fetchAddons(serviceId) {
    if (!this.elements.addonsContainer || !this.elements.addonsGrid) return;
    try {
      const res = await fetch(
        `${this.state.apiBase}/company/addons?company_id=${this.state.companyId}`,
      );
      const data = await res.json();
      if (data.success && data.data && data.data.length > 0) {
        this.elements.addonsContainer.classList.remove("d-none");
        this.elements.addonsGrid.innerHTML = "";
        data.data.forEach((addon) => {
          const card = document.createElement("div");
          card.className = "col-12 col-md-6";
          const safeAddonName = this.escapeHTML(addon.name);
          card.innerHTML = `
                        <div class="addon-card card h-100 p-3" style="cursor:pointer;" data-id="${addon.id}" data-price="${addon.price}" data-name="${safeAddonName}">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold small">${safeAddonName}</span>
                                <span class="text-success small">+${this.formatPrice(addon.price)}</span>
                            </div>
                        </div>
                    `;
          this.elements.addonsGrid.appendChild(card);

          const cardEl = card.querySelector(".addon-card");
          cardEl.addEventListener("keydown", (e) => {
            if (e.key === "Enter" || e.key === " ") {
              e.preventDefault();
              cardEl.click();
            }
          });
          cardEl.addEventListener("click", () => {
            const isCurrentlySelected =
              cardEl.getAttribute("aria-checked") === "true";
            cardEl.setAttribute("aria-checked", "true");
            const isSelected = cardEl.classList.toggle("border-success");
            if (isSelected) {
              cardEl.classList.add("bg-success", "bg-opacity-10");
              this.state.addons.push({
                id: addon.id,
                price: addon.price,
                name: addon.name,
                // UPDATE 2 [BOOK-MULTI-001]: add-on duration contributes to the occupied interval.
                duration: parseInt(addon.duration, 10) || 0,
              });
            } else {
              cardEl.classList.remove("bg-success", "bg-opacity-10");
              this.state.addons = this.state.addons.filter(
                (a) => a.id != addon.id,
              );
            }
            this.updateSummary();
          });
        });
      } else {
        this.elements.addonsContainer.classList.add("d-none");
      }
    } catch (error) {
      if (this.elements.addonsContainer && this.elements.addonsGrid) {
        this.elements.addonsContainer.classList.remove("d-none");
        this.elements.addonsGrid.innerHTML =
          '<div class="alert alert-danger w-100">Chyba pri načítaní doplnkov.</div>';
      }
    }
  }

  async fetchEmployees() {
    if (!this.elements.employeeGrid) return;
    this.elements.employeeGrid.innerHTML = Array.from({ length: 4 })
      .map(
        () => `
            <div class="col-6 col-md-4 col-lg-3">
                <div class="ent-skeleton" style="height: 150px; width: 100%; border-radius: 12px;"></div>
            </div>
        `,
      )
      .join("");

    try {
      const res = await fetch(
        `${this.state.apiBase}/company/employees?company_id=${this.state.companyId}&service_id=${this.state.serviceId}`,
      );
      const data = await res.json();

      if (data.success && data.data && data.data.length > 0) {
        this.state.noEmployeesAvailable = false;
        this.elements.employeeGrid.innerHTML = "";

        const anyoneCard = document.createElement("div");
        anyoneCard.className = "col-6 col-md-4 col-lg-3";
        anyoneCard.innerHTML = `
                    <div role="radio" tabindex="0" aria-checked="false" class="employee-card card h-100 text-center p-3" style="cursor:pointer;" data-id="any" data-name="Ktokoľvek">
                        <div class="rounded-circle  d-flex align-items-center justify-content-center mx-auto mb-2" style="width:60px;height:60px;font-size:24px;">
                            <i class="fas fa-users text-muted"></i>
                        </div>
                        <h6 class="mb-0 fw-bold">Ktokoľvek</h6>
                        <small class="text-muted">Najbližší voľný termín</small>
                    </div>
                `;
        this.elements.employeeGrid.appendChild(anyoneCard);
        this.setupEmployeeCard(anyoneCard.querySelector(".employee-card"));

        data.data.forEach((emp) => {
          const card = document.createElement("div");
          card.className = "col-6 col-md-4 col-lg-3";
          const safeFirstname = this.escapeHTML(emp.firstname);
          const safeLastname = this.escapeHTML(emp.lastname);
          const safeAvatar = emp.profile_image ? this.escapeHTML(emp.profile_image) : "";

          const avatarStr = safeAvatar
            ? `<img src="${safeAvatar}" class="rounded-circle object-fit-cover mx-auto mb-2" style="width:60px;height:60px;">`
            : `<div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-2 fw-bold" style="width:60px;height:60px;font-size:20px;">${safeFirstname.charAt(0)}${safeLastname.charAt(0)}</div>`;

          card.innerHTML = `
                        <div role="radio" tabindex="0" aria-checked="false" class="employee-card card h-100 text-center p-3" style="cursor:pointer;" data-id="${emp.id}" data-name="${safeFirstname} ${safeLastname}">
                            ${avatarStr}
                            <h6 class="mb-0 fw-bold">${safeFirstname}</h6>
                            <small class="text-muted">${safeLastname}</small>
                        </div>
                    `;
          this.elements.employeeGrid.appendChild(card);
          this.setupEmployeeCard(card.querySelector(".employee-card"));
        });
      } else {
        // No employees available for this service
        this.elements.employeeGrid.innerHTML = `
            <div class="col-12 text-center py-5">
                <i class="fas fa-user-slash text-muted mb-3" style="font-size: 3rem;"></i>
                <h5 class="fw-bold">Žiadni zamestnanci</h5>
                <p class="text-muted">Pre túto službu momentálne nie sú priradení žiadni zamestnanci.</p>
            </div>
        `;
        this.state.noEmployeesAvailable = true;
        this.state.employeeId = null;
        if (this.elements.btnNext3) this.elements.btnNext3.disabled = true;
      }
    } catch (error) {
      this.elements.employeeGrid.innerHTML =
        '<div class="alert alert-danger">Chyba pri načítaní pracovníkov.</div>';
    }
  }

  setupEmployeeCard(cardEl) {
    cardEl.addEventListener("keydown", (e) => {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        cardEl.click();
      }
    });
    cardEl.addEventListener("click", () => {
      document
        .querySelectorAll(".employee-card")
        .forEach((c) => c.setAttribute("aria-checked", "false"));
      cardEl.setAttribute("aria-checked", "true");
      document
        .querySelectorAll(".employee-card")
        .forEach((c) => c.classList.remove("border-primary", "shadow-sm"));
      cardEl.classList.add("border-primary", "shadow-sm");

      this.state.employeeId =
        cardEl.dataset.id === "any" ? null : cardEl.dataset.id;
      this.state.employeeName = cardEl.dataset.name;

      if (this.elements.btnNext3) this.elements.btnNext3.disabled = false;
      this.updateSummary();

      setTimeout(() => {
        if (this.elements.btnNext3) this.elements.btnNext3.click();
      }, 400);
    });
  }

  initCalendar() {
    if (!this.state.calendarInstance) {
      this.state.calendarInstance = window.LavdinCalendar.create(
        "smartCalendar",
        {
          companyId: this.state.companyId,
          service_id: this.state.serviceId,
          employee_id: this.state.employeeId,
          maxAdvance: this.state.maxAdvance,
          apiBase: `${this.state.apiBase}/reservation/calendar-availability`,
          onDateSelect: (dateStr) => {
            this.state.date = dateStr;
            const isBulk =
              this.elements.bulkBookingToggle &&
              this.elements.bulkBookingToggle.checked;
            if (!isBulk) {
              this.state.time = null;
              this.state.times = [];
            }
            this.updateSummary();
            this.fetchSlots(dateStr).then(() => {
              setTimeout(() => {
                if (this.elements.slotsContainer) {
                  this.smoothScrollToEl(this.elements.slotsContainer, 80, 500);
                }
              }, 150);
            });
          },
        },
      );
    } else {
      this.state.calendarInstance.updateOptions({
        service_id: this.state.serviceId,
        employee_id: this.state.employeeId,
      });
    }
  }

  async fetchSlots(dateStr) {
    if (!this.elements.slotsContainer) return;
    this.elements.slotsContainer.innerHTML =
      '<div class="w-100 text-center py-4"><i class="fas fa-spinner fa-spin text-primary fa-lg"></i></div>';

    let url = `${this.state.apiBase}/reservation/available-slots?company_id=${this.state.companyId}&service_id=${this.state.serviceId}&date=${dateStr}`;
    if (this.state.employeeId) url += `&employee_id=${this.state.employeeId}`;

    try {
      const res = await fetch(url);
      const data = await res.json();

      this.elements.slotsContainer.innerHTML = "";

      if (
        data.success &&
        data.data &&
        data.data.slots &&
        data.data.slots.length > 0
      ) {
        const groups = {
          rano: {
            label: '<i class="fas fa-sun text-warning me-2"></i>Ráno',
            slots: [],
          },
          poobedie: {
            label: '<i class="fas fa-cloud-sun text-primary me-2"></i>Poobedie',
            slots: [],
          },
          vecer: {
            label: '<i class="fas fa-moon" style="color: #6366f1;"></i> Večer',
            slots: [],
          },
        };

        data.data.slots.forEach((slot) => {
          const timeStr = typeof slot === "object" ? slot.time : slot;
          const isAvailable =
            typeof slot === "object" ? slot.available !== false : true;

          const btn = document.createElement("button");
          btn.type = "button";
          btn.className = "btn btn-outline-primary btn-sm slot-btn";
          btn.dataset.time = timeStr;
          btn.textContent = timeStr;

          if (!isAvailable) {
            btn.disabled = true;
            btn.classList.add("disabled", "opacity-50");
          }

          const slotId = `${dateStr} ${timeStr}`;
          if (this.state.times.includes(slotId)) {
            btn.classList.add("active");
          }

          btn.addEventListener("click", () => {
            const isBulk =
              this.elements.bulkBookingToggle &&
              this.elements.bulkBookingToggle.checked;
            const currentSlotId = `${dateStr} ${timeStr}`;

            if (isBulk) {
              if (btn.classList.contains("active")) {
                btn.classList.remove("active");
                this.state.times = this.state.times.filter(
                  (t) => t !== currentSlotId,
                );
              } else {
                // UPDATE 2 [BOOK-MULTI-001]: prevent mutually overlapping slots inside this still-unsaved request.
                if (this.bulkSlotOverlaps(currentSlotId)) {
                  this.showAlert("Vybraný termín sa časovo prekrýva s iným zvoleným termínom.", "warning");
                  return;
                }
                btn.classList.add("active");
                if (!this.state.times.includes(currentSlotId))
                  this.state.times.push(currentSlotId);
              }
            } else {
              this.elements.slotsContainer
                .querySelectorAll(".slot-btn")
                .forEach((b) => b.classList.remove("active"));
              btn.classList.add("active");
              this.state.times = [currentSlotId];
            }

            this.state.time =
              this.state.times.length > 0
                ? this.state.times[0].split(" ")[1]
                : null;
            this.updateSummary();

            if (!isBulk || this.state.times.length === 1) {
              setTimeout(() => {
                const userForm = document.getElementById("userDetailsForm");
                if (userForm)
                  userForm.scrollIntoView({
                    behavior: "smooth",
                    block: "start",
                  });
              }, 200);
            }
          });

          const hour = parseInt(timeStr.split(":")[0], 10);
          if (hour < 12) groups.rano.slots.push(btn);
          else if (hour < 17) groups.poobedie.slots.push(btn);
          else groups.vecer.slots.push(btn);
        });

        Object.keys(groups).forEach((key) => {
          if (groups[key].slots.length > 0) {
            const groupDiv = document.createElement("div");
            groupDiv.className = "w-100 mb-3";
            groupDiv.innerHTML = `<h6 class="slot-group-header mb-2 text-muted fw-bold" style="font-size:0.75rem; text-transform:uppercase;">${groups[key].label}</h6>`;
            const btnContainer = document.createElement("div");
            btnContainer.className = "d-flex flex-wrap gap-2 slot-group-slots";
            groups[key].slots.forEach((b) => btnContainer.appendChild(b));
            groupDiv.appendChild(btnContainer);
            this.elements.slotsContainer.appendChild(groupDiv);
          }
        });
      } else {
        this.elements.slotsContainer.innerHTML = `
                    <div class="w-100 text-center text-muted py-4 small">
                        <i class="far fa-calendar-times mb-2 fa-2x"></i><br>Žiadne voľné termíny na tento deň.
                        <div class="mt-3">
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="btnJoinWaitlistPrompt">
                                <i class="fas fa-list me-1"></i> Pridať sa na čakaciu listinu
                            </button>
                        </div>
                    </div>
                `;

        setTimeout(() => {
          const btnWaitlist = document.getElementById("btnJoinWaitlistPrompt");
          if (btnWaitlist) {
            btnWaitlist.addEventListener("click", () => {
              this.state.isWaitlistMode = true;
              // Set pseudo time to satisfy validation
              this.state.time = "waitlist";
              this.state.times = [`${dateStr} waitlist`];

              // Unhide time preference field
              const prefField = document.getElementById(
                "waitlistPreferenceField",
              );
              if (prefField) prefField.classList.remove("d-none");

              this.updateSummary();
              if (this.elements.btnSubmit) {
                this.elements.btnSubmit.innerHTML =
                  'Zaradiť na čakaciu listinu <i class="fas fa-list"></i>';
              }

              const userForm = document.getElementById("userDetailsForm");
              if (userForm)
                userForm.scrollIntoView({ behavior: "smooth", block: "start" });
            });
          }
        }, 50);
      }
    } catch (error) {
      this.elements.slotsContainer.innerHTML =
        '<div class="w-100 text-center text-danger py-4 small">Chyba pri načítaní termínov.</div>';
    }
  }

  // UPDATE 2 [BOOK-MULTI-001]: helpers below calculate occupied intervals for overlap checks; no booking is created here.
  getSelectedDurationMinutes() {
    const addonDuration = this.state.addons.reduce(
      (sum, addon) => sum + (parseInt(addon.duration, 10) || 0),
      0,
    );
    return (parseInt(this.state.serviceDuration, 10) || 0) + addonDuration;
  }

  bulkSlotOverlaps(candidateSlotId) {
    const durationMinutes = this.getSelectedDurationMinutes();
    if (durationMinutes <= 0) return false;
    const toStart = (slotId) => {
      const [date, time] = String(slotId).split(" ");
      const stamp = Date.parse(`${date}T${time}:00`);
      return Number.isFinite(stamp) ? stamp : null;
    };
    const candidateStart = toStart(candidateSlotId);
    if (candidateStart === null) return true;
    const candidateEnd = candidateStart + durationMinutes * 60000;
    return this.state.times.some((slotId) => {
      const start = toStart(slotId);
      if (start === null) return false;
      const end = start + durationMinutes * 60000;
      return candidateStart < end && start < candidateEnd;
    });
  }

  validateForm() {
    if (!this.elements.btnSubmit) return;
    let isValid = true;
    if (!this.state.date || this.state.times.length === 0) isValid = false;

    const checkField = (el) => {
      if (!el) return true;
      const valid = el.checkValidity();
      if (el.dataset.touched === "true") {
        if (!valid) {
          el.classList.add("is-invalid");
          el.classList.remove("is-valid");
        } else {
          el.classList.remove("is-invalid");
          el.classList.add("is-valid");
        }
      }
      return valid;
    };

    // UPDATE 2 [BOOK-VAL-001]: native required treats spaces as non-empty, therefore validate normalized names too.
    if (!checkField(this.elements.guestName) || !this.elements.guestName?.value.trim()) isValid = false;
    if (!checkField(this.elements.guestSurname) || !this.elements.guestSurname?.value.trim()) isValid = false;
    if (!checkField(this.elements.guestEmail)) isValid = false;
    if (!checkField(this.elements.phoneInput)) isValid = false;
    this.elements.btnSubmit.disabled = !isValid;
  }

  bindGlobalEvents() {
    const triggerValidation = (e) => {
      if (e && e.target) {
        e.target.dataset.touched = "true";
      }
      this.validateForm();
    };
    ["guestName", "guestSurname", "guestEmail", "phoneInput"].forEach((id) => {
      if (this.elements[id]) {
        this.elements[id].addEventListener("input", triggerValidation);
        this.elements[id].addEventListener("blur", triggerValidation);
        this.elements[id].addEventListener("change", triggerValidation);
      }
    });
    if (this.elements.guestNote) {
      this.elements.guestNote.addEventListener("input", () => {
        this.elements.guestNote.dataset.autoPrefilled = "false";
      });
    }
    // UPDATE 1: tosAgree change listener was intentionally removed together with the obsolete standalone terms checkbox.
    if (this.elements.serviceSearch) {
      this.elements.serviceSearch.addEventListener("input", (e) => {
        let val = e.target.value.toLowerCase().trim().replace(/\s+/g, " ");
        const words = val.split(" ").filter((w) => w.length > 0);
        const cards =
          this.elements.serviceGrid.querySelectorAll(".col-12.col-md-6");
        let visibleCount = 0;
        cards.forEach((col) => {
          const nameEl = col.querySelector("h6");
          if (!nameEl) {
            col.style.display = "none";
            return;
          }
          const name = nameEl.textContent.toLowerCase();
          const matches =
            words.length === 0 || words.every((w) => name.includes(w));
          if (matches) {
            col.style.display = "";
            visibleCount++;
          } else col.style.display = "none";
        });

        let emptyState = this.elements.serviceGrid.querySelector(
          ".search-empty-state",
        );
        if (visibleCount === 0) {
          if (!emptyState) {
            emptyState = document.createElement("div");
            emptyState.className = "col-12 search-empty-state";
            emptyState.innerHTML =
              '<div class="alert alert-info border-0 rounded-3 shadow-sm d-flex align-items-center gap-3 p-4"><i class="fas fa-search fs-4 text-info"></i><div><strong>Nenašli sa žiadne služby</strong><br>Skúste upraviť hľadaný výraz.</div></div>';
            this.elements.serviceGrid.appendChild(emptyState);
          }
        } else {
          if (emptyState) emptyState.remove();
        }
      });
    }

    if (this.elements.btnApplyCoupon) {
      this.elements.btnApplyCoupon.addEventListener("click", async () => {
        const code = this.elements.couponCode.value.trim();
        if (!code) return;
        try {
          const formData = new FormData();
          formData.append("company_id", this.state.companyId);
          formData.append("code", code);
          formData.append("service_price", this.state.servicePrice);

          const res = await fetch(
            `${this.state.apiBase}/vendor/validate-coupon`,
            {
              method: "POST",
              body: formData,
            },
          );
          const data = await res.json();

          if (data.success) {
            this.state.couponCode = code;
            this.state.discountType = data.data.type;
            this.state.discountValue = data.data.value;
            this.elements.couponFeedback.className =
              "small mt-2 fw-bold text-success";
            this.elements.couponFeedback.textContent =
              "Kupón bol úspešne uplatnený!";
          } else {
            this.state.couponCode = "";
            this.state.discountType = "";
            this.state.discountValue = 0;
            this.elements.couponFeedback.className =
              "small mt-2 fw-bold text-danger";
            let errorMsg = data.error || "Neplatný kód.";
            if (errorMsg === "Endpoint not found" || res.status === 404) {
              errorMsg = "Kupón neexistuje alebo je neplatný.";
            }
            this.elements.couponFeedback.textContent = errorMsg;
          }
          this.updateSummary();
          this.elements.couponFeedback.classList.remove("d-none");
        } catch (err) {
          this.elements.couponFeedback.className =
            "small mt-2 fw-bold text-danger";
          this.elements.couponFeedback.textContent =
            "Chyba pri overovaní kupónu. Skúste to neskôr.";
          this.elements.couponFeedback.classList.remove("d-none");
        }
      });
    }

    if (this.elements.btnApplyGiftCard) {
      this.elements.btnApplyGiftCard.addEventListener("click", async () => {
        // UPDATE 2 [BOOK-GIFT-001]: optional chaining prevents the missing input from crashing the flow.
        const code = this.elements.giftCardCode?.value.trim() ?? "";
        if (!code) return;
        try {
          const formData = new FormData();
          formData.append("company_id", this.state.companyId);
          formData.append("code", code);

          const res = await fetch(`${this.state.apiBase}/gift-cards/validate`, {
            method: "POST",
            body: formData,
          });
          const data = await res.json();

          if (data.success) {
            this.state.giftCardBalance = data.balance;
            this.elements.giftCardFeedback.className =
              "small mt-2 fw-bold text-success";
            this.elements.giftCardFeedback.textContent = `Poukážka bola úspešne uplatnená! Zostávajúci kredit: ${this.formatPrice(data.balance)}`;
          } else {
            this.state.giftCardBalance = 0;
            this.elements.giftCardFeedback.className =
              "small mt-2 fw-bold text-danger";
            let errorMsg = data.error || "Neplatný kód poukážky.";
            if (errorMsg === "Endpoint not found" || res.status === 404) {
              errorMsg = "Poukážka neexistuje alebo je neplatná.";
            }
            this.elements.giftCardFeedback.textContent = errorMsg;
          }
          this.updateSummary();
          this.elements.giftCardFeedback.classList.remove("d-none");
        } catch (err) {
          this.elements.giftCardFeedback.className =
            "small mt-2 fw-bold text-danger";
          this.elements.giftCardFeedback.textContent =
            "Chyba pri overovaní poukážky. Skúste to neskôr.";
          this.elements.giftCardFeedback.classList.remove("d-none");
        }
      });
    }

    if (this.elements.btnApplyLoyalty) {
      this.elements.btnApplyLoyalty.addEventListener("click", () =>
        this.applyLoyalty(),
      );
    }

    if (this.elements.userPackageSelect) {
      this.elements.userPackageSelect.addEventListener("change", (e) => {
        this.state.userPackageId = e.target.value;
        this.updateSummary();
      });
    }

    if (this.elements.bulkBookingToggle) {
      this.elements.bulkBookingToggle.addEventListener("change", (e) => {
        if (!e.target.checked && this.state.times.length > 1) {
          const firstTime = this.state.times[0];
          this.state.times = [firstTime];
          this.state.time = firstTime.split(" ")[1];
          this.elements.slotsContainer
            .querySelectorAll(".slot-btn")
            .forEach((btn) => {
              const slotId = `${this.state.date} ${btn.dataset.time}`;
              if (slotId !== firstTime) btn.classList.remove("active");
              else btn.classList.add("active");
            });
          this.updateSummary();
        }
      });
    }

    if (this.elements.btnNext2)
      this.elements.btnNext2.addEventListener("click", () => {
        if (!this.state.serviceId) {
          this.showAlert("Najprv si prosím zvoľte službu.");
          return;
        }
        
        if (window.LAVDIN && window.LAVDIN.bookingMode === 'simple') {
          this.state.employeeId = null;
          this.state.employeeName = "Nezadaný";
          this.state.currentStep = 4;
        } else {
          this.state.currentStep = 3;
        }
        this.updateStepperUI();
      });
    if (this.elements.btnNext3)
      this.elements.btnNext3.addEventListener("click", () => {
        if (
          !this.state.employeeId &&
          !this.state.noEmployeesAvailable &&
          this.state.employeeName !== "Ktokoľvek"
        ) {
          this.showAlert("Najprv si prosím zvoľte pracovníka.");
          return;
        }
        this.state.currentStep = 4;
        this.updateStepperUI();
      });

    document.querySelectorAll(".btn-back, .b-btn-prev").forEach((btn) => {
      btn.addEventListener("click", (e) => {
        let targetStep = parseInt(e.currentTarget.dataset.target);
        if (!isNaN(targetStep)) {
          if (window.LAVDIN && window.LAVDIN.bookingMode === 'simple' && targetStep === 3) {
            targetStep = 2;
          }
          this.state.currentStep = targetStep;
          this.updateStepperUI();
        }
      });
    });

    if (this.elements.btnSubmit) {
      this.elements.btnSubmit.addEventListener("click", async () => {
        if (!this.state.date || this.state.times.length === 0) {
          this.showAlert("Prosím, zvoľte si dátum a čas termínu.");
          return;
        }
        if (
          !this.elements.guestName.checkValidity() ||
          !this.elements.guestName.value.trim() ||
          !this.elements.guestSurname.checkValidity() ||
          !this.elements.guestSurname.value.trim() ||
          !this.elements.guestEmail.checkValidity() ||
          !this.elements.phoneInput.checkValidity()
        ) {
          this.showAlert(
            "Prosím, vyplňte správne všetky povinné kontaktné údaje.",
          );
          this.elements.guestName.reportValidity();
          return;
        }
        // UPDATE 1: no checkbox gate here. The final booking action follows the visible reservation-terms notice.
        // PROGRAMMER TODO (DB/backend): persist which reservation-terms version was shown for the successfully created booking.
        if (this.elements.hpWebsite && this.elements.hpWebsite.value !== "")
          return;

        const formData = new FormData();
        formData.append("company_id", this.state.companyId);
        formData.append("service_id", this.state.serviceId);
        formData.append("date", this.state.date);

        if (this.state.isWaitlistMode) {
          formData.append(
            "client_name",
            this.elements.guestName.value.trim() +
              " " +
              this.elements.guestSurname.value.trim(),
          );
          formData.append(
            "client_email",
            this.elements.guestEmail.value.trim(),
          );
          formData.append(
            "client_phone",
            this.elements.phoneInput.value.trim(),
          );
          const waitlistPref = document.getElementById("waitlistPreference");
          if (waitlistPref && waitlistPref.value.trim()) {
            formData.append("time_preference", waitlistPref.value.trim());
          }

          this.elements.btnSubmit.disabled = true;
          this.elements.btnSubmit.innerHTML =
            '<i class="fas fa-spinner fa-spin"></i> Spracovávam...';

          try {
            const res = await fetch(
              `${this.state.apiBase}/reservation/join-waitlist`,
              { method: "POST", body: formData },
            );
            const data = await res.json();
            if (data.success) {
              this.state.currentStep = 5;
              this.updateStepperUI();
              if (typeof confetti === "function")
                confetti({
                  particleCount: 150,
                  spread: 80,
                  origin: { y: 0.6 },
                });
              if (this.elements.stepSuccess) {
                this.elements.stepSuccess.innerHTML = `
                                    <div class="b-success-container">
                                        <div class="b-success-icon"><i class="fas fa-list"></i></div>
                                        <h2>Ste na čakacej listine!</h2>
                                        <p>Akonáhle sa uvoľní termín dňa <strong>${this.state.date}</strong>, budeme vás informovať.</p>
                                        <div class="mt-4">
                                            <a href="/booking" class="b-btn b-btn-modern" style="text-decoration:none;"><i class="fas fa-arrow-left me-2"></i>Späť na rezervácie</a>
                                        </div>
                                    </div>
                                `;
              }
            } else {
              this.showAlert(data.error || "Chyba pri spracovaní požiadavky.");
              this.elements.btnSubmit.disabled = false;
              this.elements.btnSubmit.innerHTML =
                'Zaradiť na čakaciu listinu <i class="fas fa-list"></i>';
            }
          } catch (err) {
            this.showAlert("Nepodarilo sa pripojiť k serveru.");
            this.elements.btnSubmit.disabled = false;
            this.elements.btnSubmit.innerHTML =
              'Zaradiť na čakaciu listinu <i class="fas fa-list"></i>';
          }
          return;
        }

        formData.append("name", this.elements.guestName.value.trim());
        formData.append("surname", this.elements.guestSurname.value.trim());
        formData.append("email", this.elements.guestEmail.value.trim());
        formData.append("phone", this.elements.phoneInput.value.trim());
        formData.append("time", this.state.time);
        formData.append("times", this.state.times.join(","));
        formData.append(
          "employee_id",
          this.state.employeeId ? this.state.employeeId : "",
        );

        if (this.state.addons.length > 0) {
          formData.append(
            "addon_ids",
            this.state.addons.map((a) => a.id).join(","),
          );
        }
        if (this.elements.guestNote.value.trim()) {
          formData.append("note", this.elements.guestNote.value.trim());
        }
        if (this.state.couponCode) {
          formData.append("coupon_code", this.state.couponCode);
        }
        const gcCode = this.elements.giftCardCode
          ? this.elements.giftCardCode.value.trim()
          : "";
        if (gcCode) {
          formData.append("gift_card_code", gcCode);
        }
        const lPoints = this.elements.loyaltyPointsToUse
          ? parseInt(this.elements.loyaltyPointsToUse.value, 10)
          : 0;
        if (lPoints > 0) {
          formData.append("loyalty_points", lPoints);
        }
        if (this.state.userPackageId) {
          formData.append("user_package_id", this.state.userPackageId);
        }

        this.elements.btnSubmit.disabled = true;
        this.elements.btnSubmit.innerHTML =
          '<i class="fas fa-spinner fa-spin"></i> Spracovávam...';

        try {
          const res = await fetch(`${this.state.apiBase}/reservation/create`, {
            method: "POST",
            body: formData,
          });
          const data = await res.json();
          if (data.success) {
            if (data.data && data.data.checkout_url) {
              window.location.href = data.data.checkout_url;
            } else {
              if (
                window.GTM &&
                typeof window.GTM.bookingSuccess === "function"
              ) {
                window.GTM.bookingSuccess(
                  data.order_id || Date.now(),
                  this.state.serviceName,
                  this.state.companyName,
                  this.state.price_final || this.state.servicePrice || 0,
                );
              }
              this.state.currentStep = 5;
              this.updateStepperUI();
              
              const addToCalBtn = document.getElementById("addToCalBtn");
              if (addToCalBtn && data.data && data.data.order_id) {
                addToCalBtn.href = `/api/reservation/download-ics?order_ids=${data.data.order_id}`;
              }

              if (typeof confetti === "function")
                confetti({
                  particleCount: 150,
                  spread: 80,
                  origin: { y: 0.6 },
                });
              if (this.elements.successCardService)
                this.elements.successCardService.textContent =
                  this.state.serviceName;
              if (this.elements.successCardCompany)
                this.elements.successCardCompany.textContent =
                  this.state.companyName;
              if (this.elements.successCardEmployee)
                this.elements.successCardEmployee.textContent =
                  this.state.employeeName || "Ktokoľvek";
              if (this.elements.successCardDatetime) {
                let successDatesHtml = this.state.times
                  .map((t) => {
                    const parts = t.split(" ");
                    const dParts = parts[0].split("-");
                    return `${dParts[2]}.${dParts[1]}.${dParts[0]} o ${parts[1]}`;
                  })
                  .join("<br>");
                this.elements.successCardDatetime.innerHTML = successDatesHtml;
              }
              if (this.elements.successCardTotal)
                this.elements.successCardTotal.textContent = this.formatPrice(
                  this.state.totalPrice,
                );
            }
          } else {
            this.showAlert(data.error || "Chyba pri spracovaní rezervácie.");
            this.elements.btnSubmit.disabled = false;
            this.elements.btnSubmit.innerHTML =
              'Potvrdiť rezerváciu <i class="fas fa-check-circle"></i>';
          }
        } catch (err) {
          this.showAlert("Nepodarilo sa pripojiť k serveru.");
          this.elements.btnSubmit.disabled = false;
          this.elements.btnSubmit.innerHTML =
            'Potvrdiť rezerváciu <i class="fas fa-check-circle"></i>';
        }
      });
    }

    if (this.elements.btnFastRebook) {
      this.elements.btnFastRebook.addEventListener("click", (e) => {
        const btn = e.currentTarget;
        const sid = btn.dataset.serviceId;
        const eid = btn.dataset.employeeId;
        if (sid) {
          this.state.serviceId = sid;
          const svcCard = this.elements.serviceGrid.querySelector(
            `.service-card[data-id="${sid}"]`,
          );
          if (svcCard) svcCard.click();
          if (eid && eid != "0") {
            this.state.employeeId = eid;
            this.state.currentStep = 4;
            this.updateStepperUI();
          } else {
            this.state.currentStep = 3;
            this.updateStepperUI();
          }
        }
      });
    }

    const bFloatingHeader = document.getElementById("bFloatingHeader");
    const bFloatingBody = document.getElementById("bFloatingBody");
    const bFloatingToggle = document.getElementById("bFloatingToggle");
    if (bFloatingHeader && bFloatingBody && bFloatingToggle) {
      bFloatingHeader.addEventListener("click", () => {
        bFloatingBody.classList.toggle("d-none");
        bFloatingToggle.classList.toggle("fa-chevron-up");
        bFloatingToggle.classList.toggle("fa-chevron-down");
      });
    }
  }
}

const initBookingV2 = () => {
  const bookingDataEl = document.getElementById("lavdinBookingData");
  if (!bookingDataEl) return;
  if (bookingDataEl.dataset.initialized) return;
  window.lavdinBookingInstance = new LavdinBookingFlow(bookingDataEl);
};

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initBookingV2);
} else {
  initBookingV2();
}

window.addEventListener("lavdin:pageLoaded", initBookingV2);
window.addEventListener("lavdin:pageLoading", () => {
  const el = document.getElementById("lavdinBookingData");
  if (el) el.dataset.initialized = "";
});

/*
LAVDIN UPDATE 1+2 — ARCHÍV PÔVODNÉHO KÓDU (NEAKTÍVNY)
Zdroj: pôvodný Archive.zip.
Účel: zachovať presný odstránený/nahradený kód spolu s dôvodom zmeny pre ručné rozhodnutie programátora.
Aktívny kód sa nachádza vyššie v súbore; tento archív je NEAKTÍVNY a nesmie sa automaticky obnovovať.
Pri návrate starého kódu treba najprv odstrániť alebo zosúladiť aktuálnu náhradu, aby nevznikla duplicitná logika.

--- OLD-CODE HUNK 001 | REPLACED | Archive.zip lines 84-84 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [BOOK-GIFT-001]: cache the actual gift-card input; applyGiftCard reads this element.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 51-51.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
      tosAgree: document.getElementById("tosAgree"),
----- END ORIGINAL CODE -----

--- OLD-CODE HUNK 002 | REPLACED | Archive.zip lines 1153-1154 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [BOOK-VAL-001]: native required treats spaces as non-empty, therefore validate normalized names too.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 1197-1197.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
    if (!checkField(this.elements.guestName)) isValid = false;
    if (!checkField(this.elements.guestSurname)) isValid = false;
----- END ORIGINAL CODE -----

--- OLD-CODE HUNK 003 | REMOVED | Archive.zip lines 1157-1159 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [BOOK-MULTI-001]: retain duration so bulk selections can be rejected before submit as UX protection.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 5-5.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
    if (!this.elements.tosAgree || !this.elements.tosAgree.checked)
      isValid = false;

----- END ORIGINAL CODE -----

--- OLD-CODE HUNK 004 | REPLACED | Archive.zip lines 1177-1179 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [BOOK-VAL-001]: validácia mena a priezviska kontroluje aj trim(), preto whitespace-only hodnota neprejde iba cez natívne required.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 255-255.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
    if (this.elements.tosAgree) {
      this.elements.tosAgree.addEventListener("change", triggerValidation);
    }
----- END ORIGINAL CODE -----

--- OLD-CODE HUNK 005 | REPLACED | Archive.zip lines 1272-1272 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [BOOK-GIFT-001]: optional chaining prevents the missing input from crashing the flow.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 1310-1310.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
        const code = this.elements.giftCardCode.value.trim();
----- END ORIGINAL CODE -----

--- OLD-CODE HUNK 006 | REPLACED | Archive.zip lines 1394-1399 ---
DÔVOD / ROZHODNUTIE: UPDATE 1: finálne odoslanie rezervácie už nie je blokované odstráneným samostatným TOS checkboxom; právny notice je viditeľný pred CTA a DB evidencia verzie ostáva PROGRAMMER TODO.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 1385-1386.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
        if (!this.elements.tosAgree.checked) {
          this.showAlert(
            "Pre dokončenie rezervácie musíte súhlasiť s obchodnými podmienkami.",
          );
          return;
        }
----- END ORIGINAL CODE -----

*/
