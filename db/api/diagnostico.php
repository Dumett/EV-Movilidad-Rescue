<?php
require_once __DIR__ . '/conexion.php';

$sintomaId = isset($_GET['sintoma_id']) ? (int) $_GET['sintoma_id'] : 0;

try {
    // Si no envían ID, devolvemos la lista completa de síntomas
    if ($sintomaId <= 0) {
        $stmt = $pdo->query("SELECT id, nombre, codigo_referencia, nivel_semaforo, descripcion_corta FROM sintomas_fallas ORDER BY nivel_semaforo, id");
        echo json_encode([
            'ok' => true,
            'datos' => $stmt->fetchAll()
        ]);
        exit;
    }

    // Si envían ID, devolvemos el detalle y sus pasos (si es Nivel Verde)
    $stmt = $pdo->prepare("SELECT * FROM sintomas_fallas WHERE id = :id");
    $stmt->execute([':id' => $sintomaId]);
    $sintoma = $stmt->fetch();

    if (!$sintoma) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Síntoma no encontrado']);
        exit;
    }

    $pasos = [];
    if ($sintoma['nivel_semaforo'] === 'VERDE_AUTOGESTION') {
        $stmtPasos = $pdo->prepare("SELECT orden_paso, titulo_paso, instruccion FROM guias_paso_a_paso WHERE sintoma_id = :id ORDER BY orden_paso ASC");
        $stmtPasos->execute([':id' => $sintomaId]);
        $pasos = $stmtPasos->fetchAll();
    }

    echo json_encode([
        'ok' => true,
        'sintoma' => $sintoma,
        'pasos' => $pasos
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage()
    ]);
}