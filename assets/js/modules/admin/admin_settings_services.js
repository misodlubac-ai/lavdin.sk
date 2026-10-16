(function () {
  "use strict";

  function initServicesLogic() {
    if (!document.querySelector(".settings-main-container")) return;

    const controller = new AbortController();
    if (window.Lavdin) {
      window.Lavdin.registerCleanup(() => controller.abort());
    }

    /**
     * SERVICES MODULE LOGIC
     */
    const isFixedSlotSwitch = document.getElementById("is_fixed_slot_add_set");
    const fixedSlotsContainer = document.getElementById("fixedSlotsContainer");

    if (isFixedSlotSwitch) {
      isFixedSlotSwitch.addEventListener("change", function () {
        fixedSlotsContainer.classList.toggle("d-none", !this.checked);
      });
    }

    const addSvcBtn = document.getElementById("btnAddSvcToggle");
    const addSvcCollapse = document.getElementById("collapseAddSvc");
    if (
      addSvcBtn &&
      addSvcCollapse &&
      typeof bootstrap !== "undefined" &&
      bootstrap.Collapse
    ) {
      addSvcCollapse.addEventListener("show.bs.collapse", () => {
        addSvcBtn.classList.replace("btn-primary", "btn-danger");
        const span = addSvcBtn.querySelector("span");
        if (span) span.textContent = "Zavrieť";
        const icon = addSvcBtn.querySelector("i");
        if (icon) icon.classList.replace("fa-plus", "fa-times");
      });
      addSvcCollapse.addEventListener("hide.bs.collapse", () => {
        addSvcBtn.classList.replace("btn-danger", "btn-primary");
        const span = addSvcBtn.querySelector("span");
        if (span) span.textContent = "Pridať službu";
        const icon = addSvcBtn.querySelector("i");
        if (icon) icon.classList.replace("fa-times", "fa-plus");
      });
    }

    const btnAddFixedSlot = document.getElementById("btnAddFixedSlot");
    const slotsList = document.getElementById("slotsList");

    if (btnAddFixedSlot) {
      btnAddFixedSlot.addEventListener("click", function () {
        const div = document.createElement("div");
        div.className = "input-group input-group-sm mb-2";
        div.innerHTML = `
            <select name="new_fixed_slot_day[]" class="form-select">
                <option value="1">Pondelok</option>
                <option value="2">Utorok</option>
                <option value="3">Streda</option>
                <option value="4">Štvrtok</option>
                <option value="5">Piatok</option>
                <option value="6">Sobota</option>
                <option value="7">Nedeľa</option>
            </select>
            <input type="time" name="new_fixed_slot_time[]" class="form-control" value="08:00">
            <button type="button" class="btn btn-outline-danger btn-remove-slot"><i class="fas fa-times"></i></button>
        `;
        slotsList.appendChild(div);
      });
    }

    // Event delegation for dynamically added rows (stays on document)
    document.addEventListener(
      "click",
      function (e) {
        if (e.target.closest(".btn-remove-slot")) {
          e.target.closest(".input-group").remove();
        }

        if (e.target.closest(".btn-edit-service")) {
          const btn = e.target.closest(".btn-edit-service");
          document.getElementById("service_id_field").value = btn.dataset.id;
          document.querySelector('input[name="svc_name"]').value =
            btn.dataset.name;
          document.querySelector('select[name="svc_category_id"]').value =
            btn.dataset.category || "";
          document.querySelector('input[name="price"]').value =
            btn.dataset.price;
          document.querySelector('input[name="duration"]').value =
            btn.dataset.duration;
          document.querySelector('input[name="max_capacity"]').value =
            btn.dataset.capacity;
          document.querySelector('textarea[name="svc_description"]').value =
            btn.dataset.description;

          const isFixedCb = document.getElementById("is_fixed_slot_add_set");
          if (isFixedCb) {
            isFixedCb.checked = btn.dataset.isfixed === "1";
            isFixedCb.dispatchEvent(new Event("change"));
          }

          const isAddonCb = document.getElementById("is_addon_add_set");
          if (isAddonCb) isAddonCb.checked = btn.dataset.isaddon === "1";

          document
            .querySelectorAll(".svc-emp-checkbox")
            .forEach((cb) => (cb.checked = false));
          try {
            const emps = JSON.parse(btn.dataset.employees);
            emps.forEach((empId) => {
              const cb = document.getElementById("emp_" + empId);
              if (cb) cb.checked = true;
            });
          } catch (e) {}

          const formTitle = document.getElementById("serviceFormTitle");
          if (formTitle) formTitle.textContent = "Upraviť službu";
          const btnSubmit = document.getElementById("btnSubmitService");
          if (btnSubmit) btnSubmit.textContent = "Uložiť zmeny";
          const btnCancel = document.getElementById("btnCancelServiceEdit");
          if (btnCancel) btnCancel.style.display = "inline-block";

          const addSvcCollapse = document.getElementById("collapseAddSvc");
          if (
            addSvcCollapse &&
            typeof bootstrap !== "undefined" &&
            bootstrap.Collapse
          ) {
            try {
              bootstrap.Collapse.getOrCreateInstance(addSvcCollapse).show();
              addSvcCollapse.scrollIntoView({
                behavior: "smooth",
                block: "start",
              });
            } catch (e) {
              console.warn("LAVDIN: Collapse error", e);
            }
          }
        }

        if (e.target.closest("#btnCancelServiceEdit")) {
          document.getElementById("service_id_field").value = "";
          document.querySelector('input[name="svc_name"]').value = "";
          document.querySelector('select[name="svc_category_id"]').value = "";
          document.querySelector('input[name="price"]').value = "";
          document.querySelector('input[name="duration"]').value = "";
          document.querySelector('input[name="max_capacity"]').value = "1";
          document.querySelector('textarea[name="svc_description"]').value = "";

          const isFixedCb = document.getElementById("is_fixed_slot_add_set");
          if (isFixedCb) {
            isFixedCb.checked = false;
            isFixedCb.dispatchEvent(new Event("change"));
          }
          const isAddonCb = document.getElementById("is_addon_add_set");
          if (isAddonCb) isAddonCb.checked = false;

          document
            .querySelectorAll(".svc-emp-checkbox")
            .forEach((cb) => (cb.checked = false));

          const formTitle = document.getElementById("serviceFormTitle");
          if (formTitle) formTitle.textContent = "Pridať novú službu";
          const btnSubmit = document.getElementById("btnSubmitService");
          if (btnSubmit) btnSubmit.textContent = "Uložiť";
          e.target.style.display = "none";

          const addSvcCollapse = document.getElementById("collapseAddSvc");
          if (
            addSvcCollapse &&
            typeof bootstrap !== "undefined" &&
            bootstrap.Collapse
          ) {
            try {
              bootstrap.Collapse.getOrCreateInstance(addSvcCollapse).hide();
            } catch (e) {
              console.warn("LAVDIN: Collapse error", e);
            }
          }
        }

        if (e.target.closest(".btn-manage-slots")) {
          const btn = e.target.closest(".btn-manage-slots");
          const sid = btn.dataset.id;
          const row = document.getElementById("slots-row-" + sid);
          if (row) row.classList.toggle("d-none");
        }

        if (e.target.closest(".btn-add-slot-row")) {
          const btn = e.target.closest(".btn-add-slot-row");
          const sid = btn.dataset.id;
          const container = document.getElementById("slots-container-" + sid);
          if (container) {
            const div = document.createElement("div");
            div.className = "col-md-4 slot-item";
            div.innerHTML = `
                        <div class="input-group input-group-sm shadow-none">
                            <select name="fixed_slot_day[${sid}][]" class="form-select border-primary border-opacity-25" style="background:#fff">
                                <option value="1">Pondelok</option>
                                <option value="2">Utorok</option>
                                <option value="3">Streda</option>
                                <option value="4">Štvrtok</option>
                                <option value="5">Piatok</option>
                                <option value="6">Sobota</option>
                                <option value="7">Nedeľa</option>
                            </select>
                            <input type="time" name="fixed_slot_time[${sid}][]" class="form-control border-primary border-opacity-25" value="08:00" style="background:#fff">
                            <button type="button" class="btn btn-outline-danger btn-remove-slot"><i class="fas fa-times"></i></button>
                        </div>
                    `;
            container.appendChild(div);
          }
        }
      },
      { signal: controller.signal },
    );
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initServicesLogic);
  } else {
    initServicesLogic();
  }
  window.addEventListener("lavdin:pageLoaded", initServicesLogic);
})();
