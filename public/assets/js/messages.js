// MILAN

// gegevens van de ingelogde gebruiker en eventueel vooraf te openen gesprek ophalen
const CSRF = document.body.dataset.csrf || '';
const MY_ID = (() => { const v = parseInt(document.body.dataset.myId, 10); return Number.isNaN(v) ? null : v; })();
const OPEN_UID = (() => { const v = parseInt(document.body.dataset.openUid, 10); return Number.isNaN(v) ? null : v; })();
const OPEN_UDATA = (() => {
    try { return document.body.dataset.openUdata ? JSON.parse(document.body.dataset.openUdata) : null; }
    catch { return null; }
})();

// staat bij van het actieve gesprek en de pollingtimer
let activeUID      = null;
let allConvos      = [];
let pollTimer      = null;
let lastMsgCount   = 0;

// escapet html zodat berichten geen xss kunnen veroorzaken
function esc(s) {
    return String(s ?? '')
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// maakt een profielfoto als img element of een gekleurde cirkel als fallback
function makeAvatar(user, size) {
    size = size || 40;
    // een vaste set gradienten waaruit op basis van de gebruikersnaam een kleur gekozen wordt
    const gs = [
        'linear-gradient(135deg,#6366f1,#ec4899)',
        'linear-gradient(135deg,#f59e0b,#ef4444)',
        'linear-gradient(135deg,#10b981,#06b6d4)',
        'linear-gradient(135deg,#8b5cf6,#3b82f6)',
        'linear-gradient(135deg,#f43f5e,#f97316)',
    ];
    // eenvoudige hash op basis van de gebruikersnaam zodat elke gebruiker dezelfde kleur krijgt
    let h = 0;
    const u = user.username || '?';
    for (let i = 0; i < u.length; i++) h = ((h << 5) - h + u.charCodeAt(i)) | 0;
    const g = gs[Math.abs(h) % gs.length];

    if (user.avatar_path) {
        const img = document.createElement('img');
        img.src = '/assets/images/uploads/avatars/' + user.avatar_path;
        img.style.cssText = `width:${size}px;height:${size}px;border-radius:50%;object-fit:cover;flex-shrink:0;`;
        img.alt = '';
        return img;
    }
    // geen avatar beschikbaar, toon een gekleurde cirkel met de eerste letter van de gebruikersnaam
    const div = document.createElement('div');
    div.style.cssText = `width:${size}px;height:${size}px;border-radius:50%;background:${g};display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:${Math.round(size*0.4)}px;flex-shrink:0;font-family:var(--font-display);`;
    div.textContent = u[0].toUpperCase();
    return div;
}

// haalt alle gesprekken op van de server en tekent ze in de lijst
async function loadConversations() {
    try {
        const r = await fetch('/pages/message.php?action=get_conversations');
        const d = await r.json();
        allConvos = d.conversations || [];
        renderConvos(allConvos);
    } catch {
        // a;s het ophalen mislukt, toon een foutmelding
        document.getElementById('convList').innerHTML =
            '<div class="empty-state"><p>Kon gesprekken niet laden</p></div>';
    }
}

// tekent de gesprekkenlijst in het dom, toont een lege staat als er geen gesprekken zijn
function renderConvos(list) {
    const el = document.getElementById('convList');
    if (!list.length) {
        el.innerHTML = `<div class="empty-state">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
            </svg>
            <p>Geen gesprekken</p>
            <small>Druk op het potlood-icoon om te beginnen</small>
        </div>`;
        return;
    }

    el.innerHTML = '';
    list.forEach(c => {
        const item = document.createElement('div');
        // voeg "active" toe als dit het huidige gesprek is, en "unread" als er ongelezen berichten zijn
        item.className = 'conv-item'
            + (activeUID == c.id ? ' active' : '')
            + (c.unread > 0 ? ' unread' : '');
        item.dataset.uid = c.id;

        const av = makeAvatar(c, 44);

        const info = document.createElement('div');
        info.className = 'conv-info';
        info.innerHTML = `
            <div class="conv-top">
                <span class="conv-name">${esc(c.full_name)}</span>
                <span class="conv-time">${esc(c.time_ago)}</span>
            </div>
            <div class="conv-bottom">
                <span class="conv-preview">${esc(c.last_message)}</span>
                ${c.unread > 0 ? '<span class="unread-dot"></span>' : ''}
            </div>`;

        item.appendChild(av);
        item.appendChild(info);
        item.addEventListener('click', () => openConvo(c.id, c));
        el.appendChild(item);
    });
}

// opent een gesprek met een gebruiker en start de polling om nieuwe berichten op te halen
async function openConvo(uid, user) {
    uid = parseInt(uid);
    activeUID = uid;
    lastMsgCount = 0;

    // maarkeer het juiste gesprek als actief in de lijst
    document.querySelectorAll('.conv-item').forEach(el => {
        const isThis = parseInt(el.dataset.uid) === uid;
        el.classList.toggle('active', isThis);
        if (isThis) {
            el.classList.remove('unread');
            const dot = el.querySelector('.unread-dot');
            if (dot) dot.remove();
        }
    });

    // verberg het lege scherm en toon het chatvenster
    document.getElementById('chatEmpty').style.display = 'none';
    const view = document.getElementById('chatView');
    view.style.display = 'flex';

    // vul de header met de naam en avatar van de andere gebruiker
    const header = document.getElementById('chatHeader');
    header.innerHTML = '';
    const av   = makeAvatar(user, 38);
    const info = document.createElement('div');
    info.innerHTML = `<div class="chat-header-name">${esc(user.full_name)}</div>
                      <div class="chat-header-handle">@${esc(user.username)}</div>`;
    header.appendChild(av);
    header.appendChild(info);

    // laad de berichten voor dit gesprek
    await loadMessages(uid);

    // zet de cursor in het invoerveld zodat je meteen kunt typen
    document.getElementById('msgInput').focus();

    // stop de vorige polling timer als die er was en start een nieuwe
    // elke 3 seconden wordt gecontroleerd of er nieuwe berichten zijn
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(() => {
        if (activeUID === uid) loadMessages(uid, true);
    }, 3000);
}

// haalt de berichten op voor het actieve gesprek en tekent ze in het scherm
// bij polling wordt alleen opnieuw getekend als er nieuwe berichten zijn
async function loadMessages(uid, polling) {
    try {
        const r = await fetch(`/pages/message.php?action=get_conversation&user_id=${uid}`);
        const d = await r.json();
        const msgs = d.messages || [];
        // bij poling niet opnieuw tekenen als het aantal berichten niet is veranderd
        if (polling && msgs.length === lastMsgCount) return;

        const isNew = msgs.length > lastMsgCount;
        lastMsgCount = msgs.length;

        const list = document.getElementById('messagesList');
        // controleer of de gebruiker al onderaan scrolt, zodat we na het tekenen kunnen doorscrollerijen
        const atBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 80;

        list.innerHTML = '';
        if (!msgs.length) {
            list.innerHTML = '<div style="flex:1;display:flex;align-items:center;justify-content:center;color:var(--text-tertiary);font-size:.9rem;">Stuur het eerste bericht!</div>';
        } else {
            msgs.forEach(m => {
                const div = document.createElement('div');
                // "mine" voor eigen berichten (rechts), "theirs" voor berichten van de ander (links)
                div.className = 'msg-bubble ' + (m.is_mine ? 'mine' : 'theirs');
                div.innerHTML = `<div class="msg-body">${m.body}</div>
                                 <div class="msg-time">${esc(m.time_ago)}</div>`;
                list.appendChild(div);
            });
        }
        // scroll naar beneden als de gebruiker al onderaan was, of als er nieuwe berichten zijn
        if (!polling || atBottom || isNew) {
            list.scrollTop = list.scrollHeight;
        }
        // als er nieuwe berichten zijn tijdens polling, ververs ook de gesprekslijst zodat de preview klopt
        if (isNew && polling) loadConversations();

    } catch { /*stil falen bij pollingfouten om de gebruiker niet te storen*/ }
}

// verstuurt een bericht naar de actieve gebruiker en laadt de berichtenlijst opnieuw
async function sendMessage() {
    const input = document.getElementById('msgInput');
    const body  = input.value.trim();
    if (!body || !activeUID) return;

    const btn = document.getElementById('sendBtn');
    btn.disabled = true;
    input.value  = '';
    input.style.height = 'auto'; // reset de hoogte van het tekstveld

    try {
        const r = await fetch('/pages/message.php?action=send', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `receiver_id=${activeUID}&body=${encodeURIComponent(body)}&_csrf=${encodeURIComponent(CSRF)}`
        });
        const d = await r.json();
        if (d.id) {
            lastMsgCount = 0; //reset zodat loadMessages de lijst opnieuw tekent
            await loadMessages(activeUID);
            loadConversations(); // ververs de gesprekslijst zodat de preview bijgewerkt is
        }
    } catch {
        input.value = body; // herstel de invoer als het versturen mislukt
    } finally {
        btn.disabled = !input.value.trim();
    }
}

