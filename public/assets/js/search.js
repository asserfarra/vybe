// JACK

const CSRF = document.body.dataset.csrf || '';
let searchTimer;
// bijhouden welk filter actief is
let currentFilter = 'alles';

// als de pagina geopend wordt met een zoekterm in de url zoek dan meteen
(function() {
    const params = new URLSearchParams(window.location.search);
    const q      = params.get('q');
    const filter = params.get('filter');
    if (!q) return;

    const input = document.getElementById('searchInput');
    input.value = q;
    document.getElementById('clearBtn').style.display = 'inline';

    if (filter) {
        const chip = [...document.querySelectorAll('.filter-chip')].find(c => {
            const onclick = c.getAttribute('onclick') || '';
            return onclick.includes("'" + filter + "'") || onclick.includes('"' + filter + '"');
        });
        if (chip) {
            document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            currentFilter = filter;
        }
    }

    performSearch(q);
})();

// wacht 300ms voordat de zoekfunctie wordt uitgevoerd zodat we niet bij elke toets een request sturen
function onSearch(val) {
    document.getElementById('clearBtn').style.display = val ? 'inline' : 'none';
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        performSearch(val);
    }, 300);
}

// wist de zoekopdracht en toont de standaard weergave terug
function clearSearch() {
    document.getElementById('searchInput').value = '';
    document.getElementById('clearBtn').style.display = 'none';
    document.getElementById('defaultView').style.display = 'block';
    document.getElementById('resultsView').style.display = 'none';
}

// verandert het actieve filter en voert de zoekopdracht opnieuw uit
function setFilter(el, filter) {
    document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    currentFilter = filter;
    performSearch(document.getElementById('searchInput').value);
}

// maakt html voor een profielfoto of een gekleurde cirkel met de eerste letter
function getAvatarHtml(username, avatarPath) {
    const initial = (username || '?').substring(0, 1).toUpperCase();
    const gradients = [
        'linear-gradient(135deg,#6366f1,#ec4899)',
        'linear-gradient(135deg,#f59e0b,#ef4444)',
        'linear-gradient(135deg,#10b981,#06b6d4)',
        'linear-gradient(135deg,#8b5cf6,#3b82f6)',
        'linear-gradient(135deg,#f43f5e,#f97316)'
    ];
    // Simpele hash voor kleur-keuze
    let hash = 0;
    for (let i = 0; i < username.length; i++) {
        hash = username.charCodeAt(i) + ((hash << 5) - hash);
    }
    const gradient = gradients[Math.abs(hash) % gradients.length];

    if (avatarPath) {
        return `<img src="/assets/images/uploads/avatars/${encodeURIComponent(avatarPath)}" alt="" style="width:44px;height:44px;border-radius:50%;object-fit:cover;">`;
    }
    return `<div style="width:44px;height:44px;border-radius:50%;background:${gradient};display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:700;color:white;font-size:17.6px;flex-shrink:0;">${initial}</div>`;
}

// stuurt de zoekterm naar de api en tekent de resultaten op het scherm
async function performSearch(val) {
    if (!val.trim()) {
        document.getElementById('defaultView').style.display = 'block';
        document.getElementById('resultsView').style.display = 'none';
        return;
    }

    document.getElementById('defaultView').style.display = 'none';
    document.getElementById('resultsView').style.display = 'block';
    document.getElementById('resultsLabel').textContent = `Resultaten voor "${val}"`;

    const resultsList = document.getElementById('resultsList');
    resultsList.innerHTML = `<div style="padding:2rem 0;text-align:center;color:var(--text-tertiary);">Laden...</div>`;

    try {
        const res = await fetch(`/pages/user.php?action=search&q=${encodeURIComponent(val)}&filter=${currentFilter}`);
        const data = await res.json();

        let html = '';

        // Mensen tonen
        if (data.users && data.users.length > 0) {
            html += `<div class="search-section">`;
            if (currentFilter === 'alles') {
                html += `<div class="section-title">Mensen</div>`;
            }
            data.users.forEach(u => {
                const isFollowing = u.is_following;
                const btnClass = isFollowing ? 'follow-btn following' : 'follow-btn follow';
                const btnText = isFollowing ? 'Gevolgd' : 'Volgen';

                html += `
                    <div class="search-user-row">
                        <a href="/pages/profile.php?user=${encodeURIComponent(u.username)}" style="display:flex;align-items:center;gap:0.875rem;flex:1;text-decoration:none;color:inherit;">
                            ${getAvatarHtml(u.username, u.avatar_path)}
                            <div class="user-details">
                                <span class="user-username">@${u.username}</span>
                                <span class="user-fullname">${u.full_name}</span>
                            </div>
                        </a>
                        <button class="${btnClass}" onclick="toggleFollowSearch(this, ${u.id})">${btnText}</button>
                    </div>
                `;
            });
            html += `</div>`;
        }

        // Posts tonen
        if (data.posts && data.posts.length > 0) {
            html += `<div class="search-section">`;
            if (currentFilter === 'alles') {
                html += `<div class="section-title">Posts</div>`;
            }
            html += `<div class="search-posts-grid">`;
            data.posts.forEach(p => {
                html += `
                    <div class="search-post-thumb" onclick="openPost(${p.id})" style="cursor:pointer;">
                        <img src="/assets/images/uploads/posts/${encodeURIComponent(p.image_path)}" alt="" loading="lazy">
                    </div>
                `;
            });
            html += `</div></div>`;
        }

        if ((!data.users || data.users.length === 0) && (!data.posts || data.posts.length === 0)) {
            html = `
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 0.75rem;display:block;opacity:0.4;"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35" stroke-linecap="round"/></svg>
                <p>Geen resultaten gevonden.</p>
            `;
        }

        resultsList.innerHTML = html;

    } catch (e) {
        console.error(e);
        resultsList.innerHTML = `<p style="color:var(--text-tertiary);">Er is iets misgegaan tijdens het zoeken.</p>`;
    }
}

// volgt of ontvolgt een gebruiker vanuit de zoekresultaten
async function toggleFollowSearch(btn, userId) {
    const isFollowing = btn.classList.contains('following');
    btn.disabled = true;

    try {
        const res = await fetch('/pages/user.php?action=follow', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `user_id=${userId}&_csrf=${CSRF}`
        });
        const data = await res.json();
        if (data.status === 'followed') {
            btn.textContent = 'Gevolgd';
            btn.className = 'follow-btn following';
        } else if (data.status === 'requested') {
            btn.textContent = 'Gevraagd';
            btn.className = 'follow-btn following';
        } else {
            btn.textContent = 'Volgen';
            btn.className = 'follow-btn follow';
        }
    } catch (e) {
        console.error(e);
    } finally {
        btn.disabled = false;
    }
}

// opent een post door naar de ontdekpagina te navigeren met het post id in de url
function openPost(postId) {
    window.location.href = '/pages/explore.php?post=' + postId;
}
