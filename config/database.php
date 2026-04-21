<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'florab2b');
define('DB_USER', 'aarizmendi');
define('DB_PASS', '123456');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function get_input(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function require_auth(): array
{
    session_start();
    if (empty($_SESSION['user'])) {
        json_response(['error' => 'No autenticado'], 401);
    }
    return $_SESSION['user'];
}

function require_role(string ...$roles): array
{
    $user = require_auth();
    if (!in_array($user['rol'], $roles)) {
        json_response(['error' => 'Sin permisos'], 403);
    }
    return $user;
}
