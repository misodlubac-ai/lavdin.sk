(function() {
        const _lavdin_init = function() {
            const container = document.getElementById('modules-container');
            if (!container) return;
            const maxAllowed = parseInt(container.getAttribute('data-max'));
            const checkboxes = container.querySelectorAll('.module-checkbox');

            function updateCheckboxes() {
                if (maxAllowed >= 99) return;
                let checkedCount = 0;
                checkboxes.forEach(cb => {
                    if (cb.checked) checkedCount++;
                });
                checkboxes.forEach(cb => {
                    if (!cb.checked && checkedCount >= maxAllowed) {
                        cb.disabled = true;
                    } else {
                        cb.disabled = false;
                    }
                });
            }

            checkboxes.forEach(cb => {
                cb.addEventListener('change', updateCheckboxes);
            });
            updateCheckboxes();
        };
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', _lavdin_init);
        else _lavdin_init();
    })();
