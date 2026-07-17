// ELIKA

// als de gebruiker op alles als gelezen markeren klikt stuurt het een request naar de server
// daarna worden de ongelezen stijlen verwijderd en de badge in de nav verborgen
const markAllBtn = document.getElementById('markAllBtn');
if (markAllBtn) {
    markAllBtn.addEventListener('click', async () => {
        markAllBtn.disabled = true;
        markAllBtn.textContent = 'Bezig...';
        await fetch('/pages/notification.php?action=read_all', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_csrf=' + encodeURIComponent(markAllBtn.dataset.csrf)
        });
        document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
        markAllBtn.style.display = 'none';
        const badge = document.getElementById('vd-notif-badge');
        if (badge) { badge.textContent = ''; badge.classList.add('hidden'); }
    });
}

// volgen of ontvolgen vanuit een notificatie zonder de pagina te herladen
async function doFollow(btn, userId) {
    const csrf = btn.dataset.csrf;
    const res  = await fetch('/pages/user.php?action=follow', {
        method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`user_id=${userId}&_csrf=${csrf}`
    });
    const data = await res.json();
    if (data.status === 'followed') {
        btn.textContent='Gevolgd'; btn.classList.replace('follow','following');
    } else if (data.status === 'unfollowed') {
        btn.textContent='Volgen'; btn.classList.replace('following','follow');
    }
}
