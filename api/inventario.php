<?php
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

require_auth();
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$action = $_GET['action'] ?? '';

// Stock completo
if ($method === 'GET' && $action === '' && !$id) {
    $stmt = $db->query("SELECT * FROM vista_stock ORDER BY nombre");
    json_response($stmt->fetchAll());
}

// Alertas de caducidad (próximos 5 días)
if ($method === 'GET' && $action === 'alertas') {
    $stmt = $db->query("
        SELECT i.id, p.nombre AS producto, i.cantidad, i.fecha_caducidad,
               DATEDIFF(i.fecha_caducidad, CURDATE()) AS dias_restantes
        FROM inventario i
        JOIN productos p ON p.id = i.producto_id
        WHERE i.fecha_caducidad <= DATE_ADD(CURDATE(), INTERVAL 5 DAY)
          AND i.fecha_caducidad >= CURDATE()
          AND i.cantidad > 0
        ORDER BY i.fecha_caducidad
    ");
    json_response($stmt->fetchAll());
}

// Catálogo de productos
if ($method === 'GET' && $action === 'productos') {
    $stmt = $db->query("SELECT p.*, c.nombre AS categoria FROM productos p LEFT JOIN categorias c ON c.id = p.categoria_id WHERE p.activo = 1 ORDER BY p.nombre");
    json_response($stmt->fetchAll());
}

// Agregar lote
if ($method === 'POST') {
    $data = get_input();
    $producto_id = (int)($data['producto_id'] ?? 0);
    $cantidad = (float)($data['cantidad'] ?? 0);
    $fecha_entrada = $data['fecha_entrada'] ?? date('Y-m-d');
    $fecha_caducidad = $data['fecha_caducidad'] ?? null;
    $proveedor = $data['proveedor'] ?? '';
    $costo_unitario = (float)($data['costo_unitario'] ?? 0);
    $notas = $data['notas'] ?? '';

    if (!$producto_id || $cantidad <= 0) json_response(['error' => 'Producto y cantidad requeridos'], 400);

    $stmt = $db->prepare("INSERT INTO inventario (producto_id, cantidad, fecha_entrada, fecha_caducidad, proveedor, costo_unitario, notas) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$producto_id, $cantidad, $fecha_entrada, $fecha_caducidad ?: null, $proveedor, $costo_unitario, $notas]);
    json_response(['ok' => true, 'id' => (int)$db->lastInsertId()]);
}

// Actualizar lote
if ($method === 'PUT' && $id) {
    $data = get_input();
    $stmt = $db->prepare("UPDATE inventario SET cantidad=?, fecha_caducidad=?, proveedor=?, notas=? WHERE id=?");
    $stmt->execute([$data['cantidad'], $data['fecha_caducidad'] ?? null, $data['proveedor'] ?? '', $data['notas'] ?? '', $id]);
    json_response(['ok' => true]);
}

json_response(['error' => 'Ruta no encontrada'], 404);
