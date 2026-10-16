window.LavdinSidebarAccordions = {
    init: function () {
        document.querySelectorAll('[data-accordion-toggle]').forEach(trigger => {
            if (trigger._accInited) return;
            trigger._accInited = true;
            const targetId = trigger.getAttribute('data-accordion-toggle');
            const acc = document.getElementById(targetId);
            if (!acc) return;
            // Restore state — but if PHP already set it active, keep open
            const stored = localStorage.getItem('sidebar_acc_' + targetId);
            if (stored === 'closed') acc.classList.remove('active');
            else if (stored === 'open') acc.classList.add('active');
            trigger.addEventListener('click', function (e) {
                e.preventDefault();
                acc.classList.toggle('active');
                localStorage.setItem('sidebar_acc_' + targetId, acc.classList.contains('active') ? 'open' : 'closed');
            });
        });
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.LavdinSidebarAccordions.init);
} else {
    window.LavdinSidebarAccordions.init();
}

window.addEventListener('lavdin:pageLoaded', window.LavdinSidebarAccordions.init);
