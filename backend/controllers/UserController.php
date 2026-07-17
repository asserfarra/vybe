<?php
// MENNO

// dit bestand is de controller voor alle user acties, het handelt alle requests af die binnenkomen op /pages/profile.php, 
// /pages/settings.php en /pages/messages.php

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Models.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/require_auth.php';

$db          = Database::getConnection();
$userModel   = new User($db);
$followModel = new Follow($db);
$action      = $_GET['action'] ?? $_POST['action'] ?? '';
$user_id     = (int) $_SESSION['user_id'];

// ── unread counts (AJAX GET) ─────────────────────────────────────────
if ($action === 'unread_counts' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $n = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
    $n->execute([$user_id]);
    $m = $db->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND read_at IS NULL');
    $m->execute([$user_id]);
    json_response(['notifications' => (int)$n->fetchColumn(), 'messages' => (int)$m->fetchColumn()]);
}

// ── follow toggle (AJAX POST) ────────────────────────────────────────
if ($action === 'follow' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $target_id = (int) ($_POST['user_id'] ?? 0);

    if (!$target_id || $target_id === $user_id) {
        json_response(['error' => 'invalid'], 400);
    }

    $result = $followModel->toggle($user_id, $target_id);

    // Notificatie
    if (in_array($result, ['followed', 'requested'])) {
        $type = $result === 'requested' ? 'follow_request' : 'follow';
        $db->prepare('
            INSERT IGNORE INTO notifications (user_id, actor_id, type)
            VALUES (?, ?, ?)
        ')->execute([$target_id, $user_id, $type]);
    }

    // Haal bijgewerkte teller op
    $stmt = $db->prepare('SELECT COUNT(*) FROM follows WHERE following_id = ? AND status = "accepted"');
    $stmt->execute([$target_id]);
    $followers = (int) $stmt->fetchColumn();

    json_response(['status' => $result, 'followers' => $followers]);
}

// ── profile update ───────────────────────────────────────────────────
if ($action === 'update_profile' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    // Alleen velden opnemen die écht in POST zitten, zodat een
    // partieel formulier (avatar-only, privacy-only) niets overschrijft.
    $fields = [];
    if (array_key_exists('full_name', $_POST)) {
        $val = trim($_POST['full_name']);
        if ($val !== '') $fields['full_name'] = htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
    }
    if (array_key_exists('bio', $_POST)) {
        $fields['bio'] = htmlspecialchars(trim($_POST['bio']), ENT_QUOTES, 'UTF-8');
    }
    if (array_key_exists('website', $_POST)) {
        $fields['website'] = htmlspecialchars(trim($_POST['website']), ENT_QUOTES, 'UTF-8');
    }
    // is_private alleen bijwerken als het formulier dat expliciet signaleert
    if (array_key_exists('_update_privacy', $_POST)) {
        $fields['is_private'] = isset($_POST['is_private']) ? 1 : 0;
    }

    // Nieuwe gebruikersnaam?
    $new_username = trim($_POST['username'] ?? '');
    if ($new_username && $new_username !== $_SESSION['username']) {
        if (!preg_match('/^[a-zA-Z0-9_.]{3,30}$/', $new_username)) {
            header('Location: /pages/settings.php?section=account&error=username_invalid'); exit;
        }
        if ($userModel->findByUsername($new_username)) {
            header('Location: /pages/settings.php?section=account&error=username_taken'); exit;
        }
        $db->prepare('UPDATE users SET username = ? WHERE id = ?')->execute([$new_username, $user_id]);
        $_SESSION['username'] = $new_username;
    }

    // Avatar upload?
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $filename = upload_image($_FILES['avatar'], 'avatars');
        if ($filename) {
            $fields['avatar_path'] = $filename;
        } else {
            header('Location: /pages/settings.php?section=account&error=avatar_failed'); exit;
        }
    }

    if (!empty($fields['full_name'])) {
        $_SESSION['display_name'] = $fields['full_name'];
    }

    if ($fields) $userModel->update($user_id, $fields);
    header('Location: /pages/profile.php?saved=1'); exit;
}

// ── wachtwoord wijzigen ───────────────────────────────────────────────
if ($action === 'change_password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $current  = $_POST['current_password']  ?? '';
    $new      = $_POST['new_password']      ?? '';
    $confirm  = $_POST['confirm_password']  ?? '';

    $user = $userModel->findById($user_id);
    if (!$user || !password_verify($current, $user['password_hash'])) {
        header('Location: /pages/settings.php?section=security&error=wrong_password'); exit;
    }
    if (strlen($new) < 6) {
        header('Location: /pages/settings.php?section=security&error=password_too_short'); exit;
    }
    if ($new !== $confirm) {
        header('Location: /pages/settings.php?section=security&error=password_mismatch'); exit;
    }

    $userModel->updatePassword($user_id, password_hash($new, PASSWORD_DEFAULT));
    header('Location: /pages/settings.php?section=security&saved=1'); exit;
}

