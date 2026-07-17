<?php
// ASSER

// dit bestand rendert de zijbalk navigatie die op elke pagina zichtbaar is
// het haalt ook het aantal ongelezen notificaties en berichten op voor de badges

if (session_status() === PHP_SESSION_NONE) session_start();

// startnummers van nul zodat ze niet undefined zijn als de gebruiker uitgelogd is
$unread_count   = 0;
$unread_msgs    = 0;
if (isset($_SESSION['user_id'])) {
    // database klasse laden als die er nog niet is, nav wordt ingesloten in veel pagina's
    if (!class_exists('Database')) {
        require_once __DIR__ . '/../../backend/config/database.php';
    }
    $db   = Database::getConnection();
    // tel ongelezen notificaties voor het rode bolletje op het belletje
    $stmt = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
    $stmt->execute([$_SESSION['user_id']]);
    $unread_count = (int) $stmt->fetchColumn();

    // tel ongelezen berichten voor het rode bolletje op het berichtenicoontje
    $stmt2 = $db->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND read_at IS NULL');
    $stmt2->execute([$_SESSION['user_id']]);
    $unread_msgs = (int) $stmt2->fetchColumn();
}

// urls per navigatieitem, zodat we in de loop niet hoeven te hardcoden
$_nav_hrefs = [
    'feed'          => '/pages/feed.php',
    'search'        => '/pages/search.php',
    'explore'       => '/pages/explore.php',
    'upload'        => '/pages/upload.php',
    'messages'      => '/pages/messages.php',
    'notifications' => '/pages/notifications.php',
    'profile'       => '/pages/profile.php',
    'more'          => '/pages/more.php',
];
// $active_nav wordt ingesteld door de pagina die nav.php insluit
$_active = $active_nav ?? '';
?>
<link rel="stylesheet" href="/assets/css/nav.css?v=1">

<!-- Vybe logo -->
 <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">

<a href="/" class="vd-logo">
  <span class="vd-logo-icon">◆</span>
  <span s>Vybe</span>
</a>

<!-- zwevende dock navigatie, de slider schuift mee naar het actieve item via nav.js -->
<div id="vd-dock">
  <div id="vd-slider"></div>

  <ul id="vd-nav">
    <?php
    // elk item heeft een glow kleur die oplicht als je er overheen zweeft
    $main_items = [
      ['id'=>'feed',          'glow'=>'rgba(180,160,255,0.5)', 'label'=>'Home',         'svg'=>'<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>'],
      ['id'=>'search',        'glow'=>'rgba(100,210,255,0.5)', 'label'=>'Zoeken',       'svg'=>'<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>'],
      ['id'=>'explore',       'glow'=>'rgba(100,255,180,0.5)', 'label'=>'Ontdekken',   'svg'=>'<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/>'],
      ['id'=>'upload',        'glow'=>'rgba(255,180,80,0.5)',  'label'=>'Plaatsen',    'svg'=>'<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M12 8v8M8 12h8"/>'],
      ['id'=>'messages',      'glow'=>'rgba(255,120,150,0.5)', 'label'=>'Berichten',   'svg'=>'<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>'],
      ['id'=>'notifications', 'glow'=>'rgba(255,80,80,0.5)',   'label'=>'Notificaties', 'svg'=>'<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>'],
      ['id'=>'profile',       'glow'=>'rgba(150,120,255,0.5)', 'label'=>'Profiel',     'svg'=>'<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>'],
    ];
    foreach ($main_items as $item):
    ?>
    <li class="vd-item <?= $_active === $item['id'] ? 'active' : '' ?>"
        data-id="<?= $item['id'] ?>"
        data-glow="<?= $item['glow'] ?>"
        data-href="<?= $_nav_hrefs[$item['id']] ?>"
        draggable="true"
        tabindex="0" role="button">
      <svg viewBox="0 0 24 24"><?= $item['svg'] ?></svg>
      <?php if ($item['id'] === 'notifications'): ?>
        <!-- badge met het aantal ongelezen notificaties, verborgen als er geen zijn -->
        <span class="badge <?= $unread_count === 0 ? 'hidden' : '' ?>" id="vd-notif-badge">
          <?= $unread_count > 0 ? $unread_count : '' ?>
        </span>
      <?php elseif ($item['id'] === 'messages'): ?>
        <!-- badge met het aantal ongelezen berichten -->
        <span class="badge <?= $unread_msgs === 0 ? 'hidden' : '' ?>" id="vd-msg-badge">
          <?= $unread_msgs > 0 ? $unread_msgs : '' ?>
        </span>
      <?php endif; ?>
      <span class="label"><?= $item['label'] ?></span>
    </li>
    <?php endforeach; ?>

    <div class="vd-sep"></div>

    <!-- meer item staat los van de rest omdat het een aparte sectie is -->
    <li class="vd-item <?= $_active === 'more' ? 'active' : '' ?>"
        data-id="more"
        data-glow="rgba(200,180,255,0.4)"
        data-href="<?= $_nav_hrefs['more'] ?>"
        tabindex="0" role="button">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/><circle cx="5" cy="12" r="1.5"/></svg>
      <span class="label">Meer</span>
    </li>
  </ul>
</div>

<script src="/assets/js/nav.js?v=1"></script>
