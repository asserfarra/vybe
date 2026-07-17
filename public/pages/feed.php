<?php
// JACK

// dit is de feedpagina die de posts, stories en suggesties toont voor de ingelogde gebruiker

require_once __DIR__ . '/../../backend/middleware/require_auth.php';
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/models/Models.php';
require_once __DIR__ . '/../../backend/utils/helpers.php';

$db        = Database::getConnection();
$postModel = new Post($db);
$user_id   = (int) $_SESSION['user_id'];

// gegevens van de ingelogde gebruiker ophalen voor de profielfoto en naam
$me = $db->prepare('SELECT id, username, full_name, avatar_path FROM users WHERE id = ?');
$me->execute([$user_id]);
$current_user = $me->fetch();
$current_user['display_name'] = $current_user['full_name'];

// de feed haalt de laatste 20 posts op van jezelf en mensen die je volgt
$posts = $postModel->getFeed($user_id, 20, 0);

// Stories (gebruikers die ik volg met actieve stories)
$storyStmt = $db->prepare('
    SELECT u.id, u.username, u.full_name, u.avatar_path,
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
    LIMIT 12
');
$storyStmt->execute([$user_id, $user_id, $user_id]);
$story_users = $storyStmt->fetchAll();

// Suggesties rechter sidebar — vrienden van vrienden
$suggestStmt = $db->prepare('
    SELECT u.id, u.username, u.full_name, u.avatar_path,
           COUNT(*) AS mutual_count
    FROM follows f1
    JOIN follows f2 ON f2.follower_id = f1.following_id AND f2.status = "accepted"
    JOIN users u   ON u.id = f2.following_id
    WHERE f1.follower_id = ?
      AND f1.status = "accepted"
      AND u.id != ?
      AND u.is_banned = 0
      AND u.id NOT IN (SELECT following_id FROM follows WHERE follower_id = ?)
    GROUP BY u.id, u.username, u.full_name, u.avatar_path
    ORDER BY mutual_count DESC
    LIMIT 5
');
$suggestStmt->execute([$user_id, $user_id, $user_id]);
$suggestions = $suggestStmt->fetchAll();

// Fallback: populairste gebruikers als er geen vrienden-van-vrienden zijn
if (empty($suggestions)) {
    $suggestStmt = $db->prepare('
        SELECT u.id, u.username, u.full_name, u.avatar_path, 0 AS mutual_count
        FROM users u
        WHERE u.id != ?
          AND u.is_banned = 0
          AND u.id NOT IN (SELECT following_id FROM follows WHERE follower_id = ?)
        ORDER BY (SELECT COUNT(*) FROM follows WHERE following_id = u.id AND status = "accepted") DESC
        LIMIT 5
    ');
    $suggestStmt->execute([$user_id, $user_id]);
    $suggestions = $suggestStmt->fetchAll();
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Vybe — Feed</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="stylesheet" href="/assets/css/app.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/feed.css?v=1">
</head>
<body data-csrf="<?= htmlspecialchars($csrf) ?>">
<div class="app-layout">
    <?php $active_nav = 'feed'; include __DIR__ . '/nav.php'; ?>

    <div class="feed-layout">
        <main class="main-feed">

            <!-- stories bovenaan de feed, gesorteerd zodat ongeziene stories eerst staan -->
            <div class="stories-bar">
                <a href="/pages/upload?type=story" class="story-item">
                    <div class="story-ring add-story"><div class="story-avatar">+</div></div>
                    <span class="story-username">Jij</span>
                </a>
                <?php foreach ($story_users as $su): ?>
                <!-- story ring krijgt de klasse seen als je alle stories van deze persoon al gezien hebt -->
                <a href="/pages/story?user=<?= urlencode($su['username']) ?>" class="story-item">
                    <div class="story-ring <?= ($su['seen_count'] > 0 && $su['seen_count'] >= $su['story_count']) ? 'seen' : '' ?>">
                        <div class="story-avatar">
                            <?php if ($su['avatar_path']): ?>
                                <img src="/assets/images/uploads/avatars/<?= htmlspecialchars($su['avatar_path']) ?>" alt="">
                            <?php else: ?>
                                <?= strtoupper(substr($su['username'], 0, 1)) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="story-username"><?= htmlspecialchars($su['username']) ?></span>
                </a>
                <?php endforeach; ?>
                <?php if (empty($story_users)): ?>
                <p style="color:var(--text-tertiary);font-size:0.875rem;align-self:center;">Volg mensen om stories te zien</p>
                <?php endif; ?>
            </div>

            <!-- de post artikelen worden hier één voor één gerenderd met een kleine animatie vertraging -->
            <?php if (empty($posts)): ?>
            <div style="text-align:center;padding:3rem 1rem;color:var(--text-tertiary);">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 1rem;display:block;opacity:0.4;"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                <p style="font-weight:600;color:var(--text-secondary);margin-bottom:.25rem;">Nog geen posts</p>
                <p>Volg mensen of <a href="/pages/upload" style="color:var(--accent-primary);">plaats je eerste post</a>.</p>
            </div>
            <?php endif; ?>

            <?php foreach ($posts as $i => $post): ?>
            <article class="post-card" id="post-<?= $post['id'] ?>" style="animation-delay:<?= $i * 0.06 ?>s;">
                <div class="post-header">
                    <a href="/pages/profile?user=<?= urlencode($post['username']) ?>" class="post-header-link">
                        <?= avatar_html($post, '40px') ?>
                        <div class="post-user-info">
                            <div class="username"><?= htmlspecialchars($post['username']) ?></div>
                            <div class="time"><?= time_ago($post['created_at']) ?></div>
                        </div>
                    </a>
                    <div class="post-menu-wrap">
                        <div class="post-more" onclick="togglePostMenu(event,<?= $post['id'] ?>)" title="Meer opties">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
                        </div>
                        <div class="post-dropdown" id="post-menu-<?= $post['id'] ?>">
                            <?php if ($post['user_id'] === $user_id): ?>
                            <div class="post-dropdown-item danger" onclick="closeAllMenus();deletePost(<?= $post['id'] ?>)">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                                Verwijderen
                            </div>
                            <?php else: ?>
                            <div class="post-dropdown-item" onclick="closeAllMenus();openReport('post',<?= $post['id'] ?>)">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17" stroke-linecap="round"/></svg>
                                Melden
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="post-image">
                    <img src="/assets/images/uploads/posts/<?= htmlspecialchars($post['image_path']) ?>"
                         alt="<?= htmlspecialchars($post['caption'] ?? '') ?>"
                         loading="lazy">
                </div>

                <!-- like knoop, commentaar en deelknop -->
                <div class="post-actions">
                    <button class="action-btn <?= $post['viewer_liked'] ? 'liked' : '' ?>"
                            onclick="toggleLike(this, <?= $post['id'] ?>)">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                        <span class="like-count"><?= (int)$post['likes_count'] ?></span>
                    </button>
                    <button class="action-btn" onclick="toggleComments(<?= $post['id'] ?>)">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        <span id="comment-count-<?= $post['id'] ?>"><?= (int)$post['comments_count'] ?></span>
                    </button>
                    <button class="action-btn spacer" title="Delen" onclick="sharePost(<?= $post['id'] ?>)">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    </button>
                </div>

                <?php if (!empty($post['caption'])): ?>
                <div class="post-body">
                    <p class="post-caption">
                        <a href="/pages/profile?user=<?= urlencode($post['username']) ?>" style="font-weight:600;text-decoration:none;color:inherit;"><?= htmlspecialchars($post['username']) ?></a>
                        <?= format_caption($post['caption']) ?>
                    </p>
                    <?php if ($post['comments_count'] > 0): ?>
                    <p class="comments-hint" id="comments-hint-<?= $post['id'] ?>" onclick="toggleComments(<?= $post['id'] ?>)">Bekijk alle <span class="hint-count"><?= (int)$post['comments_count'] ?></span> reacties</p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- uitklapbare reacties worden hier geladen via javascript zodra je op de reacties klikt -->
                <div class="comments-list" id="comments-<?= $post['id'] ?>"></div>

                <?php if (!$post['comments_disabled']): ?>
                <!-- reactiebalk onderaan de post, alleen zichtbaar als reacties niet uitgeschakeld zijn -->
                <div class="comment-bar">
                    <?= avatar_html($current_user, '28px') ?>
                    <input type="text" placeholder="Reageer..." id="comment-input-<?= $post['id'] ?>"
                           onkeydown="if(event.key==='Enter')submitComment(<?= $post['id'] ?>)">
                    <span class="comment-submit" onclick="submitComment(<?= $post['id'] ?>)">Plaatsen</span>
                </div>
                <?php endif; ?>
            </article>
            <?php endforeach; ?>

        </main>

        <!-- rechter sidebar met eigen account en suggesties voor wie te volgen -->
        <aside class="sidebar-right">
            <div class="own-account">
                <a href="/pages/profile" style="display:flex;align-items:center;gap:.75rem;text-decoration:none;color:inherit;flex:1;">
                    <?= avatar_html($current_user, '48px') ?>
                    <div class="own-info">
                        <div class="name"><?= htmlspecialchars($current_user['full_name']) ?></div>
                        <div class="handle">@<?= htmlspecialchars($current_user['username']) ?></div>
                    </div>
                </a>
                <a href="/pages/profile" style="font-size:.8125rem;font-weight:700;color:var(--accent-primary);">Profiel</a>
            </div>

            <div class="section-title">Misschien ken je</div>
            <?php foreach ($suggestions as $s): ?>
            <div class="suggest-row" id="suggest-<?= $s['id'] ?>">
                <a href="/pages/profile?user=<?= urlencode($s['username']) ?>" style="display:flex;align-items:center;gap:.75rem;flex:1;text-decoration:none;color:inherit;">
                    <?= avatar_html($s, '36px') ?>
                    <div class="info">
                        <div class="name"><?= htmlspecialchars($s['full_name']) ?></div>
                        <div class="sub">
                            <?php if ((int)$s['mutual_count'] > 0): ?>
                                <?= (int)$s['mutual_count'] ?> gemeenschappelijke <?= (int)$s['mutual_count'] === 1 ? 'volgend' : 'volgenden' ?>
                            <?php else: ?>
                                @<?= htmlspecialchars($s['username']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
                <span class="follow-btn-s" onclick="sidebarFollow(this,<?= $s['id'] ?>)">Volgen</span>
            </div>
            <?php endforeach; ?>

            <p style="margin-top:2rem;font-size:0.75rem;color:var(--text-tertiary);line-height:1.8;">
                <a href="/pages/legal?page=privacy" style="color:inherit;">Privacy</a> ·
                <a href="/pages/legal?page=terms"   style="color:inherit;">Voorwaarden</a> ·
                <a href="/pages/legal?page=cookies" style="color:inherit;">Cookies</a><br>
                © 2026 Vybe
            </p>
        </aside>
    </div>
</div>

<?php include __DIR__ . '/cookie-banner.php'; ?>

<div class="toast" id="toast"></div>

<!-- popup om een post of account te melden -->
<div class="rp-overlay" id="rpOverlay">
    <div class="rp-modal">
        <h3>Melding maken</h3>
        <p>Waarom wil je dit melden?</p>
        <div class="rp-reasons" id="rpReasons">
            <div class="rp-reason" onclick="selectReason(this,'Spam')">Spam of misleiding</div>
            <div class="rp-reason" onclick="selectReason(this,'Ongepaste inhoud')">Ongepaste inhoud</div>
            <div class="rp-reason" onclick="selectReason(this,'Pesterij of intimidatie')">Pesterij of intimidatie</div>
            <div class="rp-reason" onclick="selectReason(this,'Geweld of gevaarlijke inhoud')">Geweld of gevaarlijke inhoud</div>
            <div class="rp-reason" onclick="selectReason(this,'Iets anders')">Iets anders</div>
        </div>
        <div class="rp-actions">
            <button class="rp-cancel" onclick="closeReport()">Annuleren</button>
            <button class="rp-submit" id="rpSubmit" disabled onclick="submitReport()">Versturen</button>
        </div>
    </div>
</div>

<script src="/assets/js/feed.js?v=1"></script>
</body>
</html>