// ── search (AJAX) ─────────────────────────────────────────────────────
if ($action === 'search' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $q = clean($_GET['q'] ?? '');
    $filter = clean($_GET['filter'] ?? 'alles');
    if (strlen($q) < 2) json_response(['users' => [], 'posts' => []]);

    $users = [];
    $posts = [];

    if ($filter === 'alles' || $filter === 'mensen') {
        $users = $userModel->search($q);
        foreach ($users as &$u) {
            $u['is_following'] = $followModel->isFollowing($user_id, $u['id']);
        }
    }

    if ($filter === 'alles' || $filter === 'hashtags' || $filter === 'plaatsen') {
        $sql = 'SELECT p.*, u.username, u.full_name, u.avatar_path 
                FROM posts p 
                JOIN users u ON u.id = p.user_id 
                WHERE u.is_banned = 0 AND u.is_private = 0';
        $params = [];
        if ($filter === 'hashtags') {
            $sql .= ' AND p.caption LIKE ?';
            $params[] = '%#' . $q . '%';
        } elseif ($filter === 'plaatsen') {
            $sql .= ' AND p.location LIKE ?';
            $params[] = '%' . $q . '%';
        } else { // alles
            $sql .= ' AND (p.caption LIKE ? OR p.location LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        $sql .= ' ORDER BY p.created_at DESC LIMIT 20';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $posts = $stmt->fetchAll();
    }

    json_response(['users' => $users, 'posts' => $posts]);
}

// ── get followers / following list (AJAX GET) ─────────────────────────
if (($action === 'get_followers' || $action === 'get_following') && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $profile_id = (int) ($_GET['profile_id'] ?? 0);
    if (!$profile_id) json_response(['users' => []]);

    // Only show follower/following lists for public accounts or if viewer follows / is owner
    $prof = $db->prepare('SELECT is_private FROM users WHERE id = ? LIMIT 1');
    $prof->execute([$profile_id]);
    $prof_row = $prof->fetch();
    if ($prof_row && $prof_row['is_private'] && $profile_id !== $user_id) {
        $chk = $db->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ? AND status = "accepted"');
        $chk->execute([$user_id, $profile_id]);
        if (!$chk->fetch()) json_response(['users' => []]);
    }

    if ($action === 'get_followers') {
        $stmt = $db->prepare('
            SELECT u.id, u.username, u.full_name, u.avatar_path
            FROM follows f JOIN users u ON u.id = f.follower_id
            WHERE f.following_id = ? AND f.status = "accepted" AND u.is_banned = 0
            ORDER BY f.created_at DESC
        ');
    } else {
        $stmt = $db->prepare('
            SELECT u.id, u.username, u.full_name, u.avatar_path
            FROM follows f JOIN users u ON u.id = f.following_id
            WHERE f.follower_id = ? AND f.status = "accepted" AND u.is_banned = 0
            ORDER BY f.created_at DESC
        ');
    }
    $stmt->execute([$profile_id]);
    $users = $stmt->fetchAll();

    // Annotate each user with viewer's follow status
    foreach ($users as &$u) {
        $u['is_self'] = ($u['id'] === $user_id);
        $fchk = $db->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ? AND status = "accepted"');
        $fchk->execute([$user_id, $u['id']]);
        $u['is_following'] = (bool) $fchk->fetch();
    }

    json_response(['users' => $users]);
}

// ── accept follow request ─────────────────────────────────────────────
if ($action === 'accept_follow' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $follow_id = (int) ($_POST['follow_id'] ?? 0);
    if (!$follow_id) json_response(['ok' => false], 400);

    // Verify the follow request is addressed to the current user
    $stmt = $db->prepare('SELECT id, follower_id FROM follows WHERE id = ? AND following_id = ? AND status = "pending" LIMIT 1');
    $stmt->execute([$follow_id, $user_id]);
    $row = $stmt->fetch();
    if (!$row) json_response(['ok' => false], 403);

    $db->prepare('UPDATE follows SET status = "accepted" WHERE id = ?')->execute([$follow_id]);

    // Notify the requester that their request was accepted
    $db->prepare('INSERT IGNORE INTO notifications (user_id, actor_id, type) VALUES (?, ?, "follow")')
       ->execute([$row['follower_id'], $user_id]);

    json_response(['ok' => true]);
}

// ── account verwijderen ───────────────────────────────────────────────
if ($action === 'delete_account' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $password = $_POST['password'] ?? '';
    $user     = $userModel->findById($user_id);

    if ($user && password_verify($password, $user['password_hash'])) {
        $db->prepare('DELETE FROM users WHERE id = ?')->execute([$user_id]);
        session_destroy();
        header('Location: /?account_deleted=1'); exit;
    }
    header('Location: /pages/settings.php?section=account&error=wrong_password'); exit;
}

header('Location: /pages/profile.php'); exit;
