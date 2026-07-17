<?php
// ASSER

// dit bestand is de middleware die ervoor zorgt dat alleen ingelogde admins toegang hebben tot de admin-pagina's

/*
de taart van beveiling:
deze taart is 3 lagen dik en elke laag is extra beveiliging, zodat alleen de echte admins hier komen
1. gebruiker moet ingelogd zijn
2. gebruiker moet is_admin = 1 in de database hebben (boolean veld in de users tabel)
3. voor de admin-sessie is een apart admin-wachtwoord vereist (opgeslagen in .env)
    eenmalig per browsersessie bevestigen (sessievariabele 'admin_verified')
*/

// start de sessie als deze nog niet gestart is
if (session_status() === PHP_SESSION_NONE) {session_start();}

// laag 1, vanille
if (empty($_SESSION['user_id'])) { // is de gebruiker ingelogd? nee -> stuur naar inlog.php met een redirect terug naar deze pagina na succesvolle login
    header('Location: /pages/login.php?redirect=' . urlencode('/pages/admin.php'));
    exit; 
}

// laag 2, chocolade
if (empty($_SESSION['is_admin'])) { // is de gebruiker een admin? nee -> check in database, zo ja, zet $_SESSION['is_admin'] = true, zo nee, stuur naar feed met foutmelding
    http_response_code(403); // 403 forbidden statuscode omdat de gebruiker geen toegang heeft tot deze pagina
    require_once __DIR__ . '/../config/database.php'; 

    $db = Database::getConnection(); // maak verbinding met de database
    $stmt = $db->prepare('SELECT is_admin FROM users WHERE id = ?'); // bereid een SQL statement voor om te controleren of de gebruiker een admin is
    $stmt->execute([$_SESSION['user_id']]); // voer het statement uit met de user_id van de ingelogde gebruiker
    $row = $stmt->fetch(); // haal het resultaat op, als er geen rij is of als is_admin niet waar is, heeft de gebruiker geen adminrechten

    if (!$row || !$row['is_admin']) {
        // geen admin -> stuur naar feed met foutmelding
        header('Location: /pages/feed.php?error=no_access');
        exit;
    }
    // sla is_admin op in sessie zodat we de DB niet elke pagina hoeven te bevragen
    $_SESSION['is_admin'] = true;
}

// laag 3, red velvet
// laad .env voor ADMIN_SECRET
// dit volgende stuk code is van stackoverflow gehaald, omdat PHP standaard geen .env ondersteuning heeft, maar we willen 
// wel een veilige manier om het admin wachtwoord op te slaan zonder het in de code te hardcoden want dat is onveilig
if (!isset($_ENV['ADMIN_SECRET'])) {
    $envPath = __DIR__ . '/../../.env';
    if (file_exists($envPath)) {
        foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (substr(trim($line), 0, 1) === '#') continue;
            [$k, $v] = array_map('trim', explode('=', $line, 2));
            $_ENV[$k] = $v;
        }
    }
}

$adminSecret = $_ENV['ADMIN_SECRET'] ?? null;

// als er geen ADMIN_SECRET is ingesteld in .env, werkt de beveiligingslaag niet
// maar we blokkeren de pagina dan toch om te voorkomen dat hij per ongeluk open staat.
if (empty($adminSecret)) {
    die('<b>Vybe Admin:</b> Voeg ADMIN_SECRET toe aan je .env om de admin-pagina te kunnen gebruiken.');
}

// verwerk het ingediende admin-wachtwoord
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_secret'])) {
    if (hash_equals($adminSecret, $_POST['admin_secret'])) {
        $_SESSION['admin_verified'] = true;
        // redirect naar zichzelf (GET) om re-POST na refresh te voorkomen
        header('Location: /pages/admin.php');
        exit;
    } else {
        $GLOBALS['_admin_wrong_password'] = true;
    }
}

// als de admin-sessie nog niet bevestigd is, toon wachtwoordscherm
if (empty($_SESSION['admin_verified'])) {
    $wrong = $GLOBALS['_admin_wrong_password'] ?? false;
    ?>
    <!DOCTYPE html>
    <html lang="nl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin verificatie — Vybe</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="/assets/css/admin-verify.css?v=1">
    </head>
    <body>
        <div class="card">
            <div class="logo"><span class="logo-icon">◆</span> Vybe</div>
            <span class="shield">🛡️</span>
            <h1>Admin verificatie</h1>
            <p class="sub">Voer het admin-wachtwoord in om door te gaan. Dit wachtwoord staat los van je accountwachtwoord.</p>

            <?php if ($wrong): ?>
            <div class="error">Onjuist admin-wachtwoord. Probeer opnieuw.</div>
            <?php endif; ?>

            <form method="POST">
                <label for="admin_secret">Admin wachtwoord</label>
                <input type="password" id="admin_secret" name="admin_secret"
                       placeholder="••••••••••••" autofocus autocomplete="off">
                <button type="submit">Verificeren</button>
            </form>
            <div class="back"><a href="/pages/feed.php">← Terug naar Vybe</a></div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
