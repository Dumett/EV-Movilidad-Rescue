<?php
/* ==========================================================================
   API REST DE AUTENTICACIÓN Y SESIONES (api/auth.php)
   Proyecto: EV-Movilidad Rescue
   Propósito: Gestiona el inicio de sesión, registro de usuarios con rol
              ('usuario' o 'tecnico'), verificación de sesión activa y
              cierre de sesión utilizando sesiones nativas de PHP y SQLite.
   ========================================================================== */

// Inicia o reanuda la sesión del usuario en el servidor (crea/lee la cookie PHPSESSID)
session_start();

// Incluye el archivo de conexión a SQLite (provee la variable $pdo y cabeceras JSON)
require_once __DIR__ . '/conexion.php';

// Obtiene la acción solicitada por la URL (ej. api/auth.php?accion=login)
$accion = $_GET['accion'] ?? '';

try {
    /* ----------------------------------------------------------------------
       1. ACCIÓN: INICIAR SESIÓN (POST ?accion=login)
       ---------------------------------------------------------------------- */
    if ($accion === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        // Lee el cuerpo JSON enviado desde JavaScript y lo convierte a arreglo asociativo
        $input = json_decode(file_get_contents('php://input'), true);

        // Normaliza el correo (sin espacios y en minúsculas) y captura la contraseña
        $correo   = trim(strtolower($input['correo'] ?? ''));
        $password = $input['password'] ?? '';

        // Validación: exige que ambos campos tengan información
        if ($correo === '' || $password === '') {
            http_response_code(400); // 400 = Bad Request (Petición incorrecta)
            echo json_encode([
                'ok'    => false,
                'error' => 'Ingresa correo y contraseña.'
            ]);
            exit;
        }

        // Busca el usuario en SQLite por su correo usando una consulta preparada
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE correo = :correo LIMIT 1");
        $stmt->execute([':correo' => $correo]);
        $usuario = $stmt->fetch();

        // Verifica que el usuario exista y que la contraseña coincida con el hash guardado
        if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
            http_response_code(401); // 401 = Unauthorized (No autorizado)
            echo json_encode([
                'ok'    => false,
                'error' => 'Correo o contraseña incorrectos.'
            ]);
            exit;
        }

        // Guarda los datos esenciales del usuario en la sesión del servidor
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['nombre']     = $usuario['nombre'];
        $_SESSION['correo']     = $usuario['correo'];
        $_SESSION['rol']        = $usuario['rol'];

        // Define la pantalla de destino automáticamente según el rol del usuario
        $destino = $usuario['rol'] === 'tecnico' ? 'admin/panel.html' : 'index.html';

        // Responde en JSON con los datos del usuario autenticado y la ruta de redirección
        echo json_encode([
            'ok'      => true,
            'mensaje' => 'Bienvenido, ' . $usuario['nombre'],
            'usuario' => [
                'id'     => $usuario['id'],
                'nombre' => $usuario['nombre'],
                'rol'    => $usuario['rol']
            ],
            'destino' => $destino
        ]);
        exit;
    }

    /* ----------------------------------------------------------------------
       2. ACCIÓN: REGISTRAR NUEVO USUARIO (POST ?accion=registro)
          Permite elegir entre 'usuario' (Conductor) o 'tecnico' (Centro Técnico)
       ---------------------------------------------------------------------- */
    if ($accion === 'registro' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input    = json_decode(file_get_contents('php://input'), true);
        $nombre   = trim($input['nombre'] ?? '');
        $correo   = trim(strtolower($input['correo'] ?? ''));
        $password = $input['password'] ?? '';
        // Validación de rol: si envían cualquier valor distinto a 'tecnico', asigna 'usuario'
        $rol      = ($input['rol'] ?? 'usuario') === 'tecnico' ? 'tecnico' : 'usuario';

        // Valida campos obligatorios y longitud mínima de seguridad para la contraseña
        if ($nombre === '' || $correo === '' || strlen($password) < 6) {
            http_response_code(400); // 400 = Bad Request
            echo json_encode([
                'ok'    => false,
                'error' => 'Completa todos los campos (contraseña mínimo 6 caracteres).'
            ]);
            exit;
        }

        // Comprueba si el correo ya existe en la tabla usuarios para evitar duplicados
        $check = $pdo->prepare("SELECT id FROM usuarios WHERE correo = :correo");
        $check->execute([':correo' => $correo]);
        if ($check->fetch()) {
            http_response_code(409); // 409 = Conflict (Conflicto: recurso ya existe)
            echo json_encode([
                'ok'    => false,
                'error' => 'Ese correo ya está registrado.'
            ]);
            exit;
        }

        // Encripta la contraseña con el algoritmo seguro por defecto de PHP (bcrypt)
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Inserta el nuevo usuario en la base de datos SQLite
        $stmt = $pdo->prepare("
            INSERT INTO usuarios (nombre, correo, password_hash, rol)
            VALUES (:nombre, :correo, :hash, :rol)
        ");
        $stmt->execute([
            ':nombre' => $nombre,
            ':correo' => $correo,
            ':hash'   => $hash,
            ':rol'    => $rol
        ]);

        // Confirma la creación exitosa de la cuenta
        echo json_encode([
            'ok'      => true,
            'mensaje' => 'Cuenta de ' . $rol . ' creada correctamente. Ya puedes iniciar sesión.'
        ]);
        exit;
    }

    /* ----------------------------------------------------------------------
       3. ACCIÓN: VERIFICAR SESIÓN ACTIVA (GET ?accion=sesion)
          Usada por index.html y admin/panel.html para proteger las rutas
       ---------------------------------------------------------------------- */
    if ($accion === 'sesion') {
        // Si no existe la variable de sesión 'usuario_id', el usuario no está autenticado
        if (!isset($_SESSION['usuario_id'])) {
            echo json_encode([
                'ok'          => false,
                'autenticado' => false
            ]);
            exit;
        }

        // Si la sesión es válida, devuelve los datos del usuario conectado
        echo json_encode([
            'ok'          => true,
            'autenticado' => true,
            'usuario'     => [
                'id'     => $_SESSION['usuario_id'],
                'nombre' => $_SESSION['nombre'],
                'correo' => $_SESSION['correo'],
                'rol'    => $_SESSION['rol']
            ]
        ]);
        exit;
    }

    /* ----------------------------------------------------------------------
       4. ACCIÓN: CERRAR SESIÓN (GET/POST ?accion=logout)
       ---------------------------------------------------------------------- */
    if ($accion === 'logout') {
        // Libera todas las variables de sesión en memoria
        session_unset();
        // Destruye por completo la sesión en el servidor
        session_destroy();

        echo json_encode([
            'ok'      => true,
            'mensaje' => 'Sesión cerrada.'
        ]);
        exit;
    }

    /* ----------------------------------------------------------------------
       ACCIÓN NO RECONOCIDA
       ---------------------------------------------------------------------- */
    http_response_code(400); // 400 = Bad Request
    echo json_encode([
        'ok'    => false,
        'error' => 'Acción no válida.'
    ]);

} catch (Exception $e) {
    // Captura cualquier error inesperado de PHP o de la base de datos SQLite
    http_response_code(500); // 500 = Internal Server Error
    echo json_encode([
        'ok'    => false,
        'error' => 'Error interno: ' . $e->getMessage()
    ]);
}