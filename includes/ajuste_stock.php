<?php
/**
 * ajuste_stock.php
 * Regla del proyecto: el stock de un producto SOLO cambia mediante un
 * movimiento. Cuando en "Editar producto" o "Editar seleccionados" se
 * escribe un stock distinto al actual, esta función registra la
 * diferencia como una entrada (si sube) o una salida (si baja). Los
 * triggers de la base de datos validan la salida y actualizan el stock,
 * igual que en un movimiento normal, y el cambio queda en el historial.
 *
 * Debe llamarse DENTRO de una transacción abierta.
 *
 * @return string|null  null si todo salió bien; si no, el motivo del rechazo.
 */
function registrar_ajuste_stock(PDO $pdo, int $idProducto, int $stockNuevo, string $observacion): ?string
{
    // FOR UPDATE bloquea la fila hasta el commit: la diferencia se calcula
    // sobre el stock real y nadie puede cambiarlo mientras tanto.
    $stmt = $pdo->prepare(
        'SELECT codigo, estado, stock_actual FROM producto WHERE id_producto = :id FOR UPDATE'
    );
    $stmt->execute(['id' => $idProducto]);
    $producto = $stmt->fetch();

    if (!$producto) {
        return 'El producto no existe.';
    }

    $diferencia = $stockNuevo - (int)$producto['stock_actual'];
    if ($diferencia === 0) {
        return null; // sin cambio de stock: no se crea movimiento
    }

    if ($producto['estado'] !== 'activo') {
        return $producto['codigo'] . ': no se puede cambiar el stock de un producto inactivo.';
    }

    $insert = $pdo->prepare(
        'INSERT INTO movimiento (tipo, cantidad, observacion, id_producto, id_usuario)
         VALUES (:tipo, :cantidad, :observacion, :id_producto, :id_usuario)'
    );
    $insert->execute([
        'tipo'        => $diferencia > 0 ? 'entrada' : 'salida',
        'cantidad'    => abs($diferencia),
        'observacion' => $observacion,
        'id_producto' => $idProducto,
        'id_usuario'  => $_SESSION['id_usuario'],
    ]);

    return null;
}
