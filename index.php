<?php
// Puerta de entrada principal: redirige según la sesión y el rol del usuario
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.html');
    exit;
}

if ($_SESSION['rol'] === 'tecnico') {
    header('Location: admin/panel.html');
    exit;
}

header('Location: index.html');
exit;