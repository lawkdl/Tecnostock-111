<?php
/**
 * conexion.php
 * TecnoStock - Sistema de Inventario
 *
 * Punto único de conexión a la base de datos, usando PDO.
 * Todas las demás páginas PHP del proyecto deben incluir este archivo
 * en vez de abrir su propia conexión, para mantener consistencia
 * y usar siempre consultas preparadas.
 */

// --- Datos de conexión ---------------------------------------------
// XAMPP por defecto: usuario 'root' sin clave. Si tú le pusiste clave
// a MySQL/phpMyAdmin en tu instalación, cámbiala aquí.
$host    = 'localhost';
$puerto  = '3306';
$bd      = 'tecnostock';
$usuario = 'root';
$clave   = '';
$charset = 'utf8mb4';

// --- Construcción del DSN (Data Source Name) ------------------------
$dsn = "mysql:host={$host};port={$puerto};dbname={$bd};charset={$charset}";

$opciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// --- Conexión ----------------------------------------------------------
try {
    $pdo = new PDO($dsn, $usuario, $clave, $opciones);
} catch (PDOException $e) {
    // El detalle técnico (que puede incluir usuario o servidor) queda solo
    // en el registro de errores de PHP; el usuario ve un mensaje genérico.
    error_log('[TecnoStock] Error de conexión a la base de datos: ' . $e->getMessage());
    http_response_code(500);
    die('No se pudo conectar con la base de datos. Verifica que MySQL esté iniciado en XAMPP e inténtalo nuevamente.');
}
