// ASSER

// Cookie consent logic for the Vybe cookie banner
const COOKIE_NAME = 'vybe_cookie_consent';
const COOKIE_EXPIRY_DAYS = 365;

function setCookie(name, value, days) {
    const expires = new Date(Date.now() + days * 24 * 60 * 60 * 1000).toUTCString();
    document.cookie = `${name}=${encodeURIComponent(value)}; expires=${expires}; path=/; SameSite=Lax`;
}

function getCookie(name) {
    return document.cookie
        .split(';')
        .map(cookie => cookie.trim())
        .find(cookie => cookie.startsWith(`${name}=`))
        ?.split('=')[1];
}

function setConsent(value) {
    const serialized = JSON.stringify({ ...value, timestamp: Date.now() });
    try {
        localStorage.setItem(COOKIE_NAME, serialized);
    } catch (e) {
        // localStorage may fail in very strict privacy mode
    }
    setCookie(COOKIE_NAME, serialized, COOKIE_EXPIRY_DAYS);
}

function getConsent() {
    const stored = localStorage.getItem(COOKIE_NAME);
    if (stored) {
        try {
            return JSON.parse(stored);
        } catch (e) {
            localStorage.removeItem(COOKIE_NAME);
        }
    }

    const cookieValue = getCookie(COOKIE_NAME);
    if (cookieValue) {
        try {
            return JSON.parse(decodeURIComponent(cookieValue));
        } catch (e) {
            setCookie(COOKIE_NAME, '', -1);
        }
    }

    return null;
}

function showBannerIfNeeded() {
    const banner = document.getElementById('cookieBanner');
    if (!banner) return;

    if (!getConsent()) {
        banner.style.display = 'block';
    } else {
        banner.style.display = 'none';
    }
}

function acceptAll() {
    setConsent({ necessary: true, functional: true });
    hideBanner();
}

function acceptNecessary() {
    setConsent({ necessary: true, functional: false });
    hideBanner();
}

function toggleCustom(btn) {
    const panel = document.getElementById('cbToggles');
    const isOpen = panel.classList.toggle('open');
    btn.textContent = isOpen ? 'Opslaan' : 'Aanpassen';

    if (!isOpen) {
        const functional = document.getElementById('cbFunctional').checked;
        setConsent({ necessary: true, functional });
        hideBanner();
    }
}

function hideBanner() {
    const el = document.getElementById('cookieBanner');
    if (!el) return;
    el.style.transition = 'opacity 0.3s, transform 0.3s';
    el.style.opacity = '0';
    el.style.transform = 'translateX(-50%) translateY(16px)';
    setTimeout(() => el.style.display = 'none', 300);
}

window.addEventListener('DOMContentLoaded', showBannerIfNeeded);
window.addEventListener('load', showBannerIfNeeded);
