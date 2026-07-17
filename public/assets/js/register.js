// PEPIJN

// validatie van het registratieformulier aan de voorkant zodat de gebruiker meteen feedback krijgt
// de server doet ook validatie maar dit is sneller en vriendelijker
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const username = document.getElementById('username').value;
    const password = document.getElementById('password').value;
    const email    = document.getElementById('email').value;
    const btn      = document.getElementById('registerBtn');

    // gebruikersnaam moet tussen 3 en 30 tekens zijn
    if (username.length < 3 || username.length > 30) {
        alert('Gebruikersnaam moet tussen 3-30 tekens bevatten');
        e.preventDefault(); return;
    }
    // alleen letters, cijfers, punten en underscores toegestaan
    if (!/^[a-zA-Z0-9_.]+$/.test(username)) {
        alert('Gebruikersnaam mag alleen letters, cijfers, punten en underscores bevatten');
        e.preventDefault(); return;
    }
    if (password.length < 6) {
        alert('Wachtwoord moet minimaal 6 tekens bevatten');
        e.preventDefault(); return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        alert('Voer een geldig e-mailadres in');
        e.preventDefault(); return;
    }

    // knop uitschakelen zodat de gebruiker niet twee keer kan submitten
    btn.disabled = true;
    btn.textContent = 'Bezig...';
});
