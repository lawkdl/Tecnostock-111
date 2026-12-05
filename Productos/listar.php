<?php
require_once __DIR__ . '/../includes/verificar_sesion.php';
require_once __DIR__ . '/../config/conexion.php';

// Mensaje de confirmación dejado por guardar.php / actualizar.php / cambiar_estado.php
$mensaje = $_SESSION['mensaje'] ?? null;
$errorListado = $_SESSION['error_listado'] ?? null;
unset($_SESSION['mensaje'], $_SESSION['error_listado']);

// --- Búsqueda por nombre, código o categoría + filtro de stock bajo ----------
$busqueda   = trim($_GET['q'] ?? '');
$soloAlerta = ($_GET['alerta'] ?? '') === '1';

$sql = "SELECT p.id_producto, p.codigo, p.nombre, p.precio,
               p.stock_actual, p.stock_minimo, p.estado,
               c.nombre AS categoria
        FROM producto p
        INNER JOIN categoria c ON c.id_categoria = p.id_categoria";

$condiciones = [];
$parametros  = [];

if ($busqueda !== '') {
    $condiciones[] = '(p.nombre LIKE :busqueda1 OR p.codigo LIKE :busqueda2 OR c.nombre LIKE :busqueda3)';
    $comodin = '%' . $busqueda . '%';
    $parametros = [
        'busqueda1' => $comodin,
        'busqueda2' => $comodin,
        'busqueda3' => $comodin,
    ];
}

if ($soloAlerta) {
    $condiciones[] = 'p.stock_actual < p.stock_minimo';
}

if (!empty($condiciones)) {
    $sql .= ' WHERE ' . implode(' AND ', $condiciones);
}

$sql .= " ORDER BY p.nombre ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);
$productos = $stmt->fetchAll();

// Enlaces de los filtros: conservan el texto buscado
$urlTodos  = 'listar.php' . ($busqueda !== '' ? '?q=' . urlencode($busqueda) : '');
$urlAlerta = 'listar.php?alerta=1' . ($busqueda !== '' ? '&q=' . urlencode($busqueda) : '');

$tituloPagina = 'Productos';
$paginaActiva = 'productos';
require __DIR__ . '/../includes/cabecera.php';
?>

<div class="ts-encabezado">
    <div>
        <h1>Productos</h1>
        <p>Catálogo de accesorios tecnológicos y su stock disponible.</p>
    </div>
    <a href="nuevo.php" class="btn btn-primary">+ Nuevo producto</a>
</div>

<?php if ($mensaje): ?>
    <div class="alert alert-success alert-dismissible fade show" role="status">
        <?= e($mensaje) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar aviso"></button>
    </div>
<?php endif; ?>

<?php if ($errorListado): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= e($errorListado) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar aviso"></button>
    </div>
<?php endif; ?>

<!-- Sección 1: buscar y filtrar -->
<section class="card ts-seccion" aria-label="Buscar y filtrar productos">
    <div class="card-body">
        <form method="GET" action="listar.php" class="row g-2 align-items-center">
            <?php if ($soloAlerta): ?>
                <input type="hidden" name="alerta" value="1">
            <?php endif; ?>

            <div class="col-12 col-md">
                <label for="q" class="visually-hidden">Buscar productos</label>
                <input type="search" id="q" name="q" class="form-control"
                       placeholder="Buscar por nombre, código o categoría..."
                       value="<?= e($busqueda) ?>">
            </div>
            <div class="col-12 col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary">Buscar</button>
                <?php if ($busqueda !== '' || $soloAlerta): ?>
                    <a href="listar.php" class="btn btn-outline-danger">Limpiar</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
            <span class="small text-body-secondary">Mostrar:</span>
            <div class="btn-group btn-group-sm" role="group" aria-label="Filtro por stock">
                <a href="<?= e($urlTodos) ?>"
                   class="btn <?= $soloAlerta ? 'btn-outline-secondary' : 'btn-secondary' ?>"
                   <?= $soloAlerta ? '' : 'aria-current="true"' ?>>Todos</a>
                <a href="<?= e($urlAlerta) ?>"
                   class="btn <?= $soloAlerta ? 'btn-danger' : 'btn-outline-danger' ?>"
                   <?= $soloAlerta ? 'aria-current="true"' : '' ?>>Solo stock bajo</a>
            </div>
            <span class="small text-body-secondary ms-md-auto">
                <?= count($productos) ?> <?= count($productos) === 1 ? 'producto' : 'productos' ?>
            </span>
        </div>
    </div>
</section>

