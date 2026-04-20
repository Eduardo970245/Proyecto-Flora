<?php
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

require_auth();
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$action = $_GET['action'] ?? '';

// Listar
if ($method === 'GET' && !$id) {
    $buscar = $_GET['buscar'] ?? '';
    $where = $buscar ? "WHERE activo = 1 AND (nombre LIKE ? OR empresa LIKE ? OR email LIKE ?)" : "WHERE activo = 1";
    $params = $buscar ? ["%$buscar%", "%$buscar%", "%$buscar%"] : [];
    $stmt = $db->prepare("
        SELECT c.*, COUNT(p.id) AS num_pedidos, COALESCE(SUM(p.total),0) AS total_compras
        FROM clientes c
        LEFT JOIN pedidos p ON p.cliente_id = c.id AND p.estado != 'cancelado'
        $where
        GROUP BY c.id
        ORDER BY c.nombre
    ");
    $stmt->execute($params);
    json_response($stmt->fetchAll());
}

// Detalle
if ($method === 'GET' && $id) {
    $stmt = $db->prepare("SELECT * FROM clientes WHERE id = ?");
    $stmt->execute([$id]);
    $cliente = $stmt->fetch();
    if (!$cliente) json_response(['error' => 'No encontrado'], 404);

    $stmt2 = $db->prepare("
        SELECT p.id, p.estado, p.total, p.creado_en, p.fecha_entrega
        FROM pedidos p WHERE p.cliente_id = ? ORDER BY p.creado_en DESC LIMIT 10
    ");
    $stmt2->execute([$id]);
    $cliente['pedidos'] = $stmt2->fetchAll();
    json_response($cliente);
}

// Crear
if ($method === 'POST' && !$id) {
    $data = get_input();
    $nombre = trim($data['nombre'] ?? '');
    if (!$nombre) json_response(['error' => 'Nombre requerido'], 400);
    $stmt = $db->prepare("INSERT INTO clientes (nombre, empresa, email, telefono, direccion) VALUES (?,?,?,?,?)");
    $stmt->execute([$nombre, $data['empresa'] ?? '', $data['email'] ?? '', $data['telefono'] ?? '', $data['direccion'] ?? '']);
    json_response(['ok' => true, 'id' => (int)$db->lastInsertId()]);
}

// Actualizar
if ($method === 'PUT' && $id) {
    $data = get_input();
    $stmt = $db->prepare("UPDATE clientes SET nombre=?, empresa=?, email=?, telefono=?, direccion=? WHERE id=?");
    $stmt->execute([$data['nombre'], $data['empresa'] ?? '', $data['email'] ?? '', $data['telefono'] ?? '', $data['direccion'] ?? '', $id]);
    json_response(['ok' => true]);
}

// Desactivar
if ($method === 'DELETE' && $id) {
    require_role('admin');
    $db->prepare("UPDATE clientes SET activo = 0 WHERE id = ?")->execute([$id]);
    json_response(['ok' => true]);
}

json_response(['error' => 'Ruta no encontrada'], 404);
