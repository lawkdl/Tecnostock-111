<?php
/**
 * guardar_masivo.php
 * Registra el MISMO movimiento (entrada o salida) para varios productos
 * seleccionados en el listado.
 *
 * Igual que guardar.php, no toca stock_actual: solo inserta filas en
 * 'movimiento' y son los triggers de la base de datos los que actualizan
 * el stock. Así cada cambio queda en el historial con fecha y usuario.
 *
 * Todo ocurre dentro de UNA transacción: o se registran los movimientos de
 * todos los productos seleccionados, o no se registra ninguno. Nunca queda
 * un resultado a medias.
 */

require_once __DIR__ . '/../includes/verificar_sesion.php';
require_once __DIR__ . '/../config/conexion.php';

const MAX_PRODUCTOS_MASIVO = 200;

function volver_con_error(string $mensaje): void
{
    $_SESSION['error_listado'] = $mensaje;
    header('Location: ../Productos/listar.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../Productos/listar.php');
    exit;
}

// Protección CSRF: el formulario del listado trae un token secreto de sesión.
if (!csrf_validar()) {
    volver_con_error(MENSAJE_CSRF);
}

// --- Validación del lado del servidor --------------------------------------
$tipo        = $_POST['tipo'] ?? '';
$cantidad    = $_POST['cantidad'] ?? '';
$observacion = trim($_POST['observacion'] ?? '');
$idsRecibidos = $_POST['ids'] ?? [];

if (!is_array($idsRecibidos)) {
    $idsRecibidos = [];
}

// Solo identificadores numéricos y sin repetir
$ids = [];
foreach ($idsRecibidos as $id) {
    if (is_string($id) && ctype_digit($id)) {
        $ids[(int)$id] = (int)$id;
    }
}
$ids = array_values($ids);

if (count($ids) === 0) {
    volver_con_error('Selecciona al menos un producto.');
}
if (count($ids) > MAX_PRODUCTOS_MASIVO) {
    volver_con_error('Puedes modificar como máximo ' . MAX_PRODUCTOS_MASIVO . ' productos a la vez.');
}
if (!in_array($tipo, ['entrada', 'salida'], true)) {
    volver_con_error('Debes indicar si el movimiento es una entrada o una salida.');
}
if (!is_string($cantidad) || !ctype_digit($cantidad) || (int)$cantidad <= 0) {
    volver_con_error('La cantidad debe ser un número entero mayor a 0.');
}
if (mb_strlen($observacion) > 255) {
    volver_con_error('La observación no puede superar los 255 caracteres.');
}

$cantidad = (int)$cantidad;

// --- Transacción: todo o nada -------------------------------------------------
try {
    $pdo->beginTransaction();

    // FOR UPDATE bloquea esas filas hasta terminar: nadie más puede cambiar su
    // stock entre la comprobación y el registro de los movimientos.
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT id_producto, codigo, nombre, estado, stock_actual
         FROM producto
         WHERE id_producto IN ($marcas)
         FOR UPDATE"
    );
    $stmt->execute($ids);
    $productos = $stmt->fetchAll();

    if (count($productos) !== count($ids)) {
        $pdo->rollBack();
        volver_con_error('Alguno de los productos seleccionados ya no existe. No se registró ningún movimiento.');
    }

    // Revisión previa para poder avisar de TODOS los problemas a la vez
    $inactivos = [];
    $sinStock  = [];
    foreach ($productos as $p) {
        if ($p['estado'] !== 'activo') {
            $inactivos[] = $p['codigo'];
        } elseif ($tipo === 'salida' && (int)$p['stock_actual'] < $cantidad) {
            $sinStock[] = $p['codigo'] . ' (disponible: ' . (int)$p['stock_actual'] . ')';
        }
    }

    if (!empty($inactivos)) {
        $pdo->rollBack();
        volver_con_error('No se pueden registrar movimientos de productos inactivos: '
            . implode(', ', $inactivos) . '. No se registró ningún movimiento.');
    }
    if (!empty($sinStock)) {
        $pdo->rollBack();
        volver_con_error('Stock insuficiente para una salida de ' . $cantidad . ' unidades en: '
            . implode(', ', $sinStock) . '. No se registró ningún movimiento.');
    }

    // Un movimiento por producto (los triggers actualizan el stock)
    $insert = $pdo->prepare(
        'INSERT INTO movimiento (tipo, cantidad, observacion, id_producto, id_usuario)
         VALUES (:tipo, :cantidad, :observacion, :id_producto, :id_usuario)'
    );
    foreach ($productos as $p) {
        $insert->execute([
            'tipo'        => $tipo,
            'cantidad'    => $cantidad,
            'observacion' => $observacion !== '' ? $observacion : null,
            'id_producto' => $p['id_producto'],
            'id_usuario'  => $_SESSION['id_usuario'],
        ]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '45000') {
        // Red de seguridad: el trigger de la base de datos también bloquea stock negativo
        volver_con_error('Stock insuficiente: una de las salidas dejaría el stock por debajo de cero. No se registró ningún movimiento.');
    }
    error_log('[TecnoStock] Movimiento masivo fallido: ' . $e->getMessage());
    volver_con_error('No se pudo registrar el movimiento masivo. No se registró ningún cambio.');
}

$total   = count($ids);
$unidades = $cantidad === 1 ? 'unidad' : 'unidades';
$productosTxt = $total === 1 ? 'producto' : 'productos';
$_SESSION['mensaje'] = ucfirst($tipo) . ' de ' . $cantidad . ' ' . $unidades . ' registrada en '
    . $total . ' ' . $productosTxt . '. El stock se actualizó automáticamente.';

header('Location: ../Productos/listar.php');
exit;
