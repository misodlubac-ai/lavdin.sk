
document.addEventListener('DOMContentLoaded', function() {
    const coreIds = ['mod_booking', 'mod_catalog', 'mod_website'];
    const toggles = coreIds.map(id => document.getElementById(id)).filter(Boolean);
    const form = document.querySelector('form');

    toggles.forEach(toggle => {
        // @ts-ignore
        toggle.addEventListener('change', function(e) {
            const anyChecked = coreIds.some(id => {
                const el = document.getElementById(id);
                // @ts-ignore
                return el && el.checked;
            });
            if (!anyChecked) {
                alert('Aspoň jeden z produktov (Rezervácie, Katalóg alebo Web) musí zostať aktívny.');
                // @ts-ignore
                this.checked = true;
            }
        });
    });

    if (form) {
        form.addEventListener('submit', function(e) {
            const anyChecked = coreIds.some(id => {
                const el = document.getElementById(id);
                // @ts-ignore
                return el && el.checked;
            });
            if (!anyChecked) {
                e.preventDefault();
                alert('Aspoň jeden z produktov (Rezervácie, Katalóg alebo Web) musí zostať aktívny.');
            }
        });
    }
});
