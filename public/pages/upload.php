<?php
// JACK

// dit is de uploadpagina waar je een foto kunt plaatsen als post of als story

require_once __DIR__ . '/../../backend/middleware/require_auth.php';
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/utils/helpers.php';

$db      = Database::getConnection();
$user_id = (int) $_SESSION['user_id'];

// gegevens van de ingelogde gebruiker ophalen voor de navigatie
$me = $db->prepare('SELECT id, username, full_name, avatar_path FROM users WHERE id = ?');
$me->execute([$user_id]);
$current_user = $me->fetch();
$current_user['display_name'] = $current_user['full_name'];

$csrf = csrf_token();
$error = $_GET['error'] ?? '';
// als de url ?type=story bevat dan staat het story vinkje standaard aan
$preset_story = ($_GET['type'] ?? '') === 'story';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Nieuwe post — Vybe</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="stylesheet" href="/assets/css/app.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/upload.css?v=3">
</head>
<body data-preset-story="<?= $preset_story ? '1' : '0' ?>">
<div class="app-layout">
    <?php $active_nav = 'upload'; include __DIR__ . '/nav.php'; ?>

    <main class="upload-main">
        <div class="upload-header">
            <h1>Nieuwe post</h1>
            <a href="/pages/feed" style="color:var(--text-tertiary);font-size:1.5rem;text-decoration:none;">✕</a>
        </div>

        <?php if ($error): ?>
        <div class="error-msg">
            <?php
                if ($error === 'no_image') echo 'Selecteer een afbeelding.';
                elseif ($error === 'upload_failed') echo 'Upload mislukt. Controleer bestandstype en -grootte (max 5MB).';
                else echo 'Er is een fout opgetreden.';
                ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="/pages/post?action=create"
              enctype="multipart/form-data" id="uploadForm">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>">

            <div class="upload-grid">
                <!-- Media -->
                <div>
                    <div class="drop-zone" id="dropZone" onclick="document.getElementById('fileInput').click()"
                         ondragover="ev(event,'dragover')" ondragleave="ev(event,'dragleave')" ondrop="drop(event)">
                        <img id="previewImg" alt="Preview">
                        <div class="preview-overlay">
                            <div class="preview-change">Foto wijzigen</div>
                        </div>
                        <div id="dropContent">
                            <div class="drop-zone-icon">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            </div>
                            <div class="drop-zone-text">
                                <div class="main">Sleep je foto hierheen</div>
                                <div class="sub">of klik om te bladeren</div>
                            </div>
                            <div class="drop-zone-btn">Bestand kiezen</div>
                            <div style="margin-top:.5rem;font-size:.75rem;color:var(--text-tertiary);">JPG, PNG, WebP — max 10MB</div>
                        </div>
                    </div>
                    <input type="file" id="fileInput" name="image" accept="image/*" required onchange="preview(event)" style="display:none">
                </div>

                <!-- Form -->
                <div>
                    <div class="form-section">
                        <div class="author-row">
                            <?= avatar_html($current_user, '36px') ?>
                            <div>
                                <div class="author-name"><?= htmlspecialchars($current_user['full_name']) ?></div>
                                <div class="author-handle">@<?= htmlspecialchars($current_user['username']) ?></div>
                            </div>
                        </div>
                        <textarea class="caption-input" name="caption" rows="5" maxlength="2200"
                                  placeholder="Schrijf een bijschrift..." id="captionInput"
                                  oninput="updateCount()"></textarea>
                        <div class="char-count"><span id="charCount">0</span>/2200</div>

                        <div class="form-row">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            <input type="text" name="location" class="form-row-label" placeholder="Locatie toevoegen"
                                   style="background:transparent;border:none;outline:none;font-family:inherit;font-size:.9375rem;color:var(--text-primary);">
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="toggle-row">
                            <div class="toggle-label"><div class="label">Plaatsen als Story</div><div class="sub">Verdwijnt automatisch na 24 uur</div></div>
                            <label class="toggle"><input type="checkbox" name="post_as_story" id="storyToggle" onchange="toggleStoryMode()" <?= $preset_story ? 'checked' : '' ?>><div class="toggle-track"></div><div class="toggle-thumb"></div></label>
                        </div>
                    </div>

                    <div class="form-section" id="postSettingsSection">
                        <div class="toggle-row">
                            <div class="toggle-label"><div class="label">Reacties uitschakelen</div><div class="sub">Niemand kan reageren</div></div>
                            <label class="toggle"><input type="checkbox" name="comments_disabled"><div class="toggle-track"></div><div class="toggle-thumb"></div></label>
                        </div>
                        <div class="toggle-row">
                            <div class="toggle-label"><div class="label">Likes verbergen</div><div class="sub">Alleen jij ziet het aantal</div></div>
                            <label class="toggle"><input type="checkbox" name="likes_hidden"><div class="toggle-track"></div><div class="toggle-thumb"></div></label>
                        </div>
                    </div>

                    <div class="submit-row">
                        <button type="button" class="btn-draft" onclick="alert('Concepten komen binnenkort!')">Concept opslaan</button>
                        <button type="submit" class="btn-publish">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display:inline;vertical-align:middle;margin-right:6px;"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            Plaatsen
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </main>
</div>

<?php include __DIR__ . '/cookie-banner.php'; ?>

<script src="/assets/js/upload.js?v=1"></script>
</body>
</html>
