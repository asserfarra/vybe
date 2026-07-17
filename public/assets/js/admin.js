// ASSER

// dit bestand regelt alle interacties op het admin paneel: gebruikers, posts en goedkeuren
const CSRF = document.body.dataset.csrf || '';

// wisselt naar een andere weergave in het admin paneel en laadt de bijbehorende data
function setView(view, el) {
    document.querySelectorAll('[id^="view-"]').forEach(v => v.style.display = 'none');
    document.querySelectorAll('.a-nav-item').forEach(n => n.classList.remove('active'));
    document.getElementById('view-' + view).style.display = 'block';
    el?.classList.add('active');

    if (view === 'users')   loadUsers();
    if (view === 'posts')   loadPosts();
    if (view === 'approve') loadPendingPosts();
}

// maakt een profielfoto of gekleurde initiaalcirkel voor in de gebruikerstabel
function adminAvatar(u, size) {
    if (u.avatar_path) {
        return `<img src="/assets/images/uploads/avatars/${encodeURIComponent(u.avatar_path)}" alt=""
                     style="width:${size}px;height:${size}px;border-radius:50%;object-fit:cover;flex-shrink:0;">`;
    }
    const gs = ['linear-gradient(135deg,#6366f1,#ec4899)','linear-gradient(135deg,#f59e0b,#ef4444)',
                 'linear-gradient(135deg,#10b981,#06b6d4)','linear-gradient(135deg,#8b5cf6,#3b82f6)',
                 'linear-gradient(135deg,#f43f5e,#f97316)'];
    let h = 0;
    for (let i = 0; i < u.username.length; i++) h = ((h << 5) - h + u.username.charCodeAt(i)) | 0;
    const g = gs[Math.abs(h) % gs.length];
    return `<div style="width:${size}px;height:${size}px;border-radius:50%;background:${g};display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:${Math.round(size*0.38)}px;flex-shrink:0;">${u.username[0].toUpperCase()}</div>`;
}

// haalt gebruikers op vanuit de api en tekent ze in een rij met acties
async function loadUsers(q = '') {
    const url = `/pages/admin-action.php?action=get_users&limit=50&q=${encodeURIComponent(q)}`;
    const res  = await fetch(url);
    const data = await res.json();
    const cont = document.getElementById('usersContent');
    if (!data.users?.length) { cont.innerHTML = '<p>Geen gebruikers gevonden.</p>'; return; }
    cont.innerHTML = data.users.map(u => `
        <div class="user-row" id="user-row-${u.id}">
            ${adminAvatar(u, 36)}
            <div class="user-info">
                <div class="name">${u.full_name}</div>
                <div class="email">${u.email} · @${u.username}</div>
            </div>
            ${u.is_admin ? '<span class="status-pill status-admin">Admin</span>' :
              u.is_banned ? '<span class="status-pill status-banned">Geband</span>' :
              '<span class="status-pill status-active">Actief</span>'}
            ${!u.is_admin ? `
            <button class="action-icon" onclick="setAdmin(${u.id},1)" title="Maak admin" style="color:#a78bfa;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </button>
            <button class="action-icon danger" onclick="banUser(${u.id},${u.is_banned?0:1})" title="${u.is_banned?'Unbannen':'Bannen'}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
            </button>` : `
            <button class="action-icon" onclick="setAdmin(${u.id},0)" title="Verwijder admin-rechten" style="color:#f59e0b;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="2" y1="2" x2="22" y2="22" stroke="#ef4444"/></svg>
            </button>`}
        </div>
    `).join('');
}

// filtert de gebruikerslijst terwijl je typt
function searchUsers(q) { if (document.getElementById('view-users').style.display !== 'none') loadUsers(q); }

// bant of ontbant een gebruiker na bevestiging en past de statusbadge meteen aan
async function banUser(userId, banned) {
    const action = banned ? 'Weet je zeker dat je deze gebruiker wil bannen?' : 'Gebruiker unbannen?';
    if (!confirm(action)) return;

    const res  = await fetch('/pages/admin-action.php?action=ban', {
        method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`user_id=${userId}&banned=${banned}&_csrf=${CSRF}`
    });
    const data = await res.json();
    if (data.ok) {
        const row = document.getElementById('user-row-' + userId);
        if (row) {
            const pill = row.querySelector('.status-pill');
            if (pill) { pill.className = `status-pill ${banned ? 'status-banned' : 'status-active'}`; pill.textContent = banned ? 'Geband' : 'Actief'; }
        }
    }
}

// zoekvertraging voor posts zodat we niet bij elke toets een request sturen
let postSearchTimer;

function searchPosts(q) {
    clearTimeout(postSearchTimer);
    postSearchTimer = setTimeout(() => loadPosts(q), 300);
}

