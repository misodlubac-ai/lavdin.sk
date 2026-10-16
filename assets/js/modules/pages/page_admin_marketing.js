(function() {
    const _lavdin_init = function() {
        
    const form = document.getElementById('marketingSettingsForm');
    if (!form) return;
    
    let isDirty = false;
    
    form.addEventListener('change', function() {
        isDirty = true;
    
    });
    
    form.addEventListener('input', function() {
        isDirty = true;
    });

    document.getElementById('saveMarketingSettingsBtn')?.addEventListener('click', function() {
        isDirty = false;
        // The actual save logic should already be handled in a global or module JS file
    });
    
    window.addEventListener('beforeunload', function(e) {
        if (isDirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
};
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', _lavdin_init);
    } else {
        _lavdin_init();
    }
})();
