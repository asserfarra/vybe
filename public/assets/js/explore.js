// JACK

const CSRF = document.body.dataset.csrf || '';

// zoekwoorden per categorie zodat we posts kunnen filteren zonder de server te vragen
const categoryKeywords = {
    'fotografie': ['foto', 'camera', 'pic', 'lens', 'photography', 'shoot', 'beeld'],
    'natuur': ['natuur', 'bos', 'groen', 'nature', 'tree', 'weer', 'lucht', 'zon', 'zee', 'strand'],
    'eten': ['eten', 'food', 'lekker', 'diner', 'lunch', 'koken', 'bakken', 'restaurant', 'ontbijt'],
    'reizen': ['reizen', 'travel', 'vakantie', 'trip', 'road', 'hotel', 'stad', 'land'],
    'mode': ['mode', 'fashion', 'outfit', 'style', 'kleding', 'jas', 'schoen', 'look'],
    'sport': ['sport', 'fit', 'run', 'gym', 'workout', 'voetbal', 'rennen', 'training'],
    'kunst': ['kunst', 'art', 'draw', 'paint', 'crea', 'teken', 'design', 'expo']
};

// filtert de posts op de ontdekpagina op basis van de gekozen categorie
// dit werkt puur in de browser zonder extra server verzoeken
function setCategory(el) {
    document.querySelectorAll('.cat-tab').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    const cat = el.textContent.trim().toLowerCase();
    const posts = document.querySelectorAll('.grid-post');
    const grid = document.getElementById('exploreGrid');
    const empty = document.getElementById('filterEmptyState');
    if (!grid) return;
    let visibleCount = 0;
    posts.forEach(p => {
        if (cat === 'alles') { p.style.display = 'block'; visibleCount++; }
        else {
            const caption = p.dataset.caption || '';
            const location = p.dataset.location || '';
            const keywords = categoryKeywords[cat] || [];
            const matches = keywords.some(kw => caption.includes(kw) || location.includes(kw));
            if (matches) { p.style.display = 'block'; visibleCount++; }
            else p.style.display = 'none';
        }
    });
    if (visibleCount === 0) { grid.style.display = 'none'; empty.style.display = 'block'; }
    else { grid.style.display = 'grid'; empty.style.display = 'none'; }
}

// bijhouden welke post open is in het modal
let currentPostId = null;

// opent een post in een modal en haalt de gegevens en reacties tegelijk op
async function openPostModal(postId) {
    currentPostId = postId;
    const backdrop = document.getElementById('postModalBackdrop');
    backdrop.classList.add('open');
    document.body.style.overflow = 'hidden';

    // Reset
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
        document.getElementById('pmCaption').innerHTML    = formatCaption(p.caption || '');
        document.getElementById('pmLikes').textContent    = p.likes_count;
        document.getElementById('pmComments').textContent = p.comments_count;
        document.getElementById('pmProfileLink').href     = '/pages/profile.php?user=' + encodeURIComponent(p.username);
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
                ${formatCaption(c.body)}<span class="ctime">${c.time_ago}</span></div>
            </div>`).join('');
    } catch (e) {
        document.getElementById('pmCaption').innerHTML = 'Kon post niet laden.';
    }
}

// sluit het post modal
function closePostModal() {
    document.getElementById('postModalBackdrop').classList.remove('open');
    document.body.style.overflow = '';
    currentPostId = null;
}

// like toggle vanuit het post modal op de ontdekpagina
async function pmToggleLike() {
    if (!currentPostId) return;
    const btn     = document.getElementById('pmLikeBtn');
    const countEl = document.getElementById('pmLikes');
    const wasLiked = btn.classList.contains('liked');
    btn.classList.toggle('liked');
    countEl.textContent = parseInt(countEl.textContent) + (wasLiked ? -1 : 1);

    const res  = await fetch('/pages/post.php?action=like', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `post_id=${currentPostId}&_csrf=${CSRF}`
    });
    const data = await res.json();
    countEl.textContent = data.count;
    btn.classList.toggle('liked', data.liked);
}

// reactie plaatsen vanuit het post modal
async function pmSubmitComment() {
    if (!currentPostId) return;
    const input = document.getElementById('pmCommentInput');
    const body  = input.value.trim();
    if (!body) return;
    input.value = '';

    const res  = await fetch('/pages/post.php?action=comment', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `post_id=${currentPostId}&body=${encodeURIComponent(body)}&_csrf=${CSRF}`
    });
    const data = await res.json();
    if (!data.username) return;

    const list = document.getElementById('pmCommentsList');
    const div  = document.createElement('div');
    div.className = 'pm-comment';
    div.innerHTML = `<div><a href="/pages/profile.php?user=${encodeURIComponent(data.username)}" style="font-weight:700;text-decoration:none;color:inherit;">${data.username}</a> ${formatCaption(data.body)}<span class="ctime">nu</span></div>`;
    list.appendChild(div);

    const countEl = document.getElementById('pmComments');
    countEl.textContent = parseInt(countEl.textContent) + 1;
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closePostModal(); });

// escapet html en maakt hashtags en vermeldingen klikbaar
function formatCaption(text) {
    let s = text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    s = s.replace(/#([a-zA-Z0-9_]+)/g, '<a href="/pages/search.php?q=$1&filter=hashtags" class="caption-link">#$1</a>');
    s = s.replace(/@([a-zA-Z0-9_.]+)/g, '<a href="/pages/profile.php?user=$1" class="caption-link">@$1</a>');
    return s;
}

// kopieert tekst naar het klembord met een fallback voor oudere browsers
function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
        return navigator.clipboard.writeText(text);
    }
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.cssText = 'position:fixed;top:-9999px;left:-9999px;opacity:0;';
    document.body.appendChild(ta);
    ta.focus(); ta.select();
    try { document.execCommand('copy'); } catch(e) {}
    document.body.removeChild(ta);
    return Promise.resolve();
}

// maakt een deelbare link voor de open post en kopieert die
function sharePmPost() {
    if (!currentPostId) return;
    const url = window.location.origin + '/pages/feed.php#post-' + currentPostId;
    copyText(url).then(() => showToast('Link gekopieerd!'));
}

// toont een korte melding onderaan het scherm
function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.remove('show'), 2800);
}

// als de url een ?post= parameter heeft open dan meteen die post in het modal
(function() {
    const p = new URLSearchParams(window.location.search).get('post');
    if (p) openPostModal(parseInt(p));
})();
