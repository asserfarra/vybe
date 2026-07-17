<?php
// PEPIJN

// dit bestand verwerkt alles rondom inloggen, registreren en wachtwoorden

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/helpers.php';

class AuthController {
    private PDO  $db;
    private User $userModel;

    public function __construct() {
        $this->db        = Database::getConnection();
        $this->userModel = new User($this->db);
    }

    // ── Register ────────────────────────────────────────────────────
    public function register(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /pages/register'); exit;
        }

        $email     = trim($_POST['email']     ?? '');
        $username  = trim($_POST['username']  ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $password  = $_POST['password']       ?? '';

        // alle velden zijn verplicht
        if (!$email || !$username || !$full_name || !$password) {
            header('Location: /pages/register?error=empty'); exit;
        }
        // controleer of het een geldig e-mailadres is
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            header('Location: /pages/register?error=invalid_email'); exit;
        }
        // gebruikersnaam moet tussen 3 en 30 tekens zijn
        if (strlen($username) < 3 || strlen($username) > 30) {
            header('Location: /pages/register?error=username_length'); exit;
        }
        // alleen letters, cijfers, punten en underscores toegestaan
        if (!preg_match('/^[a-zA-Z0-9_.]+$/', $username)) {
            header('Location: /pages/register?error=username_invalid'); exit;
        }
        if (strlen($password) < 6) {
            header('Location: /pages/register?error=password_length'); exit;
        }
        // kijk of de gebruikersnaam of het e-mailadres al in gebruik is
        if ($this->userModel->findByUsername($username)) {
            header('Location: /pages/register?error=username_taken'); exit;
        }
        if ($this->userModel->findByEmail($email)) {
            header('Location: /pages/register?error=email_taken'); exit;
        }

        // wachtwoord hashen voor opslag, nooit plaintext opslaan
        $hash    = password_hash($password, PASSWORD_DEFAULT);
        $user_id = $this->userModel->create($username, $email, $full_name, $hash);

        if ($user_id) {
            $this->startSession($user_id, $username, $full_name, false);
            header('Location: /pages/feed'); exit;
        }
        header('Location: /pages/register?error=server'); exit;
    }

    // ── Login ───────────────────────────────────────────────────────
    public function login(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /pages/login.php'); exit;
        }

        $identifier = trim($_POST['username'] ?? '');
        $password   = $_POST['password'] ?? '';

        if (!$identifier || !$password) {
            header('Location: /pages/login.php?error=empty'); exit;
        }

        $user = $this->userModel->findByUsername($identifier)
             ?? $this->userModel->findByEmail($identifier);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            header('Location: /pages/login.php?error=invalid'); exit;
        }
        if ($user['is_banned']) {
            header('Location: /pages/login.php?error=banned'); exit;
        }

        $this->startSession($user['id'], $user['username'], $user['full_name'], (bool)$user['is_admin']);

        $redirect = $_POST['redirect'] ?? $_GET['redirect'] ?? '/pages/feed.php';
        // Veiligheidscheck: sta alleen interne redirects toe
        if (strpos($redirect, '/') !== 0) {
          $redirect = '/pages/feed.php';
      }        
      header('Location: ' . $redirect); exit;
    }

    // ── Forgot password ─────────────────────────────────────────────
    public function forgotPassword(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /pages/forgot-password.php'); exit;
        }

        $email = trim($_POST['email'] ?? '');
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            header('Location: /pages/forgot-password.php?error=invalid_email'); exit;
        }

        $stmt = $this->db->prepare('SELECT id, full_name, username FROM users WHERE email = ? AND is_banned = 0');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Altijd dezelfde response om user enumeration te voorkomen
        if (!$user) {
            header('Location: /pages/forgot-password.php?sent=1'); exit;
        }

        // Verwijder eventuele oude tokens voor deze gebruiker
        $this->db->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$user['id']]);

        $token     = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 uur geldig

        $this->db->prepare('INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)')
                 ->execute([$user['id'], $token, $expiresAt]);

        $link    = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/pages/reset-password.php?token=' . $token;
        $name    = $user['full_name'];
        $subject = 'Wachtwoord opnieuw instellen — Vybe';
        $body    = "Hallo $name,\r\n\r\n"
                 . "Je hebt gevraagd je wachtwoord opnieuw in te stellen.\r\n\r\n"
                 . "Klik op de onderstaande link (geldig 1 uur):\r\n"
                 . "$link\r\n\r\n"
                 . "Als je dit niet hebt aangevraagd, kun je deze e-mail negeren.\r\n\r\n"
                 . "— Het Vybe-team";
        $headers = "From: Vybe <vybe@rijnlandslyceum-rlo.nl>\r\n"
                 . "Reply-To: vybe@rijnlandslyceum-rlo.nl\r\n"
                 . "Content-Type: text/plain; charset=UTF-8";

        mail($email, $subject, $body, $headers);

        header('Location: /pages/forgot-password.php?sent=1'); exit;
    }

    // ── Reset password ───────────────────────────────────────────────
    public function resetPassword(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /pages/login.php'); exit;
        }

        $token    = trim($_POST['token']    ?? '');
        $password = $_POST['password']      ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';

        if (!$token) {
            header('Location: /pages/login.php'); exit;
        }
        if (strlen($password) < 6) {
            header('Location: /pages/reset-password.php?token=' . urlencode($token) . '&error=password_length'); exit;
        }
        if ($password !== $confirm) {
            header('Location: /pages/reset-password.php?token=' . urlencode($token) . '&error=no_match'); exit;
        }

        $stmt = $this->db->prepare('SELECT user_id FROM password_resets WHERE token = ? AND expires_at > NOW()');
        $stmt->execute([$token]);
        $row = $stmt->fetch();

        if (!$row) {
            header('Location: /pages/forgot-password.php?error=expired'); exit;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                 ->execute([$hash, $row['user_id']]);
        $this->db->prepare('DELETE FROM password_resets WHERE token = ?')
                 ->execute([$token]);

        header('Location: /pages/login.php?success=password_reset'); exit;
    }

    // ── Logout ──────────────────────────────────────────────────────
    public function logout(): void {
        session_unset();
        session_destroy();
        header('Location: /'); exit;
    }

    // ── Helpers ─────────────────────────────────────────────────────
    private function startSession(int $id, string $username, string $display_name, bool $is_admin): void {
        // sessie-id vernieuwen na inloggen om session fixation aanvallen te voorkomen
        session_regenerate_id(true);
        $_SESSION['user_id']      = $id;
        $_SESSION['username']     = $username;
        $_SESSION['display_name'] = $display_name;
        $_SESSION['is_admin']     = $is_admin;
        csrf_token(); // meteen een CSRF token aanmaken voor formulieren
    }
}

// ── Router ──────────────────────────────────────────────────────────
$ctrl   = new AuthController();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
  case 'register':
      $ctrl->register();
      break;

  case 'login':
      $ctrl->login();
      break;

  case 'forgot_password':
      $ctrl->forgotPassword();
      break;

  case 'reset_password':
      $ctrl->resetPassword();
      break;

  case 'logout':
      $ctrl->logout();
      break;

  default:
      header('Location: /');
      exit;
}