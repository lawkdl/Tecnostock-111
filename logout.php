<?php
require_once __DIR__ . '/includes/seguridad.php';

// Limpia todas las variables de sesión y destruye la sesión por completo
$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;
