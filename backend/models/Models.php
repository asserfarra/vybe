<?php
// MENNO

// dit bestand bevat alle klassen die met de database praten voor posts, likes, reacties en volgers

// post classe
class Post {
    private PDO $db;

    // de database verbinding wordt meegegeven zodat we die kunnen gebruiken in alle methodes
    public function __construct(PDO $db) {
        $this->db = $db;
    }

    // haalt alle posts op voor de feed: eigen posts + posts van mensen die je volgt
    // de subqueries tellen het aantal likes en reacties per post
    public function getFeed(int $user_id, int $limit = 20, int $offset = 0): array {
        $stmt = $this->db->prepare('
            SELECT p.*,
                   u.username, u.full_name, u.avatar_path,
                   (SELECT COUNT(*) FROM likes    WHERE post_id = p.id) AS likes_count,
                   (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comments_count,
                   (SELECT COUNT(*) FROM likes    WHERE post_id = p.id AND user_id = ?) AS viewer_liked
            FROM posts p
            JOIN users u ON u.id = p.user_id
            WHERE (p.user_id = ?
                   OR p.user_id IN (
                       SELECT following_id FROM follows
                       WHERE follower_id = ? AND status = "accepted"
                   ))
              AND u.is_banned = 0
            ORDER BY p.created_at DESC
            LIMIT ? OFFSET ?
        ');
        $stmt->execute([$user_id, $user_id, $user_id, $limit, $offset]);
        return $stmt->fetchAll();
    }

    // haalt alle posts op van één specifieke gebruiker, voor op de profielpagina
    public function getByUser(int $user_id, int $viewer_id = 0, int $limit = 30): array {
        $stmt = $this->db->prepare('
            SELECT p.*,
                   (SELECT COUNT(*) FROM likes    WHERE post_id = p.id) AS likes_count,
                   (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comments_count,
                   (SELECT COUNT(*) FROM likes    WHERE post_id = p.id AND user_id = ?) AS viewer_liked
            FROM posts p
            WHERE p.user_id = ?
            ORDER BY p.created_at DESC
            LIMIT ?
        ');
        $stmt->execute([$viewer_id, $user_id, $limit]);
        return $stmt->fetchAll();
    }

    // zoekt één post op via het id, geeft null terug als die niet bestaat
    public function findById(int $id, int $viewer_id = 0): ?array {
        $stmt = $this->db->prepare('
            SELECT p.*, u.username, u.full_name, u.avatar_path,
                   (SELECT COUNT(*) FROM likes    WHERE post_id = p.id) AS likes_count,
                   (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comments_count,
                   (SELECT COUNT(*) FROM likes    WHERE post_id = p.id AND user_id = ?) AS viewer_liked
            FROM posts p JOIN users u ON u.id = p.user_id
            WHERE p.id = ? LIMIT 1
        ');
        $stmt->execute([$viewer_id, $id]);
        return $stmt->fetch() ?: null;
    }

    // sla een nieuwe post op in de database en geef het nieuwe id terug
    public function create(int $user_id, string $image_path, string $caption = '', string $location = '', bool $comments_disabled = false, bool $likes_hidden = false): int {
        $stmt = $this->db->prepare('
            INSERT INTO posts (user_id, image_path, caption, location, comments_disabled, likes_hidden)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        // booleans omzetten naar 0 of 1 want MySQL werkt niet met true/false
        $stmt->execute([$user_id, $image_path, $caption, $location, $comments_disabled ? 1 : 0, $likes_hidden ? 1 : 0]);
        return (int) $this->db->lastInsertId();
    }

    // verwijder een post, maar alleen als het jouw eigen post is (user_id check)
    public function delete(int $id, int $user_id): bool {
        $stmt = $this->db->prepare('DELETE FROM posts WHERE id = ? AND user_id = ?');
        return $stmt->execute([$id, $user_id]);
    }

    // haalt populaire posts op voor de ontdekpagina, gesorteerd op meeste likes
    // alleen openbare accounts worden getoond
    public function getExplore(int $viewer_id = 0, int $limit = 30): array {
        $stmt = $this->db->prepare('
            SELECT p.*, u.username, u.full_name, u.avatar_path,
                   (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS likes_count,
                   (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comments_count
            FROM posts p JOIN users u ON u.id = p.user_id
            WHERE u.is_banned = 0 AND u.is_private = 0
            ORDER BY likes_count DESC, p.created_at DESC
            LIMIT ?
        ');
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    // telt het totale aantal posts, wordt gebruikt in het admin-paneel
    public function countAll(): int {
        return (int) $this->db->query('SELECT COUNT(*) FROM posts')->fetchColumn();
    }

    // telt hoeveel posts er vandaag geplaatst zijn
    public function countToday(): int {
        return (int) $this->db->query('SELECT COUNT(*) FROM posts WHERE DATE(created_at) = CURDATE()')->fetchColumn();
    }
}

// ── Like klasse ──────────────────────────────────────────────────────
class Like {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    // toggle: als je de post al geliket hebt wordt de like verwijderd, anders toegevoegd
    // geeft true terug als er geliket is, false als de like verwijderd is
    public function toggle(int $user_id, int $post_id): bool {
        $stmt = $this->db->prepare('SELECT id FROM likes WHERE user_id = ? AND post_id = ?');
        $stmt->execute([$user_id, $post_id]);
        if ($stmt->fetch()) {
            // like bestaat al, dus verwijderen
            $this->db->prepare('DELETE FROM likes WHERE user_id = ? AND post_id = ?')
                     ->execute([$user_id, $post_id]);
            return false;
        } else {
            // nog geen like, dus toevoegen
            $this->db->prepare('INSERT INTO likes (user_id, post_id) VALUES (?, ?)')
                     ->execute([$user_id, $post_id]);
            return true;
        }
    }

    // telt hoeveel likes een post heeft
    public function countForPost(int $post_id): int {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM likes WHERE post_id = ?');
        $stmt->execute([$post_id]);
        return (int) $stmt->fetchColumn();
    }
}

// ── Comment klasse ───────────────────────────────────────────────────
class Comment {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    // haalt alle reacties op bij een post, gesorteerd van oud naar nieuw
    public function getForPost(int $post_id, int $limit = 50): array {
        $stmt = $this->db->prepare('
            SELECT c.*, u.username, u.full_name, u.avatar_path
            FROM comments c JOIN users u ON u.id = c.user_id
            WHERE c.post_id = ?
            ORDER BY c.created_at ASC
            LIMIT ?
        ');
        $stmt->execute([$post_id, $limit]);
        return $stmt->fetchAll();
    }

    // sla een nieuwe reactie op, geeft het nieuwe id terug
    public function create(int $post_id, int $user_id, string $body): int {
        $stmt = $this->db->prepare('INSERT INTO comments (post_id, user_id, body) VALUES (?, ?, ?)');
        $stmt->execute([$post_id, $user_id, $body]);
        return (int) $this->db->lastInsertId();
    }

    // verwijder een reactie, alleen als het jouw eigen reactie is
    public function delete(int $id, int $user_id): bool {
        $stmt = $this->db->prepare('DELETE FROM comments WHERE id = ? AND user_id = ?');
        return $stmt->execute([$id, $user_id]);
    }
}

// ── Follow klasse ────────────────────────────────────────────────────
class Follow {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    // volgen of ontvolgen, afhankelijk van of je al volgt
    // bij een privé account wordt de status eerst 'pending' totdat die persoon het accepteert
    public function toggle(int $follower_id, int $following_id): string {
        // kijk of je deze persoon al volgt
        $stmt = $this->db->prepare('SELECT id, status FROM follows WHERE follower_id = ? AND following_id = ?');
        $stmt->execute([$follower_id, $following_id]);
        $existing = $stmt->fetch();

        if ($existing) {
            // al aan het volgen, dus ontvolgen
            $this->db->prepare('DELETE FROM follows WHERE follower_id = ? AND following_id = ?')
                     ->execute([$follower_id, $following_id]);
            return 'unfollowed';
        }

        // Check of het account privé is
        $stmt2 = $this->db->prepare('SELECT is_private FROM users WHERE id = ?');
        $stmt2->execute([$following_id]);
        $user = $stmt2->fetch();
        // privé account = verzoek sturen, openbaar account = direct volgen
        $status = ($user && $user['is_private']) ? 'pending' : 'accepted';

        $this->db->prepare('INSERT INTO follows (follower_id, following_id, status) VALUES (?, ?, ?)')
                 ->execute([$follower_id, $following_id, $status]);

        return $status === 'pending' ? 'requested' : 'followed';
    }

    // controleert of gebruiker A gebruiker B volgt (status moet accepted zijn)
    public function isFollowing(int $follower_id, int $following_id): bool {
        $stmt = $this->db->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ? AND status = "accepted"');
        $stmt->execute([$follower_id, $following_id]);
        return (bool) $stmt->fetchColumn();
    }

    // geeft een lijst van alle volgers van een gebruiker terug
    public function getFollowers(int $user_id): array {
        $stmt = $this->db->prepare('
            SELECT u.id, u.username, u.full_name, u.avatar_path
            FROM follows f JOIN users u ON u.id = f.follower_id
            WHERE f.following_id = ? AND f.status = "accepted" AND u.is_banned = 0
        ');
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    }

    // geeft een lijst van alle mensen die een gebruiker volgt
    public function getFollowing(int $user_id): array {
        $stmt = $this->db->prepare('
            SELECT u.id, u.username, u.full_name, u.avatar_path
            FROM follows f JOIN users u ON u.id = f.following_id
            WHERE f.follower_id = ? AND f.status = "accepted" AND u.is_banned = 0
        ');
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    }
}
