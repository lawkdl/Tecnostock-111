<?php
require_once __DIR__ . '/../includes/verificar_sesion.php';
require_once __DIR__ . '/../config/conexion.php';

$categorias = $pdo->query(
    "SELECT id_categoria, nombre FROM categoria WHERE estado = 'activo' ORDER BY nombre"
)->fetchAll();

// Errores y valores dejados por guardar.php si la validación falló
// (así el usuario no tiene que volver a escribir todo de nuevo)
$error   = $_SESSION['error_producto'] ?? null;
$valores = $_SESSION['valores_producto'] ?? [];
unset($_SESSION['error_producto'], $_SESSION['valores_producto']);

function valor(array $valores, string $campo): string
{
    return e($valores[$campo] ?? '');
}

$tituloPagina = 'Nuevo producto';
$paginaActiva = 'productos';
require __DIR__ . '/../includes/cabecera.php';
?>

<nav aria-label="Ruta de navegación">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="listar.php">Productos</a></li>
        <li class="breadcrumb-item active" aria-current="page">Nuevo producto</li>
    </ol>
</nav>

<div class="ts-encabezado">
    <div>
        <h1>Nuevo producto</h1>
        <p>Completa los datos del producto. Los campos con <span class="text-danger">*</span> son obligatorios.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form action="guardar.php" method="POST" class="needs-validation ts-form" novalidate>
    <?= csrf_campo() ?>

    <!-- Sección 1 -->
    <section class="card ts-seccion">
        <div class="card-header">Identificación <small>Cómo se reconoce el producto en el catálogo</small></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="codigo" class="form-label required">Código</label>
                    <input type="text" class="form-control" id="codigo" name="codigo"
                           value="<?= valor($valores, 'codigo') ?>" required maxlength="50"
                           placeholder="Ej: TEC-001">
                    <div class="form-text">Debe ser único. No se podrá cambiar después.</div>
                    <div class="invalid-feedback">El código es obligatorio.</div>
                </div>
                <div class="col-md-8 mb-3">
                    <label for="nombre" class="form-label required">Nombre</label>
                    <input type="text" class="form-control" id="nombre" name="nombre"
                           value="<?= valor($valores, 'nombre') ?>" required maxlength="150"
                           placeholder="Ej: Teclado USB">
                    <div class="invalid-feedback">El nombre es obligatorio.</div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="id_categoria" class="form-label required">Categoría</label>
                    <select class="form-select" id="id_categoria" name="id_categoria" required>
                        <option value="" disabled <?= empty($valores['id_categoria']) ? 'selected' : '' ?>>
                            Selecciona una categoría
                        </option>
                        <?php foreach ($categorias as $c): ?>
                            <option
                                value="<?= (int)$c['id_categoria'] ?>"
                                <?= (isset($valores['id_categoria']) && $valores['id_categoria'] == $c['id_categoria']) ? 'selected' : '' ?>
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
                <textarea class="form-control" id="descripcion" name="descripcion" rows="3"
                          placeholder="Opcional: características principales del producto"><?= valor($valores, 'descripcion') ?></textarea>
            </div>
        </div>
    </section>

    <!-- Sección 2 -->
    <section class="card ts-seccion">
        <div class="card-header">Precio e inventario <small>Valores iniciales de venta y existencias</small></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="precio" class="form-label required">Precio</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">$</span>
                        <input type="number" class="form-control" id="precio" name="precio"
                               value="<?= valor($valores, 'precio') ?>" required min="0" step="1" inputmode="numeric">
                        <div class="invalid-feedback">Debe ser un número mayor o igual a 0.</div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="stock_actual" class="form-label required">Stock actual</label>
                    <input type="number" class="form-control" id="stock_actual" name="stock_actual"
                           value="<?= valor($valores, 'stock_actual') ?>" required min="0" step="1" inputmode="numeric">
                    <div class="form-text">Unidades disponibles hoy.</div>
                    <div class="invalid-feedback">Debe ser un número entero mayor o igual a 0.</div>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="stock_minimo" class="form-label required">Stock mínimo</label>
                    <input type="number" class="form-control" id="stock_minimo" name="stock_minimo"
                           value="<?= valor($valores, 'stock_minimo') ?>" required min="0" step="1" inputmode="numeric">
                    <div class="form-text">Bajo este nivel se muestra la alerta.</div>
                    <div class="invalid-feedback">Debe ser un número entero mayor o igual a 0.</div>
                </div>
            </div>
        </div>
    </section>

    <div class="ts-barra-botones">
        <button type="submit" class="btn btn-primary">Guardar producto</button>
        <a href="listar.php" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../includes/pie.php'; ?>
