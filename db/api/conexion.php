<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$rutaBD = __DIR__ . '/../db/ev_rescue.db';
$rutaSQL = __DIR__ . '/../db/esquema.sql';
$bdNueva = !file_exists($rutaBD);

try {
    $pdo = new PDO('sqlite:' . $rutaBD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    if ($bdNueva && file_exists($rutaSQL)) {
        $sql = file_get_contents($rutaSQL);
        $pdo->exec($sql);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Error de conexión a la base de datos: ' . $e->getMessage()
    ]);
    exit;
}