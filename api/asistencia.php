<?php
/* ==========================================================================
   API REST DE ASISTENCIA TÉCNICA (api/asistencia.php)
   Proyecto: EV-Movilidad Rescue
   Propósito: Gestiona las solicitudes de auxilio vial.
              - POST: Recibe y guarda una nueva solicitud desde la app móvil.
              - GET:  Lista todas las solicitudes para el panel técnico.
   ========================================================================== */

// Incluye el archivo de conexión a SQLite (provee la variable $pdo y cabeceras JSON)
require_once __DIR__ . '/conexion.php';

// Obtiene el método HTTP de la petición recibida (GET, POST, etc.)
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    /* ----------------------------------------------------------------------
       MÉTODO POST: REGISTRAR UNA NUEVA SOLICITUD DE AUXILIO (Conductor)
       ---------------------------------------------------------------------- */
    if ($metodo === 'POST') {
        // Lee el cuerpo JSON enviado desde JavaScript (fetch) y lo convierte a arreglo asociativo
        $input = json_decode(file_get_contents('php://input'), true);

        // Captura y sanea los datos recibidos (convierte IDs y coordenadas a su tipo numérico)
        $modeloId  = !empty($input['modelo_id']) ? (int) $input['modelo_id'] : null;
        $sintomaId = !empty($input['sintoma_id']) ? (int) $input['sintoma_id'] : null;
        $nombre    = trim($input['nombre_conductor'] ?? '');
        $telefono  = trim($input['telefono'] ?? '');
        $latitud   = isset($input['latitud']) ? (float) $input['latitud'] : null;
        $longitud  = isset($input['longitud']) ? (float) $input['longitud'] : null;
        $notas     = trim($input['notas'] ?? '');

        // Validación obligatoria: no permite registrar una solicitud sin nombre o teléfono
        if ($nombre === '' || $telefono === '') {
            http_response_code(400); // 400 = Bad Request (Petición incorrecta)
            echo json_encode([
                'ok'    => false,
                'error' => 'Nombre y teléfono son obligatorios.'
            ]);
            exit; // Detiene la ejecución del script
        }

        // Consulta preparada (evita inyección SQL usando marcadores con dos puntos)
        $stmt = $pdo->prepare("
            INSERT INTO solicitudes_asistencia (modelo_id, sintoma_id, nombre_conductor, telefono, latitud, longitud, notas)
            VALUES (:modelo_id, :sintoma_id, :nombre, :telefono, :lat, :lng, :notas)
        ");

        // Ejecuta la inserción en SQLite vinculando cada marcador con su variable
        $stmt->execute([
            ':modelo_id'  => $modeloId,
            ':sintoma_id' => $sintomaId,
            ':nombre'     => $nombre,
            ':telefono'   => $telefono,
            ':lat'        => $latitud,
            ':lng'        => $longitud,
            ':notas'      => $notas
        ]);

        // Responde en formato JSON con el ID (número de ticket) recién generado
        echo json_encode([
            'ok'      => true,
            'mensaje' => 'Solicitud registrada. Un técnico especializado recibirá tu alerta.',
            'id'      => $pdo->lastInsertId()
        ]);
        exit;
    }

    /* ----------------------------------------------------------------------
       MÉTODO GET: LISTAR TODAS LAS SOLICITUDES (Panel del Centro Técnico)
       ---------------------------------------------------------------------- */
    if ($metodo === 'GET') {
        // Consulta todas las solicitudes uniendo con LEFT JOIN los catálogos de vehículos
        // y síntomas (LEFT JOIN asegura mostrar la solicitud aunque no haya elegido modelo/síntoma)
        $stmt = $pdo->query("
            SELECT a.*, m.marca, m.modelo, s.nombre AS sintoma_nombre, s.nivel_semaforo
            FROM solicitudes_asistencia a
            LEFT JOIN vehiculos_modelos m ON a.modelo_id = m.id
            LEFT JOIN sintomas_fallas s ON a.sintoma_id = s.id
            ORDER BY a.fecha_creacion DESC
        ");

        // Devuelve el listado completo en formato JSON (más recientes primero)
        echo json_encode([
            'ok'    => true,
            'datos' => $stmt->fetchAll()
        ]);
        exit;
    }

    /* ----------------------------------------------------------------------
       OTROS MÉTODOS HTTP (PUT, DELETE, etc.) NO SOPORTADOS
       ---------------------------------------------------------------------- */
    http_response_code(405); // 405 = Method Not Allowed (Método no permitido)
    echo json_encode([
        'ok'    => false,
        'error' => 'Método no permitido'
    ]);

} catch (Exception $e) {
    // Captura cualquier error inesperado de base de datos o servidor
    http_response_code(500); // 500 = Internal Server Error (Error interno del servidor)
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage()
    ]);
}