<?php
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

require_auth();
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$action = $_GET['action'] ?? '';

// Listar paginado
if ($method === 'GET' && !$id && $action !== 'hoy') {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 20;
    $offset = ($page - 1) * $limit;
    $estado = $_GET['estado'] ?? '';
    $where = $estado ? "WHERE p.estado = ?" : "";
    $params = $estado ? [$estado] : [];

    $total = $db->prepare("SELECT COUNT(*) FROM pedidos p $where");
    $total->execute($params);
    $total = (int)$total->fetchColumn();

    $stmt = $db->prepare("
        SELECT p.id, p.estado, p.total, p.creado_en, p.fecha_entrega,
               c.nombre AS cliente, c.empresa, u.nombre AS operador
        FROM pedidos p
        JOIN clientes c ON c.id = p.cliente_id
        JOIN usuarios u ON u.id = p.usuario_id
        $where
        ORDER BY p.creado_en DESC
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute($params);
    json_response(['data' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => ceil($total / $limit)]);
}

// Pedidos de hoy
if ($method === 'GET' && $action === 'hoy') {
    $stmt = $db->query("
        SELECT p.id, p.estado, p.total, p.creado_en, p.fecha_entrega,
               c.nombre AS cliente
        FROM pedidos p
        JOIN clientes c ON c.id = p.cliente_id
        WHERE DATE(p.creado_en) = CURDATE()
        ORDER BY p.creado_en DESC
    ");
    json_response($stmt->fetchAll());
}

// Detalle completo
if ($method === 'GET' && $id) {
    $stmt = $db->prepare("
        SELECT p.*, c.nombre AS cliente, c.empresa, c.telefono, c.email AS cliente_email,
               u.nombre AS operador
        FROM pedidos p
        JOIN clientes c ON c.id = p.cliente_id
        JOIN usuarios u ON u.id = p.usuario_id
        WHERE p.id = ?
    ");
    $stmt->execute([$id]);
    $pedido = $stmt->fetch();
    if (!$pedido) json_response(['error' => 'No encontrado'], 404);

    $stmt2 = $db->prepare("
        SELECT pi.*, pr.nombre AS producto, pr.unidad
        FROM pedido_items pi
        JOIN productos pr ON pr.id = pi.producto_id
        WHERE pi.pedido_id = ?
    ");
    $stmt2->execute([$id]);
    $pedido['items'] = $stmt2->fetchAll();
    json_response($pedido);
}

// Crear pedido con transacción
if ($method === 'POST' && !$id) {
    $user = require_auth();
    $data = get_input();
    $cliente_id = (int)($data['cliente_id'] ?? 0);
    $items = $data['items'] ?? [];
    $notas = $data['notas'] ?? '';
    $fecha_entrega = $data['fecha_entrega'] ?? null;

    if (!$cliente_id || empty($items)) {
        json_response(['error' => 'Cliente e items requeridos'], 400);
    }

    try {
        $db->beginTransaction();
        // Calcular total
        $total = 0;
        foreach ($items as &$item) {
            $stmt = $db->prepare("SELECT precio_unitario FROM productos WHERE id = ?");
            $stmt->execute([$item['producto_id']]);
            $prod = $stmt->fetch();
            if (!$prod) throw new Exception("Producto {$item['producto_id']} no encontrado");
            $item['precio'] = (float)$prod['precio_unitario'];
            $total += $item['cantidad'] * $item['precio'];
        }

        $stmt = $db->prepare("INSERT INTO pedidos (cliente_id, usuario_id, notas, fecha_entrega, total) VALUES (?,?,?,?,?)");
        $stmt->execute([$cliente_id, $user['id'], $notas, $fecha_entrega, $total]);
        $pedido_id = (int)$db->lastInsertId();

        foreach ($items as $item) {
            $stmt = $db->prepare("INSERT INTO pedido_items (pedido_id, producto_id, cantidad, precio_unitario) VALUES (?,?,?,?)");
            $stmt->execute([$pedido_id, $item['producto_id'], $item['cantidad'], $item['precio']]);
        }

        $db->commit();
        json_response(['ok' => true, 'id' => $pedido_id, 'total' => $total]);
    } catch (Exception $e) {
        $db->rollBack();
        json_response(['error' => $e->getMessage()], 500);
    }
}

// Cambiar estado
if ($method === 'PATCH' && $id) {
    $data = get_input();
    $estado = $data['estado'] ?? '';
    $estados_validos = ['pendiente','confirmado','en_preparacion','en_camino','entregado','cancelado'];
    if (!in_array($estado, $estados_validos)) json_response(['error' => 'Estado inválido'], 400);
    $db->prepare("UPDATE pedidos SET estado = ? WHERE id = ?")->execute([$estado, $id]);
    json_response(['ok' => true]);
}

json_response(['error' => 'Ruta no encontrada'], 404);
