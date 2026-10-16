var SuperAdminCompanies = {
  currentPage: 1,
  limit: 30,
  searchTimer: null,

  init() {
    if (!document.getElementById("companiesSearch")) return;
    this.bindEvents();
    this.loadData();
  },

  bindEvents() {
    const searchInput = document.getElementById("companiesSearch");
    if (searchInput) {
      searchInput.addEventListener("keyup", () => this.debounceSearch());
    }

    const sortFilter = document.getElementById("sortFilter");
    if (sortFilter) {
      sortFilter.addEventListener("change", () => this.loadData());
    }

    const statusFilter = document.getElementById("statusFilter");
    if (statusFilter) {
      statusFilter.addEventListener("change", () => this.loadData());
    }

    const btnCreate = document.getElementById("btnCreateCompany");
    if (btnCreate) {
      btnCreate.addEventListener("click", () => this.showCreateModal());
    }

    const btnSave = document.getElementById("btnSaveCompany");
    if (btnSave) {
      btnSave.addEventListener("click", () => this.saveCompany());
    }

    const tbody = document.getElementById("companiesTableBody");
    if (tbody) {
      tbody.addEventListener("click", (e) => {
        const editBtn = e.target.closest(".company-edit-btn");
        if (editBtn) {
          this.editCompany(editBtn.dataset.id);
        }
        const toggleBtn = e.target.closest(".company-toggle-btn");
        if (toggleBtn) {
          this.toggleStatus(toggleBtn.dataset.id, toggleBtn.dataset.status);
        }
        const activateBtn = e.target.closest(".company-activate-btn");
        if (activateBtn) {
          this.activateTrial(activateBtn.dataset.id);
        }
        const deleteBtn = e.target.closest(".company-delete-btn");
        if (deleteBtn) {
          this.deleteCompany(deleteBtn.dataset.id);
        }
      });
    }

    const pag = document.getElementById("companiesPagination");
    if (pag) {
      pag.addEventListener("click", (e) => {
        const link = e.target.closest(".page-link");
        if (link && link.dataset.page) {
          e.preventDefault();
          this.goToPage(parseInt(link.dataset.page));
        }
      });
    }
  },

  debounceSearch() {
    clearTimeout(this.searchTimer);
    this.searchTimer = setTimeout(() => {
      this.currentPage = 1;
      this.loadData();
    }, 500);
  },

  loadData() {
    const searchEl = document.getElementById("companiesSearch");
    if (!searchEl) return;

    const search = searchEl.value;
    const sort = document.getElementById("sortFilter")
      ? document.getElementById("sortFilter").value
      : "";
    const status = document.getElementById("statusFilter")
      ? document.getElementById("statusFilter").value
      : "";

    const tbody = document.getElementById("companiesTableBody");
    if (!tbody) return;
    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm me-2"></div> Načítavam...</td></tr>`;

    const fd = new FormData();
    fd.append("action", "search");
    fd.append(
      "csrf_token",
      document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        "",
    );
    fd.append("search", search);
    fd.append("sort", sort);
    fd.append("status", status);
    fd.append("page", this.currentPage);
    fd.append("limit", this.limit);

    fetch("/api/superadmin/companies-action", { method: "POST", body: fd })
      .then((res) => res.json())
      .then((res) => {
        if (res.success) {
          this.renderTable(res.data);
        } else {
          if (typeof window.LavdinToast !== "undefined")
            window.LavdinToast.error("Nepodarilo sa načítať spoločnosti");
        }
      })
      .catch((err) => {
        console.error(err);
        if (typeof window.LavdinToast !== "undefined")
          window.LavdinToast.error("Nastala chyba pri spojení so serverom");
      });
  },

  renderTable(data) {
    const tbody = document.getElementById("companiesTableBody");
    const info = document.getElementById("companiesPaginationInfo");
    const pag = document.getElementById("companiesPagination");

    if (!tbody) return;

    if (!data.data || data.data.length === 0) {
      tbody.innerHTML = `<tr><td colspan="6" class="text-center py-5 text-muted">Žiadne spoločnosti nenašli</td></tr>`;
      if (info) info.innerHTML = "";
      if (pag) pag.innerHTML = "";
      return;
    }

    let html = "";
    data.data.forEach((c) => {
      let statusBadge = "";
      if (c.subscription_status === "active") {
        statusBadge = `<span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-check-circle me-1"></i>Aktívne</span>`;
      } else if (c.subscription_status === "trial") {
        let trialEnds = c.trial_ends_at
          ? new Date(c.trial_ends_at.replace(/-/g, "/"))
          : null;
        let daysLeft = trialEnds
          ? Math.ceil((trialEnds - new Date()) / (1000 * 60 * 60 * 24))
          : "?";

        if (daysLeft !== "?" && daysLeft <= 0) {
          statusBadge = `<span class="badge bg-danger bg-opacity-10 text-danger"><i class="fas fa-clock me-1"></i>Trial (Vypršala)</span>`;
        } else {
          statusBadge = `<span class="badge bg-warning bg-opacity-10 text-warning"><i class="fas fa-clock me-1"></i>Trial (${daysLeft}d)</span>`;
        }
      } else {
        statusBadge = `<span class="badge bg-danger bg-opacity-10 text-danger"><i class="fas fa-ban me-1"></i>Pozastavené</span>`;
      }

      html += `
            <tr>
                <td class="ps-4 fw-semibold text-muted">#${c.id}</td>
                <td>
                    <div class="fw-bold text-dark">${c.name}</div>
                    <div class="small text-muted">${c.category || "Nezaradené"} ${c.city ? "- " + c.city : ""}</div>
                </td>
                <td>
                    <div class="mb-1"><a href="https://${c.subdomain}.lavdin.sk" target="_blank" class="text-decoration-none"><i class="fas fa-external-link-alt small me-1"></i>${c.subdomain}.lavdin.sk</a></div>
                    <div class="small text-muted"><i class="fas fa-envelope me-1"></i> ${c.email || "-"}</div>
                </td>
                <td>
                    ${c.owner_username ? `<div class="fw-semibold text-dark">${c.owner_username}</div><div class="small text-muted">ID: ${c.owner_user_id}</div>` : '<span class="text-muted small">Bez vlastníka</span>'}
                </td>
                <td>${statusBadge}</td>
                <td>
                    ${c.billing_plan ? `<span class="badge bg-primary bg-opacity-10 text-primary text-uppercase">${c.billing_plan}</span>` : `<span class="badge bg-secondary bg-opacity-10 text-secondary text-uppercase">FREE</span>`}
                    ${(() => {
                      if (!c.manual_tier_ends_at || !c.billing_plan || c.billing_plan === "free" || (c.stripe_subscription_id && !c.stripe_subscription_id.startsWith("mock_"))) return "";
                      let mEnds = new Date(c.manual_tier_ends_at.replace(/-/g, "/"));
                      let mDays = Math.ceil((mEnds - new Date()) / (1000 * 60 * 60 * 24));
                      if (mDays > 0) {
                        return `<div class="mt-1"><span class="badge bg-info bg-opacity-10 text-info" title="Dočasný grant do ${c.manual_tier_ends_at}"><i class="fas fa-hourglass-half me-1"></i>Dočasné (${mDays}d)</span></div>`;
                      } else {
                        return `<div class="mt-1"><span class="badge bg-secondary bg-opacity-10 text-muted" title="Grant vypršal: ${c.manual_tier_ends_at}"><i class="fas fa-hourglass-end me-1"></i>Grant vypršal</span></div>`;
                      }
                    })()}
                </td>
                <td>
                    <div class="small mb-1">
                        ${c.is_katalog_visible ? '<span class="text-success"><i class="fas fa-check me-1"></i>Katalóg: OK</span>' : '<span class="text-danger"><i class="fas fa-times me-1"></i>Katalóg: Skrytá</span>'}
                    </div>
                    <div class="small">
                        ${!c.is_router_blocked ? '<span class="text-success"><i class="fas fa-check me-1"></i>Subdoména: OK</span>' : '<span class="text-danger"><i class="fas fa-times me-1"></i>Subdoména: Blokovaná</span>'}
                    </div>
                </td>
                <td class="text-end pe-4">
                    <button class="btn btn-sm btn-light border me-1 company-edit-btn" data-id="${c.id}" title="Upraviť"><i class="fas fa-pen"></i></button>
                    ${
                      c.subscription_status === "trial"
                        ? `<button class="btn btn-sm btn-light border text-success me-1 company-activate-btn" data-id="${c.id}" title="Aktivovať plnú verziu"><i class="fas fa-check"></i></button>`
                        : ``
                    }
                    ${
                      c.subscription_status !== "suspended"
                        ? `<button class="btn btn-sm btn-light border text-warning me-1 company-toggle-btn" data-id="${c.id}" data-status="${c.subscription_status}" title="Pozastaviť"><i class="fas fa-pause"></i></button>`
                        : `<button class="btn btn-sm btn-light border text-success me-1 company-toggle-btn" data-id="${c.id}" data-status="${c.subscription_status}" title="Aktivovať"><i class="fas fa-play"></i></button>`
                    }
                    <button class="btn btn-sm btn-light border text-danger company-delete-btn" data-id="${c.id}" title="Zmazať"><i class="fas fa-trash"></i></button>
                </td>
            </tr>`;
    });

    tbody.innerHTML = html;

    if (info)
      info.innerHTML = `Zobrazujem ${(data.current_page - 1) * this.limit + 1} až ${Math.min(data.current_page * this.limit, data.total_records)} z ${data.total_records}`;

    let pagHtml = "";
    if (data.total_pages > 1) {
      pagHtml += `<li class="page-item ${data.current_page === 1 ? "disabled" : ""}"><a class="page-link" href="#" data-page="${data.current_page - 1}">Predchádzajúca</a></li>`;

      let startP = Math.max(1, data.current_page - 2);
      let endP = Math.min(data.total_pages, data.current_page + 2);

      for (let i = startP; i <= endP; i++) {
        pagHtml += `<li class="page-item ${i === data.current_page ? "active" : ""}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
      }

      pagHtml += `<li class="page-item ${data.current_page === data.total_pages ? "disabled" : ""}"><a class="page-link" href="#" data-page="${data.current_page + 1}">Ďalšia</a></li>`;
    }
    if (pag) pag.innerHTML = pagHtml;
  },

  goToPage(p) {
    this.currentPage = p;
    this.loadData();
  },

  showCreateModal() {
    document.getElementById("companyForm").reset();
    document.getElementById("companyId").value = "";
    document.getElementById("ownerGroup").style.display = "block";
    document.getElementById("ownerInfoDisplay").style.display = "none";
    document.getElementById("companyModalTitle").innerText =
      "Pridať spoločnosť";

    const btnImpersonate = document.getElementById(
      "btnImpersonateCompanyOwnerModal",
    );
    if (btnImpersonate) btnImpersonate.style.display = "none";

    const grantInfoEl = document.getElementById("companyGrantInfo");
    if (grantInfoEl) {
      grantInfoEl.style.display = "none";
      grantInfoEl.innerHTML = "";
    }

    const modal = new bootstrap.Modal(document.getElementById("companyModal"));
    modal.show();
  },

  editCompany(id) {
    const fd = new FormData();
    fd.append("action", "get_detail");
    fd.append(
      "csrf_token",
      document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        "",
    );
    fd.append("company_id", id);

    fetch("/api/superadmin/companies-action", { method: "POST", body: fd })
      .then((res) => res.json())
      .then((res) => {
        if (res.success) {
          document.getElementById("companyForm").reset();
          document.getElementById("companyId").value = res.data.id;
          document.getElementById("companyName").value = res.data.name;
          document.getElementById("companySubdomain").value =
            res.data.subdomain;
          document.getElementById("companyEmail").value = res.data.email || "";
          document.getElementById("companyPhone").value = res.data.phone || "";
          document.getElementById("companyCategory").value =
            res.data.category || "";
          document.getElementById("companyCity").value = res.data.city || "";

          const bpField = document.getElementById("companyBillingPlan");
          if (bpField) bpField.value = res.data.billing_plan || "free";

          const grantInfoEl = document.getElementById("companyGrantInfo");
          if (grantInfoEl) {
            if (res.data.manual_tier_ends_at) {
              const manualEnds = new Date(res.data.manual_tier_ends_at.replace(/-/g, "/"));
              const daysLeft = Math.ceil((manualEnds - new Date()) / (1000 * 60 * 60 * 24));
              grantInfoEl.style.display = "block";
              if (daysLeft > 0) {
                grantInfoEl.innerHTML = `<i class="fas fa-hourglass-half me-1"></i> Aktuálny dočasný grant: platný do <strong>${res.data.manual_tier_ends_at}</strong> (${daysLeft} dní zostáva).`;
              } else {
                grantInfoEl.innerHTML = `<i class="fas fa-hourglass-end me-1"></i> Dočasný grant vypršal dňa <strong>${res.data.manual_tier_ends_at}</strong>.`;
              }
            } else {
              grantInfoEl.style.display = "none";
              grantInfoEl.innerHTML = "";
            }
          }

          document.getElementById("ownerGroup").style.display = "none";
          document.getElementById("ownerInfoDisplay").style.display = "block";
          document.getElementById("companyModalTitle").innerText =
            "Upraviť spoločnosť";

          const btnImpersonate = document.getElementById(
            "btnImpersonateCompanyOwnerModal",
          );
          if (btnImpersonate) {
            if (res.data.owner_user_id) {
              btnImpersonate.style.display = "inline-block";
              btnImpersonate.onclick = function(e) {
                e.preventDefault();
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '/superadmin/impersonate';
                form.innerHTML = '<input type="hidden" name="csrf_token" value="' + (window.LAVDIN_CSRF || '') + '">' +
                               '<input type="hidden" name="user_id" value="' + res.data.owner_user_id + '">';
                document.body.appendChild(form);
                form.submit();
              };
            } else {
              btnImpersonate.style.display = "none";
            }
          }

          const modal = new bootstrap.Modal(
            document.getElementById("companyModal"),
          );
          modal.show();
        } else {
          if (typeof window.LavdinToast !== "undefined")
            window.LavdinToast.error("Nepodarilo sa načítať detaily");
        }
      });
  },

  saveCompany() {
    const id = document.getElementById("companyId").value;
    const action = id ? "update" : "create";

    if (
      !document.getElementById("companyName").value ||
      !document.getElementById("companySubdomain").value
    ) {
      if (typeof window.LavdinToast !== "undefined")
        window.LavdinToast.error("Vyplňte povinné polia (názov a subdoména).");
      return;
    }

    const btn = document.getElementById("btnSaveCompany");
    const origHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Ukladám...';
    btn.disabled = true;

    const fd = new FormData(document.getElementById("companyForm"));
    fd.append("action", action);
    fd.append(
      "csrf_token",
      document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        "",
    );

    fetch("/api/superadmin/companies-action", { method: "POST", body: fd })
      .then((res) => res.json())
      .then((res) => {
        if (res.success) {
          if (typeof window.LavdinToast !== "undefined")
            window.LavdinToast.success("Uložené");
          bootstrap.Modal.getInstance(
            document.getElementById("companyModal"),
          ).hide();
          this.loadData();
        } else {
          if (typeof window.LavdinToast !== "undefined")
            window.LavdinToast.error(res.error || "Nastala chyba pri ukladaní");
        }
      })
      .catch((err) => {
        console.error(err);
        if (typeof window.LavdinToast !== "undefined")
          window.LavdinToast.error("Chyba spojenia");
      })
      .finally(() => {
        btn.innerHTML = origHtml;
        btn.disabled = false;
      });
  },

  toggleStatus(id, currentStatus) {
    let msg =
      currentStatus === "suspended"
        ? "Naozaj chcete aktivovať túto spoločnosť?"
        : "Naozaj chcete pozastaviť túto spoločnosť?";
    if (!confirm(msg)) return;

    const fd = new FormData();
    fd.append("action", "toggle_status");
    fd.append(
      "csrf_token",
      document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        "",
    );
    fd.append("company_id", id);
    fd.append("current_status", currentStatus);

    fetch("/api/superadmin/companies-action", { method: "POST", body: fd })
      .then((res) => res.json())
      .then((res) => {
        if (res.success) {
          if (typeof window.LavdinToast !== "undefined")
            window.LavdinToast.success("Stav zmenený");
          this.loadData();
        } else {
          if (typeof window.LavdinToast !== "undefined")
            window.LavdinToast.error("Nepodarilo sa zmeniť stav");
        }
      });
  },

  activateTrial(id) {
    if (
      !confirm(
        "Naozaj chcete predčasne ukončiť trial a aktivovať plnú verziu na 30 dní pre túto spoločnosť?",
      )
    )
      return;

    const fd = new FormData();
    fd.append("action", "activate_trial");
    fd.append(
      "csrf_token",
      document.querySelector('meta[name="csrf-token"]')?.content || "",
    );
    fd.append("company_id", id);

    fetch("/api/superadmin/companies-action", { method: "POST", body: fd })
      .then((res) => res.json())
      .then((res) => {
        if (res.success) {
          if (typeof window.LavdinToast !== "undefined")
            window.LavdinToast.success("Trial ukončený, plná verzia aktivovaná na 30 dní");
          this.loadData();
        } else {
          if (typeof window.LavdinToast !== "undefined")
            window.LavdinToast.error("Nepodarilo sa aktivovať verziu");
        }
      });
  },

  deleteCompany(id) {
    if (
      !confirm(
        "Naozaj chcete zmazať túto spoločnosť? Vymažú sa všetky služby, rezervácie aj zamestnanci. Táto akcia je absolútne nezvratná!",
      )
    )
      return;

    const fd = new FormData();
    fd.append("action", "delete");
    fd.append(
      "csrf_token",
      document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        document.querySelector('meta[name="csrf-token"]')?.content ||
        "" ||
        "",
    );
    fd.append("company_id", id);

    fetch("/api/superadmin/companies-action", { method: "POST", body: fd })
      .then((res) => res.json())
      .then((res) => {
        if (res.success) {
          if (typeof window.LavdinToast !== "undefined")
            window.LavdinToast.success("Spoločnosť zmazaná");
          this.loadData();
        } else {
          if (typeof window.LavdinToast !== "undefined")
            window.LavdinToast.error(
              res.error || "Nepodarilo sa zmazať spoločnosť",
            );
        }
      });
  },
};

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", function () {
    SuperAdminCompanies.init();
  });
} else {
  SuperAdminCompanies.init();
}

window.addEventListener("lavdin:pageLoaded", function () {
  SuperAdminCompanies.init();
});
