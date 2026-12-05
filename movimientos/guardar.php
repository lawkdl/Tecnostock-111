<?php
/**
 * guardar.php
 * Procesa el registro de un movimiento (entrada/salida).
 *
 * A propósito, este script NO calcula ni actualiza stock_actual por su
 * cuenta: solo inserta la fila en 'movimiento'. Es la base de datos
 * (los triggers trg_movimiento_validar_stock y
 * trg_movimiento_actualizar_stock) la que valida y actualiza el stock.
 * Así hay un solo lugar donde vive esa regla de negocio, sin importar
 * por dónde se inserte el movimiento.
 */

require_once __DIR__ . '/../includes/verificar_sesion.php';
require_once __DIR__ . '/../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../Productos/listar.php');
    exit;
}

$idProducto  = $_POST['id_producto'] ?? null;

// Protección CSRF: el formulario de registrar.php trae un token secreto de sesión.
if (!csrf_validar()) {
    $_SESSION['error_movimiento'] = MENSAJE_CSRF;
    header('Location: registrar.php?id_producto=' . urlencode((string)$idProducto));
    exit;
}

$tipo        = $_POST['tipo'] ?? '';
$cantidad    = $_POST['cantidad'] ?? '';
$observacion = trim($_POST['observacion'] ?? '');

// --- Validación del lado del servidor --------------------------------
$errores = [];

if (!ctype_digit((string)$idProducto)) {
    $errores[] = 'Producto inválido.';
}
if (!in_array($tipo, ['entrada', 'salida'], true)) {
    $errores[] = 'Debes indicar si el movimiento es una entrada o una salida.';
}
if (!ctype_digit((string)$cantidad) || (int)$cantidad <= 0) {
    $errores[] = 'La cantidad debe ser un número entero mayor a 0.';
}
if (mb_strlen($observacion) > 255) {
    $errores[] = 'La observación no puede superar los 255 caracteres.';
}

// Defensa en profundidad: aunque la interfaz oculta el botón de
// "Movimiento" para productos inactivos, igual se vuelve a comprobar
// aquí por si alguien arma la petición a mano.
if (empty($errores) && ctype_digit((string)$idProducto)) {
    $stmtProducto = $pdo->prepare('SELECT estado FROM producto WHERE id_producto = :id');
    $stmtProducto->execute(['id' => $idProducto]);
    $productoActual = $stmtProducto->fetch();

    if (!$productoActual || $productoActual['estado'] !== 'activo') {
        $errores[] = 'No se pueden registrar movimientos de un producto inactivo.';
    }
}

if (!empty($errores)) {
    $_SESSION['error_movimiento'] = implode(' ', $errores);
    header('Location: registrar.php?id_producto=' . urlencode((string)$idProducto));
    exit;
}

// --- Inserción -----------------------------------------------------------
try {
    $stmt = $pdo->prepare(
        'INSERT INTO movimiento (tipo, cantidad, observacion, id_producto, id_usuario)
         VALUES (:tipo, :cantidad, :observacion, :id_producto, :id_usuario)'
    );
    $stmt->execute([
        'tipo'        => $tipo,
        'cantidad'    => $cantidad,
        'observacion' => $observacion !== '' ? $observacion : null,
        'id_producto' => $idProducto,
        'id_usuario'  => $_SESSION['id_usuario'],
    ]);
} catch (PDOException $e) {
    // El trigger trg_movimiento_validar_stock usa SIGNAL SQLSTATE '45000'
    // cuando una salida dejaría el stock bajo cero. PDO entrega eso como
    // una PDOException común; distinguimos ese código para mostrar el
    // mensaje de negocio en vez de un error técnico crudo.
    if ($e->getCode() === '45000') {
        $_SESSION['error_movimiento'] = 'Stock insuficiente: esa salida dejaría el stock por debajo de cero.';
    } else {
        $_SESSION['error_movimiento'] = 'No se pudo registrar el movimiento. Intenta de nuevo.';
    }
    header('Location: registrar.php?id_producto=' . urlencode((string)$idProducto));
    exit;
}

$_SESSION['mensaje'] = 'Movimiento registrado correctamente. El stock se actualizó automáticamente.';
header('Location: ../Productos/listar.php');
exit;
