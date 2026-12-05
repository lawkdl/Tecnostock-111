<?php
/**
 * verificar_sesion.php
 * "Guardia" de acceso: cualquier página que requiera login la incluye
 * al comienzo, antes de imprimir cualquier HTML.
 *
 *   require_once __DIR__ . '/../includes/verificar_sesion.php';
 *
 * Si no hay sesión activa (o expiró por inactividad), corta la ejecución
 * y manda a login.php.
 */

require_once __DIR__ . '/seguridad.php';

// Las páginas privadas no deben guardarse en la caché del navegador: así,
// después de cerrar sesión, el botón "atrás" no vuelve a mostrar datos.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// --- Cierre automático por inactividad ----------------------------------
$ahora = time();

if (isset($_SESSION['ultima_actividad'])
    && ($ahora - $_SESSION['ultima_actividad']) > TIEMPO_INACTIVIDAD) {

    unset($_SESSION['id_usuario'], $_SESSION['nombre_usuario'], $_SESSION['ultima_actividad']);
    session_regenerate_id(true);
    $_SESSION['error_login'] = 'Tu sesión se cerró por inactividad. Vuelve a ingresar.';
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$_SESSION['ultima_actividad'] = $ahora;
