function openLocationModal(type, data = null) {
    const title = document.getElementById('locationModalTitle');
    const action = document.getElementById('loc_action');
    const locId = document.getElementById('loc_id');
    const locName = document.getElementById('loc_name');
    const locAddress = document.getElementById('loc_address');
    const locCity = document.getElementById('loc_city');
    const locZip = document.getElementById('loc_zip');
    const locPrimary = document.getElementById('loc_is_primary');

    if (type === 'edit' && data) {
        title.textContent = 'Upraviť pobočku';
        action.value = 'update_location';
        locId.value = data.id;
        locName.value = data.name || '';
        locAddress.value = data.address || '';
        locCity.value = data.city || '';
        locZip.value = data.zip || '';
        locPrimary.checked = (data.is_primary == 1);
    } else {
        title.textContent = 'Pridať pobočku';
        action.value = 'add_location';
        locId.value = '';
        locName.value = '';
        locAddress.value = '';
        locCity.value = '';
        locZip.value = '';
        locPrimary.checked = false;
    }
}

function deleteLocation(id) {
    if (confirm('Naozaj chcete odstrániť túto pobočku?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '?view=locations#v-pills-locations';
        form.style.display = 'none';

        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = 'csrf_token';
        csrf.value = (typeof window.lavdinCsrfToken !== 'undefined' ? window.lavdinCsrfToken : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''));

        const action = document.createElement('input');
        action.type = 'hidden';
        action.name = 'action';
        action.value = 'delete_location';

        const locId = document.createElement('input');
        locId.type = 'hidden';
        locId.name = 'location_id';
        locId.value = id;

        form.appendChild(csrf);
        form.appendChild(action);
        form.appendChild(locId);
        document.body.appendChild(form);
        form.submit();
    }
}

document.addEventListener('click', function(e) {
    if (e.target.closest('#locationSubmitBtn')) {
        e.preventDefault();
        const locName = document.getElementById('loc_name');
        if (!locName.value.trim()) {
            locName.reportValidity();
            return;
        }
        
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '?view=locations#v-pills-locations';
        form.style.display = 'none';
        
        const wrapper = document.getElementById('locationFormWrapper');
        const inputs = wrapper.querySelectorAll('input');
        inputs.forEach(input => {
            if (input.name === 'csrf_token') return;
            if (input.type === 'checkbox' && !input.checked) return;
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = input.name;
            hidden.value = input.type === 'checkbox' ? 'on' : input.value;
            form.appendChild(hidden);
        });
        
        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = 'csrf_token';
        csrf.value = (typeof window.lavdinCsrfToken !== 'undefined' ? window.lavdinCsrfToken : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''));
        form.appendChild(csrf);
        
        document.body.appendChild(form);
        form.submit();
    } else if (e.target.closest('.btn-add-location')) {
        openLocationModal('add');
    } else if (e.target.closest('.btn-edit-location')) {
        const btn = e.target.closest('.btn-edit-location');
        const locData = JSON.parse(btn.getAttribute('data-location'));
        openLocationModal('edit', locData);
    } else if (e.target.closest('.btn-delete-location')) {
        const btn = e.target.closest('.btn-delete-location');
        const locId = btn.getAttribute('data-location-id');
        deleteLocation(locId);
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('locationModal');
    if (modal && modal.parentNode) {
        document.body.appendChild(modal);
    }
});
