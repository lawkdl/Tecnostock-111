<?php
/**
 * seguridad.php
 * Funciones y cabeceras de seguridad compartidas por TODAS las páginas.
 * Se incluye siempre ANTES de imprimir cualquier HTML (las cabeceras HTTP
 * no se pueden enviar una vez que ya salió texto al navegador).
 */

require_once __DIR__ . '/../config/constantes.php';

// --- Cabeceras HTTP de protección básica -------------------------------
header('X-Content-Type-Options: nosniff');   // el navegador no "adivina" tipos de archivo
header('X-Frame-Options: SAMEORIGIN');       // la página no se puede incrustar en otro sitio (clickjacking)
header('Referrer-Policy: same-origin');      // no filtra la URL a sitios externos

// --- Sesión con cookie endurecida --------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,          // la cookie muere al cerrar el navegador
        'path'     => '/',
        'httponly' => true,       // JavaScript no puede leer la cookie de sesión
        'samesite' => 'Lax',      // el navegador no la envía en peticiones POST de otros sitios
    ]);
    session_start();
}

/**
 * Escapa texto para imprimirlo de forma segura dentro de HTML (evita XSS).
 */
function e($texto): string
{
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

// --- Protección CSRF -----------------------------------------------------
// Cada formulario POST lleva un token secreto ligado a la sesión; el
// servidor lo exige. Así otro sitio no puede enviar formularios en nombre
// del usuario que tiene la sesión abierta.

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Devuelve el <input hidden> que va dentro de cada <form method="POST">. */
function csrf_campo(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Comprueba que el token recibido por POST coincide con el de la sesión. */
function csrf_validar(): bool
{
    $enviado  = $_POST['csrf_token'] ?? '';
    $esperado = $_SESSION['csrf_token'] ?? '';

    return is_string($enviado) && $esperado !== '' && hash_equals($esperado, $enviado);
}

/** Mensaje estándar cuando falla la comprobación CSRF. */
const MENSAJE_CSRF = 'El formulario expiró o no es válido. Vuelve a intentarlo.';
