<?php
/**
 * navbar.php
 * Menú superior reutilizable. Lo incluye cabecera.php en todas las páginas
 * internas (después de verificar_sesion.php).
 *
 * Usa la variable $paginaActiva ('inicio', 'productos' o 'movimientos')
 * para resaltar en qué sección está el usuario.
 */
$paginaActiva = $paginaActiva ?? '';

$enlaces = [
    'inicio'      => ['Inicio',      BASE_URL . '/dashboard.php'],
    'productos'   => ['Productos',   BASE_URL . '/Productos/listar.php'],
    'movimientos' => ['Movimientos', BASE_URL . '/movimientos/historial.php'],
];
?>
<nav class="navbar navbar-expand-md ts-navbar sticky-top" data-bs-theme="dark" aria-label="Navegación principal">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/dashboard.php">
            <span class="ts-logo" aria-hidden="true">TS</span>
            <span>TecnoStock</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#menuPrincipal" aria-controls="menuPrincipal"
                aria-expanded="false" aria-label="Abrir o cerrar el menú">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuPrincipal">
            <ul class="navbar-nav me-auto">
                <?php foreach ($enlaces as $clave => [$texto, $url]): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $paginaActiva === $clave ? 'active' : '' ?>"
                           href="<?= $url ?>"
                           <?= $paginaActiva === $clave ? 'aria-current="page"' : '' ?>>
                            <?= $texto ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="d-flex flex-wrap align-items-center gap-2 mt-3 mt-md-0">
                <button type="button" class="btn btn-sm btn-outline-light" data-alternar-tema aria-pressed="false">
                    <span data-tema-icono aria-hidden="true">🌙</span>
                    <span data-tema-texto>Modo oscuro</span>
                </button>
                <span class="navbar-text small px-md-2">
                    Hola, <?= e($_SESSION['nombre_usuario'] ?? '') ?>
                </span>
                <a href="<?= BASE_URL ?>/logout.php" class="btn btn-sm btn-light">Cerrar sesión</a>
            </div>
        </div>
    </div>
</nav>