<!-- Sección 2: listado -->
<section class="card ts-seccion" aria-label="Listado de productos">
    <?php if (empty($productos)): ?>
        <div class="card-body text-center py-5">
            <p class="mb-1 fw-semibold">No se encontraron productos.</p>
            <p class="text-body-secondary mb-0">
                Prueba con otra búsqueda o
                <a href="listar.php">limpia los filtros</a>.
            </p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover ts-tabla">
                <thead>
                    <tr>
                        <th scope="col" class="ts-col-check">
                            <input type="checkbox" class="form-check-input" id="marcarTodos"
                                   aria-label="Seleccionar todos los productos activos">
                        </th>
                        <th scope="col">Código</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Categoría</th>
                        <th scope="col" class="text-end">Precio</th>
                        <th scope="col" class="text-end">Stock actual</th>
                        <th scope="col" class="text-end">Stock mínimo</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $p): ?>
                        <?php
                            $stockBajo = $p['stock_actual'] < $p['stock_minimo'];
                            $clases = trim(($stockBajo ? 'fila-alerta ' : '') . ($p['estado'] !== 'activo' ? 'fila-inactiva' : ''));
                        ?>
                        <tr class="<?= $clases ?>">
                            <td class="ts-col-check">
                                <input type="checkbox" class="form-check-input fila-check" name="ids[]"
                                       value="<?= (int)$p['id_producto'] ?>" form="formMasivo"
                                       aria-label="Seleccionar <?= e($p['codigo']) ?>"
                                       <?= $p['estado'] === 'activo' ? '' : 'disabled title="Un producto inactivo no admite movimientos"' ?>>
                            </td>
                            <td class="text-nowrap fw-semibold"><?= e($p['codigo']) ?></td>
                            <td><?= e($p['nombre']) ?></td>
                            <td><?= e($p['categoria']) ?></td>
                            <td class="text-end text-nowrap">$<?= number_format((float)$p['precio'], 0, ',', '.') ?></td>
                            <td class="text-end text-nowrap">
                                <?php if ($stockBajo): ?>
                                    <span class="badge text-bg-danger me-1">Stock bajo</span>
                                <?php endif; ?>
                                <?= (int)$p['stock_actual'] ?>
                            </td>
                            <td class="text-end"><?= (int)$p['stock_minimo'] ?></td>
                            <td>
                                <?php if ($p['estado'] === 'activo'): ?>
                                    <span class="badge text-bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="ts-acciones">
                                    <?php if ($p['estado'] === 'activo'): ?>
                                        <a href="../movimientos/registrar.php?id_producto=<?= (int)$p['id_producto'] ?>"
                                           class="btn btn-sm btn-primary">Movimiento</a>
                                    <?php endif; ?>

                                    <a href="editar.php?id=<?= (int)$p['id_producto'] ?>"
                                       class="btn btn-sm btn-outline-primary">Editar</a>

                                    <a href="../movimientos/historial.php?id_producto=<?= (int)$p['id_producto'] ?>"
                                       class="btn btn-sm btn-outline-secondary">Historial</a>

                                    <form action="cambiar_estado.php" method="POST"
                                          data-confirmar="¿Confirmas <?= $p['estado'] === 'activo' ? 'desactivar' : 'reactivar' ?> este producto?">
                                        <?= csrf_campo() ?>
                                        <input type="hidden" name="id" value="<?= (int)$p['id_producto'] ?>">
                                        <button type="submit"
                                                class="btn btn-sm <?= $p['estado'] === 'activo' ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                                            <?= $p['estado'] === 'activo' ? 'Desactivar' : 'Reactivar' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if (!empty($productos)): ?>
    <!-- Sección 3: modificar el stock de varios productos a la vez.
         Las casillas de la tabla pertenecen a este formulario mediante el atributo form="formMasivo". -->
    <form id="formMasivo" action="../movimientos/guardar_masivo.php" method="POST"
          class="needs-validation ts-barra-masiva d-none" novalidate data-masivo
          aria-label="Modificar el stock de los productos seleccionados">
        <?= csrf_campo() ?>
        <div class="card shadow">
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div class="fw-semibold">
                        <span id="contadorSel">0</span> producto(s) seleccionado(s)
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-primary" data-ir-a="editar_stock.php">Editar stock</button>
                        <button type="button" class="btn btn-sm btn-success" data-ir-a="editar_multiple.php">Editar seleccionados</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="quitarSeleccion">Quitar selección</button>
                    </div>
                </div>

                <p class="small text-body-secondary mb-2">
                    «Editar stock» ajusta solo el stock de cada producto (la forma más rápida).
                    «Editar seleccionados» permite cambiar también precio, categoría y descripción.
                    Para sumar o restar la misma cantidad a todos puedes usar el movimiento de abajo.
                </p>

                <div class="row g-2 align-items-start">
                    <div class="col-12 col-md-3">
                        <label for="tipo_masivo" class="form-label required mb-1">Tipo de movimiento</label>
                        <select class="form-select" id="tipo_masivo" name="tipo" required>
                            <option value="" disabled selected>Selecciona una opción</option>
                            <option value="entrada">Entrada (ingreso de stock)</option>
                            <option value="salida">Salida (venta / retiro)</option>
                        </select>
                        <div class="invalid-feedback">Selecciona el tipo de movimiento.</div>
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="cantidad_masiva" class="form-label required mb-1">Cantidad c/u</label>
                        <input type="number" class="form-control" id="cantidad_masiva" name="cantidad"
                               required min="1" step="1" inputmode="numeric">
                        <div class="invalid-feedback">Debe ser un entero mayor a 0.</div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="observacion_masiva" class="form-label mb-1">Observación (opcional)</label>
                        <input type="text" class="form-control" id="observacion_masiva" name="observacion"
                               maxlength="255" placeholder="Ej: reposición de proveedor">
                    </div>
                    <div class="col-12 col-md-3 d-grid align-self-end">
                        <button type="submit" class="btn btn-primary" id="botonMasivo" disabled>Aplicar a los seleccionados</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/../includes/pie.php'; ?>
