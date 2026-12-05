<?php
// Esta línea es la que realmente "protege" la página: si no hay sesión,
// verificar_sesion.php redirige a login.php y detiene la ejecución aquí.
require_once __DIR__ . '/includes/verificar_sesion.php';
require_once __DIR__ . '/config/conexion.php';

// --- Indicadores (una consulta simple por cada cifra) ---------------------
$totalProductos = (int)$pdo->query('SELECT COUNT(*) FROM producto')->fetchColumn();
$productosActivos = (int)$pdo->query("SELECT COUNT(*) FROM producto WHERE estado = 'activo'")->fetchColumn();
$totalStockBajo = (int)$pdo->query('SELECT COUNT(*) FROM producto WHERE stock_actual < stock_minimo')->fetchColumn();
$movimientosHoy = (int)$pdo->query('SELECT COUNT(*) FROM movimiento WHERE DATE(fecha_hora) = CURDATE()')->fetchColumn();
$totalMovimientos = (int)$pdo->query('SELECT COUNT(*) FROM movimiento')->fetchColumn();

// --- Productos que necesitan reposición (los más urgentes primero) -----------
$stockBajo = $pdo->query(
    "SELECT id_producto, codigo, nombre, stock_actual, stock_minimo, estado
     FROM producto
     WHERE stock_actual < stock_minimo
     ORDER BY (stock_minimo - stock_actual) DESC, nombre ASC
     LIMIT 5"
)->fetchAll();

// --- Últimos movimientos ----------------------------------------------------------
$ultimos = $pdo->query(
    "SELECT m.fecha_hora, m.tipo, m.cantidad, p.codigo, p.nombre AS producto
     FROM movimiento m
     INNER JOIN producto p ON p.id_producto = m.id_producto
     ORDER BY m.fecha_hora DESC, m.id_movimiento DESC
     LIMIT 5"
)->fetchAll();

$tituloPagina = 'Panel';
$paginaActiva = 'inicio';
require __DIR__ . '/includes/cabecera.php';
?>

<div class="ts-encabezado">
    <div>
        <h1>Panel de control</h1>
        <p>Hola, <?= e($_SESSION['nombre_usuario'] ?? '') ?>. Este es el estado actual de tu inventario.</p>
    </div>
    <div class="ts-acciones">
        <a href="<?= BASE_URL ?>/Productos/nuevo.php" class="btn btn-primary">+ Nuevo producto</a>
        <a href="<?= BASE_URL ?>/Productos/listar.php" class="btn btn-outline-secondary">Ver productos</a>
    </div>
</div>

<!-- Sección 1: resumen -->
<section aria-labelledby="titulo-resumen" class="ts-seccion">
    <h2 id="titulo-resumen" class="visually-hidden">Resumen</h2>
    <div class="row g-3">
        <div class="col-6 col-lg-3">
            <div class="card ts-kpi"><div class="card-body">
                <div class="valor"><?= $totalProductos ?></div>
                <div class="etiqueta">Productos registrados</div>
                <div class="etiqueta"><?= $productosActivos ?> activos</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card ts-kpi <?= $totalStockBajo > 0 ? 'alerta' : 'ok' ?>"><div class="card-body">
                <div class="valor"><?= $totalStockBajo ?></div>
                <div class="etiqueta">Con stock bajo</div>
                <div class="etiqueta"><?= $totalStockBajo > 0 ? 'Requieren reposición' : 'Todo en orden' ?></div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card ts-kpi neutro"><div class="card-body">
                <div class="valor"><?= $movimientosHoy ?></div>
                <div class="etiqueta">Movimientos hoy</div>
                <div class="etiqueta">Entradas y salidas</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card ts-kpi neutro"><div class="card-body">
                <div class="valor"><?= $totalMovimientos ?></div>
                <div class="etiqueta">Movimientos totales</div>
                <div class="etiqueta">Desde el inicio</div>
            </div></div>
        </div>
    </div>
</section>

<div class="row g-3 mt-1">
    <!-- Sección 2: qué reponer -->
    <section class="col-lg-6" aria-labelledby="titulo-alertas">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span id="titulo-alertas">
                    Productos con stock bajo
                    <small>Stock actual menor al mínimo definido</small>
                </span>
                <?php if ($totalStockBajo > 0): ?>
                    <a href="<?= BASE_URL ?>/Productos/listar.php?alerta=1" class="btn btn-sm btn-outline-danger">Ver todos</a>
                <?php endif; ?>
            </div>
            <?php if (empty($stockBajo)): ?>
                <div class="card-body text-body-secondary">No hay productos bajo su stock mínimo.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table ts-tabla align-middle">
                        <thead><tr><th>Producto</th><th class="text-end">Stock</th><th class="text-end">Mínimo</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($stockBajo as $p): ?>
                            <tr>
                                <td>
                                    <?= e($p['nombre']) ?>
                                    <div class="small text-body-secondary"><?= e($p['codigo']) ?></div>
                                </td>
                                <td class="text-end"><span class="badge text-bg-danger"><?= (int)$p['stock_actual'] ?></span></td>
                                <td class="text-end"><?= (int)$p['stock_minimo'] ?></td>
                                <td class="text-end">
                                    <?php if ($p['estado'] === 'activo'): ?>
                                        <a class="btn btn-sm btn-primary"
                                           href="<?= BASE_URL ?>/movimientos/registrar.php?id_producto=<?= (int)$p['id_producto'] ?>">Registrar movimiento</a>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Sección 3: actividad reciente -->
    <section class="col-lg-6" aria-labelledby="titulo-actividad">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span id="titulo-actividad">
                    Últimos movimientos
                    <small>Las 5 operaciones más recientes</small>
                </span>
                <a href="<?= BASE_URL ?>/movimientos/historial.php" class="btn btn-sm btn-outline-secondary">Ver historial</a>
            </div>
            <?php if (empty($ultimos)): ?>
                <div class="card-body text-body-secondary">Todavía no hay movimientos registrados.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table ts-tabla align-middle">
                        <thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th class="text-end">Cant.</th></tr></thead>
                        <tbody>
                        <?php foreach ($ultimos as $m): ?>
                            <tr>
                                <td class="text-nowrap small"><?= e(date('d-m-Y H:i', strtotime($m['fecha_hora']))) ?></td>
                                <td><?= e($m['producto']) ?></td>
                                <td>
                                    <?php if ($m['tipo'] === 'entrada'): ?>
                                        <span class="badge text-bg-success">Entrada</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-warning">Salida</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end"><?= $m['tipo'] === 'entrada' ? '+' : '−' ?><?= (int)$m['cantidad'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require __DIR__ . '/includes/pie.php'; ?>
