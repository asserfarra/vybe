<?php
// ASSER

// ── 3-LAAGS BEVEILIGING ──────────────────────────────────────────────
// 1. Ingelogd   2. is_admin in DB   3. Aparte ADMIN_SECRET
require_once __DIR__ . '/../../backend/middleware/require_admin.php';
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/models/User.php';
require_once __DIR__ . '/../../backend/models/Models.php';
require_once __DIR__ . '/../../backend/utils/helpers.php';

$db        = Database::getConnection();
$userModel = new User($db);
$postModel = new Post($db);

// ── Live statistieken ────────────────────────────────────────────────
$total_users  = $userModel->countAll();
$dau          = $userModel->countActive(1);
$total_posts  = $postModel->countAll();
$posts_today  = $postModel->countToday();

$new_users_week  = (int) $db->query('SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)')->fetchColumn();
$open_reports    = (int) $db->query('SELECT COUNT(*) FROM reports WHERE status = "open"')->fetchColumn();
$pending_approve = (int) $db->query('SELECT COUNT(*) FROM posts WHERE landing_approved = 0')->fetchColumn();

// ── Recente gebruikers ───────────────────────────────────────────────
$recent_users = $db->query('SELECT id, username, email, full_name, is_admin, is_banned, created_at FROM users ORDER BY created_at DESC LIMIT 8')->fetchAll();

