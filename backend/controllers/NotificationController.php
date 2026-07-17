<?php
// ELIKA

// dit bestand verwerkt alles rondom notificaties: ophalen, lezen en tellen

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/require_auth.php'; // je moet ingelogd zijn

$db      = Database::getConnection();
$action  = $_GET['action'] ?? $_POST['action'] ?? '';
$user_id = (int) $_SESSION['user_id'];

// ── Alle notificaties ophalen ──────────────────────────────────────────
// haalt de laatste 50 notificaties op voor de ingelogde gebruiker
// LEFT JOIN op posts zodat we ook de post-afbeelding kunnen tonen bij likes/reacties
if ($action === 'get' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $db->prepare('
        SELECT n.*,
               u.username AS actor_username, u.full_name AS actor_name, u.avatar_path AS actor_avatar,
               p.image_path AS post_image
        FROM notifications n
        JOIN users u ON u.id = n.actor_id
        LEFT JOIN posts p ON p.id = n.ref_post_id
        WHERE n.user_id = ?
        ORDER BY n.created_at DESC
        LIMIT 50
    ');
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll();

    // leesbare tijd toevoegen en bijhouden of de notificatie al gelezen is
    foreach ($notifications as &$n) {
        $n['time_ago'] = time_ago($n['created_at']);
        $n['unread']   = $n['read_at'] === null; // read_at is NULL als nog niet gelezen
    }

    json_response(['notifications' => $notifications]);
}

// ── Alles als gelezen markeren ────────────────────────────────────────
// wordt aangeroepen als de gebruiker de notificatiepagina opent
if ($action === 'read_all' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    // zet de huidige tijd als read_at voor alle ongelezen notificaties
    $db->prepare('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL')
       ->execute([$user_id]);
    json_response(['ok' => true]);
}

// ── Ongelezen teller (voor badge in nav) ──────────────────────────────
// geeft het aantal ongelezen notificaties terug, wordt gebruikt voor het rode bolletje in de navigatie
if ($action === 'count' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
    $stmt->execute([$user_id]);
    json_response(['count' => (int) $stmt->fetchColumn()]);
}

json_response(['error' => 'unknown_action'], 400);