// haalt posts op en toont ze als thumbnails met een verwijderknop
async function loadPosts(q = '') {
    const grid  = document.getElementById('postsGrid');
    const empty = document.getElementById('postsEmpty');
    const count = document.getElementById('postCount');
    grid.innerHTML = '<div style="grid-column:1/-1;padding:2rem;text-align:center;color:var(--text-tertiary);">Laden...</div>';
    empty.style.display = 'none';

    const res  = await fetch(`/pages/admin-action.php?action=get_posts&limit=60&q=${encodeURIComponent(q)}`);
    const data = await res.json();
    const posts = data.posts || [];

    count.textContent = posts.length + ' posts';

    if (!posts.length) {
        grid.innerHTML = '';
        empty.style.display = 'block';
        return;
    }

    grid.innerHTML = posts.map(p => `
        <div class="post-thumb" id="post-admin-${p.id}">
            <img src="/assets/images/uploads/posts/${encodeURIComponent(p.image_path)}" alt="" loading="lazy">
            <div class="post-thumb-overlay">
                <div class="post-thumb-meta">
                    <div class="post-thumb-user">@${p.username}</div>
                    <button class="post-thumb-del" onclick="deletePostAdmin(${p.id})">Verwijderen</button>
                </div>
            </div>
        </div>
    `).join('');
}

// verwijdert een post na bevestiging en haalt het element uit het dom
async function deletePostAdmin(postId) {
    if (!confirm('Post verwijderen? Dit kan niet ongedaan worden gemaakt.')) return;
    const res  = await fetch('/pages/admin-action.php?action=delete_post', {
        method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `post_id=${postId}&_csrf=${CSRF}`
    });
    const data = await res.json();
    if (data.ok) {
        document.getElementById('post-admin-' + postId)?.remove();
    }
}

// geeft of trekt adminrechten in van een gebruiker na bevestiging
async function setAdmin(userId, value) {
    const msg = value
        ? 'Weet je zeker dat je deze gebruiker admin-rechten wil geven?'
        : 'Admin-rechten intrekken van deze gebruiker?';
    if (!confirm(msg)) return;

    const res  = await fetch('/pages/admin-action.php?action=set_admin', {
        method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `user_id=${userId}&value=${value}&_csrf=${CSRF}`
    });
    const data = await res.json();
    if (data.ok) {
        loadUsers(); // refresh the list
    } else if (data.error === 'cannot_change_self') {
        alert('Je kunt je eigen admin-rechten niet wijzigen.');
    }
}

// haalt posts op die nog wachten op goedkeuring voor de landingspagina
async function loadPendingPosts() {
    const grid  = document.getElementById('approveGrid');
    const empty = document.getElementById('approveEmpty');
    const count = document.getElementById('approveCount');
    grid.innerHTML = '<div style="grid-column:1/-1;padding:2rem;text-align:center;color:var(--text-tertiary);">Laden...</div>';
    empty.style.display = 'none';

    const res  = await fetch('/pages/admin-action.php?action=get_pending_posts&limit=60');
    const data = await res.json();
    const posts = data.posts || [];

    count.textContent = data.total + ' wachten op goedkeuring';

    if (!posts.length) {
        grid.innerHTML = '';
        empty.style.display = 'block';
        return;
    }

    grid.innerHTML = posts.map(p => `
        <div class="post-thumb pending-thumb" id="pending-${p.id}">
            <img src="/assets/images/uploads/posts/${encodeURIComponent(p.image_path)}" alt="" loading="lazy">
            <div class="post-thumb-overlay">
                <div class="post-thumb-meta">
                    <div class="post-thumb-user">@${p.username}</div>
                    <div class="approve-actions">
                        <button class="approve-btn approve" onclick="approvePost(${p.id})">✓ Goedkeuren</button>
                        <button class="approve-btn reject"  onclick="rejectPost(${p.id})">✕ Afkeuren</button>
                    </div>
                </div>
            </div>
        </div>
    `).join('');
}

// keurt een post goed voor weergave op de landingspagina
async function approvePost(postId) {
    const res  = await fetch('/pages/admin-action.php?action=approve_post', {
        method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `post_id=${postId}&_csrf=${CSRF}`
    });
    const data = await res.json();
    if (data.ok) {
        document.getElementById('pending-' + postId)?.remove();
        updatePendingBadge(-1);
    }
}

// keurt een post af zodat die niet op de landingspagina wordt getoond
async function rejectPost(postId) {
    const res  = await fetch('/pages/admin-action.php?action=reject_post', {
        method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `post_id=${postId}&_csrf=${CSRF}`
    });
    const data = await res.json();
    if (data.ok) {
        document.getElementById('pending-' + postId)?.remove();
        updatePendingBadge(-1);
    }
}

// past de badge teller aan als er een post goedgekeurd of afgekeurd is
function updatePendingBadge(delta) {
    const badge = document.getElementById('approveBadge');
    if (!badge) return;
    const val = parseInt(badge.textContent) + delta;
    if (val <= 0) badge.remove();
    else badge.textContent = val;
}

// verwerkt een rapport als afgehandeld of afgewezen en verwijdert het uit de lijst
async function handleReport(reportId, verdict) {
    const res  = await fetch('/pages/admin-action.php?action=handle_report', {
        method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`report_id=${reportId}&verdict=${verdict}&_csrf=${CSRF}`
    });
    const data = await res.json();
    if (data.ok) {
        document.querySelectorAll(`[data-report-id="${reportId}"]`).forEach(el => el.remove());
    }
}
