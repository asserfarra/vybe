<?php
// PEPIJN

// dit is de pagina om een nieuw wachtwoord in te stellen via een resetlink
// de link bevat een token dat maar 1 uur geldig is

session_start();

// al ingelogd? dan hoef je geen wachtwoord te resetten
if (isset($_SESSION['user_id'])) {
    header('Location: /pages/feed');
    exit;
}

require_once __DIR__ . '/../../backend/config/database.php';

$token = trim($_GET['token'] ?? '');
$error = $_GET['error'] ?? '';

// controleer of het token bestaat en nog niet verlopen is
$valid = false;
if ($token) {
    $db   = Database::getConnection();
    $stmt = $db->prepare('SELECT user_id FROM password_resets WHERE token = ? AND expires_at > NOW()');
    $stmt->execute([$token]);
    $valid = (bool) $stmt->fetch();
}

// verlopen of ongeldig token, stuur terug naar de forgot-password pagina
if (!$token || !$valid) {
    header('Location: /pages/forgot-password?error=expired');
    exit;
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Nieuw wachtwoord — Vybe</title>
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
                <h1 class="auth-title">Nieuw wachtwoord</h1>
                <p class="auth-subtitle">Kies een nieuw wachtwoord voor je account</p>
            </div>

            <?php if ($error): ?>
                <div class="error-message">
                    <?php
                    if ($error === 'password_length') echo 'Wachtwoord moet minimaal 6 tekens bevatten.';
                    elseif ($error === 'no_match')    echo 'De wachtwoorden komen niet overeen.';
                    else echo 'Er is een fout opgetreden.';
                    ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="/pages/auth?action=reset_password" class="auth-form" id="resetForm">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <div class="form-group">
                    <label for="password">Nieuw wachtwoord</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="••••••••"
                        required
                        autocomplete="new-password"
                        minlength="6"
                        autofocus
                    >
                    <span class="form-hint">Minimaal 6 tekens</span>
                </div>

                <div class="form-group">
                    <label for="password_confirm">Herhaal wachtwoord</label>
                    <input
                        type="password"
                        id="password_confirm"
                        name="password_confirm"
                        placeholder="••••••••"
                        required
                        autocomplete="new-password"
                    >
                </div>

                <button type="submit" class="btn-auth-primary" id="resetBtn">
                    Wachtwoord opslaan
                </button>
            </form>
        </div>

        <p class="auth-footer-text">
            Weet je je wachtwoord nog? <a href="/pages/login" class="link-accent">Log in</a>
        </p>
    </div>

    <script>
    document.getElementById('resetForm').addEventListener('submit', function(e) {
        const pw  = document.getElementById('password').value;
        const pw2 = document.getElementById('password_confirm').value;
        const btn = document.getElementById('resetBtn');

        if (pw.length < 6) {
            alert('Wachtwoord moet minimaal 6 tekens bevatten.');
            e.preventDefault(); return;
        }
        if (pw !== pw2) {
            alert('De wachtwoorden komen niet overeen.');
            e.preventDefault(); return;
        }

        btn.disabled = true;
        btn.textContent = 'Bezig...';
    });
    </script>
</body>
</html>
