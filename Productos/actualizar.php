<?php
require_once __DIR__ . '/../includes/verificar_sesion.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/ajuste_stock.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: listar.php');
    exit;
}

$id = $_POST['id_producto'] ?? null;

if (!ctype_digit((string)$id)) {
    header('Location: listar.php');
    exit;
}

// Protección CSRF: el formulario de editar.php trae un token secreto de sesión.
if (!csrf_validar()) {
    $_SESSION['error_producto'] = MENSAJE_CSRF;
    header('Location: editar.php?id=' . $id);
    exit;
}

// Nota: código y nombre NO se reciben aquí a propósito. El caso solo
// permite modificar precio, descripción, categoría y cantidades — así
// que aunque alguien manipule el formulario a mano, este script
// simplemente no toca esas dos columnas.
$descripcion  = trim($_POST['descripcion'] ?? '');
$precio       = $_POST['precio'] ?? '';
$stockActual  = $_POST['stock_actual'] ?? '';
$stockMinimo  = $_POST['stock_minimo'] ?? '';
$idCategoria  = $_POST['id_categoria'] ?? '';

$errores = [];

if (!is_numeric($precio) || (float)$precio < 0) {
    $errores[] = 'El precio debe ser un número mayor o igual a 0.';
}
if (!ctype_digit((string)$stockActual)) {
    $errores[] = 'El stock actual debe ser un número entero mayor o igual a 0.';
}
if (!ctype_digit((string)$stockMinimo)) {
    $errores[] = 'El stock mínimo debe ser un número entero mayor o igual a 0.';
}
if ($idCategoria === '' || !ctype_digit((string)$idCategoria)) {
    $errores[] = 'Debes seleccionar una categoría.';
}

if (!empty($errores)) {
    $_SESSION['error_producto'] = implode(' ', $errores);
    header('Location: editar.php?id=' . $id);
    exit;
}

// El stock NO se escribe directamente: si cambió, la diferencia se registra
// como movimiento (includes/ajuste_stock.php) para que el historial explique
// cada cambio. Los demás campos se actualizan en la misma transacción.
try {
    $pdo->beginTransaction();

    $error = registrar_ajuste_stock($pdo, (int)$id, (int)$stockActual, 'Ajuste desde la edición del producto');
    if ($error !== null) {
        $pdo->rollBack();
        $_SESSION['error_producto'] = $error . ' No se guardó ningún cambio.';
        header('Location: editar.php?id=' . $id);
        exit;
    }

    $stmt = $pdo->prepare(
        'UPDATE producto
         SET descripcion  = :descripcion,
             precio       = :precio,
             stock_minimo = :stock_minimo,
             id_categoria = :id_categoria
         WHERE id_producto = :id'
    );
    $stmt->execute([
        'descripcion'  => $descripcion,
        'precio'       => $precio,
        'stock_minimo' => $stockMinimo,
        'id_categoria' => $idCategoria,
        'id'           => $id,
    ]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[TecnoStock] Edición de producto fallida: ' . $e->getMessage());
    $_SESSION['error_producto'] = $e->getCode() === '45000'
        ? 'Stock insuficiente: el ajuste dejaría el stock por debajo de cero.'
        : 'No se pudieron guardar los cambios. Intenta de nuevo.';
    header('Location: editar.php?id=' . $id);
    exit;
}

$_SESSION['mensaje'] = 'Producto actualizado correctamente. Si cambiaste el stock, el ajuste quedó registrado en el historial de movimientos.';
header('Location: listar.php');
exit;
