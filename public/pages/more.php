<?php
// ASSER

// dit is de "meer" pagina met links naar instellingen, admin en andere opties

require_once __DIR__ . '/../../backend/middleware/require_auth.php';
require_once __DIR__ . '/../../backend/config/database.php';

$db = Database::getConnection();
$user_id = (int) $_SESSION['user_id'];

// is_admin wordt opgehaald om de admin knop wel of niet te tonen
$me = $db->prepare('SELECT id, username, full_name, avatar_path, is_admin FROM users WHERE id = ?');
$me->execute([$user_id]);
$current_user = $me->fetch();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Meer — Vybe</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="stylesheet" href="/assets/css/app.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/more.css?v=1">
</head>
<body>
<div class="app-layout">
    <?php $active_nav = 'more'; include __DIR__ . '/nav.php'; ?>

    <main class="more-main">
        <div class="more-header"><h1>Meer</h1></div>

        <!-- snelkoppeling naar je eigen profiel bovenaan de meer pagina -->
        <a href="/pages/profile" class="profile-card">
            <div class="profile-card-avatar"><?= strtoupper(substr($current_user['username'], 0, 1)) ?></div>
            <div class="profile-card-info">
                <div class="name"><?= htmlspecialchars($current_user['full_name']) ?></div>
                <div class="handle">@<?= htmlspecialchars($current_user['username']) ?> · Bekijk profiel</div>
            </div>
            <svg class="profile-card-arrow" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
        </a>

        <!-- Account -->
        <div class="menu-section" style="animation-delay:0.1s;">
            <div class="section-label">Account</div>
            <div class="menu-group">
                <a href="/pages/settings?section=account" class="menu-row">
                    <div class="menu-icon accent"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93l-1.41 1.41M4.93 4.93l1.41 1.41M12 2v2M12 20v2M2 12h2M20 12h2M4.93 19.07l1.41-1.41M19.07 19.07l-1.41-1.41"/></svg></div>
                    <div class="menu-row-body"><div class="label">Instellingen</div><div class="sub">Privacy, beveiliging, account</div></div>
                    <svg class="menu-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
                <a href="/pages/settings?section=notifications" class="menu-row">
                    <div class="menu-icon orange"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg></div>
                    <div class="menu-row-body"><div class="label">Notificaties</div><div class="sub">Beheer wat je ontvangt</div></div>
                    <svg class="menu-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
                <a href="/pages/settings?section=privacy" class="menu-row">
                    <div class="menu-icon green"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
                    <div class="menu-row-body"><div class="label">Privacy</div><div class="sub">Wie kan jou zien en volgen</div></div>
                    <svg class="menu-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
                <a href="/pages/settings?section=appearance" class="menu-row">
                    <div class="menu-icon purple"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg></div>
                    <div class="menu-row-body"><div class="label">Uiterlijk</div><div class="sub">Licht / donker thema</div></div>
                    <svg class="menu-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
        </div>

        <?php if ($current_user['is_admin']): ?>
        <!-- admin sectie is alleen zichtbaar voor gebruikers met is_admin = 1 -->
        <div class="menu-section" style="animation-delay:0.15s;">
            <div class="section-label">Beheer</div>
            <div class="menu-group">
                <a href="/pages/admin" class="menu-row">
                    <div class="menu-icon admin"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
                    <div class="menu-row-body"><div class="label">Admin panel</div><div class="sub">Vybe platform beheren</div></div>
                    <div class="badge admin">Admin</div>
                    <svg class="menu-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Info -->
        <div class="menu-section" style="animation-delay:0.2s;">
            <div class="section-label">Info</div>
            <div class="menu-group">
                <a href="/pages/legal?page=about" class="menu-row">
                    <div class="menu-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16" stroke-linecap="round"/></svg></div>
                    <div class="menu-row-body"><div class="label">Over Vybe</div></div>
                    <svg class="menu-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
                <a href="/pages/legal?page=privacy" class="menu-row">
                    <div class="menu-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
                    <div class="menu-row-body"><div class="label">Privacybeleid</div></div>
                    <svg class="menu-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
                <a href="/pages/legal?page=terms" class="menu-row">
                    <div class="menu-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg></div>
                    <div class="menu-row-body"><div class="label">Gebruiksvoorwaarden</div></div>
                    <svg class="menu-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
                <a href="/pages/legal?page=cookies" class="menu-row">
                    <div class="menu-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8.56 2.75c4.37 6.03 6.02 9.42 8.03 17.72m2.54-15.38c-3.72 4.35-8.94 5.66-16.88 5.85m19.5 1.9c-3.5-.93-6.63-.82-8.94 0-2.58.92-5.01 2.86-7.44 6.32"/></svg></div>
                    <div class="menu-row-body"><div class="label">Cookiebeleid</div></div>
                    <svg class="menu-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
                <a href="mailto:vybe@rijnlandslyceum-rlo.nl" class="menu-row">
                    <div class="menu-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></div>
                    <div class="menu-row-body"><div class="label">Feedback geven</div></div>
                    <svg class="menu-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
        </div>

        <!-- uitlogknop, gaat naar logout.php die de sessie vernietigt -->
        <div class="menu-section" style="animation-delay:0.25s;">
            <div class="menu-group">
                <a href="/pages/logout" class="menu-row danger">
                    <div class="menu-icon red"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></div>
                    <div class="menu-row-body"><div class="label">Uitloggen</div></div>
                </a>
            </div>
        </div>

        <div class="version-info">
            <div class="version-logo">◆ Vybe</div>
            <div>Versie 0.1.0 Beta · © 2026 Vybe</div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/cookie-banner.php'; ?>
</body>
</html>
