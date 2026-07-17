<?php
// PEPIJN

// dit is de pagina voor het aanvragen van een wachtwoord reset link
// de link wordt verstuurd naar het opgegeven e-mailadres

session_start();

// als je al ingelogd bent hoef je geen wachtwoord te resetten
if (isset($_SESSION['user_id'])) {
    header('Location: /pages/feed');
    exit;
}

// $sent geeft aan dat de mail al verstuurd is, dan tonen we een bevestiging
$error = $_GET['error'] ?? '';
$sent  = !empty($_GET['sent']);
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Wachtwoord vergeten — Vybe</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="stylesheet" href="/assets/css/auth.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="auth-container">
        <a href="/pages/login" class="back-link">
            <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                <path d="M12 16l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Terug naar login</span>
        </a>

        <div class="auth-box">
            <div class="auth-header">
                <div class="auth-logo">
                    <span class="logo-icon">◆</span>
                    <span class="logo-text">Vybe</span>
                </div>
                <h1 class="auth-title">Wachtwoord vergeten</h1>
                <p class="auth-subtitle">Voer je e-mailadres in om een herstelLink te ontvangen</p>
            </div>

            <?php if ($sent): ?>
                <div style="padding:1rem;background:rgba(34,197,94,0.1);border:1px solid rgba(34,197,94,0.3);border-radius:var(--radius-sm);color:#86efac;font-size:0.875rem;margin-bottom:1.25rem;text-align:center;">
                    Als dit e-mailadres bij een account hoort, ontvang je binnen enkele minuten een herstel-e-mail.
                </div>
                <div style="text-align:center;margin-top:1rem;">
                    <a href="/pages/login" class="link-accent">Terug naar login</a>
                </div>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="error-message">
                        <?php
                        if ($error === 'invalid_email')  echo 'Voer een geldig e-mailadres in.';
                        elseif ($error === 'expired')    echo 'Deze herstelLink is verlopen of ongeldig. Vraag een nieuwe aan.';
                        else echo 'Er is een fout opgetreden.';
                        ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/pages/auth?action=forgot_password" class="auth-form">
                    <div class="form-group">
                        <label for="email">E-mailadres</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="naam@voorbeeld.nl"
                            required
                            autocomplete="email"
                            autofocus
                        >
                    </div>

                    <button type="submit" class="btn-auth-primary">
                        Herstellink versturen
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <p class="auth-footer-text">
            Weet je je wachtwoord nog? <a href="/pages/login" class="link-accent">Log in</a>
        </p>
    </div>
</body>
</html>
