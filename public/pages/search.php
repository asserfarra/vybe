<?php
// JACK

// dit is de zoekpagina waarmee je gebruikers, hashtags en locaties kunt vinden
// de zoekresultaten worden via ajax opgehaald terwijl je typt

require_once __DIR__ . '/../../backend/middleware/require_auth.php';
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/utils/helpers.php';

$db = Database::getConnection();
$user_id = (int) $_SESSION['user_id'];

// gegevens ophalen van de ingelogde gebruiker voor de navigatiebalk
$me = $db->prepare('SELECT id, username, full_name, avatar_path FROM users WHERE id = ?');
$me->execute([$user_id]);
$current_user = $me->fetch();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Zoeken — Vybe</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="stylesheet" href="/assets/css/app.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/search.css?v=1">
</head>
<body data-csrf="<?= htmlspecialchars($csrf) ?>">
<div class="app-layout">
    <?php $active_nav = 'search'; include __DIR__ . '/nav.php'; ?>

    <main class="search-main">
        <div class="search-hero">
            <h1>Zoeken</h1>
            <!-- groot zoekveld bovenaan de pagina, roept onSearch aan terwijl je typt -->
            <div class="search-input-big">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35" stroke-linecap="round"/></svg>
                <input type="text" placeholder="Zoek mensen, hashtags, plaatsen..." id="searchInput" oninput="onSearch(this.value)">
                <!-- kruisje om de zoekterm te wissen, wordt pas zichtbaar als je iets hebt ingetypt -->
                <span id="clearBtn" style="display:none;cursor:pointer;color:var(--text-tertiary);font-size:1.25rem;" onclick="clearSearch()">✕</span>
            </div>
            <!-- filterknoppen om te kiezen wat je wilt zoeken -->
            <div class="search-filters">
                <div class="filter-chip active" onclick="setFilter(this,'alles')">Alles</div>
                <div class="filter-chip" onclick="setFilter(this,'mensen')">Mensen</div>
                <div class="filter-chip" onclick="setFilter(this,'hashtags')">Hashtags</div>
                <div class="filter-chip" onclick="setFilter(this,'plaatsen')">Plaatsen</div>
            </div>
        </div>

        <!-- standaardweergave als er nog niets ingetypt is -->
        <div id="defaultView">
            <div style="padding:2rem 0;text-align:center;color:var(--text-tertiary);">
                <p>Begin met typen om resultaten te vinden.</p>
            </div>
        </div>

        <!-- resultatenweergave die zichtbaar wordt zodra er gezocht wordt -->
        <div id="resultsView" style="display:none;">
            <div class="section-title" id="resultsLabel">Resultaten</div>
            <!-- resultaten worden hier ingeladen door search.js via de user controller -->
            <div id="resultsList" style="padding:2rem 0;text-align:center;color:var(--text-tertiary);">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 0.75rem;display:block;opacity:0.4;"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35" stroke-linecap="round"/></svg>
                <p>Geen resultaten gevonden.</p>
            </div>
        </div>
    </main>
</div>

<script src="/assets/js/search.js?v=1"></script>
<?php include __DIR__ . '/cookie-banner.php'; ?>
</body>
</html>
