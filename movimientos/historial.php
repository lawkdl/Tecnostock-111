<?php
require_once __DIR__ . '/../includes/verificar_sesion.php';
require_once __DIR__ . '/../config/conexion.php';

$idProducto = $_GET['id_producto'] ?? null;
$filtrarPorProducto = ctype_digit((string)$idProducto);

$sql = "SELECT m.id_movimiento, m.fecha_hora, m.tipo, m.cantidad, m.observacion,
               p.codigo, p.nombre AS producto, u.nombre AS usuario
        FROM movimiento m
        INNER JOIN producto p ON p.id_producto = m.id_producto
        INNER JOIN usuario u  ON u.id_usuario  = m.id_usuario";

$parametros = [];
if ($filtrarPorProducto) {
    $sql .= " WHERE m.id_producto = :id_producto";
    $parametros['id_producto'] = $idProducto;
}
$sql .= " ORDER BY m.fecha_hora DESC, m.id_movimiento DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);
$movimientos = $stmt->fetchAll();

// Lista de productos para el selector de filtro
$listaProductos = $pdo->query('SELECT id_producto, codigo, nombre FROM producto ORDER BY nombre')->fetchAll();

$nombreProductoFiltrado = null;
if ($filtrarPorProducto) {
    $s2 = $pdo->prepare('SELECT nombre FROM producto WHERE id_producto = :id');
    $s2->execute(['id' => $idProducto]);
    $nombreProductoFiltrado = $s2->fetchColumn();
}

$tituloPagina = 'Historial de movimientos';
$paginaActiva = 'movimientos';
require __DIR__ . '/../includes/cabecera.php';
?>

<div class="ts-encabezado">
    <div>
        <h1>Historial de movimientos</h1>
        <p>Entradas y salidas de existencias, de la más reciente a la más antigua.</p>
    </div>
    <a href="../Productos/listar.php" class="btn btn-outline-secondary">Volver a productos</a>
</div>

<!-- Sección 1: filtro -->
<section class="card ts-seccion" aria-label="Filtrar movimientos">
    <div class="card-body">
        <form method="GET" action="historial.php" class="row g-2 align-items-end">
            <div class="col-12 col-md">
                <label for="id_producto" class="form-label mb-1">Producto</label>
                <select class="form-select" id="id_producto" name="id_producto">
                    <option value="">Todos los productos</option>
                    <?php foreach ($listaProductos as $lp): ?>
                        <option value="<?= (int)$lp['id_producto'] ?>"
                            <?= ($filtrarPorProducto && (int)$idProducto === (int)$lp['id_producto']) ? 'selected' : '' ?>>
                            <?= e($lp['codigo']) ?> — <?= e($lp['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary">Filtrar</button>
                <?php if ($filtrarPorProducto): ?>
                    <a href="historial.php" class="btn btn-outline-danger">Ver todos</a>
                <?php endif; ?>
            </div>
        </form>

        <p class="small text-body-secondary mt-3 mb-0">
            <?php if ($filtrarPorProducto && $nombreProductoFiltrado): ?>
                Mostrando solo: <strong><?= e($nombreProductoFiltrado) ?></strong>
            <?php else: ?>
                Mostrando todos los productos.
            <?php endif; ?>
            · <?= count($movimientos) ?> <?= count($movimientos) === 1 ? 'movimiento' : 'movimientos' ?>
        </p>
    </div>
</section>

<!-- Sección 2: tabla -->
<section class="card ts-seccion" aria-label="Listado de movimientos">
    <?php if (empty($movimientos)): ?>
        <div class="card-body text-center py-5">
            <p class="mb-1 fw-semibold">Todavía no hay movimientos registrados.</p>
            <p class="text-body-secondary mb-0">Se registran desde el botón «Movimiento» del listado de productos.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover ts-tabla">
                <thead>
                    <tr>
                        <th scope="col">Fecha y hora</th>
                        <th scope="col">Producto</th>
                        <th scope="col">Tipo</th>
                        <th scope="col" class="text-end">Cantidad</th>
                        <th scope="col">Usuario</th>
                        <th scope="col">Observación</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movimientos as $m): ?>
                        <tr>
                            <td class="text-nowrap"><?= e(date('d-m-Y H:i', strtotime($m['fecha_hora']))) ?></td>
                            <td><?= e($m['codigo']) ?> — <?= e($m['producto']) ?></td>
                            <td>
                                <?php if ($m['tipo'] === 'entrada'): ?>
                                    <span class="badge text-bg-success">Entrada</span>
                                <?php else: ?>
                                    <span class="badge text-bg-warning">Salida</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-semibold"><?= $m['tipo'] === 'entrada' ? '+' : '−' ?><?= (int)$m['cantidad'] ?></td>
                            <td><?= e($m['usuario']) ?></td>
                            <td><?= e($m['observacion'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/pie.php'; ?>
