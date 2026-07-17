<?php
// ELIKA

// dit is de notificatiepagina die alle meldingen toont van likes, reacties, volgers en vermeldingen

require_once __DIR__ . '/../../backend/middleware/require_auth.php';
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/utils/helpers.php';

$db      = Database::getConnection();
$user_id = (int) $_SESSION['user_id'];

// eigen gegevens ophalen voor de navigatie
$me = $db->prepare('SELECT id, username, full_name, avatar_path FROM users WHERE id = ?');
$me->execute([$user_id]);
$current_user = $me->fetch();

// haal de laatste 50 notificaties op met de actor gegevens en de bijbehorende post foto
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

// controleer welke mensen die je een volgverzoek stuurden je al terugvolgt
// zodat de volgen knop de juiste staat toont
$follow_actor_ids = array_column(
    array_filter($notifications, fn($n) => in_array($n['type'], ['follow', 'follow_request'])),
    'actor_id'
);
$already_following = [];
if (!empty($follow_actor_ids)) {
    // dynamische placeholder lijst voor de IN query
    $ph = implode(',', array_fill(0, count($follow_actor_ids), '?'));
    $fstmt = $db->prepare("SELECT following_id FROM follows WHERE follower_id = ? AND following_id IN ($ph) AND status='accepted'");
    $fstmt->execute(array_merge([$user_id], $follow_actor_ids));
    $already_following = array_column($fstmt->fetchAll(), 'following_id');
}

// alle notificaties als gelezen markeren zodra de pagina geladen wordt
$db->prepare('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL')
   ->execute([$user_id]);

// kleurcode per type notificatie voor het icoontje
$type_colors = ['like'=>'#ef4444','follow'=>'#0095f6','comment'=>'#a855f7','mention'=>'#f59e0b','follow_request'=>'#0095f6'];
$type_svgs   = [
    'like'           => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
    'follow'         => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/>',
    'follow_request' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/>',
    'comment'        => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'mention'        => '<circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"/>',
];
$type_texts = ['like'=>'vond je foto leuk.','follow'=>'volgt jou nu.','follow_request'=>'wil je volgen.','comment'=>'reageerde op je foto.','mention'=>'heeft je vermeld.'];

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Notificaties — Vybe</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="stylesheet" href="/assets/css/app.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/notifications.css?v=1">
</head>
<body>
<div class="app-layout">
    <?php $active_nav = 'notifications'; include __DIR__ . '/nav.php'; ?>

    <main class="notif-main">
        <div class="notif-header">
            <h1>Notificaties</h1>
            <?php if (!empty($notifications)): ?>
            <button class="mark-all" id="markAllBtn" data-csrf="<?= $csrf ?>">Alles als gelezen</button>
            <?php endif; ?>
        </div>

        <?php if (empty($notifications)): ?>
        <!-- lege staat als er geen notificaties zijn -->
        <div class="empty">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 1rem;display:block;opacity:.4;"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <p style="font-weight:600;color:var(--text-secondary);">Geen notificaties</p>
        </div>
        <?php endif; ?>

        <?php
        $shown_header = false;
        $threshold = time() - 86400; // 86400 seconden = 24 uur
        foreach ($notifications as $i => $n):
            $is_new = $n['read_at'] === null || strtotime($n['created_at']) > $threshold;
            // na de nieuwe notificaties komt de sectie "eerder" voor oudere meldingen
            if (!$shown_header && !$is_new) { echo '<div class="section-label">Eerder</div>'; $shown_header = true; }
            $color = $type_colors[$n['type']] ?? '#737373';
            $svg   = $type_svgs[$n['type']]   ?? '';
            $text  = $type_texts[$n['type']]  ?? '';
            // zet de actor gegevens in een array zodat avatar_html er mee kan werken
            $actor = ['username' => $n['actor_username'], 'full_name' => $n['actor_name'], 'avatar_path' => $n['actor_avatar']];
        ?>
        <!-- ongelezen notificaties krijgen een lichte achtergrond via de unread klasse -->
        <div class="notif-item <?= $n['read_at'] === null ? 'unread' : '' ?>">
            <div class="av-wrap">
                <?= avatar_html($actor, '44px') ?>
                <!-- klein icoontje rechtsboven de avatar dat het type melding aangeeft -->
                <div class="type-badge" style="background:<?= $color ?>;">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="white" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $svg ?></svg>
                </div>
            </div>
            <div class="notif-body">
                <div class="notif-text">
                    <a href="/pages/profile?user=<?= urlencode($n['actor_username']) ?>"><?= htmlspecialchars($n['actor_name']) ?></a>
                    <?= $text ?>
                </div>
                <div class="notif-time"><?= time_ago($n['created_at']) ?></div>
            </div>
            <?php if ($n['post_image']): ?>
            <!-- als de notificatie bij een post hoort toon dan een kleine foto aan de rechterkant -->
            <div class="post-thumb">
                <img src="/assets/images/uploads/posts/<?= htmlspecialchars($n['post_image']) ?>" alt="">
            </div>
            <?php elseif ($n['type'] === 'follow' || $n['type'] === 'follow_request'): ?>
            <?php $already_f = in_array($n['actor_id'], $already_following); ?>
            <!-- volgen knop zodat je iemand terug kunt volgen vanuit de notificatiepagina -->
            <button class="follow-btn <?= $already_f ? 'following' : 'follow' ?>" onclick="doFollow(this,<?= (int)$n['actor_id'] ?>)" data-csrf="<?= $csrf ?>">
                <?= $already_f ? 'Gevolgd' : 'Volgen' ?>
            </button>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </main>
</div>

<?php include __DIR__ . '/cookie-banner.php'; ?>

<script src="/assets/js/notifications.js?v=1"></script>
</body>
</html>
