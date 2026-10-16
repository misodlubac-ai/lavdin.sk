window.enrollCourse = function(knowledgeId) {
    if(!window.LAVDIN || !window.LAVDIN.IS_LOGGED_IN) {
        if (typeof LavdinToast !== 'undefined') LavdinToast.error('Pre zápis na kurz sa prosím prihláste.');
        else alert('Pre zápis na kurz sa prosím prihláste.');
        return;
    }
    
    fetch('/api/customer/enroll-knowledge', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        },
        body: JSON.stringify({ knowledge_id: knowledgeId })
    })
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            if (typeof LavdinToast !== 'undefined') LavdinToast.success('Úspešne ste sa zapísali na kurz!');
            else alert('Úspešne ste sa zapísali na kurz!');
            setTimeout(() => window.location.reload(), 1500);
        } else {
            if (typeof LavdinToast !== 'undefined') LavdinToast.error(res.message || res.error || 'Nepodarilo sa zapísať na kurz.');
            else alert(res.message || res.error || 'Nepodarilo sa zapísať na kurz.');
        }
    })
    .catch(err => {
        console.error(err);
        if (typeof LavdinToast !== 'undefined') LavdinToast.error('Chyba pri spracovaní zápisu.');
        else alert('Chyba pri spracovaní zápisu.');
    });
};

document.addEventListener('click', function(e) {
    const btn = e.target.closest('.js-enroll-course');
    if (btn) {
        e.preventDefault();
        window.enrollCourse(btn.dataset.id);
    }
});
