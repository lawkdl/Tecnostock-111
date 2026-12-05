<?php
require_once __DIR__ . '/../includes/verificar_sesion.php';
require_once __DIR__ . '/../config/conexion.php';

$id = $_GET['id'] ?? null;

if (!ctype_digit((string)$id)) {
    header('Location: listar.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM producto WHERE id_producto = :id');
$stmt->execute(['id' => $id]);
$producto = $stmt->fetch();

if (!$producto) {
    $_SESSION['error_listado'] = 'El producto que intentas editar no existe.';
    header('Location: listar.php');
    exit;
}

$categorias = $pdo->query(
    "SELECT id_categoria, nombre FROM categoria WHERE estado = 'activo' ORDER BY nombre"
)->fetchAll();

$error = $_SESSION['error_producto'] ?? null;
unset($_SESSION['error_producto']);

$tituloPagina = 'Editar producto';
$paginaActiva = 'productos';
require __DIR__ . '/../includes/cabecera.php';
?>

<nav aria-label="Ruta de navegación">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="listar.php">Productos</a></li>
        <li class="breadcrumb-item active" aria-current="page">Editar producto</li>
    </ol>
</nav>

<div class="ts-encabezado">
    <div>
        <h1>Editar producto</h1>
        <p><?= e($producto['codigo']) ?> · <?= e($producto['nombre']) ?></p>
    </div>
    <?php if ($producto['estado'] !== 'activo'): ?>
        <span class="badge text-bg-secondary fs-6">Inactivo</span>
    <?php endif; ?>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form action="actualizar.php" method="POST" class="needs-validation ts-form" novalidate>
    <?= csrf_campo() ?>
    <input type="hidden" name="id_producto" value="<?= (int)$producto['id_producto'] ?>">

    <!-- Sección 1 -->
    <section class="card ts-seccion">
        <div class="card-header">Identificación <small>Estos datos no se pueden modificar</small></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="codigo_fijo" class="form-label">Código</label>
                    <input type="text" class="form-control" id="codigo_fijo" value="<?= e($producto['codigo']) ?>" disabled>
                    <div class="form-text">El código no se puede modificar una vez creado el producto.</div>
                </div>
                <div class="col-md-8 mb-3">
                    <label for="nombre_fijo" class="form-label">Nombre</label>
                    <input type="text" class="form-control" id="nombre_fijo" value="<?= e($producto['nombre']) ?>" disabled>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="id_categoria" class="form-label required">Categoría</label>
                    <select class="form-select" id="id_categoria" name="id_categoria" required>
                        <?php foreach ($categorias as $c): ?>
                            <option
                                value="<?= (int)$c['id_categoria'] ?>"
                                <?= ((int)$c['id_categoria'] === (int)$producto['id_categoria']) ? 'selected' : '' ?>
                            >
                                <?= e($c['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">Debes seleccionar una categoría.</div>
                </div>
            </div>

            <div class="mb-1">
                <label for="descripcion" class="form-label">Descripción</label>
                <textarea class="form-control" id="descripcion" name="descripcion" rows="3"><?= e($producto['descripcion'] ?? '') ?></textarea>
            </div>
        </div>
    </section>

    <!-- Sección 2 -->
    <section class="card ts-seccion">
        <div class="card-header">Precio e inventario <small>Si cambias el stock actual, la diferencia se registra como entrada o salida en el historial de movimientos</small></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="precio" class="form-label required">Precio</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">$</span>
                        <input type="number" class="form-control" id="precio" name="precio"
                               value="<?= e($producto['precio']) ?>" required min="0" step="1" inputmode="numeric">
                        <div class="invalid-feedback">Debe ser un número mayor o igual a 0.</div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="stock_actual" class="form-label required">Stock actual</label>
                    <input type="number" class="form-control" id="stock_actual" name="stock_actual"
                           value="<?= e($producto['stock_actual']) ?>" required min="0" step="1" inputmode="numeric">
                    <div class="invalid-feedback">Debe ser un número entero mayor o igual a 0.</div>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="stock_minimo" class="form-label required">Stock mínimo</label>
                    <input type="number" class="form-control" id="stock_minimo" name="stock_minimo"
                           value="<?= e($producto['stock_minimo']) ?>" required min="0" step="1" inputmode="numeric">
                    <div class="form-text">Bajo este nivel se muestra la alerta.</div>
                    <div class="invalid-feedback">Debe ser un número entero mayor o igual a 0.</div>
                </div>
            </div>
        </div>
    </section>

    <div class="ts-barra-botones">
        <button type="submit" class="btn btn-primary">Guardar cambios</button>
        <a href="listar.php" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../includes/pie.php'; ?>
