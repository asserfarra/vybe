<?php
// ASSER

// dit bestand bevat losse hulpfuncties die in meerdere bestanden gebruikt worden, deze functies zijn niet gebonden aan een klasse zoals de models
// de meeste functies zijn bedoeld voor gebruik in de backend, sommige worden ook gebruikt in de frontend (zoals avatar_html en format_caption)

// stuur een JSON antwoord terug naar de browser en stop het script
// wordt gebruikt voor AJAX (Asynchronous JavaScript and XML, naar johnval.nl)-verzoeken vanuit JavaScript
function json_response(array $data, int $status = 200): void {
    // de statuscode kan bijvoorbeeld 200 (OK), 400 (Bad Request) of 500 (Internal Server Error) zijn
    http_response_code($status); // zet de HTTP statuscode van het antwoord
    header('Content-Type: application/json; charset=utf-8'); // zet de Content-Type header zodat de browser weet dat het antwoord JSON is
    echo json_encode($data, JSON_UNESCAPED_UNICODE); // zet de data om naar JSON, met UTF-8 tekens zoals emoji's
    exit;
}

// verwijder spaties aan begin/einde en zet speciale HTML-tekens om zodat XSS niet mogelijk is
function clean(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

// zet een datum om naar een leesbare tijd zoals "5m", "2u", "3d"
// wordt gebruikt om bij posts te tonen wanneer ze geplaatst zijn en bij reacties wanneer ze geplaatst zijn en bij dm's wanneer ze verstuurd zijn
function time_ago(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'nu';
    if ($diff < 3600)   return floor($diff / 60)   . 'm';
    if ($diff < 86400)  return floor($diff / 3600)  . 'u';
    if ($diff < 604800) return floor($diff / 86400) . 'd';
    return date('d M', strtotime($datetime));
}

// genereer de HTML voor een profielfoto
// als er geen foto is wordt er een gekleurde cirkel met de eerste letter getoond
// de kleur van de cirkel is altijd hetzelfde voor dezelfde gebruikersnaam (via crc32)
function avatar_html(array $user, string $size = '40px', string $extra_css = ''): string {
    $initial = strtoupper(substr($user['username'] ?? '?', 0, 1));
    $gradients = [
        'linear-gradient(135deg,#6366f1,#ec4899)',
        'linear-gradient(135deg,#f59e0b,#ef4444)',
        'linear-gradient(135deg,#10b981,#06b6d4)',
        'linear-gradient(135deg,#8b5cf6,#3b82f6)',
        'linear-gradient(135deg,#f43f5e,#f97316)',
    ];
    $gradient = $gradients[crc32($user['username'] ?? '') % count($gradients)];

    if (!empty($user['avatar_path'])) {
        $src = htmlspecialchars('/assets/images/uploads/avatars/' . $user['avatar_path']);
        return "<img src=\"$src\" alt=\"\" style=\"width:$size;height:$size;border-radius:50%;object-fit:cover;$extra_css\">";
    }
    return "<div style=\"width:$size;height:$size;border-radius:50%;background:$gradient;display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:700;color:white;font-size:calc($size * 0.4);flex-shrink:0;$extra_css\">$initial</div>";
}

// verwerk een geüploade afbeelding: controleer bestandstype en grootte, sla op in de juiste map
// geeft de bestandsnaam terug of false als er iets mis is gegaan
function upload_image(array $file, string $subdir = 'posts') {
    $maxSize   = 10 * 1024 * 1024; // 10 MB max
    $allowed   = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $extMap    = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $uploadDir = __DIR__ . '/../../public/assets/images/uploads/' . $subdir . '/';

    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > $maxSize)         return false;

    // het bestandstype van de browser vertrouwen we niet, we controleren het zelf op de server
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowed, true)) return false;

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) return false;

    // willekeurige bestandsnaam zodat je niet kunt raden hoe het bestand heet
    $ext      = $extMap[$mime];
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest     = $uploadDir . $filename;

    return move_uploaded_file($file['tmp_name'], $dest) ? $filename : false;
}

// genereer een CSRF token en sla het op in de sessie
// dit token wordt in formulieren verstopt om aanvallen te voorkomen
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// controleer of het meegestuurde CSRF token klopt met het token in de sessie
// als het niet klopt wordt het script gestopt met een 403 fout
function csrf_verify(): void {
    $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('CSRF-fout');
    }
}

// zet een caption om zodat #hashtags en @vermeldingen klikbare links worden
// HTML wordt eerst geëscaped zodat er geen XSS mogelijk is
function format_caption(string $text): string {
    $esc = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    // #hashtags klikbaar maken
    $esc = preg_replace(
        '/#([a-zA-Z0-9_]+)/u',
        '<a href="/pages/search?q=$1&filter=hashtags" class="caption-link">#$1</a>',
        $esc
    );
    // @vermeldingen klikbaar maken
    $esc = preg_replace(
        '/@([a-zA-Z0-9_.]+)/',
        '<a href="/pages/profile?user=$1" class="caption-link">@$1</a>',
        $esc
    );
    return $esc;
}