// ── Openstaande rapporten ────────────────────────────────────────────
$reports = $db->query('
    SELECT r.*, u.username AS reporter_username
    FROM reports r JOIN users u ON u.id = r.reporter_id
    WHERE r.status = "open" ORDER BY r.created_at DESC LIMIT 10
')->fetchAll();

// ── Activiteitsgrafiek 30 dagen ──────────────────────────────────────
$chart = $db->query('
    SELECT DATE(created_at) AS day, COUNT(*) AS cnt
    FROM posts
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY day ORDER BY day ASC
')->fetchAll(PDO::FETCH_KEY_PAIR);

$chart_data = [];
for ($i = 29; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chart_data[$d] = $chart[$d] ?? 0;
}
$max_val = max(array_values($chart_data) ?: [1]);

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Admin Panel — Vybe</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/admin.css?v=1">
</head>
<body data-csrf="<?= htmlspecialchars($csrf) ?>">
<div class="admin-layout">

    <!-- Sidebar -->
    <aside class="admin-sidebar">
        <div class="admin-logo">
            <span class="admin-logo-icon">◆</span>
            <span class="admin-logo-text">Vybe</span>
            <span class="admin-badge">Admin</span>
        </div>

        <div class="a-nav-label">Overzicht</div>
        <a href="javascript:void(0)" class="a-nav-item active" onclick="setView('dashboard',this)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
            Dashboard
        </a>

        <div class="a-nav-label">Beheer</div>
        <a href="javascript:void(0)" class="a-nav-item" onclick="setView('users',this)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Gebruikers
        </a>
        <a href="javascript:void(0)" class="a-nav-item" onclick="setView('posts',this)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
            Posts
        </a>
        <a href="javascript:void(0)" class="a-nav-item" onclick="setView('reports',this)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17" stroke-linecap="round"/></svg>
            Meldingen
            <?php if ($open_reports > 0): ?><span class="nav-badge"><?= $open_reports ?></span><?php endif; ?>
        </a>

        <a href="javascript:void(0)" class="a-nav-item" onclick="setView('approve',this)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
            Goedkeuren
            <?php if ($pending_approve > 0): ?><span class="nav-badge" id="approveBadge"><?= $pending_approve ?></span><?php endif; ?>
        </a>

        <div class="a-nav-label">Platform</div>
        <a href="/pages/settings" class="a-nav-item">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93l-1.41 1.41M4.93 4.93l1.41 1.41M12 2v2M12 20v2M2 12h2M20 12h2M4.93 19.07l1.41-1.41M19.07 19.07l-1.41-1.41"/></svg>
            Instellingen
        </a>

        <div class="a-spacer"></div>
        <a href="/pages/feed" class="a-back">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            Terug naar Vybe
        </a>
        <!-- Admin sessie beëindigen (verwijder admin_verified) -->
        <form method="POST" action="/pages/admin-action" style="margin-top:.5rem;">
            <input type="hidden" name="action" value="logout_admin">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>">
            <button class="logout-admin" style="width:100%;">Admin sessie beëindigen</button>
        </form>
    </aside>

    <!-- Main -->
    <main class="admin-main">
        <!-- Dashboard -->
        <div id="view-dashboard">
            <div class="admin-topbar">
                <div>
                    <h1>Dashboard</h1>
                    <div class="sub"><?= date('l d F Y') ?></div>
                </div>
                <div class="search-bar">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35" stroke-linecap="round"/></svg>
                    <input type="text" placeholder="Zoek gebruiker..." id="adminSearch" oninput="searchUsers(this.value)">
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <?php
                $stat_data = [
                    ['label'=>'Totaal gebruikers','value'=>number_format($total_users),'change'=>'+'.number_format($new_users_week).' deze week','up'=>true,'color'=>'#0095f6','icon'=>'<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>'],
                    ['label'=>'Actieve gebruikers (DAU)','value'=>number_format($dau),'change'=>'vandaag','up'=>true,'color'=>'#22c55e','icon'=>'<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>'],
                    ['label'=>'Geplaatste posts','value'=>number_format($total_posts),'change'=>'+'.number_format($posts_today).' vandaag','up'=>true,'color'=>'#a855f7','icon'=>'<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>'],
                    ['label'=>'Open meldingen','value'=>$open_reports,'change'=>'vereisen actie','up'=>$open_reports===0,'color'=>$open_reports>0?'#ef4444':'#22c55e','icon'=>'<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17" stroke-linecap="round"/>'],
                ];
                foreach ($stat_data as $s): ?>
                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-label"><?= $s['label'] ?></div>
                        <div class="stat-icon" style="background:<?= $s['color'] ?>20;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="<?= $s['color'] ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $s['icon'] ?></svg>
                        </div>
                    </div>
                    <div class="stat-value"><?= $s['value'] ?></div>
                    <div class="stat-change <?= $s['up']?'up':'down' ?>"><?= $s['up']?'↑':'↓' ?> <?= $s['change'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Activity chart -->
            <div class="panel">
                <div class="panel-header"><h2>Posts per dag — afgelopen 30 dagen</h2></div>
                <div class="chart-wrap">
                    <?php foreach ($chart_data as $day => $cnt):
                        $h = $max_val > 0 ? max(4, round(($cnt / $max_val) * 100)) : 4;
                        $is_today = $day === date('Y-m-d');
                    ?>
                    <div class="chart-bar <?= $is_today ? 'today' : '' ?>" style="height:<?= $h ?>%;" title="<?= $day ?>: <?= $cnt ?> posts"></div>
                    <?php endforeach; ?>
                </div>
                <div class="chart-dates">
                    <span><?= date('d M', strtotime('-29 days')) ?></span>
                    <span><?= date('d M', strtotime('-14 days')) ?></span>
                    <span>Vandaag</span>
                </div>
            </div>

            <!-- Users & Reports -->
            <div class="admin-panels">
                <div class="panel">
                    <div class="panel-header">
                        <h2>Nieuwste gebruikers</h2>
                        <button class="panel-btn" onclick="setView('users',document.querySelector('[onclick*=\"users\"]'))">Alle gebruikers</button>
                    </div>
                    <?php foreach ($recent_users as $u): ?>
                    <!-- elke gebruiker krijgt zijn eigen rij met een uniek id voor javascript -->
                    <div class="user-row" id="user-row-<?= $u['id'] ?>">
                        <?= avatar_html($u, '36px') ?>
                        <div class="user-info">
                            <div class="name"><?= htmlspecialchars($u['full_name']) ?></div>
                            <div class="email"><?= htmlspecialchars($u['email']) ?></div>
                        </div>
                        <!-- status badge toont de huidige staat van het account -->
                        <?php if ($u['is_admin']): ?>
                        <span class="status-pill status-admin">Admin</span>
                        <?php elseif ($u['is_banned']): ?>
                        <span class="status-pill status-banned">Geband</span>
                        <?php else: ?>
                        <span class="status-pill status-active">Actief</span>
                        <?php endif; ?>
                        <?php if (!$u['is_admin']): ?>
                        <button class="action-icon" title="Maak admin"
                                onclick="setAdmin(<?= $u['id'] ?>, 1)"
                                style="color:#a78bfa;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        </button>
                        <button class="action-icon danger" title="<?= $u['is_banned']?'Unbannen':'Bannen' ?>"
                                onclick="banUser(<?= $u['id'] ?>, <?= $u['is_banned']?0:1 ?>)">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                        </button>
                        <?php else: ?>
                        <button class="action-icon" title="Verwijder admin-rechten"
                                onclick="setAdmin(<?= $u['id'] ?>, 0)"
                                style="color:#f59e0b;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="2" y1="2" x2="22" y2="22" stroke="#ef4444"/></svg>
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="panel">
                    <div class="panel-header">
                        <h2>Openstaande meldingen</h2>
                        <button class="panel-btn" onclick="setView('reports',document.querySelector('[onclick*=\"reports\"]'))">Alle meldingen</button>
                    </div>
                    <?php if (empty($reports)): ?>
                    <div style="padding:2rem;text-align:center;color:var(--text-tertiary);font-size:.875rem;">Geen openstaande meldingen 🎉</div>
                    <?php endif; ?>
                    <?php foreach ($reports as $r): ?>
                    <div class="report-row" data-report-id="<?= $r['id'] ?>">
                        <div class="report-top">
                            <span class="r-type"><?= $r['type'] ?></span>
                            <span class="sev sev-medium">open</span>
                            <span style="margin-left:auto;font-size:.75rem;color:var(--text-tertiary);"><?= time_ago($r['created_at']) ?></span>
                        </div>
                        <div class="r-reason"><?= htmlspecialchars($r['reason']) ?></div>
                        <div class="r-meta">Door @<?= htmlspecialchars($r['reporter_username']) ?></div>
                        <div class="r-actions">
                            <button class="r-btn dismiss" onclick="handleReport(<?= $r['id'] ?>,'dismissed')">Negeren</button>
                            <button class="r-btn remove"  onclick="handleReport(<?= $r['id'] ?>,'resolved')">Oplossen</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- gebruikersoverzicht dat ingeladen wordt door admin.js als je op gebruikers klikt -->
        <div id="view-users" style="display:none;">
            <div class="admin-topbar">
                <div><h1>Gebruikers</h1><div class="sub">Beheer alle geregistreerde accounts</div></div>
            </div>
            <div class="panel" id="usersPanel">
                <div class="panel-header"><h2>Alle gebruikers</h2></div>
                <!-- inhoud wordt dynamisch ingeladen via admin.js -->
                <div id="usersContent" style="padding:2rem;text-align:center;color:var(--text-tertiary);">Laden...</div>
            </div>
        </div>

        <!-- Posts view -->
        <div id="view-posts" style="display:none;">
            <div class="admin-topbar">
                <div><h1>Posts</h1><div class="sub">Bekijk en verwijder posts van alle gebruikers</div></div>
            </div>
            <div class="panel">
                <div class="posts-topbar">
                    <input type="text" id="postSearch" placeholder="Zoek op gebruiker of onderschrift..." oninput="searchPosts(this.value)">
                    <span id="postCount" style="font-size:.8125rem;color:var(--text-tertiary);white-space:nowrap;"></span>
                </div>
                <div id="postsGrid" class="posts-grid"></div>
                <div id="postsEmpty" style="display:none;padding:3rem;text-align:center;color:var(--text-tertiary);">Geen posts gevonden.</div>
            </div>
        </div>

        <!-- Approve view -->
        <div id="view-approve" style="display:none;">
            <div class="admin-topbar">
                <div>
                    <h1>Goedkeuren</h1>
                    <div class="sub">Keur foto's goed of af voor de landing page</div>
                </div>
                <span id="approveCount" style="font-size:.8125rem;color:var(--text-tertiary);"></span>
            </div>
            <div class="panel">
                <div id="approveGrid" class="posts-grid"></div>
                <div id="approveEmpty" style="display:none;padding:3rem;text-align:center;color:var(--text-tertiary);">
                    Geen foto's meer om goed te keuren 🎉
                </div>
            </div>
        </div>

        <!-- Reports view -->
        <div id="view-reports" style="display:none;">
            <div class="admin-topbar"><div><h1>Meldingen</h1></div></div>
            <div class="panel">
                <div class="panel-header"><h2>Alle openstaande meldingen</h2></div>
                <?php if (empty($reports)): ?>
                <div style="padding:2rem;text-align:center;color:var(--text-tertiary);">Geen openstaande meldingen 🎉</div>
                <?php else: ?>
                <?php foreach ($reports as $r): ?>
                <div class="report-row" data-report-id="<?= $r['id'] ?>">
                    <div class="report-top">
                        <span class="r-type"><?= $r['type'] ?></span>
                        <span class="r-time" style="margin-left:auto;font-size:.75rem;color:var(--text-tertiary);"><?= time_ago($r['created_at']) ?></span>
                    </div>
                    <div class="r-reason"><?= htmlspecialchars($r['reason']) ?></div>
                    <div class="r-meta">Door @<?= htmlspecialchars($r['reporter_username']) ?></div>
                    <div class="r-actions">
                        <button class="r-btn dismiss" onclick="handleReport(<?= $r['id'] ?>,'dismissed')">Negeren</button>
                        <button class="r-btn remove"  onclick="handleReport(<?= $r['id'] ?>,'resolved')">Oplossen</button>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<script src="/assets/js/admin.js?v=1"></script>
</body>
</html>
