// JACK

// csrf token uit de body data attribuut halen zodat we het kunnen meesturen bij posts
const CSRF = document.body.dataset.csrf || '';

// wisselt de like status van een post en past de teller meteen aan zonder pagina refresh
async function toggleLike(btn, postId) {
    btn.classList.toggle('liked');
    const countEl = btn.querySelector('.like-count');
    const wasLiked = !btn.classList.contains('liked');
    countEl.textContent = parseInt(countEl.textContent) + (wasLiked ? -1 : 1);

    const res = await fetch('/pages/post.php?action=like', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `post_id=${postId}&_csrf=${CSRF}`
    });
    const data = await res.json();
    // het echte aantal van de server gebruiken zodat we niet uit sync raken
    countEl.textContent = data.count;
    btn.classList.toggle('liked', data.liked);
}

// toont of verbergt de reacties onder een post
// als ze nog niet geladen zijn worden ze eerst opgehaald via de api
async function toggleComments(postId) {
    const list = document.getElementById('comments-' + postId);
    if (list.classList.contains('open')) { list.classList.remove('open'); return; }

    const res  = await fetch(`/pages/post.php?action=get_comments&post_id=${postId}`);
    const data = await res.json();
    list.innerHTML = data.comments.map(c => `
        <div class="comment-item">
            <div class="body">
                <a href="/pages/profile.php?user=${encodeURIComponent(c.username)}" style="font-weight:600;text-decoration:none;color:inherit;">${c.username}</a>
                ${c.body}
                <span class="ctime">${c.time_ago}</span>
            </div>
        </div>
    `).join('') || '<p style="color:var(--text-tertiary);font-size:0.875rem;">Nog geen reacties.</p>';
    list.classList.add('open');
}

// stuurt een nieuwe reactie op en voegt die meteen toe aan de lijst zonder refresh
async function submitComment(postId) {
    const input = document.getElementById('comment-input-' + postId);
    const body  = input.value.trim();
    if (!body) return;
    input.value = '';

    const res = await fetch('/pages/post.php?action=comment', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `post_id=${postId}&body=${encodeURIComponent(body)}&_csrf=${CSRF}`
    });
    const data = await res.json();
    const list = document.getElementById('comments-' + postId);
    list.classList.add('open');
    list.innerHTML += `
        <div class="comment-item">
            <div class="body"><strong>${data.username}</strong> ${data.body}<span class="ctime">nu</span></div>
        </div>`;

    // teller bijwerken zodat het aantal reacties klopt
    const countEl = document.getElementById('comment-count-' + postId);
    if (countEl) countEl.textContent = parseInt(countEl.textContent) + 1;
    const hint = document.getElementById('comments-hint-' + postId);
    if (hint) {
        const hintCount = hint.querySelector('.hint-count');
        if (hintCount) hintCount.textContent = parseInt(hintCount.textContent) + 1;
        hint.style.display = 'block';
    }
}

// verwijdert een post door een form te maken en te submitten
function deletePost(postId) {
    if (!confirm('Post verwijderen?')) return;
    const f = document.createElement('form');
    f.method = 'POST';
    f.action = '/pages/post.php?action=delete';
    f.innerHTML = `<input name="post_id" value="${postId}"><input name="_csrf" value="${CSRF}">`;
    document.body.appendChild(f);
    f.submit();
}

// volgen of ontvolgen via de sidebar op de feedpagina
async function sidebarFollow(btn, userId) {
    const res  = await fetch('/pages/user.php?action=follow', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `user_id=${userId}&_csrf=${CSRF}`
    });
    const data = await res.json();
    btn.textContent = data.status === 'followed' ? 'Gevolgd' : 'Volgen';
    btn.style.color = data.status === 'followed' ? 'var(--text-tertiary)' : 'var(--accent-primary)';
}

// kopieert tekst naar het klembord met een fallback voor oudere browsers
function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
        return navigator.clipboard.writeText(text);
    }
    // fallback via een tijdelijk textarea element
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.cssText = 'position:fixed;top:-9999px;left:-9999px;opacity:0;';
    document.body.appendChild(ta);
    ta.focus(); ta.select();
    try { document.execCommand('copy'); } catch(e) {}
    document.body.removeChild(ta);
    return Promise.resolve();
}

// maakt een deelbare link voor een post en kopieert die naar het klembord
function sharePost(postId) {
    const url = window.location.origin + '/pages/feed.php#post-' + postId;
    copyText(url).then(() => showToast('Link gekopieerd!'));
}

// toont een korte melding onderaan het scherm die na 2.8 seconden verdwijnt
function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.remove('show'), 2800);
}

// opent of sluit het dropdown menu van een post
function togglePostMenu(e, postId) {
    e.stopPropagation();
    const menu = document.getElementById('post-menu-' + postId);
    const wasOpen = menu.classList.contains('open');
    closeAllMenus();
    if (!wasOpen) menu.classList.add('open');
}
// sluit alle open dropdown menus tegelijk
function closeAllMenus() {
    document.querySelectorAll('.post-dropdown.open').forEach(m => m.classList.remove('open'));
}
document.addEventListener('click', closeAllMenus);

// variabelen voor het melding modal
let rpType = null, rpRefId = null, rpReason = null;

function openReport(type, refId) {
    rpType = type; rpRefId = refId; rpReason = null;
    document.querySelectorAll('.rp-reason').forEach(r => r.classList.remove('selected'));
    document.getElementById('rpSubmit').disabled = true;
    document.getElementById('rpOverlay').classList.add('open');
}

function closeReport() {
    document.getElementById('rpOverlay').classList.remove('open');
}

function selectReason(el, reason) {
    document.querySelectorAll('.rp-reason').forEach(r => r.classList.remove('selected'));
    el.classList.add('selected');
    rpReason = reason;
    document.getElementById('rpSubmit').disabled = false;
}

async function submitReport() {
    if (!rpReason || !rpType || !rpRefId) return;
    const btn = document.getElementById('rpSubmit');
    btn.disabled = true;
    try {
        const res = await fetch('/pages/admin-action.php?action=submit_report', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `type=${rpType}&ref_id=${rpRefId}&reason=${encodeURIComponent(rpReason)}&_csrf=${encodeURIComponent(CSRF)}`
        });
        const d = await res.json();
        closeReport();
        showToast(d.ok ? 'Melding verzonden, bedankt!' : 'Er ging iets mis.');
    } catch {
        closeReport();
        showToast('Er ging iets mis.');
    }
}

document.getElementById('rpOverlay').addEventListener('click', e => {
    if (e.target === document.getElementById('rpOverlay')) closeReport();
});
