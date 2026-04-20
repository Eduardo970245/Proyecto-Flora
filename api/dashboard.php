<?php
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

require_auth();
$db = getDB();
$action = $_GET['action'] ?? 'estadisticas';

if ($action === 'estadisticas') {
    // KPIs generales
    $pedidos_hoy = $db->query("SELECT COUNT(*) FROM pedidos WHERE DATE(creado_en) = CURDATE()")->fetchColumn();
    $ventas_hoy  = $db->query("SELECT COALESCE(SUM(total),0) FROM pedidos WHERE DATE(creado_en) = CURDATE() AND estado != 'cancelado'")->fetchColumn();
    $ventas_mes  = $db->query("SELECT COALESCE(SUM(total),0) FROM pedidos WHERE MONTH(creado_en) = MONTH(CURDATE()) AND YEAR(creado_en) = YEAR(CURDATE()) AND estado != 'cancelado'")->fetchColumn();
    $clientes    = $db->query("SELECT COUNT(*) FROM clientes WHERE activo = 1")->fetchColumn();
    $pendientes  = $db->query("SELECT COUNT(*) FROM pedidos WHERE estado IN ('pendiente','confirmado','en_preparacion')")->fetchColumn();
    $alertas_cad = $db->query("SELECT COUNT(DISTINCT producto_id) FROM inventario WHERE fecha_caducidad <= DATE_ADD(CURDATE(), INTERVAL 3 DAY) AND fecha_caducidad >= CURDATE()")->fetchColumn();

    json_response([
        'pedidos_hoy'    => (int)$pedidos_hoy,
        'ventas_hoy'     => (float)$ventas_hoy,
        'ventas_mes'     => (float)$ventas_mes,
        'clientes'       => (int)$clientes,
        'pendientes'     => (int)$pendientes,
        'alertas_cad'    => (int)$alertas_cad,
    ]);
}

if ($action === 'top_clientes') {
    $rows = $db->query("
        SELECT c.nombre, c.empresa, COUNT(p.id) AS num_pedidos, COALESCE(SUM(p.total),0) AS total
        FROM clientes c
        LEFT JOIN pedidos p ON p.cliente_id = c.id AND p.estado != 'cancelado'
        GROUP BY c.id, c.nombre, c.empresa
        ORDER BY total DESC
        LIMIT 5
    ")->fetchAll();
    json_response($rows);
}

if ($action === 'ventas_semana') {
    $rows = $db->query("
        SELECT DATE(creado_en) AS dia, COALESCE(SUM(total),0) AS total
        FROM pedidos
        WHERE creado_en >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND estado != 'cancelado'
        GROUP BY DATE(creado_en)
        ORDER BY dia
    ")->fetchAll();
    json_response($rows);
}

if ($action === 'pedidos_recientes') {
    $rows = $db->query("
        SELECT p.id, c.nombre AS cliente, p.estado, p.total, p.creado_en
        FROM pedidos p
        JOIN clientes c ON c.id = p.cliente_id
        ORDER BY p.creado_en DESC
        LIMIT 8
    ")->fetchAll();
    json_response($rows);
}

json_response(['error' => 'Acción no encontrada'], 404);
