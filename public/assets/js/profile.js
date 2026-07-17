// MENNO

// csrf token en het profiel id ophalen uit de body data attributen
const CSRF = document.body.dataset.csrf || '';
const PROFILE_ID = (() => { const v = parseInt(document.body.dataset.profileId, 10); return Number.isNaN(v) ? null : v; })();

// wisselt tussen de posts tab en de gelikte posts tab op het profiel
function switchTab(tab, el) {
    document.querySelectorAll('.profile-tab').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('postsGrid').style.display = tab === 'posts' ? 'block' : 'none';
    const likedGrid = document.getElementById('likedGrid');
    if (likedGrid) likedGrid.style.display = tab === 'liked' ? 'block' : 'none';
}

// bijhouder van welke tab actief is in het volgers modal
let fwCurrentTab = 'followers';

// opent het modal met de volgers of volgenden lijst
function openFollowModal(tab) {
    fwCurrentTab = tab || 'followers';
    document.getElementById('fwBackdrop').classList.add('open');
    document.body.style.overflow = 'hidden';
    switchFwTab(fwCurrentTab);
}

// sluit het volgers modal en zet scrollen weer aan
function closeFwModal() {
    document.getElementById('fwBackdrop').classList.remove('open');
    document.body.style.overflow = '';
}

// sluit het modal als er buiten het venster geklikt wordt
function closeFwModalBg(e) {
    if (e.target === document.getElementById('fwBackdrop')) closeFwModal();
}

// wisselt tussen de volgers en volgenden tab en laadt de juiste lijst via de api
async function switchFwTab(tab) {
    fwCurrentTab = tab;
    document.getElementById('fwTabFollowers').classList.toggle('active', tab === 'followers');
    document.getElementById('fwTabFollowing').classList.toggle('active', tab === 'following');

    const list = document.getElementById('fwList');
    list.innerHTML = '<div class="fw-loading">Laden...</div>';

    try {
        const res  = await fetch(`/pages/user.php?action=get_${tab}&profile_id=${PROFILE_ID}`);
        const data = await res.json();
        if (!data.users || data.users.length === 0) {
            list.innerHTML = `<div class="fw-empty">${tab === 'followers' ? 'Nog geen volgers.' : 'Volgt nog niemand.'}</div>`;
            return;
        }
        list.innerHTML = data.users.map(u => {
            const av = u.avatar_path
                ? `<img src="/assets/images/uploads/avatars/${encodeURIComponent(u.avatar_path)}" style="width:42px;height:42px;border-radius:50%;object-fit:cover;flex-shrink:0;">`
                : `<div style="width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#ec4899);display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:16px;flex-shrink:0;">${u.username[0].toUpperCase()}</div>`;
            const followBtn = u.is_self ? '' : u.is_following
                ? `<button class="fw-follow-btn following" onclick="fwFollow(this,${u.id})">Gevolgd</button>`
                : `<button class="fw-follow-btn follow" onclick="fwFollow(this,${u.id})">Volgen</button>`;
            return `<div class="fw-row">
                <a href="/pages/profile.php?user=${encodeURIComponent(u.username)}" class="fw-row-link">
                    ${av}
                    <div><div class="fw-name">${u.full_name}</div><div class="fw-handle">@${u.username}</div></div>
                </a>
                ${followBtn}
            </div>`;
        }).join('');
    } catch(e) {
        list.innerHTML = '<div class="fw-empty">Er ging iets mis.</div>';
    }
}

// volgt of ontvolgt een gebruiker vanuit het volgers modal
async function fwFollow(btn, userId) {
    btn.disabled = true;
    const res  = await fetch('/pages/user.php?action=follow', {
        method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`user_id=${userId}&_csrf=${CSRF}`
    });
    const data = await res.json();
    if (data.status === 'followed') { btn.textContent = 'Gevolgd'; btn.className = 'fw-follow-btn following'; }
    else if (data.status === 'requested') { btn.textContent = 'Gevraagd'; btn.className = 'fw-follow-btn following'; }
    else { btn.textContent = 'Volgen'; btn.className = 'fw-follow-btn follow'; }
    btn.disabled = false;
}

// escape sluit alle open modals
document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeFwModal(); closePostModal(); } });

function closeModal() { document.getElementById('editModal') && document.getElementById('editModal').classList.remove('open'); }

// bijhouden welke post nu open is in het post modal
let pmCurrentPostId = null;

