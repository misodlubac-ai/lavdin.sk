(function() {
    if (window.__communityRulesModalInitialized) {
        return;
    }
    window.__communityRulesModalInitialized = true;

    var communityRulesOriginalCallback = null;

    window.promptCommunityRules = function(callbackOrAction) {
        if (typeof callbackOrAction === 'function') {
            communityRulesOriginalCallback = callbackOrAction;
        } else {
            communityRulesOriginalCallback = null;
        }
        
        var chk = document.getElementById('acceptCommunityRulesCheck');
        if (chk) chk.checked = false;
        var err = document.getElementById('communityRulesError');
        if (err) err.classList.add('d-none');
        
        var modalEl = document.getElementById('communityRulesModal');
        if (modalEl) {
            var myModal = bootstrap.Modal.getInstance(modalEl) || (typeof bootstrap.Modal.getOrCreateInstance === 'function' ? bootstrap.Modal.getOrCreateInstance(modalEl) : new bootstrap.Modal(modalEl));
            myModal.show();
        }
    };

    document.addEventListener('click', function(e) {
        const btn = e.target.closest('#btnAcceptCommunityRules');
        if (!btn) return;

        const modalWrapper = btn.closest('.modal-content');
        if (!modalWrapper) return;
        
        const checkbox = modalWrapper.querySelector('#acceptCommunityRulesCheck');
        const errorEl = modalWrapper.querySelector('#communityRulesError');

        if (checkbox && !checkbox.checked) {
            if (errorEl) errorEl.classList.remove('d-none');
            return;
        }
        
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ukladám...';
        
        const csrf = (typeof window.lavdinCsrfToken !== 'undefined') ? window.lavdinCsrfToken : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');

        fetch('/api/user/accept-community-rules', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({
                csrf_token: csrf
            })
        })
        .then(response => response.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            
            if (data.success || data.status === 'success') {
                var modalEl = btn.closest('.modal') || document.getElementById('communityRulesModal');
                const proceed = () => {
                    if (communityRulesOriginalCallback) {
                        communityRulesOriginalCallback();
                    } else {
                        window.location.reload();
                    }
                };

                if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    var modal = bootstrap.Modal.getInstance(modalEl) || (typeof bootstrap.Modal.getOrCreateInstance === 'function' ? bootstrap.Modal.getOrCreateInstance(modalEl) : null);
                    if (modal) {
                        modalEl.addEventListener('hidden.bs.modal', function onHidden() {
                            modalEl.removeEventListener('hidden.bs.modal', onHidden);
                            document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
                            document.body.classList.remove('modal-open');
                            document.body.style = '';
                            proceed();
                        });
                        modal.hide();
                        return;
                    }
                }
                
                // Fallback if modal instance not found
                proceed();
            } else {
                alert('Chyba: ' + (data.message || 'Nepodarilo sa uložiť súhlas.'));
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            alert('Chyba spojenia.');
        });
    });

    function checkAutoPromptCommunityRules() {
        if ((window.LAVDIN && window.LAVDIN.PROMPT_COMMUNITY_RULES) || window.PROMPT_COMMUNITY_RULES) {
            if (typeof window.promptCommunityRules === 'function') {
                window.promptCommunityRules();
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', checkAutoPromptCommunityRules);
    } else {
        checkAutoPromptCommunityRules();
    }
})();

