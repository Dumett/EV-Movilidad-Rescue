<?php
require_once __DIR__ . '/conexion.php';

$metodo = $_SERVER['REQUEST_METHOD'];

try {
    if ($metodo === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        $modeloId = !empty($input['modelo_id']) ? (int) $input['modelo_id'] : null;
        $sintomaId = !empty($input['sintoma_id']) ? (int) $input['sintoma_id'] : null;
        $nombre = trim($input['nombre_conductor'] ?? '');
        $telefono = trim($input['telefono'] ?? '');
        $latitud = isset($input['latitud']) ? (float) $input['latitud'] : null;
        $longitud = isset($input['longitud']) ? (float) $input['longitud'] : null;
        $notas = trim($input['notas'] ?? '');

        if ($nombre === '' || $telefono === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Nombre y teléfono son obligatorios.']);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO solicitudes_asistencia (modelo_id, sintoma_id, nombre_conductor, telefono, latitud, longitud, notas)
            VALUES (:modelo_id, :sintoma_id, :nombre, :telefono, :lat, :lng, :notas)
        ");
        $stmt->execute([
            ':modelo_id' => $modeloId,
            ':sintoma_id' => $sintomaId,
            ':nombre' => $nombre,
            ':telefono' => $telefono,
            ':lat' => $latitud,
            ':lng' => $longitud,
            ':notas' => $notas
        ]);

        echo json_encode([
            'ok' => true,
            'mensaje' => 'Solicitud registrada. Un técnico especializado recibirá tu alerta.',
            'id' => $pdo->lastInsertId()
        ]);
        exit;
    }

    if ($metodo === 'GET') {
        $stmt = $pdo->query("
            SELECT a.*, m.marca, m.modelo, s.nombre AS sintoma_nombre, s.nivel_semaforo
            FROM solicitudes_asistencia a
            LEFT JOIN vehiculos_modelos m ON a.modelo_id = m.id
            LEFT JOIN sintomas_fallas s ON a.sintoma_id = s.id
            ORDER BY a.fecha_creacion DESC
        ");
        echo json_encode([
            'ok' => true,
            'datos' => $stmt->fetchAll()
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}