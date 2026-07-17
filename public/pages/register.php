<?php
// PEPIJN

// dit is de registratiepagina om een nieuw vybe account aan te maken

session_start();

// als je al ingelogd bent ga je meteen naar de feed
if (isset($_SESSION['user_id'])) {
    header('Location: /pages/feed');
    exit;
}

// registratiefouten komen als url parameter binnen vanuit de auth controller
$error = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Registreer — Vybe</title>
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

        <!-- registratieformulier kaart -->
        <div class="auth-box">
            <div class="auth-header">
                <div class="auth-logo">
                    <span class="logo-icon">◆</span>
                    <span class="logo-text">Vybe</span>
                </div>
                <h1 class="auth-title">Join Vybe</h1>
                <p class="auth-subtitle">Maak een account aan om te beginnen</p>
            </div>

            <?php if ($error): ?>
                <!-- foutmelding per validatieregel, de error code komt uit de auth controller -->
                <div class="error-message">
                    <?php
                    switch($error) {
                        case 'empty':
                            echo 'Vul alle velden in';
                            break;
                        case 'username_taken':
                            echo 'Deze gebruikersnaam is al in gebruik';
                            break;
                        case 'email_taken':
                            echo 'Dit e-mailadres is al geregistreerd';
                            break;
                        case 'invalid_email':
                            echo 'Ongeldig e-mailadres';
                            break;
                        case 'password_length':
                            echo 'Wachtwoord moet minimaal 6 tekens bevatten';
                            break;
                        case 'username_length':
                            echo 'Gebruikersnaam moet tussen 3-20 tekens bevatten';
                            break;
                        case 'username_invalid':
                            // alleen letters cijfers punten en underscores zijn toegestaan in een gebruikersnaam
                            echo 'Gebruikersnaam mag alleen letters, cijfers en underscores bevatten';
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

            <form method="POST" action="/pages/auth?action=register" id="registerForm">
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

                <div class="form-group">
                    <label for="username">Gebruikersnaam</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="johndoe" 
                        required
                        autocomplete="username"
                        pattern="[a-zA-Z0-9_]{3,20}"
                        title="3-20 tekens: letters, cijfers, en underscores"
                    >
                    <span class="form-hint">3-20 tekens, alleen letters, cijfers en _</span>
                </div>

                <div class="form-group">
                    <label for="full_name">Volledige naam</label>
                    <input 
                        type="text" 
                        id="full_name" 
                        name="full_name" 
                        placeholder="John Doe" 
                        required
                        autocomplete="name"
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
                        autocomplete="new-password"
                        minlength="6"
                    >
                    <span class="form-hint">Minimaal 6 tekens</span>
                </div>

                <button type="submit" class="btn-auth-primary" id="registerBtn">
                    Account aanmaken
                </button>
            </form>

            <div class="auth-divider">
                <span>of</span>
            </div>

            <div class="auth-footer">
                <p>Heb je al een account?</p>
                <a href="/pages/login" class="link-accent">Log in</a>
            </div>
        </div>

        <!-- Footer text -->
        <p class="auth-footer-text">
            Door je aan te melden ga je akkoord met onze voorwaarden en privacybeleid
        </p>
    </div>

    <script src="/assets/js/register.js?v=1"></script>
</body>
</html>