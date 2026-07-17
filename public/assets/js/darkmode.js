// ASSER

// dit bestand regelt het licht en donker thema en slaat de keuze op in localstorage
(function(){
    const html = document.documentElement;

    // thema meteen toepassen voordat de pagina getekend wordt zodat er geen flits is
    const saved = localStorage.getItem('vybe_theme');
    if (saved === 'light') {
        html.classList.add('light');
    } else {
        html.classList.remove('light');
    }

    // past het thema toe en slaat het op zodat het bij de volgende pagina nog actief is
    function setTheme(theme) {
        html.classList.add('theme-fx');
        if (theme === 'light') {
            html.classList.add('light');
            localStorage.setItem('vybe_theme', 'light');
        } else {
            html.classList.remove('light');
            localStorage.setItem('vybe_theme', 'dark');
        }
        const toggle = document.querySelector('#theme-toggle');
        if (toggle) toggle.checked = (theme === 'light');
        setTimeout(() => html.classList.remove('theme-fx'), 400);
    }

    // koppelt de toggle knop aan het themasysteem
    function initToggle() {
        const toggle = document.querySelector('#theme-toggle');
        if (!toggle) return;
        toggle.checked = html.classList.contains('light');
        toggle.addEventListener('change', function() {
            setTheme(this.checked ? 'light' : 'dark');
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initToggle);
    } else {
        initToggle();
    }

    // beschikbaar stellen voor andere scripts die het thema willen aanpassen
    window.vybeTheme = { setTheme, toggleTheme: () => setTheme(html.classList.contains('light') ? 'dark' : 'light') };
})();
