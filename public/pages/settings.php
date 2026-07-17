<?php
// MENNO

// dit is de instellingenpagina voor account, beveiliging en notificaties

require_once __DIR__ . '/../../backend/middleware/require_auth.php';
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/utils/helpers.php';

$db      = Database::getConnection();
$user_id = (int) $_SESSION['user_id'];

// alle gegevens van de ingelogde gebruiker ophalen inclusief privé instelling
$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user) { header('Location: /pages/login'); exit; }

$current_user = $user;
$current_user['display_name'] = $user['full_name'];

// welke sectie moet actief zijn op het scherm
$active_section = $_GET['section'] ?? 'account';
$saved  = isset($_GET['saved']);
$error  = $_GET['error'] ?? '';

$csrf = csrf_token();

// placeholder voor actieve sessies, in de toekomst uit een sessions tabel te halen
$sessions_placeholder = [
    ['device' => 'Huidige browser', 'location' => 'Zoetermeer, NL', 'time' => 'Nu actief', 'current' => true],
];
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title>Instellingen — Vybe</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/settings.css?v=1">
</head>
<body>
<div class="settings-layout">

    <!-- Nav -->
    <nav class="settings-nav">
        <a href="/pages/more" class="settings-back">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            Terug
        </a>
        <h2>Instellingen</h2>

        <div class="nav-section-label">Account</div>
        <a href="javascript:void(0)" class="s-nav-item <?= $active_section==='account'?'active':'' ?>" data-section="account" onclick="showSection('account',this)">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Account
        </a>
        <a href="javascript:void(0)" class="s-nav-item <?= $active_section==='security'?'active':'' ?>" data-section="security" onclick="showSection('security',this)">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            Beveiliging
        </a>

        <div class="nav-section-label">Inhoud</div>
        <a href="javascript:void(0)" class="s-nav-item <?= $active_section==='privacy'?'active':'' ?>" data-section="privacy" onclick="showSection('privacy',this)">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            Privacy
        </a>
        <a href="javascript:void(0)" class="s-nav-item <?= $active_section==='notifications'?'active':'' ?>" data-section="notifications" onclick="showSection('notifications',this)">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            Notificaties
        </a>

        <div class="nav-section-label">Uiterlijk</div>
        <a href="javascript:void(0)" class="s-nav-item <?= $active_section==='appearance'?'active':'' ?>" data-section="appearance" onclick="showSection('appearance',this)">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 0 20"/></svg>
            Uiterlijk
        </a>

        <div style="margin-top:1.5rem;">
            <a href="/pages/logout" class="s-nav-item danger">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Uitloggen
            </a>
        </div>
    </nav>

    <!-- Content -->
    <main class="settings-content">

        <!-- accountsectie voor het wijzigen van naam gebruikersnaam bio website en profielfoto -->
        <div class="settings-section <?= $active_section==='account'?'active':'' ?>" id="section-account">
            <h1>Account</h1>
            <p class="section-desc">Beheer je accountgegevens en persoonlijke informatie.</p>

            <?php if ($saved && $active_section === 'account'): ?>
            <div class="alert-success">✓ Wijzigingen opgeslagen.</div>
            <?php endif; ?>
            <?php if ($error === 'username_taken'): ?><div class="alert-error">Deze gebruikersnaam is al in gebruik.</div><?php endif; ?>
            <?php if ($error === 'username_invalid'): ?><div class="alert-error">Gebruikersnaam mag alleen letters, cijfers, punten en underscores bevatten (3-30 tekens).</div><?php endif; ?>

            <form method="POST" action="/pages/user?action=update_profile" enctype="multipart/form-data">
                <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                <div class="form-group">
                    <label class="form-label">Volledige naam</label>
                    <input class="form-input" type="text" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" placeholder="Jouw naam">
                </div>

                <div class="form-group">
                    <label class="form-label">Gebruikersnaam</label>
                    <input class="form-input" type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>">
                    <div class="form-hint">vybe.app/@<?= htmlspecialchars($user['username']) ?></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Bio</label>
                    <textarea class="form-input" name="bio" rows="3" style="resize:vertical;"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Website</label>
                    <input class="form-input" type="url" name="website" value="<?= htmlspecialchars($user['website'] ?? '') ?>" placeholder="https://">
                </div>
                <button type="submit" class="save-btn">Opslaan</button>
            </form>

            <!-- gevaarlijke zone voor onomkeerbare acties -->
            <div class="danger-zone">
                <div class="dz-header"><h3>Gevaarlijke zone</h3></div>
                <div class="dz-row">
                    <div><div class="dz-label">Account deactiveren</div><div class="dz-sub">Tijdelijk verbergen van je profiel</div></div>
                    <button class="btn-danger" onclick="alert('Deactiveren komt binnenkort.')">Deactiveren</button>
                </div>
                <div class="dz-row">
                    <div><div class="dz-label">Account verwijderen</div><div class="dz-sub">Permanent en niet terug te draaien</div></div>
                    <!-- opent een bevestigings-popup voor je account kunt verwijderen -->
                    <button class="btn-danger" onclick="confirmDelete()">Verwijderen</button>
                </div>
            </div>
        </div>

        <!-- BEVEILIGING -->
        <div class="settings-section <?= $active_section==='security'?'active':'' ?>" id="section-security">
            <h1>Beveiliging</h1>
            <p class="section-desc">Beheer je wachtwoord en actieve sessies.</p>

            <?php if ($saved && $active_section === 'security'): ?>
            <div class="alert-success">✓ Wachtwoord gewijzigd.</div>
            <?php endif; ?>
            <?php if ($error === 'wrong_password'):    ?><div class="alert-error">Huidig wachtwoord klopt niet.</div><?php endif; ?>
            <?php if ($error === 'password_mismatch'): ?><div class="alert-error">Nieuwe wachtwoorden komen niet overeen.</div><?php endif; ?>
            <?php if ($error === 'password_too_short'):?><div class="alert-error">Wachtwoord moet minimaal 6 tekens bevatten.</div><?php endif; ?>

            <form method="POST" action="/pages/user?action=change_password">
                <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                <div class="form-group">
                    <label class="form-label">Huidig wachtwoord</label>
                    <input class="form-input" type="password" name="current_password" placeholder="••••••••" autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label class="form-label">Nieuw wachtwoord</label>
                    <input class="form-input" type="password" name="new_password" placeholder="Minimaal 6 tekens" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label class="form-label">Bevestig nieuw wachtwoord</label>
                    <input class="form-input" type="password" name="confirm_password" placeholder="Herhaal wachtwoord" autocomplete="new-password">
                </div>
                <button type="submit" class="save-btn">Wachtwoord wijzigen</button>
            </form>

            <div class="settings-card" style="margin-top:2rem;">
                <div class="card-header"><h3>Actieve sessies</h3><p>Apparaten waarop je bent ingelogd</p></div>
                <div class="session-item">
                    <div class="session-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg></div>
                    <div style="flex:1;">
                        <div class="session-device">Huidige browser</div>
                        <div class="session-meta">Nu actief</div>
                    </div>
                    <span class="session-current">Huidig</span>
                </div>
            </div>
        </div>

        <!-- PRIVACY -->
        <div class="settings-section <?= $active_section==='privacy'?'active':'' ?>" id="section-privacy">
            <h1>Privacy</h1>
            <p class="section-desc">Bepaal wie jouw content en profiel kan zien.</p>

            <?php if ($saved && $active_section === 'privacy'): ?>
            <div class="alert-success">✓ Privacy-instellingen opgeslagen.</div>
            <?php endif; ?>

            <form method="POST" action="/pages/user?action=update_profile">
                <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                <input type="hidden" name="_update_privacy" value="1">
                <div class="settings-card">
                    <div class="card-header"><h3>Account zichtbaarheid</h3></div>
                    <div class="toggle-row">
                        <div><div class="label">Privéaccount</div><div class="sub">Alleen goedgekeurde volgers zien je posts</div></div>
                        <label class="toggle">
                            <input type="checkbox" name="is_private" <?= $user['is_private'] ? 'checked' : '' ?>>
                            <div class="toggle-track"></div><div class="toggle-thumb"></div>
                        </label>
                    </div>
                </div>
                <button type="submit" class="save-btn">Opslaan</button>
            </form>
        </div>

        <!-- notificatie instellingen worden opgeslagen in localStorage, niet in de database -->
        <div class="settings-section <?= $active_section==='notifications'?'active':'' ?>" id="section-notifications">
            <h1>Notificaties</h1>
            <p class="section-desc">Kies wanneer en waarvoor je een melding krijgt.</p>

            <div id="notif-saved-msg" class="alert-success" style="display:none;">✓ Notificatie-instellingen opgeslagen.</div>

            <div class="settings-card">
                <div class="card-header"><h3>Posts</h3></div>
                <div class="toggle-row"><div><div class="label">Likes</div><div class="sub">Wanneer iemand je post liket</div></div><label class="toggle"><input type="checkbox" id="notif-likes" checked><div class="toggle-track"></div><div class="toggle-thumb"></div></label></div>
                <div class="toggle-row"><div><div class="label">Reacties</div><div class="sub">Wanneer iemand reageert op je post</div></div><label class="toggle"><input type="checkbox" id="notif-comments" checked><div class="toggle-track"></div><div class="toggle-thumb"></div></label></div>
                <div class="toggle-row"><div><div class="label">Vermeldingen</div><div class="sub">Wanneer je wordt vermeld in een caption</div></div><label class="toggle"><input type="checkbox" id="notif-mentions" checked><div class="toggle-track"></div><div class="toggle-thumb"></div></label></div>
            </div>
            <div class="settings-card">
                <div class="card-header"><h3>Volgers</h3></div>
                <div class="toggle-row"><div><div class="label">Nieuwe volger</div><div class="sub">Wanneer iemand je volgt</div></div><label class="toggle"><input type="checkbox" id="notif-follows" checked><div class="toggle-track"></div><div class="toggle-thumb"></div></label></div>
                <div class="toggle-row"><div><div class="label">Berichten</div><div class="sub">Wanneer je een nieuw bericht ontvangt</div></div><label class="toggle"><input type="checkbox" id="notif-messages" checked><div class="toggle-track"></div><div class="toggle-thumb"></div></label></div>
            </div>
            <button type="button" class="save-btn" onclick="saveNotifSettings()">Opslaan</button>
        </div>

        <!-- UITERLIJK -->
        <div class="settings-section <?= $active_section==='appearance'?'active':'' ?>" id="section-appearance">
            <h1>Uiterlijk</h1>
            <p class="section-desc">Kies hoe Vybe eruit ziet op dit apparaat.</p>

            <div id="appearance-saved-msg" class="alert-success" style="display:none;">✓ Thema opgeslagen.</div>

            <div class="settings-card">
                <div class="card-header"><h3>Thema</h3><p>Kies tussen de donkere en lichte weergave.</p></div>
                <div class="toggle-row">
                    <div>
                        <div class="label">Lichte modus</div>
                        <div class="sub">Pastel achtergrond met frosted glass</div>
                    </div>
                    <label class="toggle">
                        <input type="checkbox" id="theme-toggle">
                        <div class="toggle-track"></div>
                        <div class="toggle-thumb"></div>
                    </label>
                </div>
            </div>
        </div>

    </main>
