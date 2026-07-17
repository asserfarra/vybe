<?php
// MILAN

// dit bestand verwerkt alle acties rondom dm's (direct messages), zoals het versturen van een bericht, 
// ophalen van een gesprek, ophalen van de gesprekkenlijst en zoeken naar gebruikers om een nieuw gesprek mee te starten

if (session_status() === PHP_SESSION_NONE) session_start();

// laad de benodigde bestanden in
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/require_auth.php'; // je moet ingelogd zijn om berichten te sturen

$db      = Database::getConnection();
$action  = $_GET['action'] ?? $_POST['action'] ?? ''; // welke actie wordt er uitgevoerd
$user_id = (int) $_SESSION['user_id']; // de ingelogde gebruiker

// ── Stuur bericht ─────────────────────────────────────────────────────
//Controleer het csrf token om formuliervervalsing van buitenaf te voorkomen
if ($action === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $receiver_id = (int)   ($_POST['receiver_id'] ?? 0);
    $body        = clean($_POST['body']        ?? '');

    // controleer of alles klopt: ontvanger moet bestaan en je kan niet naar jezelf sturen en is niet geblockeerd
    if (!$receiver_id || !$body || $receiver_id === $user_id) {
        json_response(['error' => 'invalid'], 400);
    }
    // maximaal 1000 tekens per bericht
    if (mb_strlen($body) > 1000) {
        json_response(['error' => 'too_long'], 400);
    }
    //sla het bericht op in de database
    $stmt = $db->prepare('INSERT INTO messages (sender_id, receiver_id, body) VALUES (?, ?, ?)');
    $stmt->execute([$user_id, $receiver_id, $body]);
    //haal het ID op van de zojuist ingevoegde berichten
    $msg_id = (int) $db->lastInsertId();

    // stuur het nieuwe bericht terug naar JavaScript zodat het meteen zichtbaar is
    json_response([
        'id'         => $msg_id,
        'body'       => $body,
        'sender_id'  => $user_id,
        'created_at' => date('H:i'),
    ]);
}

// ── Haal gesprek op (AJAX) ─────────────────────────────────────────────

if ($action === 'get_conversation' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $other_id = (int) ($_GET['user_id'] ?? 0);
    // als er geen geldig gebruikers-ID is meegegeven, stuur een lege array terug zodat er geen foutmelding komt
    if (!$other_id) json_response(['messages' => []]);

    // alle ongelezen berichten van de andere persoon als gelezen markeren
    // dit gebeurt zodra je een gesprek opent
    $db->prepare('
        UPDATE messages SET read_at = NOW()
        WHERE sender_id = ? AND receiver_id = ? AND read_at IS NULL
    ')->execute([$other_id, $user_id]);

    // haal alle berichten op tussen de twee gebruikers, gesorteerd op tijd
    //Limit 100: maximaal 100 berichten laden
    $stmt = $db->prepare('
        SELECT m.id, m.sender_id, m.body, m.created_at, m.read_at
        FROM messages m
        WHERE (m.sender_id = ? AND m.receiver_id = ?)
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
        LIMIT 100
    ');
    $stmt->execute([$user_id, $other_id, $other_id, $user_id]);
    $msgs = $stmt->fetchAll();

    foreach ($msgs as &$m) {
        $m['time_ago'] = date('H:i', strtotime($m['created_at']));
        $m['is_mine']  = $m['sender_id'] === $user_id; // is dit bericht van mij of van de ander?
    }

    // haal ook de profielinfo van de andere gebruiker op voor de weergave bovenaan
    $usr = $db->prepare('SELECT id, username, full_name, avatar_path FROM users WHERE id = ?');
    $usr->execute([$other_id]);
    //null wordt terug gestuurd als gebruiker niet bestaat
    $other_user = $usr->fetch() ?: null;

    json_response(['messages' => $msgs, 'user' => $other_user]);
}

// ── Haal gesprekkenlijst op (AJAX) ────────────────────────────────────
// haalt alle gesprekken op voor de berichtenoverzicht-pagina
// de subquery zoekt het laatste bericht per gesprek
// Limit 30: maximaal 30 gesprekken laden
if ($action === 'get_conversations' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $db->prepare('
        SELECT
            u.id, u.username, u.full_name, u.avatar_path,
            m.body AS last_message,
            m.created_at AS last_time,
            (SELECT COUNT(*) FROM messages
             WHERE sender_id = u.id AND receiver_id = ? AND read_at IS NULL) AS unread
        FROM users u
        JOIN messages m ON (
            m.id = (
                SELECT id FROM messages
                WHERE (sender_id = u.id AND receiver_id = ?)
                   OR (sender_id = ? AND receiver_id = u.id)
                ORDER BY created_at DESC LIMIT 1
            )
        )
        WHERE u.id != ? AND u.is_banned = 0
        ORDER BY m.created_at DESC
        LIMIT 30
    ');
    $stmt->execute([$user_id, $user_id, $user_id, $user_id]);
    $convos = $stmt->fetchAll();

    // leesbare tijd toevoegen aan elk gesprek
    // zet een tijdestempel om naar x minuten gelden
    foreach ($convos as &$c) {
        $c['time_ago'] = time_ago($c['last_time']);
    }

    json_response(['conversations' => $convos]);
}

// ── Zoek gebruikers (voor nieuw gesprek) ─────────────────────────────
// wordt gebruikt als je een nieuw gesprek wilt starten en een naam intypt
if ($action === 'search_users' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $q = trim($_GET['q'] ?? '');
    if (mb_strlen($q) < 1) json_response(['users' => []]);

    // speciale SQL-tekens in de zoekterm escapen zodat LIKE goed werkt
    // zonder dit zou iemand met '%' in zijn naam alle gebruikers teruggeven
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    $stmt = $db->prepare('
        SELECT id, username, full_name, avatar_path
        FROM users
        WHERE id != ? AND is_banned = 0
          AND (username LIKE ? OR full_name LIKE ?)
        LIMIT 10
    ');
    $stmt->execute([$user_id, $like, $like]);
    json_response(['users' => $stmt->fetchAll()]);
}

// als er een onbekende actie wordt meegegeven stuur een foutmelding terug
json_response(['error' => 'unknown_action'], 400);
