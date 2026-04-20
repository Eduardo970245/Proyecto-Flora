<?php
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($action === 'login' && $method === 'POST') {
    $data = get_input();
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';

    if (!$email || !$password) {
        json_response(['error' => 'Correo y contraseña requeridos'], 400);
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM usuarios WHERE email = ? AND activo = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        json_response(['error' => 'Credenciales incorrectas'], 401);
    }

    session_start();
    $_SESSION['user'] = [
        'id' => $user['id'],
        'nombre' => $user['nombre'],
        'email' => $user['email'],
        'rol' => $user['rol'],
    ];

    json_response(['ok' => true, 'user' => $_SESSION['user']]);
}

if ($action === 'me') {
    session_start();
    if (empty($_SESSION['user'])) {
        json_response(['error' => 'No autenticado'], 401);
    }
    json_response(['user' => $_SESSION['user']]);
}

if ($action === 'logout' && $method === 'POST') {
    session_start();
    session_destroy();
    json_response(['ok' => true]);
}

if ($action === 'crear_usuario' && $method === 'POST') {
    require_role('admin');
    $data = get_input();
    $nombre = trim($data['nombre'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $rol = $data['rol'] ?? 'operador';

    if (!$nombre || !$email || !$password) {
        json_response(['error' => 'Campos requeridos'], 400);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (?, ?, ?, ?)");
    $stmt->execute([$nombre, $email, $hash, $rol]);

    json_response(['ok' => true, 'id' => $db->lastInsertId()]);
}

// Setup: crea el hash correcto del admin la primera vez
if ($action === 'setup') {
    $hash = password_hash('Admin1234!', PASSWORD_BCRYPT);
    $db = getDB();
    $stmt = $db->prepare("UPDATE usuarios SET password_hash = ? WHERE email = 'admin@florab2b.mx'");
    $stmt->execute([$hash]);
    $stmt2 = $db->prepare("UPDATE usuarios SET password_hash = ? WHERE email = 'operador@florab2b.mx'");
    $stmt2->execute([$hash]);
    json_response(['ok' => true, 'msg' => 'Contraseñas actualizadas a Admin1234!']);
}

json_response(['error' => 'Acción no encontrada'], 404);
