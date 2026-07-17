<?php
// JACK

// dit is de ontdekpagina die populaire posts van openbare accounts toont in een raster

require_once __DIR__ . '/../../backend/middleware/require_auth.php';
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/models/Models.php';
require_once __DIR__ . '/../../backend/utils/helpers.php';

$db = Database::getConnection();
$user_id = (int) $_SESSION['user_id'];
$postModel = new Post($db);

// eigen gegevens ophalen voor de navigatiebalk
$me = $db->prepare('SELECT id, username, full_name, avatar_path FROM users WHERE id = ?');
$me->execute([$user_id]);
$current_user = $me->fetch();

// categorietabs bovenaan de pagina, gefilterd via javascript op caption en locatie tekst
$categories = ['Alles', 'Fotografie', 'Natuur', 'Eten', 'Reizen', 'Mode', 'Sport', 'Kunst'];

// haal 40 populaire posts op gesorteerd op aantal likes
$explore_posts = $postModel->getExplore($user_id, 40);
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Ontdekken — Vybe</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="stylesheet" href="/assets/css/app.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/explore.css?v=2">
</head>
<body data-csrf="<?= htmlspecialchars($csrf) ?>">
<div class="app-layout">
    <?php $active_nav = 'explore'; include __DIR__ . '/nav.php'; ?>

    <main class="explore-main">
        <div class="explore-header">
            <h1>Ontdekken</h1>
            <div class="category-tabs">
                <?php foreach ($categories as $i => $cat): ?>
                <div class="cat-tab <?= $i === 0 ? 'active' : '' ?>" onclick="setCategory(this)"><?= htmlspecialchars($cat) ?></div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (empty($explore_posts)): ?>
        <!-- lege staat als er nog helemaal geen posts zijn -->
        <div class="empty-state">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 1rem;display:block;opacity:0.4;"><rect x="3" y="3" width="18" height="18" rx="2" stroke-linecap="round"/><path d="M3 9h18M9 21V9" stroke-linecap="round"/></svg>
            <p style="font-weight:600;color:var(--text-secondary);font-size:1.125rem;margin-bottom:0.5rem;">Nog geen content ontdekt</p>
            <p>Binnenkort kun je hier nieuwe mensen en posts vinden.</p>
        </div>
        <?php else: ?>
        <!-- het raster met alle ontdekte posts, gefilterd door javascript via data-caption en data-location -->
        <div class="post-grid" id="exploreGrid">
            <?php foreach ($explore_posts as $p): ?>
            <a href="#" class="grid-post"
               onclick="openPostModal(<?= $p['id'] ?>); return false;"
               data-caption="<?= htmlspecialchars(strtolower($p['caption'] ?? '')) ?>"
               data-location="<?= htmlspecialchars(strtolower($p['location'] ?? '')) ?>">
                <img src="/assets/images/uploads/posts/<?= htmlspecialchars($p['image_path']) ?>" alt="" loading="lazy">
                <!-- overlay met likes en reactiecount die verschijnt als je over een post zweeft -->
                <div class="grid-overlay">
                    <div class="ov-stat"><svg width="18" height="18" viewBox="0 0 24 24" fill="white"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg><?= (int)($p['likes_count'] ?? 0) ?></div>
                    <div class="ov-stat"><svg width="18" height="18" viewBox="0 0 24 24" fill="white"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg><?= (int)($p['comments_count'] ?? 0) ?></div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <!-- dit wordt zichtbaar als de categorie filter geen matches geeft -->
        <div class="empty-state" id="filterEmptyState" style="display:none;">
            <p style="font-weight:600;color:var(--text-secondary);font-size:1.125rem;">Geen resultaten</p>
            <p>Geen posts gevonden in deze categorie.</p>
        </div>
        <?php endif; ?>
    </main>
</div>

<!-- popup modal die een post vergroot weergeeft als je erop klikt -->
<div class="post-modal-backdrop" id="postModalBackdrop" onclick="if(event.target===this)closePostModal()">
    <div class="post-modal" id="postModal">
        <div class="pm-image"><img id="pmImg" src="" alt=""></div>
        <div class="pm-body">
            <div class="pm-header">
                <!-- profielinfo van de poster wordt ingeladen door javascript -->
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
            <div class="pm-stats">
                <button class="pm-like-btn" id="pmLikeBtn" onclick="pmToggleLike()">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    <span id="pmLikes">0</span>
                </button>
                <div class="pm-stat">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    <span id="pmComments">0</span>
                </div>
                <a class="pm-btn primary" id="pmProfileLink" href="#" style="margin-left:auto;">Bekijk profiel</a>
            </div>
            <div class="pm-comment-bar">
                <input class="pm-comment-input" id="pmCommentInput" type="text" placeholder="Reageer..." maxlength="500"
                       onkeydown="if(event.key==='Enter')pmSubmitComment()">
                <button class="pm-comment-send" onclick="pmSubmitComment()">Plaatsen</button>
            </div>
        </div>
    </div>
</div>
<div class="toast" id="toast"></div>

<?php include __DIR__ . '/cookie-banner.php'; ?>
<script src="/assets/js/explore.js?v=2"></script>
</body>
</html>