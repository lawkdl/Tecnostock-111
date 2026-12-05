<?php
/**
 * guardar_ajuste.php
 * Procesa la pantalla "Editar stock" (Productos/editar_stock.php).
 *
 * El usuario escribe el stock que debe quedar en cada producto. Aquí se
 * calcula la diferencia contra el stock actual y se registra como un
 * movimiento: ENTRADA si el stock sube, SALIDA si baja. Así:
 *   - cada cambio queda en el historial con fecha y usuario,
 *   - el stock lo actualizan los triggers de la base de datos (no este script),
 *   - la regla "el stock nunca baja de cero" se sigue cumpliendo.
 *
 * Todo ocurre en UNA transacción: se ajustan todos los productos o ninguno.
 * Los productos cuyo stock no cambia se omiten.
 */

require_once __DIR__ . '/../includes/verificar_sesion.php';
require_once __DIR__ . '/../config/conexion.php';

const MAX_AJUSTE_STOCK = 50;
const OBSERVACION_AJUSTE = 'Ajuste de stock desde edición rápida';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../Productos/listar.php');
    exit;
}

// Protección CSRF: el formulario de editar_stock.php trae un token secreto de sesión.
if (!csrf_validar()) {
    $_SESSION['error_listado'] = MENSAJE_CSRF;
    header('Location: ../Productos/listar.php');
    exit;
}

// --- Identificadores recibidos ----------------------------------------------
$idsRecibidos = $_POST['ids'] ?? [];
if (!is_array($idsRecibidos)) {
    $idsRecibidos = [];
}
$ids = [];
foreach ($idsRecibidos as $id) {
    if (is_string($id) && ctype_digit($id)) {
        $ids[(int)$id] = (int)$id;
    }
}
$ids = array_values($ids);

if (count($ids) === 0 || count($ids) > MAX_AJUSTE_STOCK) {
    $_SESSION['error_listado'] = 'Selecciona entre 1 y ' . MAX_AJUSTE_STOCK . ' productos para editar su stock.';
    header('Location: ../Productos/listar.php');
    exit;
}

/** Vuelve a la pantalla de edición conservando lo que el usuario había escrito. */
function volver_a_editar_stock(array $ids, string $mensaje): void
{
    $_SESSION['error_stock']    = $mensaje;
    $_SESSION['valores_stock']  = $_POST;
    header('Location: ../Productos/editar_stock.php?' . http_build_query(['ids' => $ids]));
    exit;
}

$observacion = $_POST['observacion'] ?? '';
$observacion = is_string($observacion) ? trim($observacion) : '';

if (mb_strlen($observacion) > 255) {
    volver_a_editar_stock($ids, 'La observación no puede superar los 255 caracteres.');
}
if ($observacion === '') {
    $observacion = OBSERVACION_AJUSTE;
}

// Códigos de los productos, solo para dar mensajes de error claros
$marcasCodigos = implode(',', array_fill(0, count($ids), '?'));
$stmtCodigos = $pdo->prepare("SELECT id_producto, codigo FROM producto WHERE id_producto IN ($marcasCodigos)");
$stmtCodigos->execute($ids);
$codigos = [];
foreach ($stmtCodigos->fetchAll() as $fila) {
    $codigos[(int)$fila['id_producto']] = $fila['codigo'];
}

// --- Validación del lado del servidor: cada stock nuevo -------------------------
$nuevos = [];
$errores = [];
foreach ($ids as $id) {
    $valor = $_POST['stock_nuevo'][$id] ?? '';
    $valor = is_string($valor) ? trim($valor) : '';

    if ($valor === '' || !ctype_digit($valor)) {
        $errores[] = ($codigos[$id] ?? ('Producto ' . $id)) . ': el nuevo stock debe ser un número entero mayor o igual a 0.';
        continue;
    }
    $nuevos[$id] = (int)$valor;
}
if (!empty($errores)) {
    volver_a_editar_stock($ids, 'No se guardó ningún cambio. ' . implode(' ', $errores));
}

// --- Transacción: todo o nada --------------------------------------------------------
$cambiados = 0;
$sinCambio = 0;

try {
    $pdo->beginTransaction();

    // FOR UPDATE bloquea esas filas hasta terminar: la diferencia se calcula sobre el
    // stock real del momento y nadie puede cambiarlo mientras tanto.
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT id_producto, codigo, estado, stock_actual
         FROM producto
         WHERE id_producto IN ($marcas)
         FOR UPDATE"
    );
    $stmt->execute($ids);
    $productos = $stmt->fetchAll();

    if (count($productos) !== count($ids)) {
        $pdo->rollBack();
        $_SESSION['error_listado'] = 'Alguno de los productos seleccionados ya no existe. No se guardó ningún cambio.';
        header('Location: ../Productos/listar.php');
        exit;
    }

    $inactivos = [];
    foreach ($productos as $p) {
        if ($p['estado'] !== 'activo') {
            $inactivos[] = $p['codigo'];
        }
    }
    if (!empty($inactivos)) {
        $pdo->rollBack();
        $_SESSION['error_listado'] = 'No se puede editar el stock de productos inactivos: '
            . implode(', ', $inactivos) . '. No se guardó ningún cambio.';
        header('Location: ../Productos/listar.php');
        exit;
    }

    $insert = $pdo->prepare(
        'INSERT INTO movimiento (tipo, cantidad, observacion, id_producto, id_usuario)
         VALUES (:tipo, :cantidad, :observacion, :id_producto, :id_usuario)'
    );

    foreach ($productos as $p) {
        $diferencia = $nuevos[(int)$p['id_producto']] - (int)$p['stock_actual'];

        if ($diferencia === 0) {
            $sinCambio++;
            continue;
        }

        $insert->execute([
            'tipo'        => $diferencia > 0 ? 'entrada' : 'salida',
            'cantidad'    => abs($diferencia),
            'observacion' => $observacion,
            'id_producto' => $p['id_producto'],
            'id_usuario'  => $_SESSION['id_usuario'],
        ]);
        $cambiados++;
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[TecnoStock] Ajuste de stock fallido: ' . $e->getMessage());
    volver_a_editar_stock($ids, 'No se pudo guardar el stock. No se modificó ningún producto.');
}

if ($cambiados === 0) {
    $_SESSION['mensaje'] = 'No hubo cambios: el stock indicado es igual al stock actual en todos los productos.';
} else {
    $_SESSION['mensaje'] = 'Stock actualizado en ' . $cambiados . ' ' . ($cambiados === 1 ? 'producto' : 'productos')
        . ($sinCambio > 0 ? ' (' . $sinCambio . ' sin cambios)' : '')
        . '. Cada ajuste quedó registrado en el historial de movimientos.';
}

header('Location: ../Productos/listar.php');
exit;
