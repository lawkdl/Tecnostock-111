<?php
/**
 * editar_stock.php
 * Pantalla rápida para ajustar SOLO el stock de varios productos
 * seleccionados en el listado. Se escribe el stock que debe quedar en cada
 * producto; al guardar, movimientos/guardar_ajuste.php registra la
 * diferencia como entrada o salida (así queda en el historial).
 */
require_once __DIR__ . '/../includes/verificar_sesion.php';
require_once __DIR__ . '/../config/conexion.php';

const MAX_EDICION_STOCK = 50;

// --- Productos recibidos desde el listado (?ids[]=1&ids[]=2...) ------------
$idsRecibidos = $_GET['ids'] ?? [];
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

if (count($ids) === 0) {
    $_SESSION['error_listado'] = 'Selecciona al menos un producto para editar su stock.';
    header('Location: listar.php');
    exit;
}
if (count($ids) > MAX_EDICION_STOCK) {
    $_SESSION['error_listado'] = 'Puedes editar el stock de como máximo ' . MAX_EDICION_STOCK . ' productos a la vez.';
    header('Location: listar.php');
    exit;
}

$marcas = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare(
    "SELECT id_producto, codigo, nombre, stock_actual, stock_minimo, estado
     FROM producto
     WHERE id_producto IN ($marcas)
     ORDER BY nombre ASC"
);
$stmt->execute($ids);
$productos = $stmt->fetchAll();

if (count($productos) !== count($ids)) {
    $_SESSION['error_listado'] = 'Alguno de los productos seleccionados ya no existe.';
    header('Location: listar.php');
    exit;
}

foreach ($productos as $p) {
    if ($p['estado'] !== 'activo') {
        $_SESSION['error_listado'] = 'No se puede editar el stock de productos inactivos: ' . $p['codigo'] . '.';
        header('Location: listar.php');
        exit;
    }
}

// Si guardar_ajuste.php encontró errores, devuelve lo que el usuario había escrito
$error       = $_SESSION['error_stock'] ?? null;
$valores     = $_SESSION['valores_stock'] ?? [];
unset($_SESSION['error_stock'], $_SESSION['valores_stock']);

$observacion = (isset($valores['observacion']) && is_string($valores['observacion'])) ? $valores['observacion'] : '';

function stock_fila(array $valores, array $producto): string
{
    $id = (string)$producto['id_producto'];
    if (isset($valores['stock_nuevo'][$id]) && is_string($valores['stock_nuevo'][$id])) {
        return $valores['stock_nuevo'][$id];
    }
    return (string)$producto['stock_actual'];
}

$tituloPagina = 'Editar stock';
$paginaActiva = 'productos';
require __DIR__ . '/../includes/cabecera.php';
?>

<nav aria-label="Ruta de navegación">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="listar.php">Productos</a></li>
        <li class="breadcrumb-item active" aria-current="page">Editar stock</li>
    </ol>
</nav>

<div class="ts-encabezado">
    <div>
        <h1>Editar stock</h1>
        <p>Escribe el stock que debe quedar en cada producto. La diferencia se registra sola como entrada o salida en el historial.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form action="../movimientos/guardar_ajuste.php" method="POST" class="needs-validation" novalidate>
    <?= csrf_campo() ?>
    <?php foreach ($productos as $p): ?>
        <input type="hidden" name="ids[]" value="<?= (int)$p['id_producto'] ?>">
    <?php endforeach; ?>

    <!-- Sección 1: atajos para ajustar todas las filas de una vez -->
    <?php if (count($productos) > 1): ?>
    <section class="card ts-seccion" aria-label="Ajuste rápido de todos los productos">
        <div class="card-header">Ajuste rápido <small>Opcional: aplica la misma operación a todas las filas; después puedes corregir cada una</small></div>
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label for="valor_rapido" class="form-label mb-1">Cantidad</label>
                    <input type="number" class="form-control" id="valor_rapido" min="0" step="1" inputmode="numeric" placeholder="Ej: 10">
                </div>
                <div class="col-12 col-md-9">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-secondary" data-accion-stock="fijar">Dejar todos en esa cantidad</button>
                        <button type="button" class="btn btn-outline-success" data-accion-stock="sumar">Sumar a todos</button>
                        <button type="button" class="btn btn-outline-warning" data-accion-stock="restar">Restar a todos</button>
                        <button type="button" class="btn btn-outline-secondary" data-accion-stock="restaurar">Deshacer cambios</button>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Sección 2: una fila por producto -->
    <section class="card ts-seccion" aria-label="Stock de los productos seleccionados">
        <div class="card-header">Stock de cada producto <small><?= count($productos) ?> <?= count($productos) === 1 ? 'producto seleccionado' : 'productos seleccionados' ?></small></div>
        <div class="table-responsive">
            <table class="table ts-tabla ts-tabla-edicion">
                <thead>
                    <tr>
                        <th scope="col">Producto</th>
                        <th scope="col" class="text-end">Stock mínimo</th>
                        <th scope="col" class="text-end">Stock actual</th>
                        <th scope="col">Nuevo stock</th>
                        <th scope="col">Cambio</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $p): ?>
                        <?php $id = (int)$p['id_producto']; ?>
                        <tr>
                            <td class="ts-celda-producto">
                                <span class="fw-semibold"><?= e($p['codigo']) ?></span>
                                <div class="small text-body-secondary"><?= e($p['nombre']) ?></div>
                            </td>
                            <td class="text-end"><?= (int)$p['stock_minimo'] ?></td>
                            <td class="text-end fw-semibold"><?= (int)$p['stock_actual'] ?></td>
                            <td>
                                <label class="visually-hidden" for="sn_<?= $id ?>">Nuevo stock de <?= e($p['codigo']) ?></label>
                                <input type="number" class="form-control form-control-sm ts-campo-stock" id="sn_<?= $id ?>"
                                       name="stock_nuevo[<?= $id ?>]" value="<?= e(stock_fila($valores, $p)) ?>"
                                       data-stock-nuevo data-id="<?= $id ?>"
                                       data-actual="<?= (int)$p['stock_actual'] ?>" data-minimo="<?= (int)$p['stock_minimo'] ?>"
                                       required min="0" step="1" inputmode="numeric">
                                <div class="invalid-feedback">Entero ≥ 0.</div>
                            </td>
                            <td>
                                <span id="cambio_<?= $id ?>" class="badge text-bg-secondary">Sin cambio</span>
                                <span id="alerta_<?= $id ?>" class="badge text-bg-danger d-none">Quedará bajo el mínimo</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Sección 3: observación común -->
    <section class="card ts-seccion">
        <div class="card-body">
            <label for="observacion" class="form-label mb-1">Observación (opcional)</label>
            <input type="text" class="form-control" id="observacion" name="observacion" maxlength="255"
                   value="<?= e($observacion) ?>" placeholder="Ej: conteo físico de bodega. Si la dejas vacía se anota «Ajuste de stock desde edición rápida»">
            <div class="form-text">Se anota en el historial de cada producto que cambie.</div>
        </div>
    </section>

    <div class="ts-barra-botones">
        <button type="submit" class="btn btn-primary">Guardar stock de <?= count($productos) ?> <?= count($productos) === 1 ? 'producto' : 'productos' ?></button>
        <a href="listar.php" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../includes/pie.php'; ?>
