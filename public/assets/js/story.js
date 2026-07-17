// MENNO

// dit bestand regelt de story viewer met voortgangsbalk, pauze en reacties
const CSRF = document.body.dataset.csrf || '';
// de stories worden als json in een data attribuut op de body gezet
const bgs = (() => {
    try { return document.body.dataset.storyBgs ? JSON.parse(document.body.dataset.storyBgs) : []; }
    catch { return []; }
})();
const nextUserUrl = document.body.dataset.nextUserUrl || null;
const STORY_UID = (() => { const v = parseInt(document.body.dataset.storyUid, 10); return Number.isNaN(v) ? null : v; })();

// staat van de story viewer
let current  = 0;
let paused   = false;
let timer    = null;
let typing   = false;
const DURATION = 5000; // elke story is 5 seconden zichtbaar

// registreert dat de gebruiker een story gezien heeft zodat de server dat weet
async function registerStoryView(storyId) {
    try {
        await fetch(`/pages/story.php?action=view&story_id=${storyId}`);
    } catch (e) {
        console.error("Fout bij registreren weergave:", e);
    }
}

function goTo(idx) {
    if (idx >= bgs.length) {
        // Ga naar volgende gebruiker
        if (nextUserUrl) window.location.href = '/pages/story.php' + nextUserUrl;
        else window.location.href = '/pages/feed.php';
        return;
    }
    if (idx < 0) { window.history.back(); return; }

    current = idx;

    // Registreer view in backend
    registerStoryView(bgs[idx].id);

    // Update bg
    document.getElementById('storyBg').style.background = bgs[idx].bg + ' no-repeat center center / cover';

    // Update text
    const textEl = document.getElementById('storyText');
    textEl.innerHTML = bgs[idx].text ? `<div class="text">${bgs[idx].text}</div>` : '';

    // Update time
    document.getElementById('storyTime').textContent = bgs[idx].time + ' geleden';

    // Update progress bars
    document.querySelectorAll('.progress-bar').forEach((bar, i) => {
        bar.classList.remove('done', 'active');
        if (i < idx) bar.classList.add('done');
        if (i === idx) bar.classList.add('active');
        // Reset animation
        const fill = bar.querySelector('.progress-fill');
        fill.style.animation = 'none';
        fill.offsetHeight; // reflow
        fill.style.animation = '';
    });

    clearTimeout(timer);
    timer = setTimeout(() => goTo(current + 1), DURATION);
}

// tappen links of rechts gaat naar de vorige of volgende story
document.getElementById('tapLeft').addEventListener('click', () => goTo(current - 1));
document.getElementById('tapRight').addEventListener('click', () => goTo(current + 1));

// ingedrukt houden pauzeert de story
const viewer = document.getElementById('viewer');
viewer.addEventListener('pointerdown', () => {
    paused = true;
    clearTimeout(timer);
    document.getElementById('pauseIndicator').classList.add('visible');
    document.querySelectorAll('.progress-bar.active .progress-fill').forEach(f => f.style.animationPlayState = 'paused');
});

viewer.addEventListener('pointerup', () => {
    paused = false;
    document.getElementById('pauseIndicator').classList.remove('visible');
    document.querySelectorAll('.progress-bar.active .progress-fill').forEach(f => f.style.animationPlayState = 'running');
    clearTimeout(timer);
    timer = setTimeout(() => goTo(current + 1), DURATION);
});

// pijltoetsen voor navigatie en escape om terug te gaan naar de feed
document.addEventListener('keydown', e => {
    if (e.key === 'ArrowRight') goTo(current + 1);
    if (e.key === 'ArrowLeft')  goTo(current - 1);
    if (e.key === 'Escape')     window.location.href = '/pages/feed.php';
});

// begin bij de eerste story
goTo(0);

// reactieveld pauzeert de story als je begint te typen
const replyInput  = document.getElementById('replyInput');
const sendReplyBtn= document.getElementById('sendReplyBtn');
const likeBtn     = document.getElementById('likeBtn');

replyInput.addEventListener('focus', () => {
    typing = true;
    paused = true;
    clearTimeout(timer);
    document.querySelectorAll('.progress-bar.active .progress-fill')
        .forEach(f => f.style.animationPlayState = 'paused');
});

replyInput.addEventListener('blur', () => {
    typing = false;
    if (replyInput.value.trim()) return; // keep paused if text typed
    paused = false;
    document.querySelectorAll('.progress-bar.active .progress-fill')
        .forEach(f => f.style.animationPlayState = 'running');
    clearTimeout(timer);
    timer = setTimeout(() => goTo(current + 1), DURATION);
});

replyInput.addEventListener('input', () => {
    sendReplyBtn.style.display = replyInput.value.trim() ? 'flex' : 'none';
    likeBtn.style.display      = replyInput.value.trim() ? 'none' : 'flex';
});

replyInput.addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); sendReply(); }
    e.stopPropagation(); // don't trigger story arrow keys
});

sendReplyBtn.addEventListener('click', sendReply);

likeBtn.addEventListener('click', () => {
    const svg = likeBtn.querySelector('svg');
    const liked = likeBtn.dataset.liked === '1';
    if (liked) {
        svg.style.fill = 'none';
        svg.style.stroke = 'currentColor';
        likeBtn.dataset.liked = '0';
    } else {
        svg.style.fill = '#ef4444';
        svg.style.stroke = '#ef4444';
        likeBtn.dataset.liked = '1';
    }
});

// stuurt een reactie op de story als een dm naar de eigenaar van de story
async function sendReply() {
    const body = replyInput.value.trim();
    if (!body || !STORY_UID) return;

    replyInput.value = '';
    sendReplyBtn.style.display = 'none';
    likeBtn.style.display = 'flex';

    // Prefix so recipient sees this is a story reply
    const prefixed = '📸 Reageerde op je story: ' + body;

    try {
        const r = await fetch('/pages/message.php?action=send', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `receiver_id=${STORY_UID}&body=${encodeURIComponent(prefixed)}&_csrf=${encodeURIComponent(CSRF)}`
        });
        const d = await r.json();
        showStoryToast(d.id ? 'Bericht verstuurd!' : 'Kon bericht niet versturen');
    } catch {
        showStoryToast('Kon bericht niet versturen');
    }

    // Resume story
    paused = false;
    replyInput.blur();
}

// toont een korte melding op de story
function showStoryToast(msg) {
    const t = document.getElementById('storyToast');
    t.textContent = msg;
    t.style.opacity = '1';
    t.style.transform = 'translateX(-50%) translateY(0)';
    clearTimeout(t._timer);
    t._timer = setTimeout(() => {
        t.style.opacity = '0';
        t.style.transform = 'translateX(-50%) translateY(20px)';
    }, 2500);
}
