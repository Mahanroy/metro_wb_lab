<?php
namespace App\Models;

use PDO;

class User {
    private static function connect(): PDO {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $db = getenv('DB_NAME') ?: 'authboard';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') ?: '';
        $dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    }

    public static function findByEmail(string $email): ?array {
        $stmt = self::connect()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(string $name, string $email, string $password, ?string $avatar = null): int {
        $pdo = self::connect();
        // Try inserting with avatar column first. If DB doesn't have the column (older schema),
        // catch the exception and retry inserting without avatar to remain compatible.
        try {
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password, avatar) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $email, $password, $avatar]);
            return (int)$pdo->lastInsertId();
        } catch (\PDOException $e) {
            // SQLSTATE 42S22 = column not found
            if ($e->getCode() === '42S22' || stripos($e->getMessage(), 'Unknown column') !== false) {
                // Fallback: try inserting without avatar column for older DBs
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
                $stmt->execute([$name, $email, $password]);
                return (int)$pdo->lastInsertId();
            }

            // Re-throw other PDO exceptions
            throw $e;
        }
    }
}
