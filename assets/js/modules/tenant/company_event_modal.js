function initCompanyEventModal() {
    const sideCard = document.getElementById('EventSideCard');
    const showResBtn = document.getElementById('sideCardShowResBtn');
    const resForm = document.getElementById('sideCardResForm');
    const mainContent = document.getElementById('sideCardContent');
    const backBtn = document.getElementById('sideCardBackBtn');
    const submitBtn = document.getElementById('sideCardSubmitBtn');
    const successContent = document.getElementById('sideCardSuccess');

    // Show Side Card with delay
    setTimeout(() => {
        sideCard?.classList.add('active');
    }, 1000);

    // Prevent duplicate event listeners if initialized multiple times on same DOM
    const closeBtn = document.getElementById('closeSideCardBtn');
    if (closeBtn && !closeBtn.dataset.listenerAttached) {
        closeBtn.dataset.listenerAttached = 'true';
        closeBtn.addEventListener('click', () => {
            sideCard?.classList.remove('active');
        });
    }

    // Show/Hide Reservation Form
    if (showResBtn && !showResBtn.dataset.listenerAttached) {
        showResBtn.dataset.listenerAttached = 'true';
        showResBtn.addEventListener('click', () => {
            mainContent.style.display = 'none';
            resForm.classList.add('active');
        });
    }

    if (backBtn && !backBtn.dataset.listenerAttached) {
        backBtn.dataset.listenerAttached = 'true';
        backBtn.addEventListener('click', () => {
            resForm.classList.remove('active');
            mainContent.style.display = 'block';
        });
    }

    // Submit Reservation
    if (submitBtn && !submitBtn.dataset.listenerAttached) {
        submitBtn.dataset.listenerAttached = 'true';
        submitBtn.addEventListener('click', () => {
            const nameEl = document.getElementById('s_res_name');
            const emailEl = document.getElementById('s_res_email');
            const notesEl = document.getElementById('s_res_notes');

            const name = nameEl ? nameEl.value.trim() : '';
            const email = emailEl ? emailEl.value.trim() : '';
            const notes = notesEl ? notesEl.value.trim() : '';

            const isLoggedIn = submitBtn.dataset.loggedIn === 'true';
            if (!isLoggedIn && (!name || !email)) return alert('Vyplňte prosím meno a email.');

            submitBtn.disabled = true;
            fetch('/api/reservation/reserve-event', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': (document.querySelector('meta[name="csrf-token"]')?.content || '')
                },
                body: JSON.stringify({
                    event_id: parseInt(submitBtn.dataset.eventId),
                    company_id: parseInt(submitBtn.dataset.companyId),
                    name,
                    email,
                    notes,
                    csrf_token: (document.querySelector('meta[name="csrf-token"]')?.content || '')
                })
            })
                .then(r => r.json())
                .then(d => {
                    if (d.success) {
                        resForm.classList.remove('active');
                        successContent.classList.add('active');
                    } else {
                        alert(d.error || 'Nastala chyba.');
                        submitBtn.disabled = false;
                    }
                })
                .catch(() => {
                    alert('Chyba spojenia.');
                    submitBtn.disabled = false;
                });
        });
    }

    const sideCardCloseSuccessBtn = document.getElementById('sideCardCloseSuccessBtn');
    if (sideCardCloseSuccessBtn && !sideCardCloseSuccessBtn.dataset.listenerAttached) {
        sideCardCloseSuccessBtn.dataset.listenerAttached = 'true';
        sideCardCloseSuccessBtn.addEventListener('click', () => {
            sideCard?.classList.remove('active');
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCompanyEventModal);
} else {
    initCompanyEventModal();
}
window.addEventListener('lavdin:pageLoaded', initCompanyEventModal);
