<?php
// laad de benodigde bestanden in authenticatie database en helpers
require_once __DIR__ . '/../../backend/middleware/require_auth.php';
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/utils/helpers.php';

// verbinding met de database ophalen
$db      = Database::getConnection();
// id van de ingelogde gebruiker ophalen uit de sessie
$user_id = (int) $_SESSION['user_id'];
// csrf token aanmaken voor beveiliging van formulieren
$csrf    = csrf_token();

// gegevens van de huidige gebruiker ophalen
$me = $db->prepare('SELECT id, username, full_name, avatar_path FROM users WHERE id = ?');
$me->execute([$user_id]);
$current_user = $me->fetch();

// controleren of er een gesprek geopend moet worden via de url
$open_user_id = 0;
$open_user    = null;
if (!empty($_GET['user'])) {
    // de andere gebruiker opzoeken op basis van gebruikersnaam
    $stmt = $db->prepare('SELECT id, username, full_name, avatar_path FROM users WHERE username = ? AND id != ?');
    $stmt->execute([trim($_GET['user']), $user_id]);
    // als de gebruiker gevonden is wordt die opgeslagen
    $open_user = $stmt->fetch() ?: null;
    if ($open_user) $open_user_id = (int) $open_user['id'];
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Berichten — Vybe</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="stylesheet" href="/assets/css/app.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/messages.css?v=1">
</head>
<!-- csrf token en gebruikersdata worden als data attributen meegegeven aan de body -->
<body data-csrf="<?= htmlspecialchars($csrf) ?>" data-my-id="<?= $user_id ?>" data-open-uid="<?= $open_user_id ?>" data-open-udata='<?= htmlspecialchars(json_encode($open_user ? ['id' => (int)$open_user['id'], 'username' => $open_user['username'], 'full_name' => $open_user['full_name'], 'avatar_path' => $open_user['avatar_path']] : null), ENT_QUOTES, 'UTF-8') ?>'>
<div class="app-layout">
    <?php $active_nav = 'messages'; include __DIR__ . '/nav.php'; ?>

    <div class="messages-layout">

        <!-- het linker paneel met de lijst van gesprekken -->
        <div class="conv-panel" id="convPanel">
            <div class="conv-header">
                <div class="conv-header-top">
                    <h2>Berichten</h2>
                    <!-- knop om een nieuw gesprek te starten -->
                    <button class="new-msg-btn" id="newMsgBtn" title="Nieuw bericht">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                    </button>
                </div>
                <!-- zoekveld om door gesprekken te filteren -->
                <div class="search-bar">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35" stroke-linecap="round"/></svg>
                    <input type="text" id="convSearch" placeholder="Zoek gesprekken...">
                </div>
            </div>
            <!-- de lijst wordt dynamisch gevuld via javascript -->
            <div class="conv-list" id="convList">
                <div class="loading-dots"><span></span><span></span><span></span></div>
            </div>
        </div>

        <!-- het rechter paneel waar de chat weergegeven wordt -->
        <div class="chat-panel" id="chatPanel">
            <!-- lege staat die getoond wordt als er nog geen gesprek geselecteerd is -->
            <div class="chat-empty" id="chatEmpty">
                <svg width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                </svg>
                <p>Selecteer een gesprek</p>
                <small>of start een nieuw bericht</small>
            </div>

            <!-- de eigenlijke chat wordt hier geladen als een gesprek open is -->
            <div class="chat-view" id="chatView">
                <!-- header met naam en avatar van de andere gebruiker -->
                <div class="chat-header" id="chatHeader"></div>
                <!-- berichten worden hier dynamisch ingevoegd -->
                <div class="messages-list" id="messagesList"></div>
                <!-- invoerbalk onderaan voor het typen van een bericht -->
                <div class="msg-input-bar">
                    <textarea id="msgInput" placeholder="Stuur een bericht..." rows="1"></textarea>
                    <!-- verstuurknop is uitgeschakeld tot er tekst is ingevuld -->
                    <button class="send-btn" id="sendBtn" disabled>
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- modal die opent als de gebruiker een nieuw gesprek wil starten -->
<div class="nm-overlay" id="nmOverlay">
    <div class="nm-modal">
        <div class="nm-header">
            <h3>Nieuw bericht</h3>
            <!-- sluitknop voor de modal -->
            <button class="nm-close" id="nmClose">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <!-- zoekveld om een gebruiker op te zoeken -->
        <div class="nm-search">
            <input type="text" id="userSearch" placeholder="Zoek een gebruiker...">
        </div>
        <!-- zoekresultaten worden hier ingeladen via javascript -->
        <div class="nm-results" id="nmResults"></div>
    </div>
</div>

<?php include __DIR__ . '/cookie-banner.php'; ?>

<!-- javascript voor alle berichtfunctionaliteit zoals laden versturen en polling -->
<script src="/assets/js/messages.js?v=1"></script>
</body>
</html>
