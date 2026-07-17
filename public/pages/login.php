<?php
// PEPIJN

// dit is de inlogpagina van vybe, als je al ingelogd bent ga je meteen naar de feed

session_start();

// al ingelogd? geen reden om hier te zijn
if (isset($_SESSION['user_id'])) {
    header('Location: /pages/feed');
    exit;
}

// foutmeldingen en succesberichten komen als url parameter mee vanuit de auth controller
$error   = $_GET['error']   ?? '';
$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Log in — Vybe</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="stylesheet" href="/assets/css/auth.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="auth-container">
        <!-- terug naar de landingspagina -->
        <a href="/" class="back-link">
            <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                <path d="M12 16l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Terug</span>
        </a>

        <!-- het inlogformulier in een kaart in het midden van de pagina -->
        <div class="auth-box">
            <div class="auth-header">
                <div class="auth-logo">
                    <span class="logo-icon">◆</span>
                    <span class="logo-text">Vybe</span>
                </div>
                <h1 class="auth-title">Welkom terug</h1>
                <p class="auth-subtitle">Log in om je feed te zien</p>
            </div>

            <?php if ($success === 'password_reset'): ?>
                <!-- succesbericht dat getoond wordt na het resetten van het wachtwoord -->
                <div style="padding:1rem;background:rgba(34,197,94,0.1);border:1px solid rgba(34,197,94,0.3);border-radius:var(--radius-sm);color:#86efac;font-size:0.875rem;margin-bottom:1.25rem;text-align:center;">
                    Wachtwoord succesvol gewijzigd. Je kunt nu inloggen.
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <!-- foutmelding die van de auth controller komt via de url -->
                <div class="error-message">
                    <?php
                    switch($error) {
                        case 'invalid':
                            echo 'Onjuiste gebruikersnaam of wachtwoord';
                            break;
                        case 'empty':
                            echo 'Vul alle velden in';
                            break;
                        case 'banned':
                            echo 'Dit account is geblokkeerd';
                            break;
                        case 'server':
                            echo 'Er ging iets mis. Probeer het opnieuw';
                            break;
                        default:
                            echo 'Er is een fout opgetreden';
                    }
                    ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="/pages/auth?action=login" class="auth-form">
                <div class="form-group">
                    <label for="username">Gebruikersnaam of e-mail</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="johndoe" 
                        required
                        autocomplete="username"
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password">Wachtwoord</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="••••••••" 
                        required
                        autocomplete="current-password"
                    >
                </div>

                <button type="submit" class="btn-auth-primary">
                    Log in
                </button>

                <div style="text-align:center;margin-top:0.75rem;">
                    <a href="/pages/forgot-password" class="link-accent" style="font-size:0.875rem;">Wachtwoord vergeten?</a>
                </div>
            </form>

            <div class="auth-divider">
                <span>of</span>
            </div>

            <div class="auth-footer">
                <p>Nog geen account?</p>
                <a href="/pages/register" class="link-accent">Registreer nu</a>
            </div>
        </div>

        <!-- Footer text -->
        <p class="auth-footer-text">
            Door in te loggen ga je akkoord met onze voorwaarden en privacybeleid
        </p>
    </div>
</body>
</html>