// verzenden via de knop of via (chift + enter maakt een nieuwe regel)
document.getElementById('sendBtn').addEventListener('click', sendMessage);

document.getElementById('msgInput').addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});
// pas de hoogte van het tekstveld aan op basis van de inhoud, met een maximum van 120px
document.getElementById('msgInput').addEventListener('input', function () {
    document.getElementById('sendBtn').disabled = !this.value.trim();
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 120) + 'px';
});
// filter de gespreklijst op naam of gebruikersnaam zonder een nieuwe fetch te doen
document.getElementById('convSearch').addEventListener('input', function () {
    const q = this.value.toLowerCase().trim();
    renderConvos(q ? allConvos.filter(c =>
        c.full_name.toLowerCase().includes(q) ||
        c.username.toLowerCase().includes(q)
    ) : allConvos);
});

// modal voor een nieuw gesprek starten met een andere gebruiker
const nmOverlay = document.getElementById('nmOverlay');

document.getElementById('newMsgBtn').addEventListener('click', () => {
    nmOverlay.classList.add('open');
    setTimeout(() => document.getElementById('userSearch').focus(), 60);
});
// sluit de modal en reset het zoekveld en de resultaten
function closeNM() {
    nmOverlay.classList.remove('open');
    document.getElementById('userSearch').value = '';
    document.getElementById('nmResults').innerHTML = '';
}

