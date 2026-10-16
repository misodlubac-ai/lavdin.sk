document.addEventListener('DOMContentLoaded', function() {
    const filterForms = document.querySelectorAll('form.res-filter-row');
    filterForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const from = this.querySelector('input[name=date_from]').value;
            const to = this.querySelector('input[name=date_to]').value;
            if (from && to && from > to) {
                alert('Dátum OD nemôže byť po dátume DO.');
                e.preventDefault();
                return false;
            }
        });
    });

    const dateFromInputs = document.querySelectorAll('input[name=date_from]');
    dateFromInputs.forEach(input => {
        input.addEventListener('change', function(e) {
            if (this.form) {
                const toInput = this.form.querySelector('input[name=date_to]');
                if (toInput) toInput.min = this.value;
            }
        });
    });

    const dateToInputs = document.querySelectorAll('input[name=date_to]');
    dateToInputs.forEach(input => {
        input.addEventListener('change', function(e) {
            if (this.form) {
                const fromInput = this.form.querySelector('input[name=date_from]');
                if (fromInput) fromInput.max = this.value;
            }
        });
    });
});
