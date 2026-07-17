<?php
// MENNO

// dit bestand bevat de User klasse die alle database-acties voor gebruikers afhandelt

class User {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    // zoek een gebruiker op via het id, gebande gebruikers worden niet gevonden
    public function findById(int $id): ?array {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ? AND is_banned = 0 LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // zoek een gebruiker op via de gebruikersnaam
    public function findByUsername(string $username): ?array {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }

    // zoek een gebruiker op via het e-mailadres
    public function findByEmail(string $email): ?array {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    // maak een nieuw account aan en geef het nieuwe user id terug
    public function create(string $username, string $email, string $full_name, string $password_hash): int {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, full_name, password_hash) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$username, $email, $full_name, $password_hash]);
        return (int) $this->db->lastInsertId();
    }

    // update profielgegevens, alleen de kolommen in $allowed mogen aangepast worden
    // zo kan je niet per ongeluk wachtwoord of admin-status overschrijven
    public function update(int $id, array $fields): bool {
        $allowed = ['full_name', 'bio', 'website', 'avatar_path', 'is_private'];
        $set = [];
        $values = [];
        foreach ($fields as $col => $val) {
            if (in_array($col, $allowed, true)) {
                $set[] = "`$col` = ?";
                $values[] = $val;
            }
        }
        if (!$set) return false;
        $values[] = $id;
        $stmt = $this->db->prepare('UPDATE users SET ' . implode(', ', $set) . ' WHERE id = ?');
        return $stmt->execute($values);
    }

    // sla een nieuw (gehashed) wachtwoord op
    public function updatePassword(int $id, string $hash): bool {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        return $stmt->execute([$hash, $id]);
    }

    // haalt profielinfo op inclusief het aantal posts, volgers en volgenden
    // viewer_follows geeft aan of de ingelogde gebruiker dit profiel al volgt
    public function getProfile(int $id, int $viewer_id = 0): ?array {
        $stmt = $this->db->prepare('
            SELECT u.*,
                   (SELECT COUNT(*) FROM posts    WHERE user_id = u.id)           AS posts_count,
                   (SELECT COUNT(*) FROM follows  WHERE following_id = u.id AND status = "accepted") AS followers_count,
                   (SELECT COUNT(*) FROM follows  WHERE follower_id  = u.id AND status = "accepted") AS following_count,
                   (SELECT COUNT(*) FROM follows
                    WHERE follower_id = ? AND following_id = u.id AND status = "accepted") AS viewer_follows
            FROM users u
            WHERE u.id = ? AND u.is_banned = 0
            LIMIT 1
        ');
        $stmt->execute([$viewer_id, $id]);
        return $stmt->fetch() ?: null;
    }

    // zoek gebruikers op naam of gebruikersnaam met een zoekterm
    public function search(string $q, int $limit = 20): array {
        $like = '%' . $q . '%';
        $stmt = $this->db->prepare('
            SELECT id, username, full_name, avatar_path
            FROM users
            WHERE (username LIKE ? OR full_name LIKE ?) AND is_banned = 0
            ORDER BY username LIMIT ?
        ');
        $stmt->execute([$like, $like, $limit]);
        return $stmt->fetchAll();
    }

    // ── Admin methodes ───────────────────────────────────────────────

    // haalt alle gebruikers op voor het admin-paneel, nieuwste eerst
    public function getAll(int $limit = 50, int $offset = 0): array {
        $stmt = $this->db->prepare('
            SELECT id, username, email, full_name, is_admin, is_banned, created_at
            FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?
        ');
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }

    // telt het totale aantal gebruikers
    public function countAll(): int {
        return (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    // telt hoeveel gebruikers de afgelopen X dagen een post hebben geplaatst
    public function countActive(int $days = 1): int {
        $stmt = $this->db->prepare('
            SELECT COUNT(DISTINCT user_id) FROM posts
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
        ');
        $stmt->execute([$days]);
        return (int) $stmt->fetchColumn();
    }

    // zet is_banned op 1, de gebruiker kan daarna niet meer inloggen
    public function ban(int $id): bool {
        $stmt = $this->db->prepare('UPDATE users SET is_banned = 1 WHERE id = ?');
        return $stmt->execute([$id]);
    }

    // zet is_banned terug op 0, account is weer actief
    public function unban(int $id): bool {
        $stmt = $this->db->prepare('UPDATE users SET is_banned = 0 WHERE id = ?');
        return $stmt->execute([$id]);
    }

    // geef of verwijder admin-rechten voor een gebruiker
    public function setAdmin(int $id, bool $value): bool {
        $stmt = $this->db->prepare('UPDATE users SET is_admin = ? WHERE id = ?');
        return $stmt->execute([$value ? 1 : 0, $id]);
    }
}
