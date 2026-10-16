(function () {
  "use strict";

  if (window._lavdinCourseAbortController) {
    window._lavdinCourseAbortController.abort();
  }
  window._lavdinCourseAbortController = new AbortController();
  const { signal } = window._lavdinCourseAbortController;

  document.addEventListener(
    "click",
    function (e) {
      const saveBtn = e.target.closest("#saveCourseBtn");
      if (saveBtn) {
        const form = document.getElementById("createCourseForm");
        if (form) {
          if (!form.checkValidity()) {
            form.reportValidity();
            return;
          }
          const formData = new FormData(form);
          const data = Object.fromEntries(formData.entries());
          data.price = parseFloat(data.price);
          data.is_active = editForm.querySelector('input[name="is_active"]').checked ? 1 : 0;
          data.is_active = form.querySelector('input[name="is_active"]').checked ? 1 : 0;
          data.company_id = parseInt(data.company_id);

          saveBtn.disabled = true;
          saveBtn.innerHTML =
            '<i class="fas fa-spinner fa-spin"></i> Vytváram...';

          fetch("/api/knowledges/create", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(data),
          })
            .then((res) => res.json())
            .then((res) => {
              if (res.success) {
                if (typeof window.LavdinToast !== "undefined")
                  window.LavdinToast.success("Vytvorené");
                setTimeout(() => window.location.reload(), 1000);
              } else {
                if (typeof window.LavdinToast !== "undefined")
                  window.LavdinToast.error(res.message);
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Vytvoriť';
              }
            })
            .catch((err) => {
              console.error(err);
              if (typeof window.LavdinToast !== "undefined")
                window.LavdinToast.error("Chyba");
              saveBtn.disabled = false;
              saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Vytvoriť';
            });
        }
      }

      const updateBtn = e.target.closest("#updateCourseBtn");
      if (updateBtn) {
        const editForm = document.getElementById("editCourseForm");
        if (editForm) {
          if (!editForm.checkValidity()) {
            editForm.reportValidity();
            return;
          }

          const formData = new FormData(editForm);
          const data = Object.fromEntries(formData.entries());
          data.price = parseFloat(data.price);
          data.is_active = editForm.querySelector('input[name="is_active"]').checked ? 1 : 0;
          data.is_active = form.querySelector('input[name="is_active"]').checked ? 1 : 0;
          data.company_id = parseInt(data.company_id);

          updateBtn.disabled = true;
          updateBtn.innerHTML =
            '<i class="fas fa-spinner fa-spin"></i> Ukladám...';

          fetch("/api/knowledges/update", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(data),
          })
            .then((res) => res.json())
            .then((res) => {
              if (res.success) {
                if (typeof window.LavdinToast !== "undefined")
                  window.LavdinToast.success("Uložené");
                setTimeout(() => window.location.reload(), 1000);
              } else {
                if (typeof window.LavdinToast !== "undefined")
                  window.LavdinToast.error(res.message);
                updateBtn.disabled = false;
                updateBtn.innerHTML = '<i class="fas fa-save me-1"></i> Uložiť';
              }
            })
            .catch((err) => {
              console.error(err);
              if (typeof window.LavdinToast !== "undefined")
                window.LavdinToast.error("Chyba");
              updateBtn.disabled = false;
              updateBtn.innerHTML = '<i class="fas fa-save me-1"></i> Uložiť';
            });
        }
      }
      const editCourseBtn = e.target.closest(".js-edit-course-btn");
      if (editCourseBtn) {
        const course = JSON.parse(editCourseBtn.dataset.course);
        document.getElementById("editCourseId").value = course.id;
        document.getElementById("editCourseName").value = course.name;
        document.getElementById("editCourseDesc").value =
          course.description || "";
        document.getElementById("editCoursePrice").value = course.price;
        document.getElementById("editCourseActive").checked = (course.is_active == 1);

        try {
          const editModal = bootstrap.Modal.getOrCreateInstance(
            document.getElementById("editCourseModal"),
          );
          editModal.show();
        } catch (e) {
          console.warn("LAVDIN: Failed to show modal via JS", e);
        }
      }

      const deleteCourseBtn = e.target.closest(".js-delete-course-btn");
      if (deleteCourseBtn) {
        const courseId = deleteCourseBtn.dataset.courseId;
        if (
          confirm(
            "Naozaj chcete vymazať tento kurz? Týmto sa odstránia aj všetky lekcie. Táto akcia je nevratná.",
          )
        ) {
          const companyId = document.querySelector(
            'input[name="company_id"]',
          ).value;
          fetch("/api/knowledges/delete", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id: courseId, company_id: companyId }),
          })
            .then((res) => res.json())
            .then((res) => {
              if (res.success) {
                if (typeof window.LavdinToast !== "undefined")
                  window.LavdinToast.success("Zmazané");
                setTimeout(() => window.location.reload(), 1000);
              } else {
                if (typeof window.LavdinToast !== "undefined")
                  window.LavdinToast.error(res.message);
                else alert(res.message);
              }
            })
            .catch((err) => console.error(err));
        }
      }
    },
    { signal },
  );
})();