document.getElementById('nmClose').addEventListener('click', closeNM);
// sluit de modal ook als er buiten de modal geklikt wordt
nmOverlay.addEventListener('click', e => { if (e.target === nmOverlay) closeNM(); });
// wacht 280ms na het typen voordat er gezocht wordt, zodat er niet bij elke toetsaanslag een fetch gedaan wordt
let searchTimer;
document.getElementById('userSearch').addEventListener('input', function () {
    clearTimeout(searchTimer);
    const q = this.value.trim();
    if (!q) { document.getElementById('nmResults').innerHTML = ''; return; }
    searchTimer = setTimeout(() => searchUsers(q), 280);
});

// zoekt naar gebruikers om een nieuw gesprek mee te starten
async function searchUsers(q) {
    const el = document.getElementById('nmResults');
    el.innerHTML = '<div class="loading-dots"><span></span><span></span><span></span></div>';
    try {
        const r = await fetch(`/pages/message.php?action=search_users&q=${encodeURIComponent(q)}`);
        const d = await r.json();
        const users = d.users || [];

        if (!users.length) {
            el.innerHTML = '<div class="empty-state"><p>Geen gebruikers gevonden</p></div>';
            return;
        }

        el.innerHTML = '';
        users.forEach(u => {
            const item = document.createElement('div');
            item.className = 'user-result';
            const av   = makeAvatar(u, 38);
            const info = document.createElement('div');
            info.className = 'user-result-info';
            info.innerHTML = `<div class="user-result-name">${esc(u.full_name)}</div>
                              <div class="user-result-handle">@${esc(u.username)}</div>`;
            item.appendChild(av);
            item.appendChild(info);
            // bij klikken de modal sluiten en het gesprek direct openen
            item.addEventListener('click', () => {
                closeNM();
                openConvo(u.id, u);
            });
            el.appendChild(item);
        });
    } catch {
        el.innerHTML = '<div class="empty-state"><p>Fout bij zoeken</p></div>';
    }
}

// bij het laden gesprekken ophalen en als er een vooraf bepaald gesprek is dat meteen openen
(async () => {
    await loadConversations();
    if (OPEN_UID && OPEN_UDATA) openConvo(OPEN_UID, OPEN_UDATA);
})();
