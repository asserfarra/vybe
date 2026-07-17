// ASSER

// dit bestand regelt de interacties op de tweede admin pagina voor gebruikers en posts
// wisselt naar een andere weergave en laadt de bijbehorende data

// deze functie wordt aangeroepen bij het klikken op een navigatie-item
function setView(view, el) {
    document.querySelectorAll('[id^="view-"]').forEach(v => v.style.display = 'none'); // verberg alle views
    document.querySelectorAll('.a-nav-item').forEach(n => n.classList.remove('active')); // verwijder de actieve klasse van alle navigatie-items
    document.getElementById('view-' + view).style.display = 'block'; // toon de geselecteerde view
    el?.classList.add('active'); // voeg de actieve klasse toe aan het aangeklikte navigatie-item

    if (view === 'users') loadUsers(); // laad de gebruikerslijst
    if (view === 'posts') loadPosts(); // laad de posts
}

// maakt een profielfoto of gekleurde initiaalcirkel voor in de beheerstabel
function adminAvatar(u, size) {
    // als de gebruiker een avatar heeft, toon die
    if (u.avatar_path) {
        return `<img src="/assets/images/uploads/avatars/${encodeURIComponent(u.avatar_path)}" alt=""
                     style="width:${size}px;height:${size}px;border-radius:50%;object-fit:cover;flex-shrink:0;">`;
    } // anders maak een gekleurde cirkel met de eerste letter van de gebruikersnaam, de gradient is van w3schools
    const gs = ['linear-gradient(135deg,#6366f1,#ec4899)','linear-gradient(135deg,#f59e0b,#ef4444)',
                 'linear-gradient(135deg,#10b981,#06b6d4)','linear-gradient(135deg,#8b5cf6,#3b82f6)',
                 'linear-gradient(135deg,#f43f5e,#f97316)'];
    let h = 0;
    // hier is een truc toegepast, de gradient is gebaseerd op de hash van de gebruikersnaam, zodat dezelfde gebruiker altijd dezelfde kleur krijgt
    // dit stuk code is van stackoverflow geinspireerd: https://stackoverflow.com/a/7616484/12347616 maar ook aangepast om een hash te maken van de gebruikersnaam
    // hiervoor is een eigen hashfunctie geschreven die de charcodes van de gebruikersnaam bij elkaar optelt en een bitshift toepast om een hash te maken
    for (let i = 0; i < u.username.length; i++) h = ((h << 5) - h + u.username.charCodeAt(i)) | 0;
    const g = gs[Math.abs(h) % gs.length];
    return `<div style="width:${size}px;height:${size}px;border-radius:50%;background:${g};display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:${Math.round(size*0.38)}px;flex-shrink:0;">${u.username[0].toUpperCase()}</div>`;
}