// opent een post in het modal en laadt de gegevens en reacties tegelijk via de api
async function openPostModal(postId) {
    pmCurrentPostId = postId;
    const backdrop = document.getElementById('postModalBackdrop');
    backdrop.classList.add('open');
    document.body.style.overflow = 'hidden';
    document.getElementById('pmImg').src = '';
    document.getElementById('pmCaption').innerHTML = 'Laden...';
    document.getElementById('pmName').textContent = '';
    document.getElementById('pmHandle').textContent = '';
    document.getElementById('pmLikes').textContent = '0';
    document.getElementById('pmComments').textContent = '0';
    document.getElementById('pmCommentsList').innerHTML = '';
    document.getElementById('pmLikeBtn').classList.remove('liked');

    try {
        const [postRes, commRes] = await Promise.all([
            fetch(`/pages/post.php?action=get_post&post_id=${postId}`),
            fetch(`/pages/post.php?action=get_comments&post_id=${postId}`)
        ]);
        const postData = await postRes.json();
        const commData = await commRes.json();
        const p = postData.post;
        if (!p) return;

        document.getElementById('pmImg').src              = '/assets/images/uploads/posts/' + p.image_path;
        document.getElementById('pmName').textContent     = p.full_name;
        document.getElementById('pmHandle').textContent   = '@' + p.username;
        document.getElementById('pmCaption').innerHTML    = formatPmCaption(p.caption || '');
        document.getElementById('pmLikes').textContent    = p.likes_count;
        document.getElementById('pmComments').textContent = p.comments_count;
        document.getElementById('pmLikeBtn').classList.toggle('liked', !!p.viewer_liked);

        const av = document.getElementById('pmAvatar');
        av.innerHTML = '';
        if (p.avatar_path) {
            const img = document.createElement('img');
            img.src = '/assets/images/uploads/avatars/' + p.avatar_path;
            img.style.cssText = 'width:38px;height:38px;border-radius:50%;object-fit:cover;';
            av.appendChild(img);
        } else {
            const d = document.createElement('div');
            d.style.cssText = 'width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#ec4899);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:15px;';
            d.textContent = (p.username || '?')[0].toUpperCase();
            av.appendChild(d);
        }

        const list = document.getElementById('pmCommentsList');
        list.innerHTML = (commData.comments || []).map(c => `
            <div class="pm-comment">
                <div><a href="/pages/profile.php?user=${encodeURIComponent(c.username)}" style="font-weight:700;text-decoration:none;color:inherit;">${c.username}</a>
                ${formatPmCaption(c.body)}<span class="ctime">${c.time_ago}</span></div>
            </div>`).join('');
    } catch(e) {
        document.getElementById('pmCaption').innerHTML = 'Kon post niet laden.';
    }
}

// sluit het post modal en zet het post id terug op null
function closePostModal() {
    document.getElementById('postModalBackdrop').classList.remove('open');
    document.body.style.overflow = '';
    pmCurrentPostId = null;
}

// like toggle vanuit het post modal
async function pmToggleLike() {
    if (!pmCurrentPostId) return;
    const btn = document.getElementById('pmLikeBtn');
    const countEl = document.getElementById('pmLikes');
    const wasLiked = btn.classList.contains('liked');
    btn.classList.toggle('liked');
    countEl.textContent = parseInt(countEl.textContent) + (wasLiked ? -1 : 1);

    const res = await fetch('/pages/post.php?action=like', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `post_id=${pmCurrentPostId}&_csrf=${CSRF}`
    });
    const data = await res.json();
    countEl.textContent = data.count;
    btn.classList.toggle('liked', data.liked);
}

// reactie plaatsen vanuit het post modal
async function pmSubmitComment() {
    if (!pmCurrentPostId) return;
    const input = document.getElementById('pmCommentInput');
    const body  = input.value.trim();
    if (!body) return;
    input.value = '';

    const res = await fetch('/pages/post.php?action=comment', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `post_id=${pmCurrentPostId}&body=${encodeURIComponent(body)}&_csrf=${CSRF}`
    });
    const data = await res.json();
    if (!data.username) return;

    const list = document.getElementById('pmCommentsList');
    const div  = document.createElement('div');
    div.className = 'pm-comment';
    div.innerHTML = `<div><a href="/pages/profile.php?user=${encodeURIComponent(data.username)}" style="font-weight:700;text-decoration:none;color:inherit;">${data.username}</a> ${formatPmCaption(data.body)}<span class="ctime">nu</span></div>`;
    list.appendChild(div);

    const countEl = document.getElementById('pmComments');
    countEl.textContent = parseInt(countEl.textContent) + 1;
}

// maakt hashtags en vermeldingen klikbaar en escapet html zodat er geen xss mogelijk is
function formatPmCaption(text) {
    let s = text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    s = s.replace(/#([a-zA-Z0-9_]+)/g, '<a href="/pages/search.php?q=$1&filter=hashtags" class="caption-link">#$1</a>');
    s = s.replace(/@([a-zA-Z0-9_.]+)/g, '<a href="/pages/profile.php?user=$1" class="caption-link">@$1</a>');
    return s;
}

// volgen of ontvolgen via de knop op de profielpagina zelf
async function doFollow(userId) {
    const btn = document.getElementById('followBtn');
    const res  = await fetch('/pages/user.php?action=follow', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `user_id=${userId}&_csrf=${CSRF}`
    });
    const data = await res.json();
    if (data.status === 'followed') {
        btn.textContent = 'Gevolgd';
        btn.className = 'btn-follow following';
        location.reload();
    } else if (data.status === 'requested') {
        btn.textContent = 'Gevraagd';
        btn.className = 'btn-follow following';
    } else {
        btn.textContent = 'Volgen';
        btn.className = 'btn-follow';
    }
}

// accepteert een openstaand volgverzoek, wordt gebruikt op de eigen profielpagina
async function acceptFollow(followId) {
    const btn = document.getElementById('acceptBtn');
    btn.disabled = true;
    btn.textContent = 'Bezig...';
    const res = await fetch('/pages/user.php?action=accept_follow', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `follow_id=${followId}&_csrf=${CSRF}`
    });
    const data = await res.json();
    if (data.ok) {
        btn.textContent = 'Geaccepteerd';
        btn.style.opacity = '0.6';
    } else {
        btn.textContent = 'Mislukt';
        btn.disabled = false;
    }
}
