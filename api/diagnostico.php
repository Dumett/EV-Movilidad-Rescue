<?php
/* ==========================================================================
   API REST DE DIAGNÓSTICO Y SEMÁFORO DE SEGURIDAD (api/diagnostico.php)
   Proyecto: EV-Movilidad Rescue
   Propósito: Gestiona la consulta de síntomas y fallas de vehículos eléctricos.
              - Sin parámetro (?sintoma_id): Devuelve la lista completa de síntomas.
              - Con parámetro (?sintoma_id=ID): Devuelve el detalle del síntoma y,
                si es Nivel Verde (autogestión segura), adjunta sus pasos ordenados.
   ========================================================================== */

// Incluye el archivo de conexión a SQLite (provee la variable $pdo y cabeceras JSON)
require_once __DIR__ . '/conexion.php';

// Captura el parámetro 'sintoma_id' de la URL y lo convierte a entero (0 si no se envía)
$sintomaId = isset($_GET['sintoma_id']) ? (int) $_GET['sintoma_id'] : 0;

try {
    /* ----------------------------------------------------------------------
       1. CONSULTA GENERAL: LISTADO COMPLETO DE SÍNTOMAS (GET sin sintoma_id)
       ---------------------------------------------------------------------- */
    if ($sintomaId <= 0) {
        // Obtiene los campos básicos ordenados por nivel del semáforo e identificador
        $stmt = $pdo->query("
            SELECT id, nombre, codigo_referencia, nivel_semaforo, descripcion_corta
            FROM sintomas_fallas
            ORDER BY nivel_semaforo, id
        ");

        // Responde en formato JSON con el listado para llenar el selector en la app
        echo json_encode([
            'ok'    => true,
            'datos' => $stmt->fetchAll()
        ]);
        exit; // Finaliza la ejecución
    }

    /* ----------------------------------------------------------------------
       2. CONSULTA ESPECÍFICA: DETALLE DEL SÍNTOMA Y PASOS (GET ?sintoma_id=X)
       ---------------------------------------------------------------------- */
    // Consulta preparada para buscar el síntoma exacto por su ID (evita inyección SQL)
    $stmt = $pdo->prepare("SELECT * FROM sintomas_fallas WHERE id = :id");
    $stmt->execute([':id' => $sintomaId]);
    $sintoma = $stmt->fetch();

    // Si el ID no existe en la base de datos, devuelve error 404 (No encontrado)
    if (!$sintoma) {
        http_response_code(404);
        echo json_encode([
            'ok'    => false,
            'error' => 'Síntoma no encontrado'
        ]);
        exit;
    }

    // Inicializa el arreglo de pasos vacío (se mantiene vacío si es Nivel Rojo por seguridad)
    $pasos = [];

    // Solo consulta las guías paso a paso si la falla es de Nivel Verde (baja tensión / segura)
    if ($sintoma['nivel_semaforo'] === 'VERDE_AUTOGESTION') {
        $stmtPasos = $pdo->prepare("
            SELECT orden_paso, titulo_paso, instruccion
            FROM guias_paso_a_paso
            WHERE sintoma_id = :id
            ORDER BY orden_paso ASC
        ");
        $stmtPasos->execute([':id' => $sintomaId]);
        $pasos = $stmtPasos->fetchAll();
    }

    // Responde en formato JSON con la información del síntoma y sus pasos (si aplican)
    echo json_encode([
        'ok'      => true,
        'sintoma' => $sintoma,
        'pasos'   => $pasos
    ]);

} catch (Exception $e) {
    // Captura cualquier error inesperado de PHP o SQLite y devuelve código 500
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage()
    ]);
}