// haalt gebruikers op en toont ze met status en actieknoppen
// async functie omdat we fetch gebruiken om de gebruikers op te halen van de server
// deze functie wordt aangeroepen bij het laden van de gebruikerspagina en bij het zoeken naar gebruikers, en is geinspireerd
// door een stackoverflow antwoord
async function loadUsers(q = '') {
    const url = `/pages/admin-action.php?action=get_users&limit=50&q=${encodeURIComponent(q)}`; // haal de eerste 50 gebruikers op, filter op zoekterm
    const res  = await fetch(url); // haal de gebruikers op via een GET request
    const data = await res.json(); // parse de JSON response
    const cont = document.getElementById('usersContent'); // het element waar de gebruikers in worden weergegeven
    if (!data.users?.length) { cont.innerHTML = '<p>Geen gebruikers gevonden.</p>'; return; } // als er geen gebruikers zijn, toon een bericht
    // anders genereer de HTML voor elke gebruiker en voeg die toe aan het container element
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
function searchUsers(q) { if (document.getElementById('view-users').style.display !== 'none') loadUsers(q); } // alleen filteren als de gebruikerspagina zichtbaar is

// bant of ontbant een gebruiker na bevestiging
// weer async omdat we fetch gebruiken om de actie naar de server te sturen
async function banUser(userId, banned) {
    // vraag om bevestiging voordat de actie wordt uitgevoerd door een gewone confirm dialoog te tonen, 
    // de tekst is afhankelijk van of de gebruiker geband of ontband wordt
    const action = banned ? 'Weet je zeker dat je deze gebruiker wil bannen?' : 'Gebruiker unbannen?';
    if (!confirm(action)) return; // als de gebruiker op annuleren klikt, stop de functie

    const res  = await fetch('/pages/admin-action.php?action=ban', { // anders stuur een POST request naar de server met de userId en banned status 
        method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, // de content-type header is nodig om de body als urlencoded te versturen
        body:`user_id=${userId}&banned=${banned}&_csrf=${CSRF}` // de body bevat de userId, banned status en CSRF token voor beveiliging
    });
    const data = await res.json(); // parse de JSON response van de server
    if (data.ok) { // .ok is true als de actie succesvol is uitgevoerd, dan wordt de status van de gebruiker in de tabel aangepast
        const row = document.getElementById('user-row-' + userId);
        if (row) {
            const pill = row.querySelector('.status-pill'); // selecteer het status-pill element in de rij van de gebruiker
            // update de class en tekst van het status-pill element afhankelijk van de banned status
            if (pill) { pill.className = `status-pill ${banned ? 'status-banned' : 'status-active'}`; pill.textContent = banned ? 'Geband' : 'Actief'; }
        }
    }
}

// zoekvertraging voor posts
let postSearchTimer;

// filtert de posts terwijl je typt, met een vertraging van 300ms om te voorkomen dat er te veel requests worden gestuurd
// dit is geïnspireerd door een stackoverflow antwoord
function searchPosts(q) {
    clearTimeout(postSearchTimer);
    postSearchTimer = setTimeout(() => loadPosts(q), 300);
}

// haalt posts op en toont ze als thumbnails
// async functie omdat we fetch gebruiken om de posts op te halen van de server
// deze functie wordt aangeroepen bij het laden van de posts pagina en bij het zoeken naar posts
async function loadPosts(q = '') {
    const grid  = document.getElementById('postsGrid'); // het element waar de posts in worden weergegeven
    const empty = document.getElementById('postsEmpty'); // het element dat wordt getoond als er geen posts zijn
    const count = document.getElementById('postCount'); // het element dat het aantal posts toont
    // toon een laadbericht terwijl de posts worden opgehaald, en verberg het lege bericht
    grid.innerHTML = '<div style="grid-column:1/-1;padding:2rem;text-align:center;color:var(--text-tertiary);">Laden...</div>';
    empty.style.display = 'none';

    // haal de posts op van de server, met een limiet van 60 en filter op zoekterm
    const res  = await fetch(`/pages/admin-action.php?action=get_posts&limit=60&q=${encodeURIComponent(q)}`);
    const data = await res.json();
    const posts = data.posts || [];

    // update het aantal posts in de teller
    count.textContent = posts.length + ' posts';

    // als er geen posts zijn, toon het lege bericht en verberg de grid
    if (!posts.length) {
        grid.innerHTML = '';
        empty.style.display = 'block';
        return;
    }

    // anders genereer de HTML voor elke post en voeg die toe aan het grid element, met een verwijderknop die de deletePostAdmin functie aanroept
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

// verwijdert een post na bevestiging
async function deletePostAdmin(postId) {
    // vraag om bevestiging voordat de actie wordt uitgevoerd door een gewone confirm dialoog te tonen 
    if (!confirm('Post verwijderen? Dit kan niet ongedaan worden gemaakt.')) return;
    const res  = await fetch('/pages/admin-action.php?action=delete_post', {
        // de content-type header is nodig om de body als urlencoded te versturen
        method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `post_id=${postId}&_csrf=${CSRF}`
    });
    // parse de JSON response van de server
    const data = await res.json();
    if (data.ok) { // weer dezelfde .ok
        document.getElementById('post-admin-' + postId)?.remove();
    }
}

// geeft of trekt adminrechten in van een gebruiker
// async functie omdat we fetch gebruiken om de actie naar de server te sturen
async function setAdmin(userId, value) {
    const msg = value // als value 1 is, dan wordt de gebruiker admin, anders worden de adminrechten ingetrokken
        ? 'Weet je zeker dat je deze gebruiker admin-rechten wil geven?'
        : 'Admin-rechten intrekken van deze gebruiker?';
    if (!confirm(msg)) return;
    // stuur een POST request naar de server met de userId en value (1 of 0) en CSRF token
    const res  = await fetch('/pages/admin-action.php?action=set_admin', {
        method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `user_id=${userId}&value=${value}&_csrf=${CSRF}`
    });
    const data = await res.json();
    if (data.ok) {
        loadUsers(); // refresh de lijst van gebruikers om de nieuwe adminstatus te tonen
    } else if (data.error === 'cannot_change_self') {
        alert('Je kunt je eigen admin-rechten niet wijzigen.');
    }
}

// verwerkt een rapport en verwijdert het uit de lijst
// async functie omdat we fetch gebruiken om de actie naar de server te sturen
async function handleReport(reportId, verdict) {
    const res  = await fetch('/pages/admin-action.php?action=handle_report', {
        // de content-type header is nodig om de body als urlencoded te versturen
        method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`report_id=${reportId}&verdict=${verdict}&_csrf=${CSRF}`
    });
    const data = await res.json();
    if (data.ok) {
        document.querySelectorAll(`[data-report-id="${reportId}"]`).forEach(el => el.remove());
    }
}
