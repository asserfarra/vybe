// MENNO

// laadt de notificatie instellingen uit localstorage, standaard staan alle meldingen aan
function loadNotifSettings() {
    const keys = ['likes','comments','mentions','follows','messages'];
    keys.forEach(k => {
        const el = document.getElementById('notif-' + k);
        if (!el) return;
        const val = localStorage.getItem('vybe_notif_' + k);
        el.checked = val === null || val === '1';
    });
}

// slaat notificatie instellingen op in localstorage en toont een bevestiging
function saveNotifSettings() {
    const keys = ['likes','comments','mentions','follows','messages'];
    keys.forEach(k => {
        const el = document.getElementById('notif-' + k);
        if (el) localStorage.setItem('vybe_notif_' + k, el.checked ? '1' : '0');
    });
    const msg = document.getElementById('notif-saved-msg');
    msg.style.display = 'block';
    setTimeout(() => { msg.style.display = 'none'; }, 2500);
}

loadNotifSettings();

// wisselt naar een andere sectie in de instellingen en scrolt naar boven
function showSection(id, el) {
    event.preventDefault();
    document.querySelectorAll('.settings-section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.s-nav-item').forEach(n => n.classList.remove('active'));
    document.getElementById('section-' + id).classList.add('active');
    el.classList.add('active');
    window.scrollTo(0, 0);
    history.replaceState(null, '', '?section=' + id);
}

// toont het bevestigingsscherm voor het verwijderen van het account
function confirmDelete() {
    const m = document.getElementById('deleteModal');
    m.style.display = 'flex';
}

// als de url een ?section= parameter bevat open dan meteen die sectie
const params  = new URLSearchParams(window.location.search);
const section = params.get('section') || window.location.hash.replace('#', '');
if (section) {
    const el = document.querySelector(`[data-section="${section}"]`);
    if (el) showSection(section, el);
}
