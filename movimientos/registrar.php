<?php
require_once __DIR__ . '/../includes/verificar_sesion.php';
require_once __DIR__ . '/../config/conexion.php';

$idProducto = $_GET['id_producto'] ?? null;

if (!ctype_digit((string)$idProducto)) {
    header('Location: ../Productos/listar.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT id_producto, codigo, nombre, stock_actual, stock_minimo
     FROM producto
     WHERE id_producto = :id AND estado = "activo"'
);
$stmt->execute(['id' => $idProducto]);
$producto = $stmt->fetch();

if (!$producto) {
    $_SESSION['error_listado'] = 'El producto no existe o está inactivo.';
    header('Location: ../Productos/listar.php');
    exit;
}

$error = $_SESSION['error_movimiento'] ?? null;
unset($_SESSION['error_movimiento']);

$stockBajo = $producto['stock_actual'] < $producto['stock_minimo'];

$tituloPagina = 'Registrar movimiento';
$paginaActiva = 'productos';
require __DIR__ . '/../includes/cabecera.php';
?>

<nav aria-label="Ruta de navegación">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="../Productos/listar.php">Productos</a></li>
        <li class="breadcrumb-item active" aria-current="page">Registrar movimiento</li>
    </ol>
</nav>

<div class="ts-encabezado">
    <div>
        <h1>Registrar movimiento</h1>
        <p>Registra una entrada o una salida; el stock se actualiza automáticamente.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<div class="ts-form">
    <!-- Sección 1: producto seleccionado -->
    <section class="card ts-seccion" aria-label="Producto seleccionado">
        <div class="card-header">Producto seleccionado</div>
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-md-6">
                    <div class="text-body-secondary small"><?= e($producto['codigo']) ?></div>
                    <div class="fs-5 fw-semibold"><?= e($producto['nombre']) ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-body-secondary small">Stock actual</div>
                    <div class="fs-4 fw-bold"><?= (int)$producto['stock_actual'] ?></div>
                    <?php if ($stockBajo): ?>
                        <span class="badge text-bg-danger">Stock bajo</span>
                    <?php endif; ?>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-body-secondary small">Stock mínimo</div>
                    <div class="fs-4 fw-bold"><?= (int)$producto['stock_minimo'] ?></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Sección 2: datos del movimiento -->
    <form action="guardar.php" method="POST" class="needs-validation" novalidate>
        <?= csrf_campo() ?>
        <input type="hidden" name="id_producto" value="<?= (int)$producto['id_producto'] ?>">

        <section class="card ts-seccion">
            <div class="card-header">Datos del movimiento <small>Indica qué ocurrió y cuántas unidades</small></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="tipo" class="form-label required">Tipo de movimiento</label>
                        <select class="form-select" id="tipo" name="tipo" required>
                            <option value="" disabled selected>Selecciona una opción</option>
                            <option value="entrada">Entrada (ingreso de stock)</option>
                            <option value="salida">Salida (venta / retiro de stock)</option>
                        </select>
                        <div class="invalid-feedback">Debes seleccionar el tipo de movimiento.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="cantidad" class="form-label required">Cantidad</label>
                        <input type="number" class="form-control" id="cantidad" name="cantidad"
                               required min="1" step="1" inputmode="numeric">
                        <div class="form-text">En una salida no puedes superar las <?= (int)$producto['stock_actual'] ?> unidades disponibles.</div>
                        <div class="invalid-feedback">La cantidad debe ser un número entero mayor a 0.</div>
                    </div>
                </div>

                <div class="mb-1">
                    <label for="observacion" class="form-label">Observación (opcional)</label>
                    <textarea class="form-control" id="observacion" name="observacion" rows="2" maxlength="255"
                              placeholder="Ej: venta mostrador, reposición de proveedor..."></textarea>
                </div>
            </div>
        </section>

        <div class="ts-barra-botones">
            <button type="submit" class="btn btn-primary">Registrar movimiento</button>
            <a href="../Productos/listar.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/pie.php'; ?>
