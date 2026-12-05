<?php
/**
 * actualizar_multiple.php
 * Guarda los cambios hechos en editar_multiple.php.
 *
 * Igual que actualizar.php, ignora código y nombre (no se pueden modificar).
 * Si cambia el stock, la diferencia se registra como movimiento
 * (includes/ajuste_stock.php); el stock nunca se escribe directamente.
 * Todo ocurre en UNA transacción: o se actualizan todos los productos
 * enviados o no se actualiza ninguno.
 */
require_once __DIR__ . '/../includes/verificar_sesion.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/ajuste_stock.php';

const MAX_ACTUALIZACION_MULTIPLE = 50;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: listar.php');
    exit;
}

// Protección CSRF: el formulario de editar_multiple.php trae un token secreto de sesión.
if (!csrf_validar()) {
    $_SESSION['error_listado'] = MENSAJE_CSRF;
    header('Location: listar.php');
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

if (count($ids) === 0 || count($ids) > MAX_ACTUALIZACION_MULTIPLE) {
    $_SESSION['error_listado'] = 'Selecciona entre 1 y ' . MAX_ACTUALIZACION_MULTIPLE . ' productos para editar.';
    header('Location: listar.php');
    exit;
}

/** Vuelve a la pantalla de edición conservando lo que el usuario había escrito. */
function volver_a_editar(array $ids, string $mensaje): void
{
    $_SESSION['error_multiple']   = $mensaje;
    $_SESSION['valores_multiple'] = $_POST;
    header('Location: editar_multiple.php?' . http_build_query(['ids' => $ids]));
    exit;
}

// --- Productos y categorías válidas --------------------------------------------
$marcas = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT id_producto, codigo FROM producto WHERE id_producto IN ($marcas)");
$stmt->execute($ids);
$codigos = [];
foreach ($stmt->fetchAll() as $fila) {
    $codigos[(int)$fila['id_producto']] = $fila['codigo'];
}

if (count($codigos) !== count($ids)) {
    $_SESSION['error_listado'] = 'Alguno de los productos seleccionados ya no existe. No se guardó ningún cambio.';
    header('Location: listar.php');
    exit;
}

$categoriasValidas = [];
foreach ($pdo->query("SELECT id_categoria FROM categoria WHERE estado = 'activo'")->fetchAll() as $fila) {
    $categoriasValidas[(int)$fila['id_categoria']] = true;
}

// --- Validación del lado del servidor, fila por fila ------------------------------
$campo = function (string $nombre, int $id): string {
    $valor = $_POST[$nombre][$id] ?? '';
    return is_string($valor) ? trim($valor) : '';
};

$errores = [];
$filas   = [];

foreach ($ids as $id) {
    $codigo      = $codigos[$id];
    $precio      = $campo('precio', $id);
    $stockActual = $campo('stock_actual', $id);
    $stockMinimo = $campo('stock_minimo', $id);
    $idCategoria = $campo('id_categoria', $id);
    $descripcion = $campo('descripcion', $id);

    if (!is_numeric($precio) || (float)$precio < 0) {
        $errores[] = "$codigo: el precio debe ser un número mayor o igual a 0.";
    }
    if (!ctype_digit($stockActual)) {
        $errores[] = "$codigo: el stock actual debe ser un entero mayor o igual a 0.";
    }
    if (!ctype_digit($stockMinimo)) {
        $errores[] = "$codigo: el stock mínimo debe ser un entero mayor o igual a 0.";
    }
    if (!ctype_digit($idCategoria) || !isset($categoriasValidas[(int)$idCategoria])) {
        $errores[] = "$codigo: la categoría no es válida.";
    }
    if (mb_strlen($descripcion) > 1000) {
        $errores[] = "$codigo: la descripción no puede superar los 1000 caracteres.";
    }

    $filas[$id] = [$descripcion, $precio, $stockActual, $stockMinimo, $idCategoria];
}

if (!empty($errores)) {
    volver_a_editar($ids, 'No se guardó ningún cambio. ' . implode(' ', $errores));
}

// --- Actualización en una sola transacción ---------------------------------------------
try {
    $pdo->beginTransaction();

    $update = $pdo->prepare(
        'UPDATE producto
         SET descripcion  = :descripcion,
             precio       = :precio,
             stock_minimo = :stock_minimo,
             id_categoria = :id_categoria
         WHERE id_producto = :id'
    );

    foreach ($filas as $id => [$descripcion, $precio, $stockActual, $stockMinimo, $idCategoria]) {
        // El stock no se escribe directo: la diferencia queda como movimiento.
        $error = registrar_ajuste_stock($pdo, $id, (int)$stockActual, 'Ajuste desde la edición múltiple');
        if ($error !== null) {
            $pdo->rollBack();
            volver_a_editar($ids, 'No se guardó ningún cambio. ' . $error);
        }

        $update->execute([
            'descripcion'  => $descripcion,
            'precio'       => $precio,
            'stock_minimo' => $stockMinimo,
            'id_categoria' => $idCategoria,
            'id'           => $id,
        ]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[TecnoStock] Edición múltiple fallida: ' . $e->getMessage());
    volver_a_editar($ids, $e->getCode() === '45000'
        ? 'Stock insuficiente en uno de los productos. No se modificó ningún producto.'
        : 'No se pudieron guardar los cambios. No se modificó ningún producto.');
}

$total = count($ids);
$_SESSION['mensaje'] = 'Se actualizaron ' . $total . ' ' . ($total === 1 ? 'producto' : 'productos') . ' correctamente.';
header('Location: listar.php');
exit;
