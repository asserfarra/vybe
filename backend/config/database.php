<?php
// MENNO

// dit bestand is de configuratie voor de databaseverbinding, het laadt de .env variabelen en maakt een singleton PDO instantie aan

// Laad .env vanuit de project-root (één niveau boven /backend)
function loadEnv(string $path): void {
    if (!file_exists($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (substr(trim($line), 0, 1) === '#') continue;
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

loadEnv(__DIR__ . '/../../.env');

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $host = $_ENV['DB_HOST'] ?? 'localhost';
            $name = $_ENV['DB_NAME'] ?? 'vybe';
            $user = $_ENV['DB_USER'] ?? 'debian-sys-maint';
            $pass = $_ENV['DB_PASS'] ?? '1EAFyQ9PkHjpUDSD';

            $dsn = "mysql:host=$host;dbname=$name;charset=utf8mb4";
            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$instance;
    }
}
