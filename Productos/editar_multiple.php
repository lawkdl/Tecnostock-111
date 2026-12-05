<?php
/**
 * editar_multiple.php
 * Pantalla para editar al mismo tiempo varios productos seleccionados en
 * el listado. Muestra una fila editable por producto y se guarda todo
 * junto con actualizar_multiple.php.
 */
require_once __DIR__ . '/../includes/verificar_sesion.php';
require_once __DIR__ . '/../config/conexion.php';

const MAX_EDICION_MULTIPLE = 50;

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
    $_SESSION['error_listado'] = 'Selecciona al menos un producto para editar.';
    header('Location: listar.php');
    exit;
}
if (count($ids) > MAX_EDICION_MULTIPLE) {
    $_SESSION['error_listado'] = 'Puedes editar como máximo ' . MAX_EDICION_MULTIPLE . ' productos a la vez.';
    header('Location: listar.php');
    exit;
}

$marcas = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare(
    "SELECT id_producto, codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria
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

$categorias = $pdo->query(
    "SELECT id_categoria, nombre FROM categoria WHERE estado = 'activo' ORDER BY nombre"
)->fetchAll();

// Si actualizar_multiple.php encontró errores, devuelve lo que el usuario había escrito
$error   = $_SESSION['error_multiple'] ?? null;
$valores = $_SESSION['valores_multiple'] ?? [];
unset($_SESSION['error_multiple'], $_SESSION['valores_multiple']);

/** Valor a mostrar en un campo: lo reescrito por el usuario o, si no hay, el de la base de datos. */
function valor_fila(array $valores, string $campo, array $producto): string
{
    $id = (string)$producto['id_producto'];
    if (isset($valores[$campo][$id]) && is_string($valores[$campo][$id])) {
        return $valores[$campo][$id];
    }
    return (string)($producto[$campo] ?? '');
}

$tituloPagina = 'Editar productos seleccionados';
$paginaActiva = 'productos';
require __DIR__ . '/../includes/cabecera.php';
?>

<nav aria-label="Ruta de navegación">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="listar.php">Productos</a></li>
        <li class="breadcrumb-item active" aria-current="page">Editar varios</li>
    </ol>
</nav>

<div class="ts-encabezado">
    <div>
        <h1>Editar productos seleccionados</h1>
        <p><?= count($productos) ?> <?= count($productos) === 1 ? 'producto' : 'productos' ?>. Se guardan todos juntos: si alguno tiene un error, no se guarda ninguno.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form action="actualizar_multiple.php" method="POST" class="needs-validation" novalidate>
    <?= csrf_campo() ?>
    <?php foreach ($productos as $p): ?>
        <input type="hidden" name="ids[]" value="<?= (int)$p['id_producto'] ?>">
    <?php endforeach; ?>

    <!-- Sección 1: atajo para repetir un valor en todas las filas -->
    <?php if (count($productos) > 1): ?>
    <section class="card ts-seccion" aria-label="Aplicar un mismo valor a todos">
        <div class="card-header">Aplicar el mismo valor a todos <small>Opcional: copia el valor a la columna completa; después puedes ajustar cada fila</small></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-6 col-lg-3">
                    <label for="todos_categoria" class="form-label mb-1">Categoría</label>
                    <div class="input-group">
                        <select class="form-select" id="todos_categoria" data-origen-columna="id_categoria">
                            <?php foreach ($categorias as $c): ?>
                                <option value="<?= (int)$c['id_categoria'] ?>"><?= e($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn btn-outline-secondary" data-aplicar-a-todos="id_categoria">Aplicar</button>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <label for="todos_precio" class="form-label mb-1">Precio</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" class="form-control" id="todos_precio" data-origen-columna="precio" min="0" step="1" inputmode="numeric">
                        <button type="button" class="btn btn-outline-secondary" data-aplicar-a-todos="precio">Aplicar</button>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <label for="todos_stock_actual" class="form-label mb-1">Stock actual</label>
                    <div class="input-group">
                        <input type="number" class="form-control" id="todos_stock_actual" data-origen-columna="stock_actual" min="0" step="1" inputmode="numeric">
                        <button type="button" class="btn btn-outline-secondary" data-aplicar-a-todos="stock_actual">Aplicar</button>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <label for="todos_stock_minimo" class="form-label mb-1">Stock mínimo</label>
                    <div class="input-group">
                        <input type="number" class="form-control" id="todos_stock_minimo" data-origen-columna="stock_minimo" min="0" step="1" inputmode="numeric">
                        <button type="button" class="btn btn-outline-secondary" data-aplicar-a-todos="stock_minimo">Aplicar</button>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Sección 2: una fila editable por producto -->
    <section class="card ts-seccion" aria-label="Productos a editar">
        <div class="card-header">Datos de cada producto <small>Código y nombre no se pueden modificar. Para entradas y salidas usa «Movimiento»; corrige el stock aquí solo si hubo un error</small></div>
        <div class="table-responsive">
            <table class="table ts-tabla ts-tabla-edicion">
                <thead>
                    <tr>
                        <th scope="col">Producto</th>
                        <th scope="col">Categoría</th>
                        <th scope="col">Precio</th>
                        <th scope="col">Stock actual</th>
                        <th scope="col">Stock mínimo</th>
                        <th scope="col">Descripción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $p): ?>
                        <?php $id = (int)$p['id_producto']; ?>
                        <tr>
                            <td class="ts-celda-producto">
                                <span class="fw-semibold"><?= e($p['codigo']) ?></span>
                                <?php if ($p['estado'] !== 'activo'): ?>
                                    <span class="badge text-bg-secondary ms-1">Inactivo</span>
                                <?php endif; ?>
                                <div class="small text-body-secondary"><?= e($p['nombre']) ?></div>
                            </td>
                            <td>
                                <label class="visually-hidden" for="cat_<?= $id ?>">Categoría de <?= e($p['codigo']) ?></label>
                                <select class="form-select form-select-sm" id="cat_<?= $id ?>"
                                        name="id_categoria[<?= $id ?>]" data-columna="id_categoria" required>
                                    <?php $catActual = valor_fila($valores, 'id_categoria', $p); ?>
                                    <?php foreach ($categorias as $c): ?>
                                        <option value="<?= (int)$c['id_categoria'] ?>"
                                            <?= ((string)$c['id_categoria'] === $catActual) ? 'selected' : '' ?>>
                                            <?= e($c['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Elige una categoría.</div>
                            </td>
                            <td>
                                <label class="visually-hidden" for="pre_<?= $id ?>">Precio de <?= e($p['codigo']) ?></label>
                                <div class="input-group input-group-sm has-validation">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" id="pre_<?= $id ?>" name="precio[<?= $id ?>]"
                                           value="<?= e(valor_fila($valores, 'precio', $p)) ?>"
                                           data-columna="precio" required min="0" step="1" inputmode="numeric">
                                    <div class="invalid-feedback">Mínimo 0.</div>
                                </div>
                            </td>
                            <td>
                                <label class="visually-hidden" for="sa_<?= $id ?>">Stock actual de <?= e($p['codigo']) ?></label>
                                <input type="number" class="form-control form-control-sm" id="sa_<?= $id ?>" name="stock_actual[<?= $id ?>]"
                                       value="<?= e(valor_fila($valores, 'stock_actual', $p)) ?>"
                                       data-columna="stock_actual" required min="0" step="1" inputmode="numeric">
                                <div class="invalid-feedback">Entero ≥ 0.</div>
                            </td>
                            <td>
                                <label class="visually-hidden" for="sm_<?= $id ?>">Stock mínimo de <?= e($p['codigo']) ?></label>
                                <input type="number" class="form-control form-control-sm" id="sm_<?= $id ?>" name="stock_minimo[<?= $id ?>]"
                                       value="<?= e(valor_fila($valores, 'stock_minimo', $p)) ?>"
                                       data-columna="stock_minimo" required min="0" step="1" inputmode="numeric">
                                <div class="invalid-feedback">Entero ≥ 0.</div>
                            </td>
                            <td>
                                <label class="visually-hidden" for="des_<?= $id ?>">Descripción de <?= e($p['codigo']) ?></label>
                                <input type="text" class="form-control form-control-sm" id="des_<?= $id ?>" name="descripcion[<?= $id ?>]"
                                       value="<?= e(valor_fila($valores, 'descripcion', $p)) ?>" maxlength="1000">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="ts-barra-botones">
        <button type="submit" class="btn btn-primary">Guardar cambios de <?= count($productos) ?> <?= count($productos) === 1 ? 'producto' : 'productos' ?></button>
        <a href="listar.php" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../includes/pie.php'; ?>
