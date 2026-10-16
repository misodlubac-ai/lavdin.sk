const PublicProfile = {
    init: function(container) {
        if (!container) return;
        const userId = container.dataset.userId;
        if (!userId || userId === "false") return;

        fetch(`/api/user/profile?id=${userId}`)
            .then(res => {
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const ct = res.headers.get('content-type') || '';
                if (!ct.includes('application/json')) throw new Error('Server returned non-JSON response');
                return res.json();
            })
            .then(data => {
                if (!data.success) {
                    container.innerHTML = `
                        <div class="container py-5" style="padding-top: 120px !important;">
                            <div class="card shadow mx-auto rounded-1" style="max-width: 500px;">
                                <div class="card-body p-5 text-center">
                                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex align-items-center justify-content-center mb-4" style="width: 80px; height: 80px;">
                                        <i class="fas fa-user-slash fa-3x"></i>
                                    </div>
                                    <h3 class="fw-bold mb-3">Profil nenájdený</h3>
                                    <p class="text-muted mb-4">${data.error || 'Ospravedlňujeme sa, ale používateľský profil, ktorý sa snažíte zobraziť, neexistuje alebo bol zmazaný.'}</p>
                                    <a href="/" class="btn btn-primary px-4 py-2 rounded-pill fw-bold shadow-sm">
                                        <i class="fas fa-home me-2"></i>Späť na domovskú stránku
                                    </a>
                                </div>
                            </div>
                        </div>`;
                    return;
                }

                const p = data.data;
                document.title = `${p.user.display_name} - Profil - Lavdin`;

                // Header HTML
                let roleBadge = '';
                if (p.user.role === 'superadmin') roleBadge = `<span class="badge rounded-pill bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-1">Super Administrátor</span>`;
                else if (p.user.role === 'company_admin') roleBadge = `<span class="badge rounded-pill bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-1">Majiteľ prevádzky</span>`;
                else if (p.user.role === 'employee') roleBadge = `<span class="badge rounded-pill bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 py-1">Zamestnanec</span>`;
                else roleBadge = `<span class="badge rounded-pill text-secondary border px-3 py-1">Člen komunity</span>`;

                let companyInfo = '';
                if ((p.user.role === 'company_admin' || p.user.role === 'employee') && p.user.company_name) {
                    const label = p.user.role === 'company_admin' ? 'Prevádzkuje firmu:' : 'Zamestnanec vo firme:';
                    companyInfo = `<div class="mb-3"><span class="text-muted fw-bold me-2">${label}</span><a href="/katalog/${p.user.company_slug}" class="fw-bold text-decoration-none">${p.user.company_name}</a></div>`;
                }

                let messageBtn = window.LAVDIN_CURRENT_USER_ID && String(window.LAVDIN_CURRENT_USER_ID) !== String(p.user.id) ? 
                    `<button class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm" onclick="LavdinChatCore.openChat(${p.user.id}, '${p.user.display_name.replace(/'/g, "\\'")}')"><i class="far fa-paper-plane me-2"></i>Poslať správu</button>
                    <button class="btn btn-outline-danger rounded-pill px-4 fw-bold shadow-sm report-post-btn" data-content-type="user_profile" data-post-id="${p.user.id}" data-content-url="/profile?id=${p.user.id}"><i class="fas fa-flag me-2"></i>Nahlásiť</button>` : 
                    '';

                let avatarHtml = p.user.avatar ?
                    `<img src="${p.user.avatar}" class="profile-avatar-circle">` :
                    `<div class="profile-avatar-circle d-flex align-items-center justify-content-center fw-bold fs-1" style="background:${p.user.avatar_color};">${p.user.initial}</div>`;

                const headerWrapper = document.getElementById('profileHeaderWrapper');
                if (headerWrapper) {
                    headerWrapper.innerHTML = `
                <div class="d-flex flex-column flex-md-row align-items-center align-items-md-end gap-4">
                    <div class="position-relative flex-shrink-0">${avatarHtml}</div>
                    <div class="text-center text-md-start flex-grow-1">
                        <h1 class="fw-bold mb-2" style="letter-spacing:-1px; font-size: 2.2rem;">${p.user.display_name}</h1>
                        <div class="d-flex flex-wrap justify-content-center justify-content-md-start align-items-center gap-3 mb-3" style="font-size:0.9rem;">
                            <span class="text-muted fw-bold"><i class="far fa-calendar-alt me-2 text-primary"></i>Člen od ${p.user.member_since}</span>
                            ${roleBadge}
                        </div>
                        ${companyInfo}
                        <div class="mt-3">
                            ${messageBtn}
                        </div>
                    </div>  
                    <div class="d-flex gap-3 mt-4 mt-md-0 flex-shrink-0 flex-wrap justify-content-center">
                        <div class="stats-box">
                            <div class="fw-bold mb-1 text-primary" style="font-size:1.6rem;letter-spacing:-1px;">${p.stats.topics}</div>
                            <div class="text-muted" style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:1.5px;">Témy</div>
                        </div>
                        <div class="stats-box">
                            <div class="fw-bold mb-1 text-success" style="font-size:1.6rem;letter-spacing:-1px;">${p.stats.posts}</div>
                            <div class="text-muted" style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:1.5px;">Príspevky</div>
                        </div>
                        <div class="stats-box">
                            <div class="fw-bold mb-1 text-warning" style="font-size:1.6rem;letter-spacing:-1px;">${p.stats.reviews}</div>
                            <div class="text-muted" style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:1.5px;">Recenzie</div>
                        </div>
                        <div class="stats-box">
                            <div class="fw-bold mb-1 text-danger" style="font-size:1.6rem;letter-spacing:-1px;">${p.stats.reservations}</div>
                            <div class="text-muted" style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:1.5px;">Rezervácie</div>
                        </div>
                    </div>
                </div>
            `;
                }

                // Topics
                let topicsHtml = '';
                if (p.activity.topics.length === 0) {
                    topicsHtml = `
                <div class="p-5 text-center text-muted">
                    <i class="fas fa-ghost fa-2x mb-3 d-block opacity-25"></i>
                    <p class="mb-0 small fw-bold">Žiadne témy zatiaľ neboli vytvorené.</p>
                </div>`;
                } else {
                    topicsHtml = p.activity.topics.map(t => `
                <a href="/topic?id=${t.id}" class="profile-activity-item">
                    <div class="fw-bold mb-2" style="font-size:1rem;">${t.title}</div>
                    <div class="d-flex align-items-center flex-wrap gap-3 text-muted" style="font-size:0.8rem;font-weight:500;">
                        <span><i class="far fa-folder me-2 text-primary opacity-75"></i>${t.category_name}</span>
                        <span><i class="far fa-clock me-2 text-warning opacity-75"></i>${t.date_formatted}</span>
                        <span><i class="far fa-comment me-2 text-success opacity-75"></i>${t.replies} ${t.replies == 1 ? 'odpoveď' : (t.replies >= 2 && t.replies <= 4 ? 'odpovede' : 'odpovedí')}</span>
                </a>
            `).join('');
                }
                const topicsWrapper = document.getElementById('profileTopicsWrapper');
                if (topicsWrapper) {
                    topicsWrapper.classList.replace('p-0', 'p-4');
                    topicsWrapper.classList.add('pt-2');
                    topicsWrapper.innerHTML = topicsHtml;
                }

                // Posts
                let postsHtml = '';
                if (p.activity.posts.length === 0) {
                    postsHtml = `
                <div class="p-5 text-center text-muted">
                    <i class="fas fa-comment-slash fa-2x mb-3 d-block opacity-25"></i>
                    <p class="mb-0 small fw-bold">Zatiaľ žiadne odpovede v diskusiách.</p>
                </div>`;
                } else {
                    postsHtml = p.activity.posts.map(post => `
                <a href="/topic?id=${post.topic_id}" class="profile-activity-item">
                    <div class="small fw-bold mb-2 text-primary text-uppercase" style="letter-spacing:0.5px;">RE: ${post.topic_title}</div>
                    <div class="text-truncate small mb-2 text-muted fw-500">${post.content_preview}</div>
                    <div style="font-size:0.8rem;" class="text-muted fw-500"><i class="far fa-clock me-2 text-warning opacity-75"></i>${post.date_formatted}</div>
                </a>
            `).join('');
                }
                const postsWrapper = document.getElementById('profilePostsWrapper');
                if (postsWrapper) {
                    postsWrapper.classList.replace('p-0', 'p-4');
                    postsWrapper.classList.add('pt-2');
                    postsWrapper.innerHTML = postsHtml;
                }

            })
            .catch(err => {
                console.error(err);
                if (container) container.innerHTML = `<div class="container py-5 text-center text-danger"><h3>Chyba pri načítaní profilu</h3></div>`;
            });
    }
};

const initPublicProfile = () => {
    const el = document.querySelector('[data-controller="public-profile"]');
    if (el) PublicProfile.init(el);
};

window.addEventListener('lavdin:pageLoaded', initPublicProfile);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPublicProfile);
} else {
    initPublicProfile();
}
