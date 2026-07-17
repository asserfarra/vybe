<?php
// JACK

// dit bestand verwerkt alle acties rondom posts: plaatsen, liken, reageren en verwijderen

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Models.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/require_auth.php'; // alle acties vereisen login

$db          = Database::getConnection();
$postModel   = new Post($db);
$likeModel   = new Like($db);
$commentModel= new Comment($db);
$action      = $_GET['action'] ?? $_POST['action'] ?? ''; // welke actie wordt er uitgevoerd
$user_id     = (int) $_SESSION['user_id']; // id van de ingelogde gebruiker

// ── create ──────────────────────────────────────────────────────────
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $caption          = clean($_POST['caption']          ?? '');
    $location         = clean($_POST['location']         ?? '');
    $comments_disabled= isset($_POST['comments_disabled']);
    $likes_hidden     = isset($_POST['likes_hidden']);
    $post_as_story    = isset($_POST['post_as_story']);

    if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        header('Location: /pages/upload.php?error=no_image'); exit;
    }

    if ($post_as_story) {
        $filename = upload_image($_FILES['image'], 'stories');
        if (!$filename) {
            header('Location: /pages/upload.php?error=upload_failed'); exit;
        }

        // Voeg story toe (verloopt over 24 uur)
        $stmt = $db->prepare('INSERT INTO stories (user_id, media_path, caption, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))');
        $stmt->execute([$user_id, $filename, $caption]);

        header("Location: /pages/feed.php?new_story=1"); exit;
    } else {
        $filename = upload_image($_FILES['image'], 'posts');
        if (!$filename) {
            header('Location: /pages/upload.php?error=upload_failed'); exit;
        }

        $post_id = $postModel->create($user_id, $filename, $caption, $location, $comments_disabled, $likes_hidden);

        // Maak notificatie voor vermeldingen (@username) in caption
        preg_match_all('/@([a-zA-Z0-9_.]+)/', $caption, $matches);
        if (!empty($matches[1])) {
            $notifStmt = $db->prepare('
                INSERT IGNORE INTO notifications (user_id, actor_id, type, ref_post_id)
                SELECT id, ?, "mention", ? FROM users WHERE username = ? AND id != ?
            ');
            foreach ($matches[1] as $mentioned) {
                $notifStmt->execute([$user_id, $post_id, $mentioned, $user_id]);
            }
        }

        header("Location: /pages/feed.php?new=$post_id"); exit;
    }
}

// ── like (AJAX) ─────────────────────────────────────────────────────
if ($action === 'like' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $post_id = (int) ($_POST['post_id'] ?? 0);
    if (!$post_id) json_response(['error' => 'invalid'], 400);

    $liked = $likeModel->toggle($user_id, $post_id);
    $count = $likeModel->countForPost($post_id);

    // Notificatie voor de post-eigenaar (niet voor jezelf)
    if ($liked) {
        $db->prepare('
            INSERT IGNORE INTO notifications (user_id, actor_id, type, ref_post_id)
            SELECT user_id, ?, "like", ? FROM posts WHERE id = ? AND user_id != ?
        ')->execute([$user_id, $post_id, $post_id, $user_id]);
    }

    json_response(['liked' => $liked, 'count' => $count]);
}

// ── comment (AJAX) ──────────────────────────────────────────────────
if ($action === 'comment' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $post_id = (int)   ($_POST['post_id'] ?? 0);
    $body    = clean($_POST['body']    ?? '');

    if (!$post_id || !$body) json_response(['error' => 'invalid'], 400);
    if (mb_strlen($body) > 500) json_response(['error' => 'too_long'], 400);

    $id = $commentModel->create($post_id, $user_id, $body);

    // Notificatie voor post-eigenaar
    $db->prepare('
        INSERT IGNORE INTO notifications (user_id, actor_id, type, ref_post_id)
        SELECT user_id, ?, "comment", ? FROM posts WHERE id = ? AND user_id != ?
    ')->execute([$user_id, $post_id, $post_id, $user_id]);

    $user = $db->prepare('SELECT username, full_name, avatar_path FROM users WHERE id = ?');
    $user->execute([$user_id]);
    $u = $user->fetch();

    json_response([
        'id'          => $id,
        'body'        => $body,
        'username'    => $u['username'],
        'full_name'   => $u['full_name'],
        'avatar_path' => $u['avatar_path'],
        'time_ago'    => 'nu',
    ]);
}

// ── delete ──────────────────────────────────────────────────────────
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $post_id = (int) ($_POST['post_id'] ?? 0);
    $postModel->delete($post_id, $user_id);
    header('Location: /pages/profile.php'); exit;
}

// ── comments ophalen (AJAX) ─────────────────────────────────────────
if ($action === 'get_comments' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $post_id  = (int) ($_GET['post_id'] ?? 0);
    $comments = $commentModel->getForPost($post_id);
    foreach ($comments as &$c) {
        $c['time_ago'] = time_ago($c['created_at']);
    }
    json_response(['comments' => $comments]);
}

// ── get_post (AJAX GET) — single post data ──────────────────────────
if ($action === 'get_post' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $post_id = (int) ($_GET['post_id'] ?? 0);
    if (!$post_id) json_response(['error' => 'invalid'], 400);
    $post = $postModel->findById($post_id, $user_id);
    if (!$post) json_response(['error' => 'not_found'], 404);
    $post['likes_count']    = (int)  $post['likes_count'];
    $post['comments_count'] = (int)  $post['comments_count'];
    $post['viewer_liked']   = (bool) $post['viewer_liked'];
    $post['time_ago']       = time_ago($post['created_at']);
    json_response(['post' => $post]);
}

header('Location: /pages/feed.php'); exit;
