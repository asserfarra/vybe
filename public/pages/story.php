<?php
// MENNO

// dit is de storiesviewer pagina, hier worden de stories van vrienden afgespeeld
// stories verdwijnen automatisch na 24 uur want ze zijn tijdelijk

require_once __DIR__ . '/../../backend/middleware/require_auth.php';
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/utils/helpers.php';

$db = Database::getConnection();
$user_id = (int) $_SESSION['user_id'];

// ajax endpoint om bij te houden dat je een story bekeken hebt
// INSERT IGNORE zodat meerdere views niet dubbel tellen
if (isset($_GET['action']) && $_GET['action'] === 'view') {
    $story_id = (int)($_GET['story_id'] ?? 0);
    if ($story_id > 0) {
        $db->prepare('INSERT IGNORE INTO story_views (story_id, user_id) VALUES (?, ?)')
           ->execute([$story_id, $user_id]);
    }
    json_response(['status' => 'success']);
}

// haal alle gebruikers op met actieve stories die jij mag zien (vrienden en jezelf)
// gesorteerd zodat ongeziene stories altijd bovenaan staan
$storyStmt = $db->prepare('
    SELECT DISTINCT u.id, u.username, u.full_name, u.avatar_path,
           (SELECT COUNT(*) FROM story_views sv
            JOIN stories s2 ON s2.id = sv.story_id
            WHERE s2.user_id = u.id AND sv.user_id = ? AND s2.expires_at > NOW()) AS seen_count,
           (SELECT COUNT(*) FROM stories WHERE user_id = u.id AND expires_at > NOW()) AS story_count
    FROM stories s
    JOIN users u ON u.id = s.user_id
    WHERE s.expires_at > NOW()
      AND (u.id = ? OR u.id IN (
          SELECT following_id FROM follows WHERE follower_id = ? AND status = "accepted"
      ))
      AND u.is_banned = 0
    ORDER BY seen_count ASC
');
$storyStmt->execute([$user_id, $user_id, $user_id]);
$story_users = $storyStmt->fetchAll();

// als er geen stories zijn ga je terug naar de feed
if (empty($story_users)) {
    header('Location: /pages/feed');
    exit;
}

// welke gebruiker staat er in de url als te bekijken
$story_user_id = $_GET['user'] ?? '';
$active_user = null;

if ($story_user_id) {
    foreach ($story_users as $u) {
        if ($u['username'] === $story_user_id) {
            $active_user = $u;
            break;
        }
    }
}

if (!$active_user) {
    $active_user = $story_users[0];
    $story_user_id = $active_user['username'];
}

// Haal de stories van deze actieve gebruiker op
$story_query = $db->prepare('
    SELECT id, media_path, caption, created_at
    FROM stories
    WHERE user_id = ? AND expires_at > NOW()
    ORDER BY created_at ASC
');
$story_query->execute([$active_user['id']]);
$stories_data = $story_query->fetchAll();

$stories = [];
foreach ($stories_data as $s) {
    $stories[] = [
        'id' => (int)$s['id'],
        'bg' => 'url(/assets/images/uploads/stories/' . htmlspecialchars($s['media_path']) . ')',
        'time' => time_ago($s['created_at']),
        'text' => $s['caption']
    ];
}

$story_count = count($stories);

// Vorige / Volgende gebruiker bepalen
$prev = null;
$next = null;
$total_users = count($story_users);
for ($i = 0; $i < $total_users; $i++) {
    if ($story_users[$i]['id'] === $active_user['id']) {
        if ($i > 0) $prev = $story_users[$i - 1]['username'];
        if ($i < $total_users - 1) $next = $story_users[$i + 1]['username'];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Story — <?= htmlspecialchars($story_user_id) ?> — Vybe</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/story.css?v=1">
</head>
<body data-csrf="<?= htmlspecialchars(csrf_token()) ?>" data-next-user-url="<?= $next ? '?user=' . urlencode($next) : '' ?>" data-story-uid="<?= (int) $active_user['id'] ?>" data-story-bgs='<?= htmlspecialchars(json_encode(array_slice($stories, 0, $story_count)), ENT_QUOTES, 'UTF-8') ?>'>

<!-- Close -->
<a href="/pages/feed" class="close-btn">✕</a>

<!-- Queue sidebar -->
<div class="story-queue">
    <?php foreach ($story_users as $u): 
        $has_unseen = (int)$u['seen_count'] < (int)$u['story_count'];
        $ring_style = $has_unseen ? 'background:var(--gradient-1);' : 'background:var(--border-primary);';
    ?>
    <a href="/pages/story?user=<?= urlencode($u['username']) ?>" class="queue-item <?= $u['username'] === $story_user_id ? 'active' : '' ?>"
       style="<?= $ring_style ?> padding: 2px; border-radius: 50%; display: block;">
        <div class="queue-avatar">
            <?= avatar_html($u, '44px') ?>
        </div>
    </a>
    <?php endforeach; ?>
</div>

<!-- Prev / Next user -->
<?php if ($prev): ?>
<a href="/pages/story?user=<?= urlencode($prev) ?>" class="nav-prev">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
</a>
<?php endif; ?>
<?php if ($next): ?>
<a href="/pages/story?user=<?= urlencode($next) ?>" class="nav-next">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg>
</a>
<?php endif; ?>

<!-- Main viewer -->
<div class="story-viewer" id="viewer">

    <!-- Progress bars -->
    <div class="progress-bars" id="progressBars">
        <?php for ($i = 0; $i < $story_count; $i++): ?>
        <div class="progress-bar <?= $i === 0 ? 'active' : '' ?>" id="bar-<?= $i ?>">
            <div class="progress-fill"></div>
        </div>
        <?php endfor; ?>
    </div>

    <!-- Header -->
    <div class="story-header">
        <div class="story-avatar">
            <?= avatar_html($active_user, '40px') ?>
        </div>
        <div class="story-meta">
            <div class="story-username">@<?= htmlspecialchars($story_user_id) ?></div>
            <div class="story-time" id="storyTime"><?= htmlspecialchars($stories[0]['time']) ?> geleden</div>
        </div>
        <div class="story-menu-btn">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="white"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
        </div>
    </div>

    <!-- Background -->
    <div class="story-bg" id="storyBg" style="background:<?= $stories[0]['bg'] ?> no-repeat center center / cover;"></div>

    <!-- Text overlay -->
    <div class="story-text-overlay" id="storyText">
        <?php if ($stories[0]['text']): ?>
        <div class="text"><?= htmlspecialchars($stories[0]['text']) ?></div>
        <?php endif; ?>
    </div>

    <!-- Tap zones -->
    <div class="tap-left" id="tapLeft"></div>
    <div class="tap-right" id="tapRight"></div>

    <!-- Pause indicator -->
    <div class="pause-indicator" id="pauseIndicator">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="rgba(255,255,255,0.8)"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
    </div>

    <!-- Footer -->
    <div class="story-footer">
        <input class="reply-input" id="replyInput" type="text" placeholder="Reageer op @<?= htmlspecialchars($story_user_id) ?>..." autocomplete="off">
        <div class="story-action-btn" id="sendReplyBtn" title="Versturen" style="display:none;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
        </div>
        <div class="story-action-btn" id="likeBtn" title="Like">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        </div>
    </div>

    <!-- Toast -->
    <div id="storyToast" style="position:fixed;bottom:6rem;left:50%;transform:translateX(-50%) translateY(20px);background:rgba(0,0,0,0.85);color:#fff;padding:.625rem 1.25rem;border-radius:9999px;font-size:.875rem;font-weight:600;z-index:200;opacity:0;transition:opacity .3s,transform .3s;pointer-events:none;backdrop-filter:blur(8px);"></div>
</div>

<script src="/assets/js/story.js?v=1"></script>
</body>
</html>
