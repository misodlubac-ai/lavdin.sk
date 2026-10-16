(function() {
    let reportModal = null;

    function getModalInstance() {
        const modalEl = document.getElementById('reportContentModal');
        if (!modalEl) return null;
        
        if (reportModal && !document.body.contains(reportModal._element)) {
            try { reportModal.dispose(); } catch(e) {}
            reportModal = null;
        }
        
        if (!reportModal) {
            reportModal = new bootstrap.Modal(modalEl);
        }
        return reportModal;
    }

    document.addEventListener('click', function(e) {
        const openBtn = e.target.closest('.report-post-btn');
        if (openBtn) {
            e.preventDefault();
            const modal = getModalInstance();
            if (!modal) return;
            
            document.getElementById('reportContentType').value = openBtn.dataset.contentType || 'forum_post';
            document.getElementById('reportContentId').value = openBtn.dataset.postId || '';
            document.getElementById('reportContentUrl').value = openBtn.dataset.contentUrl || window.location.href;
            
            document.getElementById('reportReasonCategory').value = '';
            document.getElementById('reportDetails').value = '';
            document.getElementById('reportErrorMsg').classList.add('d-none');
            
            modal.show();
            return;
        }

        const submitBtn = e.target.closest('#btnSubmitReport');
        if (submitBtn) {
            e.preventDefault();
            
            const form = document.getElementById('reportContentForm');
            const reasonCategory = document.getElementById('reportReasonCategory').value;
            const errorMsg = document.getElementById('reportErrorMsg');
            
            if (!reasonCategory) {
                errorMsg.textContent = 'Prosím, vyberte dôvod nahlásenia.';
                errorMsg.classList.remove('d-none');
                return;
            }
            errorMsg.classList.add('d-none');
            
            if (form && !form.checkValidity()) {
                form.reportValidity();
                return;
            }
            
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Odosielam...';
            
            const csrf = (typeof window.lavdinCsrfToken !== 'undefined') ? window.lavdinCsrfToken : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
            
            const payload = {
                content_type: document.getElementById('reportContentType').value,
                content_id: document.getElementById('reportContentId').value,
                content_url: document.getElementById('reportContentUrl').value,
                reason_category: document.getElementById('reportReasonCategory').value,
                details: document.getElementById('reportDetails').value,
                csrf_token: csrf
            };

            fetch('/api/user/report-content', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                
                if (data.success || data.status === 'success') {
                    const modal = getModalInstance();
                    if (modal) modal.hide();
                    
                    if (window.LavdinNotifications && typeof window.LavdinNotifications.showToast === 'function') {
                        window.LavdinNotifications.showToast('Úspech', 'Ďakujeme za nahlásenie. Obsah skontrolujeme.');
                    } else {
                        alert('Ďakujeme za nahlásenie. Obsah skontrolujeme.');
                    }
                } else {
                    const err = document.getElementById('reportErrorMsg');
                    err.textContent = data.message || 'Nepodarilo sa odoslať nahlásenie.';
                    err.classList.remove('d-none');
                }
            })
            .catch(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                const errMsg = document.getElementById('reportErrorMsg');
                errMsg.textContent = 'Chyba spojenia.';
                errMsg.classList.remove('d-none');
            });
        }
    });
})();