</div>

<!-- Delete account modal -->
<div id="deleteModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.8);z-index:200;display:none;align-items:center;justify-content:center;">
    <div style="background:var(--bg-secondary);border:1px solid rgba(239,68,68,.3);border-radius:var(--radius-lg);width:min(420px,90vw);padding:2rem;">
        <h2 style="font-family:var(--font-display);font-size:1.25rem;font-weight:700;color:#ef4444;margin-bottom:1rem;">Account verwijderen</h2>
        <p style="color:var(--text-secondary);font-size:.9375rem;margin-bottom:1.5rem;">Dit kan niet ongedaan worden gemaakt. Voer je wachtwoord in om te bevestigen.</p>
        <form method="POST" action="/pages/user?action=delete_account">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>">
            <input class="form-input" type="password" name="password" placeholder="Jouw wachtwoord" style="margin-bottom:1rem;" autocomplete="current-password">
            <div style="display:flex;gap:.75rem;">
                <button type="button" onclick="document.getElementById('deleteModal').style.display='none'" style="flex:1;padding:.75rem;background:var(--bg-tertiary);border:1px solid var(--border-primary);border-radius:var(--radius-sm);font-weight:600;cursor:pointer;font-family:inherit;color:var(--text-primary);">Annuleren</button>
                <button type="submit" style="flex:2;padding:.75rem;background:#ef4444;border:none;border-radius:var(--radius-sm);font-weight:700;color:white;cursor:pointer;font-family:inherit;">Permanent verwijderen</button>
            </div>
        </form>
    </div>
</div>

<script src="/assets/js/settings.js?v=1"></script>
</body>
</html>
