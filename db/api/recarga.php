<?php
require_once __DIR__ . '/conexion.php';

try {
    $stmt = $pdo->query("SELECT * FROM puntos_recarga ORDER BY nombre");
    echo json_encode([
        'ok' => true,
        'datos' => $stmt->fetchAll()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage()
    ]);
}