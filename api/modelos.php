<?php
/* ==========================================================================
   API REST DE MODELOS DE VEHÍCULOS (api/modelos.php)
   Proyecto: EV-Movilidad Rescue
   Propósito: Consulta y devuelve en formato JSON el catálogo completo de
              vehículos eléctricos soportados (BYD y FAW Bestune) junto con
              la ubicación de la batería de 12V y la guaya de carga manual.
   ========================================================================== */

// Incluye el archivo de conexión a SQLite (provee la variable $pdo y cabeceras JSON)
require_once __DIR__ . '/conexion.php';

try {
    // Ejecuta la consulta para obtener todos los modelos ordenados alfabéticamente
    // primero por marca y luego por nombre de modelo
    $stmt = $pdo->query("SELECT * FROM vehiculos_modelos ORDER BY marca, modelo");

    // Recupera todos los registros en un arreglo asociativo
    $modelos = $stmt->fetchAll();

    // Responde en formato JSON con el estado de éxito y la lista de vehículos
    // para llenar el selector <select id="select-modelo"> en index.html
    echo json_encode([
        'ok'    => true,
        'datos' => $modelos
    ]);
} catch (Exception $e) {
    // Si ocurre un error en la consulta o en la base de datos, devuelve código HTTP 500
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage()
    ]);
}