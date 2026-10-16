window.LavdinDOMReady(() => {
    document.getElementById('show-customer-setup-btn')?.addEventListener('click', function () {
        document.getElementById('role-selection').style.display = 'none';
        document.getElementById('customer-setup').style.display = 'block';
    });

    document.getElementById('back-to-roles-btn')?.addEventListener('click', function () {
        document.getElementById('role-selection').style.display = 'flex';
        document.getElementById('customer-setup').style.display = 'none';
    });
});
