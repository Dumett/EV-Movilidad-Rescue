<?php
require_once __DIR__ . '/conexion.php';

try {
    $stmt = $pdo->query("SELECT * FROM vehiculos_modelos ORDER BY marca, modelo");
    $modelos = $stmt->fetchAll();

    echo json_encode([
        'ok' => true,
        'datos' => $modelos
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage()
    ]);
}