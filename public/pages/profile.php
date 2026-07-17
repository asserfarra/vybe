<?php
// MENNO

// dit is de profielpagina, die toont het profiel van de opgegeven gebruiker of van jezelf

require_once __DIR__ . '/../../backend/middleware/require_auth.php';
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/models/User.php';
require_once __DIR__ . '/../../backend/models/Models.php';
require_once __DIR__ . '/../../backend/utils/helpers.php';

$db          = Database::getConnection();
$userModel   = new User($db);
$postModel   = new Post($db);
$followModel = new Follow($db);

$viewer_id = (int) $_SESSION['user_id'];

// als er een gebruikersnaam in de url staat, laad dat profiel, anders je eigen profiel
$username_param = $_GET['user'] ?? '';
if ($username_param) {
    $profile_user = $userModel->findByUsername($username_param);
    if (!$profile_user) { header('Location: /pages/feed'); exit; }
    $profile_id = (int) $profile_user['id'];
} else {
    $profile_id = $viewer_id;
}

$profile         = $userModel->getProfile($profile_id, $viewer_id);
if (!$profile)   { header('Location: /pages/feed'); exit; }

$is_own          = $profile_id === $viewer_id;
$viewer_follows  = (bool) $profile['viewer_follows'];

// Check pending follow request: viewer → profile
$pf_stmt = $db->prepare('SELECT status FROM follows WHERE follower_id = ? AND following_id = ? LIMIT 1');
$pf_stmt->execute([$viewer_id, $profile_id]);
$pf_row = $pf_stmt->fetch();
$follow_pending  = $pf_row && $pf_row['status'] === 'pending';

// Check if profile user sent viewer a follow request (viewer can accept from here)
$incoming_stmt = $db->prepare('SELECT id FROM follows WHERE follower_id = ? AND following_id = ? AND status = "pending" LIMIT 1');
$incoming_stmt->execute([$profile_id, $viewer_id]);
$incoming_request = $incoming_stmt->fetch();

$is_private      = (bool) $profile['is_private'];
$can_see_posts   = $is_own || $viewer_follows || !$is_private;
$grid_posts      = $can_see_posts ? $postModel->getByUser($profile_id, $viewer_id, 30) : [];

