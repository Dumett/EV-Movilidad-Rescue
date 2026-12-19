<?php
/* ==========================================================================
   CONEXIÓN A LA BASE DE DATOS SQLITE (api/conexion.php)
   Proyecto: EV-Movilidad Rescue
   Propósito: Configura las cabeceras HTTP para responder en formato JSON,
              permite peticiones CORS, establece la conexión PDO con SQLite
              y, si la base de datos no existe, la crea automáticamente
              ejecutando db/esquema.sql.
   ========================================================================== */

/* --------------------------------------------------------------------------
   1. CABECERAS HTTP Y CONFIGURACIÓN CORS (Cross-Origin Resource Sharing)
   -------------------------------------------------------------------------- */
// Indica al navegador o cliente que todas las respuestas serán JSON en codificación UTF-8
header('Content-Type: application/json; charset=utf-8');

// Permite que aplicaciones en otros orígenes/puertos consuman esta API
header('Access-Control-Allow-Origin: *');

// Define los métodos HTTP permitidos para las peticiones
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

// Permite el envío de la cabecera Content-Type (necesaria para peticiones JSON)
header('Access-Control-Allow-Headers: Content-Type');

// Maneja la petición previa (preflight) que envían los navegadores antes de un POST con JSON
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200); // Responde OK sin ejecutar el resto del script
    exit;
}

/* --------------------------------------------------------------------------
   2. DEFINICIÓN DE RUTAS DE LA BASE DE DATOS
   -------------------------------------------------------------------------- */
// Ruta absoluta hacia el archivo SQLite (sube un nivel desde /api hacia /db)
$rutaBD = __DIR__ . '/../db/ev_rescue.db';

// Ruta absoluta hacia el script SQL con la estructura y datos semilla
$rutaSQL = __DIR__ . '/../db/esquema.sql';

// Comprueba si el archivo de la base de datos aún no existe
$bdNueva = !file_exists($rutaBD);

/* --------------------------------------------------------------------------
   3. CONEXIÓN PDO Y CREACIÓN AUTOMÁTICA DEL ESQUEMA
   -------------------------------------------------------------------------- */
try {
    // Crea la instancia PDO conectándose a SQLite (si el archivo no existe, PDO lo crea)
    $pdo = new PDO('sqlite:' . $rutaBD);

    // Configura PDO para lanzar excepciones (errores controlables) ante cualquier fallo SQL
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Configura el formato por defecto de las consultas como arreglo asociativo (clave => valor)
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Si la base de datos es nueva y existe el archivo esquema.sql, ejecuta las tablas y datos iniciales
    if ($bdNueva && file_exists($rutaSQL)) {
        $sql = file_get_contents($rutaSQL);
        $pdo->exec($sql);
    }
} catch (PDOException $e) {
    // Si falla la conexión o la ejecución del SQL, devuelve error 500 en formato JSON
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => 'Error de conexión a la base de datos: ' . $e->getMessage()
    ]);
    exit;
}