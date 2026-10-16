(function () {
    "use strict";

    if (window._lavdinCategoryAbortController) {
        window._lavdinCategoryAbortController.abort();
    }
    window._lavdinCategoryAbortController = new AbortController();
    const { signal } = window._lavdinCategoryAbortController;

    document.addEventListener('change', function (e) {
        const categorySelect = e.target.closest('#fsCategory');
        if (categorySelect) {
            const fsAllSubcategories = window.LAVDIN?.FS_ALL_SUBCATEGORIES || {};
            const cat = categorySelect.value;
            const subSelect = document.getElementById('fsSubcategory');
            
            if (!subSelect) return;
            
            subSelect.innerHTML = '<option value="">-- Vyberte hlavnú kategóriu --</option>';
            if (cat && fsAllSubcategories[cat]) {
                fsAllSubcategories[cat].forEach(function (sub) {
                    const option = document.createElement('option');
                    option.value = sub;
                    option.textContent = sub;
                    subSelect.appendChild(option);
                });
            }
        }
    }, { signal });
})();