// Gelikte posts (alleen voor eigen profiel)
$liked_posts = [];
if ($is_own) {
    $lk = $db->prepare('
        SELECT p.id, p.image_path,
               (SELECT COUNT(*) FROM likes    WHERE post_id = p.id) AS likes_count,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comments_count
        FROM likes l
        JOIN posts p ON p.id = l.post_id
        JOIN users u ON u.id = p.user_id AND u.is_banned = 0
        WHERE l.user_id = ?
        ORDER BY l.created_at DESC
        LIMIT 30
    ');
    $lk->execute([$viewer_id]);
    $liked_posts = $lk->fetchAll();
}

// Eigen gebruiker voor sidebar
$me = $db->prepare('SELECT id, username, full_name, avatar_path FROM users WHERE id = ?');
$me->execute([$viewer_id]);
$current_user = $me->fetch();
$current_user['display_name'] = $current_user['full_name'];

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>@<?= htmlspecialchars($profile['username']) ?> — Vybe</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="stylesheet" href="/assets/css/app.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/profile.css?v=1">
</head>
<body data-csrf="<?= htmlspecialchars($csrf) ?>" data-profile-id="<?= (int)$profile_id ?>">
<div class="app-layout">
    <?php $active_nav = 'profile'; include __DIR__ . '/nav.php'; ?>

    <main class="profile-main">
        <!-- Profile header -->
        <div class="profile-header">
            <div class="avatar-ring">
                <div class="avatar-inner" style="<?= empty($profile['avatar_path']) ? 'background:linear-gradient(135deg,#6366f1,#ec4899)' : '' ?>">
                    <?php if ($profile['avatar_path']): ?>
                        <img src="/assets/images/uploads/avatars/<?= htmlspecialchars($profile['avatar_path']) ?>" alt="">
                    <?php else: ?>
                        <?= strtoupper(substr($profile['username'], 0, 1)) ?>
                    <?php endif; ?>
                </div>
                <?php if ($is_own): ?>
                <div class="edit-avatar-btn" onclick="document.getElementById('avatarInput').click()" title="Foto wijzigen">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                </div>
                <?php endif; ?>
            </div>

            <div class="profile-info">
                <div class="profile-top">
                    <h1 class="profile-username">@<?= htmlspecialchars($profile['username']) ?></h1>
                    <div class="profile-actions">
                        <?php if ($is_own): ?>
                            <a href="/pages/settings" class="btn-edit">Profiel bewerken</a>
                        <?php else: ?>
                            <?php
                                if ($viewer_follows)       { $btn_class = 'btn-follow following'; $btn_label = 'Gevolgd'; }
                                elseif ($follow_pending)   { $btn_class = 'btn-follow following'; $btn_label = 'Gevraagd'; }
                                else                       { $btn_class = 'btn-follow';            $btn_label = 'Volgen'; }
                            ?>
                            <button class="<?= $btn_class ?>" id="followBtn" onclick="doFollow(<?= $profile_id ?>)"><?= $btn_label ?></button>
                            <?php if ($incoming_request): ?>
                            <button class="btn-edit" id="acceptBtn" onclick="acceptFollow(<?= (int)$incoming_request['id'] ?>)">Verzoek accepteren</button>
                            <?php endif; ?>
                            <a href="/pages/messages?user=<?= urlencode($profile['username']) ?>" class="btn-message">Bericht</a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="profile-stats">
                    <div class="stat"><span class="stat-number"><?= number_format((int)$profile['posts_count']) ?></span><span class="stat-label">posts</span></div>
                    <div class="stat stat-clickable" onclick="openFollowModal('followers')" title="Volgers bekijken">
                        <span class="stat-number"><?= number_format((int)$profile['followers_count']) ?></span>
                        <span class="stat-label">volgers</span>
                    </div>
                    <div class="stat stat-clickable" onclick="openFollowModal('following')" title="Volgend bekijken">
                        <span class="stat-number"><?= number_format((int)$profile['following_count']) ?></span>
                        <span class="stat-label">volgend</span>
                    </div>
                </div>

                <div class="bio-name"><?= htmlspecialchars($profile['full_name']) ?></div>
                <?php if ($profile['bio']): ?>
                <div class="bio-text"><?= htmlspecialchars($profile['bio']) ?></div>
                <?php endif; ?>
                <?php if ($profile['website']): ?>
                <div class="bio-website">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline;vertical-align:middle;margin-right:4px;"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                    <a href="<?= htmlspecialchars($profile['website']) ?>" target="_blank" rel="noopener" style="color:var(--accent-primary);"><?= htmlspecialchars($profile['website']) ?></a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tabs -->
        <div class="profile-tabs">
            <div class="profile-tab active" onclick="switchTab('posts',this)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                Posts
            </div>
            <?php if ($is_own): ?>
            <div class="profile-tab" onclick="switchTab('liked',this)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                Geliked
            </div>
            <?php endif; ?>
        </div>

        <!-- Post grid -->
        <div id="postsGrid">
            <?php if (!$can_see_posts): ?>
            <div style="padding:3.5rem 2rem;text-align:center;color:var(--text-tertiary);">
                <div style="width:72px;height:72px;border-radius:50%;border:2px solid var(--border-primary);display:flex;align-items:center;justify-content:center;margin:0 auto 1.25rem;">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity:0.6;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </div>
                <p style="font-weight:700;font-size:1rem;color:var(--text-primary);margin-bottom:.5rem;">Dit account is privé</p>
                <p style="font-size:.9rem;">Volg dit account om posts te zien.</p>
                <?php if ($follow_pending): ?>
                <p style="margin-top:.75rem;font-size:.875rem;color:var(--accent-primary);font-weight:600;">Je volgverzoek is verzonden. Wacht op goedkeuring.</p>
                <?php endif; ?>
            </div>
            <?php elseif (empty($grid_posts)): ?>
            <div style="padding:3rem;text-align:center;color:var(--text-tertiary);">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 1rem;display:block;opacity:0.4;"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                <p style="font-weight:600;color:var(--text-secondary);">Nog geen posts</p>
                <?php if ($is_own): ?><p><a href="/pages/upload" style="color:var(--accent-primary);">Eerste post plaatsen</a></p><?php endif; ?>
            </div>
            <?php else: ?>
            <div class="post-grid">
                <?php foreach ($grid_posts as $p): ?>
                <a href="#" class="grid-post" onclick="openPostModal(<?= $p['id'] ?>); return false;">
                    <img src="/assets/images/uploads/posts/<?= htmlspecialchars($p['image_path']) ?>" alt="" loading="lazy">
                    <div class="grid-overlay">
                        <div class="ov-stat"><svg width="18" height="18" viewBox="0 0 24 24" fill="white"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg><?= (int)$p['likes_count'] ?></div>
                        <div class="ov-stat"><svg width="18" height="18" viewBox="0 0 24 24" fill="white"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg><?= (int)$p['comments_count'] ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <div id="likedGrid" style="display:none;">
            <?php if (empty($liked_posts)): ?>
            <div style="padding:3rem;text-align:center;color:var(--text-tertiary);">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 1rem;display:block;opacity:0.4;"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                <p style="font-weight:600;color:var(--text-secondary);">Nog geen gelikte posts</p>
            </div>
            <?php else: ?>
            <div class="post-grid">
                <?php foreach ($liked_posts as $p): ?>
                <a href="#" class="grid-post" onclick="openPostModal(<?= $p['id'] ?>); return false;">
                    <img src="/assets/images/uploads/posts/<?= htmlspecialchars($p['image_path']) ?>" alt="" loading="lazy">
                    <div class="grid-overlay">
                        <div class="ov-stat"><svg width="18" height="18" viewBox="0 0 24 24" fill="white"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg><?= (int)$p['likes_count'] ?></div>
                        <div class="ov-stat"><svg width="18" height="18" viewBox="0 0 24 24" fill="white"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg><?= (int)$p['comments_count'] ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Edit profile modal (eigen profiel) -->
<?php if ($is_own): ?>
<form method="POST" action="/pages/user?action=update_profile" enctype="multipart/form-data">
    <input type="hidden" name="_csrf" value="<?= $csrf ?>">
    <input type="file" id="avatarInput" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" style="display:none" onchange="this.form.submit()">
</form>

<div class="modal-backdrop" id="editModal">
    <div class="modal">
        <h2>Profiel bewerken</h2>
        <form method="POST" action="/pages/user?action=update_profile" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>">
            <div class="form-group">
                <label class="form-label">Weergavenaam</label>
                <input class="form-input" type="text" name="full_name" value="<?= htmlspecialchars($profile['full_name']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Gebruikersnaam</label>
                <input class="form-input" type="text" name="username" value="<?= htmlspecialchars($profile['username']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Bio</label>
                <textarea class="form-textarea" name="bio" rows="3"><?= htmlspecialchars($profile['bio'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Website</label>
                <input class="form-input" type="url" name="website" value="<?= htmlspecialchars($profile['website'] ?? '') ?>">
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal()">Annuleren</button>
                <button type="submit" class="btn-save">Opslaan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Followers/following modal -->
<div class="fw-backdrop" id="fwBackdrop" onclick="closeFwModalBg(event)">
    <div class="fw-modal">
        <div class="fw-header">
            <div class="fw-tab active" id="fwTabFollowers" onclick="switchFwTab('followers')">Volgers</div>
            <div class="fw-tab" id="fwTabFollowing" onclick="switchFwTab('following')">Volgend</div>
            <div class="fw-close" onclick="closeFwModal()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </div>
        </div>
        <div class="fw-list" id="fwList">
            <div class="fw-loading">Laden...</div>
        </div>
    </div>
</div>

<!-- Post detail modal -->
<div class="post-modal-backdrop" id="postModalBackdrop" onclick="if(event.target===this)closePostModal()">
    <div class="post-modal">
        <div class="pm-image"><img id="pmImg" src="" alt=""></div>
        <div class="pm-body">
            <div class="pm-header">
                <div id="pmAvatar"></div>
                <div>
                    <div class="pm-user-name" id="pmName"></div>
                    <div class="pm-user-handle" id="pmHandle"></div>
                </div>
                <button class="pm-close" onclick="closePostModal()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="pm-content">
                <div class="pm-caption" id="pmCaption"></div>
                <div class="pm-comments-list" id="pmCommentsList"></div>
            </div>
            <div class="pm-stats" style="padding:.625rem 1.25rem;">
                <button class="pm-like-btn" id="pmLikeBtn" onclick="pmToggleLike()">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    <span id="pmLikes">0</span>
                </button>
                <div class="pm-stat" style="color:var(--text-secondary);font-size:.875rem;font-weight:600;display:flex;align-items:center;gap:.375rem;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    <span id="pmComments">0</span>
                </div>
            </div>
            <div class="pm-comment-bar">
                <input class="pm-comment-input" id="pmCommentInput" type="text" placeholder="Reageer..." maxlength="500"
                       onkeydown="if(event.key==='Enter')pmSubmitComment()">
                <button class="pm-comment-send" onclick="pmSubmitComment()">Plaatsen</button>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/cookie-banner.php'; ?>

<script src="/assets/js/profile.js?v=1"></script>
</body>
</html>
