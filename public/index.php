<?php
// ASSER

session_start(); // session_start() is een built in functie van php, het creeert een sessie of hervat een bestaande sessie. het
// is nodig om deze functie aan te roepen voordat je toegang krijgt tot $_SESSION variabelen.
// in dit geval wordt het gebruikt om te controleren of de gebruiker al is ingelogd door te kijken naar $_SESSION['user_id'].

// controleer of de gebruiker al is ingelogd, zo ja, redirect naar feed pagina
if (isset($_SESSION['user_id'])) { 
    header('Location: /pages/feed');
    exit;
}

// haal 4 willekeurige goedgekeurde posts op voor de hero sectie
require_once __DIR__ . '/../backend/config/database.php';
$db = Database::getConnection();

// de query selecteert de image_path van posts die zijn goedgekeurd voor de landing page (landing_approved = 1),
// en sorteert ze willekeurig (ORDER BY RAND()) en beperkt het resultaat tot 4 (LIMIT 4).
$approved = $db->query('SELECT image_path FROM posts WHERE landing_approved = 1 ORDER BY RAND() LIMIT 4')->fetchAll(PDO::FETCH_COLUMN);
$hero_images = $approved; // sla de opgehaalde image paths op in de $hero_images variabele, 
// die later in de HTML wordt gebruikt om de afbeeldingen in de hero sectie weer te geven.
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg"> <!-- dit laadt de favicon in, de favicon in dit geval is met svg gemaakt -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script> 

    <title>Vybe - Share Your Moments</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="stylesheet" href="/assets/css/index.css?v=2">
    <!-- de volgende link tags zijn voor het optimaliseren van het laden van lettertypen van google fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- de link naar google fonts laadt een font in die we vonden passen bij de stijl van de website -->
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="landing-container">
    <!-- de volgende code is de HTML structuur van de landing page, het bevat een navigatiebalk, 
     een hero sectie met een grote afbeelding en call-to-action knoppen, een features sectie die de 
     belangrijkste functies van het platform benadrukt, en een footer met copyright informatie en links naar juridische pagina's
     -->
        <nav class="nav nav--landing">
            <div class="nav-logo">
                <span class="logo-icon">◆</span>
                <span class="logo-text">Vybe</span>
            </div>
            <div class="nav-actions">
                <a href="/pages/login" class="btn-secondary">Log in</a>
                <a href="/pages/register" class="btn-primary">Registreer</a>
            </div>
        </nav>

        <section class="hero">
            <div class="hero-content">
                <div class="hero-badge"> 
                    <span class="badge-dot"></span>
                    <span>Nu bereikbaar</span>
                </div>
                <h1 class="hero-title">
                    <span class="title-line">Deel jouw</span>
                    <span class="title-line title-accent">moments</span>
                </h1>
                <p class="hero-description">
                    Vybe is de plek voor echte connecties. Deel foto's, ontdek verhalen en bouw je community in een veilige omgeving. 
                    Zonder algoritmes, bots of datadeling. Ervaar de échte vibe van sociale media.
                </p>
                <div class="hero-cta">
                    <a href="/pages/register" class="btn-hero">
                        Start nu
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                            <path d="M4 10h12M12 6l4 4-4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                    <a href="/pages/login" class="btn-ghost">
                        Heb je al een account?
                    </a>
                </div>
            </div>

            <div class="hero-visual">
                <div class="grid-container">
                    <?php foreach ($hero_images as $i => $img): // deze foreach loop itereert door de $hero_images array, foreach
                    // maakt het mogelijk om elke afbeelding in de hero sectie weer te geven, want foreach loopt makkelijk over een
                    // array en maakt het mogelijk om zowel de key als de waarde te gebruiken ?>
                    <div class="grid-item grid-item-<?= $i + 1 ?>">
                        <img src="/assets/images/uploads/posts/<?= htmlspecialchars($img) ?>" alt="Vybe moment" loading="lazy">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="features">
            <div class="feature-card">
                <div class="feature-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/>
                    </svg>
                </div>
                <h3>Deel je Moments</h3>
                <p>Upload foto's en video's in een paar tikken. Jouw verhaal, jouw manier.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </div>
                <h3>Bouw Community</h3>
                <p>Verbind met gelijkgestemden, volg creators en bouw je eigen netwerk op.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                    </svg>
                </div>
                <h3>Echte Expressie</h3>
                <p>Geen algoritmes die je dempen. Jouw posts bereiken wie jou volgt.</p>
            </div>
        </section>

        <footer class="footer">
            <div class="footer-content">
                <div class="footer-brand">
                    <span class="logo-icon">◆</span>
                    <span>Vybe</span>
                </div>
                <p class="footer-text">© 2026 Vybe. Gebouwd door Jack, Asser, Pepijn, Menno, Elika (en Milan)</p>
                <div class="footer-links">
                    <a href="/pages/legal?page=privacy">Privacy</a>
                    <a href="/pages/legal?page=terms">Voorwaarden</a>
                </div>
            </div>
        </footer>

    </div>

    <script src="/assets/js/index.js"></script>
</body>
</html>
