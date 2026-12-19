<?php
/* ==========================================================================
   API REST DE PUNTOS DE RECARGA (api/recarga.php)
   Proyecto: EV-Movilidad Rescue
   Propósito: Consulta y devuelve en formato JSON la lista de estaciones de
              carga para vehículos eléctricos en Cartagena de Indias,
              ordenadas alfabéticamente por nombre, para renderizar tanto
              los marcadores en el mapa (js/mapa.js) como la lista inferior.
   ========================================================================== */

// Incluye el archivo de conexión a SQLite (provee la variable $pdo y cabeceras JSON)
require_once __DIR__ . '/conexion.php';

try {
    // Ejecuta la consulta para obtener todas las estaciones ordenadas por su nombre
    $stmt = $pdo->query("SELECT * FROM puntos_recarga ORDER BY nombre");

    // Responde en formato JSON con el estado de éxito y los registros obtenidos
    echo json_encode([
        'ok'    => true,
        'datos' => $stmt->fetchAll()
    ]);
} catch (Exception $e) {
    // Si ocurre un error en la consulta o en la base de datos, devuelve código HTTP 500
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage()
    ]);
}